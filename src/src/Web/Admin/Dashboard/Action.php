<?php

declare(strict_types=1);

namespace App\Web\Admin\Dashboard;

use App\Blog\PostRepository;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final readonly class Action
{
    private const DASHBOARD_TEMPLATE = '/template';
    private const ADMIN_LAYOUT = '/layout.php';
    private const POST_STATISTICS = 'statistics';

    public function __construct(
        private PostRepository $posts,
        private WebViewRenderer $renderer,
    ) {}

    public function __invoke(): ResponseInterface
    {
        return $this->renderer->withLayout(dirname(__DIR__) . self::ADMIN_LAYOUT)
            ->render(
                __DIR__ . self::DASHBOARD_TEMPLATE,
                [self::POST_STATISTICS => $this->posts->statistics()],
            );
    }
}
