<?php

declare(strict_types=1);

namespace App\Web;

/** Cache and representation policies for responses outside the view renderer. */
final class ResponsePolicy
{
    public const NO_STORE = 'no-store';
    public const PRIVATE_NO_STORE = 'private, no-store';
    public const PLAIN_TEXT = 'text/plain; charset=UTF-8';
    public const HTML = 'text/html; charset=UTF-8';
}
