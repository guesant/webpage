<?php

declare(strict_types=1);

namespace App\Web\Portal;

use App\Content\ContentBlockRepository;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** Renders a portal page with complete editorial blocks for the active locale. */
final readonly class PortalPageRenderer
{
    public const CONTENT_BLOCKS = 'contentBlocks';

    public function __construct(
        private WebViewRenderer $views,
        private ContentBlockRepository $contentBlocks,
        private Locale $locale,
    ) {}

    /** @param list<string> $blockKeys */
    public function render(string $template, array $blockKeys = []): ResponseInterface
    {
        $blocks = $blockKeys === []
            ? []
            : $this->contentBlocks->requireMany(
                $blockKeys,
                $this->locale->language(),
            );

        return $this->views->render(
            $template,
            [self::CONTENT_BLOCKS => $blocks],
        );
    }
}
