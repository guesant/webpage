<?php

declare(strict_types=1);

namespace App\Web\Portal;

/** Unprefixed names and paths shared by the router and localized URL generation. */
enum PortalRoute: string
{
    case Home = 'home';
    case Profile = 'me';
    case Resume = 'resume';
    case DesignGuide = 'design-guide';
    case Feed = 'blog.feed';
    case Follow = 'blog.follow';
    case Atom = 'blog.feed.atom';
    case Json = 'blog.feed.json';
    case PostsFeed = 'blog.feed.posts';
    case Index = 'blog.index';
    case IndexWithoutSlash = 'blog.index.short';
    case FirstPage = 'blog.page.first';
    case Post = 'blog.post';
    case PostWithoutSlash = 'blog.post.short';

    public const NO_PREFIX = '';
    private const NO_QUERY = '';
    private const QUERY_DELIMITER = '?';
    public const ROOT = '/';
    public const OPTIONAL_ROOT = '[/]';
    public const POSTS = '/posts/';
    public const POSTS_WITH_QUERY = self::POSTS . self::QUERY_DELIMITER;
    public const SLUG = 'slug';
    public const BLOG_PREFIX = 'blog.';
    public const NAME_SEPARATOR = '.';
    private const POST_PATTERN = self::POSTS . '{' . self::SLUG . ':[a-z0-9-]+}';
    private const STATIC_PATHS = [
        '/me' => self::Profile,
        '/resume' => self::Resume,
        '/design-guide' => self::DesignGuide,
        '/index.xml' => self::Feed,
        '/acompanhe' => self::Follow,
        '/posts/atom.xml' => self::Atom,
        '/posts/feed.json' => self::Json,
        '/posts/index.xml' => self::PostsFeed,
        '/posts' => self::Index,
        '/posts/page/1' => self::FirstPage,
    ];

    public static function withQuery(string $path, string $query): string
    {
        return $query === self::NO_QUERY ? $path : $path . self::QUERY_DELIMITER . $query;
    }

    private const FOLLOW_ENGLISH = '/follow/';
    private const PORTUGUESE = 'pt-BR';
    private const PORTUGUESE_PATHS = [
        '/me' => '/sobre',
        '/resume' => '/curriculo',
        '/design-guide' => '/guia-de-design',
        '/posts/page/1' => '/publicacoes/pagina/1',
        '/posts' => '/publicacoes',
    ];

    public function pattern(?string $language = null): string
    {
        $pattern = $this->basePattern();

        return match ($language) {
            null => $pattern,
            self::PORTUGUESE => strtr(
                $pattern,
                self::PORTUGUESE_PATHS,
            ),
            default => $this === self::Follow ? self::FOLLOW_ENGLISH : $pattern,
        };
    }

    private function basePattern(): string
    {
        return match ($this) {
            self::Home => self::ROOT,
            self::Post => self::POST_PATTERN . self::ROOT,
            self::PostWithoutSlash => self::POST_PATTERN,
            self::IndexWithoutSlash => rtrim(
                self::POSTS,
                self::ROOT,
            ),
            self::Index, self::Follow, self::FirstPage => $this->staticPath() . self::ROOT,
            default => $this->staticPath(),
        };
    }

    private function staticPath(): string
    {
        $path = array_search(
            $this,
            self::STATIC_PATHS,
            true,
        );

        if ($path === false) {
            throw new \LogicException($this->name);
        }

        return $path;
    }

    /** @return array{string, array<string, string>} */
    public static function resolve(string $path): array
    {
        $path = self::ROOT . trim(
            $path,
            self::ROOT,
        );

        if ($path === self::ROOT) {
            return [
                self::Home->value,
                [],
            ];
        }

        if (isset(self::STATIC_PATHS[$path])) {
            $route = self::STATIC_PATHS[$path];
            return [
                $route === self::FirstPage ? self::Index->value : $route->value,
                [],
            ];
        }

        if (str_starts_with(
            $path,
            self::POSTS,
        )) {
            $slug = trim(
                substr(
                    $path,
                    strlen(self::POSTS),
                ),
                self::ROOT,
            );

            return [
                self::Post->value,
                [self::SLUG => $slug],
            ];
        }

        $unknownPath = 'Unknown public route path: ';
        throw new \InvalidArgumentException($unknownPath . $path);
    }
}
