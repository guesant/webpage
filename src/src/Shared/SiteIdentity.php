<?php

declare(strict_types=1);

namespace App\Shared;

final readonly class SiteIdentity
{
    public const APPLICATION_SECTION = 'application';
    public const IDENTITY_SECTION = 'identity';

    public function __construct(
        public string $name,
        public string $domain,
        public string $organization,
        public string $author,
        public string $githubLabel,
        public string $githubUrl,
        public string $resumeUrl,
    ) {}
}
