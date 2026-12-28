<?php

declare(strict_types=1);

namespace App\Web\Portal\Profile;

use App\Content\ContentBlockRepository;
use App\Web\Portal\PortalPageRenderer;
use Psr\Http\Message\ResponseInterface;

final readonly class Action
{
    private const PROFILE_TEMPLATE = __DIR__ . '/me';
    private const RESUME_TEMPLATE = __DIR__ . '/resume';

    public function __construct(
        private PortalPageRenderer $pages,
    ) {}

    public function me(): ResponseInterface
    {
        return $this->pages->render(
            self::PROFILE_TEMPLATE,
            [ContentBlockRepository::PROFILE_INTRODUCTION],
        );
    }

    public function resume(): ResponseInterface
    {
        return $this->pages->render(self::RESUME_TEMPLATE);
    }
}
