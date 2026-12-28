<?php

declare(strict_types=1);

namespace App\Web\NotFound;

use App\Web\Portal\Locale;
use App\Web\Portal\PortalRoute;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Http\Status;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final readonly class NotFoundHandler implements RequestHandlerInterface
{
    public const TEMPLATE = '/Shared/not-found';
    public const HEADING = 'heading';
    public const BACK_PATH = 'backPath';
    public const BACK_LABEL = 'backLabel';

    public function __construct(
        private WebViewRenderer $viewRenderer,
        private Locale $locale,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->viewRenderer
            ->render(
                dirname(__DIR__) . self::TEMPLATE,
                [
                    self::HEADING => $this->locale->translate('errors.not_found'),
                    self::BACK_PATH => $this->locale->path(PortalRoute::ROOT),
                    self::BACK_LABEL => $this->locale->translate('errors.back_home'),
                ],
            )
            ->withStatus(Status::NOT_FOUND);
    }
}
