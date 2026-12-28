<?php

declare(strict_types=1);

namespace App\Web\Admin;

/** Router names used to generate admin links and select navigation entries. */
final class AdminRoute
{
    public const PREFIX = '/admin';
    public const CALLBACK_SUFFIX = '/auth/callback';
    public const CALLBACK_PATH = self::PREFIX . self::CALLBACK_SUFFIX;
    private const SUBTREE = self::PREFIX . '/';

    public const POST_SLUG = 'slug';
    public const TRANSLATION_LANGUAGE = 'language';

    public const LOGIN = 'admin.login';
    public const CALLBACK = 'admin.callback';
    public const DASHBOARD = 'admin.dashboard';
    public const DASHBOARD_TRAILING_SLASH = 'admin.dashboard.trailing-slash';
    public const LOGOUT = 'admin.logout';
    public const OPERATIONAL_MODE = 'admin.operational-mode';
    public const CATEGORIES = 'admin.categories';
    public const POSTS = 'admin.posts';
    public const POSTS_CREATE = 'admin.posts.create';
    public const POSTS_EDIT = 'admin.posts.edit';
    public const POSTS_TRANSLATION = 'admin.posts.translation';
    public const POSTS_DELETE = 'admin.posts.delete';

    public static function contains(string $path): bool
    {
        return $path === self::PREFIX || str_starts_with(
            $path,
            self::SUBTREE,
        );
    }
}
