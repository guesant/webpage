<?php

declare(strict_types=1);

namespace App\Blog;

/** Field names shared by the editorial form, validation and post projections. */
final class PostField
{
    public const DELETE_TRANSLATION = 'delete_translation';
    public const SLUG = 'slug';
    public const TITLE = 'title';
    public const SUMMARY = 'summary';
    public const CATEGORY = 'category';
    public const BODY_MARKDOWN = 'body_markdown';
    public const LOCALE = 'locale';
    public const STATUS = 'status';
    public const PUBLISHED_AT = 'published_at';
    public const SCHEDULED_AT = 'scheduled_at';
    public const PINNED = 'pinned';
    public const PUBLIC_ID = 'public_id';
    public const ORIGINAL_LOCALE = 'original_locale';
    public const LEGACY_HTML = 'legacy_html';
}
