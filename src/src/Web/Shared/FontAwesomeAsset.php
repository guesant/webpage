<?php

declare(strict_types=1);

namespace App\Web\Shared;

use Yiisoft\Assets\AssetBundle;
use Yiisoft\Files\PathMatcher\PathMatcher;

final class FontAwesomeAsset extends AssetBundle
{
    private const ASSET_DIRECTORY = '@assets';
    private const ASSET_URL = '@assetsUrl';
    private const PACKAGE = '@npm/fortawesome--fontawesome-free';
    private const PUBLICATION_FILTER = 'filter';
    private const BASE_STYLESHEET = 'css/fontawesome.min.css';
    private const SOLID_STYLESHEET = 'css/solid.min.css';
    private const SOLID_FONT = 'webfonts/fa-solid-900.woff2';
    private const PUBLISHED_FILES = [
        '**' . self::BASE_STYLESHEET,
        '**' . self::SOLID_STYLESHEET,
        '**' . self::SOLID_FONT,
    ];

    public ?string $basePath = self::ASSET_DIRECTORY;
    public ?string $baseUrl = self::ASSET_URL;
    public ?string $sourcePath = self::PACKAGE;
    public array $css = [
        self::BASE_STYLESHEET,
        self::SOLID_STYLESHEET,
    ];

    public function __construct()
    {
        $this->publishOptions = [
            self::PUBLICATION_FILTER => (new PathMatcher())->only(...self::PUBLISHED_FILES),
        ];
    }
}
