<?php

declare(strict_types=1);

use App\Environment;
use Yiisoft\Definitions\ArrayDefinition;
use Yiisoft\ErrorHandler\Renderer\HtmlRenderer;

/**
 * @var array $params
 */

$traceLink = 'traceLink';

return [
    HtmlRenderer::class => [
        ArrayDefinition::CONSTRUCTOR => [
            $traceLink => static function (string $file, ?int $line) use ($params, $traceLink): ?string {
                if (!isset($params[$traceLink])) {
                    return null;
                }

                try {
                    $hostPath = Environment::appHostPath();

                    if ($hostPath !== null) {
                        $containerRootPattern = '~^(/app/)~';
                        $directorySeparators = '\\/';
                        $pathSeparator = '/';
                        /** @var string $file */
                        $file = preg_replace(
                            $containerRootPattern,
                            rtrim(
                                $hostPath,
                                $directorySeparators,
                            ) . $pathSeparator,
                            $file,
                        );
                    }

                    $filePlaceholder = '{file}';
                    $linePlaceholder = '{line}';
                    return str_replace(
                        [
                            $filePlaceholder,
                            $linePlaceholder,
                        ],
                        [
                            $file,
                            (string) $line,
                        ],
                        $params[$traceLink],
                    );
                } catch (Throwable) {
                    return null;
                }
            },
        ],
    ],
];
