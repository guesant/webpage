<?php

declare(strict_types=1);

namespace App\Web\Portal\HomePage;

use App\Content\ContentBlockRepository;
use App\Web\Portal\PortalPageRenderer;
use Psr\Http\Message\ResponseInterface;

final readonly class Action
{
    private const HOME_TEMPLATE = __DIR__ . '/template';

    public function __construct(
        private PortalPageRenderer $pages,
    ) {}

    public function __invoke(): ResponseInterface
    {
        return $this->pages->render(
            self::HOME_TEMPLATE,
            [
                ContentBlockRepository::HOME_INTRODUCTION,
                ContentBlockRepository::FOOTER_DESCRIPTION,
            ],
        );
    }
}
