<?php

declare(strict_types=1);

namespace App\I18n;

/**
 * Development-only expansion of catalog messages for visual localization checks.
 * It deliberately does not register a runtime locale or become a message source.
 */
final class PseudoLocalizer
{
    private const FULL_MATCH = 0;
    private const PLACEHOLDER_START = "\x01";
    private const PLACEHOLDER_END = "\x02";
    private const EXPANSION_SUFFIX = '~~~';
    private const PROTECTED_PATTERNS = [
        '/<[^>]+>|\{[a-z][a-z0-9_]*\s*,\s*(?:date|time|number)[^{}]*\}|\{[a-z][a-z0-9_]*\}/i',
        '/\{[a-z][a-z0-9_]*\s*,\s*(?:plural|selectordinal|select)\s*,/i',
        '/(?:=\d+|zero|one|two|few|many|other)\s*\{/',
    ];
    private const ACCENTS = [
        'A' => 'Å',
        'B' => 'Ƃ',
        'C' => 'Ç',
        'D' => 'Đ',
        'E' => 'Ë',
        'F' => 'Ƒ',
        'G' => 'Ġ',
        'H' => 'Ħ',
        'I' => 'Ï',
        'J' => 'Ĵ',
        'K' => 'Ҡ',
        'L' => 'Ł',
        'M' => 'Ṁ',
        'N' => 'Ñ',
        'O' => 'Ö',
        'P' => 'Ƥ',
        'Q' => 'Ɋ',
        'R' => 'Ř',
        'S' => 'Š',
        'T' => 'Ŧ',
        'U' => 'Ü',
        'V' => 'Ṽ',
        'W' => 'Ŵ',
        'X' => 'Ẋ',
        'Y' => 'Ÿ',
        'Z' => 'Ž',
        'a' => 'å',
        'b' => 'ƀ',
        'c' => 'ç',
        'd' => 'đ',
        'e' => 'ë',
        'f' => 'ƒ',
        'g' => 'ġ',
        'h' => 'ħ',
        'i' => 'ï',
        'j' => 'ĵ',
        'k' => 'ҟ',
        'l' => 'ł',
        'm' => 'ṁ',
        'n' => 'ñ',
        'o' => 'ö',
        'p' => 'ƥ',
        'q' => 'ɋ',
        'r' => 'ř',
        's' => 'š',
        't' => 'ŧ',
        'u' => 'ü',
        'v' => 'ṽ',
        'w' => 'ŵ',
        'x' => 'ẋ',
        'y' => 'ÿ',
        'z' => 'ž',
    ];

    private static function placeholder(int $index): string
    {
        return self::PLACEHOLDER_START . $index . self::PLACEHOLDER_END;
    }

    public function transform(string $message): string
    {
        /** @var list<string> $protected */
        $protected = [];
        $protect = static function (array $match) use (&$protected): string {
            $index = count($protected);
            $protected[$index] = (string) $match[self::FULL_MATCH];
            return self::placeholder($index);
        };

        foreach (self::PROTECTED_PATTERNS as $pattern) {
            $message = (string) preg_replace_callback(
                $pattern,
                $protect,
                $message,
            );
        }

        $message = strtr(
            $message,
            self::ACCENTS,
        ) . self::EXPANSION_SUFFIX;

        foreach ($protected as $index => $value) {
            $message = str_replace(
                self::placeholder($index),
                $value,
                $message,
            );
        }

        return $message;
    }
}
