<?php

declare(strict_types=1);

namespace App\Web\Shared;

use Yiisoft\Assets\AssetBundle;
use Yiisoft\Bootstrap5\Assets\BootstrapAsset;

final class DesignAsset extends AssetBundle
{
    private const PUBLIC_DIRECTORY = '@public';
    private const SITE_URL = '@baseUrl';
    private const STYLESHEETS = [
        'design/tokens.css',
        'design/materials.css',
        'webpage.css',
    ];

    public ?string $basePath = self::PUBLIC_DIRECTORY;
    public ?string $baseUrl = self::SITE_URL;
    public array $depends = [
        BootstrapAsset::class,
        FontAwesomeAsset::class,
    ];
    public array $css = self::STYLESHEETS;
}
