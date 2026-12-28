<?php

declare(strict_types=1);

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Analyzer\ArgumentsAnalyzer;
use PhpCsFixer\Tokenizer\CT;
use PhpCsFixer\Tokenizer\Tokens;

final class MultilineListsFixer extends AbstractFixer
{
    public const RULE_NAME = 'Unified/multiline_lists';

    private const DESCRIPTION = 'Wrap array items and call arguments.';
    private const EXAMPLE = '<?php connect($host, $port);';
    private const BEFORE_ARGUMENT_SPACING = 31;
    private const COMMA = ',';
    private const OPEN_PARENTHESIS = '(';
    private const RETURN_BY_REFERENCE = '&';
    private const CALLABLE_ENDS = [
        ')',
        ']',
        '}',
    ];
    private const FIRST_TOKEN = 0;
    private const TOKEN_STEP = 1;
    private const INSERT_BEFORE = 0;
    private const LINE_BREAK = "\n";

    public function __construct(
        private readonly int $minArrayItems,
        private readonly int $minCallArguments,
    ) {
        parent::__construct();
    }

    public function getName(): string
    {
        return self::RULE_NAME;
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            self::DESCRIPTION,
            [
                new CodeSample(self::EXAMPLE),
            ],
        );
    }

    public function getPriority(): int
    {
        // Run before method_argument_space (30) and indentation.
        return self::BEFORE_ARGUMENT_SPACING;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(self::COMMA);
    }

    protected function applyFix(SplFileInfo $file, Tokens $tokens): void
    {
        $analyzer = new ArgumentsAnalyzer();

        for ($open = count($tokens) - self::TOKEN_STEP; $open > self::FIRST_TOKEN; --$open) {
            if ($tokens[$open]->isGivenKind(CT::T_ARRAY_BRACKET_OPEN)) {
                $minimum = $this->minArrayItems;
                $close = $tokens->findBlockEnd(
                    Tokens::BLOCK_TYPE_ARRAY_BRACKET,
                    $open,
                );
            } elseif ($tokens[$open]->equals(self::OPEN_PARENTHESIS)) {
                $previous = $tokens->getPrevMeaningfulToken($open);

                if ($tokens[$previous]->isGivenKind(T_ARRAY)) {
                    $minimum = $this->minArrayItems;
                } elseif ($this->isCall(
                    $tokens,
                    $previous,
                )) {
                    $minimum = $this->minCallArguments;
                } else {
                    continue;
                }

                $close = $tokens->findBlockEnd(
                    Tokens::BLOCK_TYPE_PARENTHESIS_BRACE,
                    $open,
                );
            } else {
                continue;
            }

            $arguments = $analyzer->getArguments(
                $tokens,
                $open,
                $close,
            );

            if (count($arguments) < $minimum) {
                continue;
            }

            $this->breakBefore(
                $tokens,
                $tokens->getPrevNonWhitespace($close) + self::TOKEN_STEP,
            );

            foreach (array_reverse(array_keys($arguments)) as $start) {
                $this->breakBefore(
                    $tokens,
                    $start,
                );
            }
        }
    }

    private function isCall(Tokens $tokens, int $previous): bool
    {
        $callee = $tokens[$previous];

        if ($callee->isGivenKind(T_STRING)) {
            $before = $tokens->getPrevMeaningfulToken($previous);

            if ($tokens[$before]->equals(self::RETURN_BY_REFERENCE)) {
                $before = $tokens->getPrevMeaningfulToken($before);
            }

            return !$tokens[$before]->isGivenKind(T_FUNCTION);
        }

        return $callee->isGivenKind([
            T_VARIABLE,
            T_NAME_QUALIFIED,
            T_NAME_FULLY_QUALIFIED,
            T_NAME_RELATIVE,
            T_STATIC,
            T_CLASS,
        ])
            || $callee->equalsAny(self::CALLABLE_ENDS);
    }

    private function breakBefore(Tokens $tokens, int $index): void
    {
        if ($tokens[$index]->isWhitespace() && str_contains(
            $tokens[$index]->getContent(),
            self::LINE_BREAK,
        )) {
            return;
        }

        $tokens->ensureWhitespaceAtIndex(
            $index,
            self::INSERT_BEFORE,
            self::LINE_BREAK,
        );
    }
}
