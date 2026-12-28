<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Blog\PostField;
use App\Blog\PostRepository;
use App\Tests\Support\FunctionalTester;
use HttpSoft\Message\ServerRequest;
use Yiisoft\Http\Header;

use function PHPUnit\Framework\assertNotNull;
use function PHPUnit\Framework\assertNull;
use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertStringContainsString;

final class PostTranslationCest
{
    public function translationsPublishAndEditIndependently(FunctionalTester $tester): void
    {
        $posts = $tester->postRepository();
        $slugPrefix = 'i18n-isolation-';
        $slugEntropyBytes = 5;
        $slug = $slugPrefix . bin2hex(random_bytes($slugEntropyBytes));
        $publicationDateFormat = 'Y-m-d';
        $today = gmdate($publicationDateFormat);
        $originalLocale = 'pt-BR';
        $targetLocale = 'en-US';
        $categorySeparator = '-';
        $portugueseCategory = $originalLocale . $categorySeparator . $slug;
        $englishCategory = $targetLocale . $categorySeparator . $slug;
        $englishSlug = $slug . FunctionalTester::ENGLISH_SLUG_SUFFIX;
        $categoryId = $tester->categoryRepository()->findOrCreateId(
            $originalLocale,
            $portugueseCategory,
        );
        assertNotNull($categoryId);
        $tester->categoryRepository()->saveTranslation(
            $categoryId,
            $targetLocale,
            $englishCategory,
        );
        $tester->createPublishedPost(
            $slug,
            $originalLocale,
            $portugueseCategory,
        );

        try {
            assertSame(
                true,
                $tester->saveEnglishDraftTranslation(
                    $slug,
                    $englishCategory,
                ),
            );

            assertNotNull($posts->find(
                $slug,
                locale: $originalLocale,
            ));
            assertNull($posts->find(
                $englishSlug,
                locale: $targetLocale,
            ));
            $draft = $posts->translation(
                $slug,
                $targetLocale,
            );
            assertNotNull($draft);
            assertSame(
                $englishSlug,
                $draft[PostField::SLUG],
            );
            assertSame(
                'draft',
                $draft[PostField::STATUS],
            );

            $listing = new ServerRequest(
                uri: '/pt-BR/publicacoes/?categoria=' . $portugueseCategory,
                queryParams: ['categoria' => $portugueseCategory],
            );
            $draftListing = $tester->sendRequest($listing);
            assertSame(
                200,
                $draftListing->getStatusCode(),
            );
            assertStringContainsString(
                'href="/en-US/posts/"',
                $draftListing->getBody()->getContents(),
            );

            $portugueseDraftPage = $tester->sendRequest(new ServerRequest(uri: '/pt-BR/publicacoes/' . $slug . '/'));
            assertSame(
                200,
                $portugueseDraftPage->getStatusCode(),
            );
            assertStringContainsString(
                'href="/en-US/posts/"',
                $portugueseDraftPage->getBody()->getContents(),
            );

            $publishedTranslation = [
                'slug' => $englishSlug,
                'title' => 'English published',
                'summary' => 'English summary',
                'category' => $englishCategory,
                'body_markdown' => 'English body',
                'status' => 'published',
                'published_at' => $today,
            ];
            assertSame(
                true,
                $posts->saveTranslation(
                    $slug,
                    $targetLocale,
                    $publishedTranslation,
                ),
            );

            assertSame(
                'English published',
                $posts->find(
                    $englishSlug,
                    locale: $targetLocale,
                )[PostField::TITLE],
            );
            assertSame(
                'Título original',
                $posts->find(
                    $slug,
                    locale: $originalLocale,
                )[PostField::TITLE],
            );
            assertSame(
                $englishCategory,
                $posts->find(
                    $englishSlug,
                    locale: $targetLocale,
                )[PostField::CATEGORY],
            );
            assertSame(
                $portugueseCategory,
                $posts->find(
                    $slug,
                    locale: $originalLocale,
                )[PostField::CATEGORY],
            );
            $filtered = $tester->sendRequest($listing);
            assertStringContainsString(
                '/en-US/posts/?categoria=' . $englishCategory,
                $filtered->getBody()->getContents(),
            );
            $reverse = $tester->sendRequest(new ServerRequest(
                uri: '/en-US/posts/?categoria=' . $englishCategory,
                queryParams: ['categoria' => $englishCategory],
            ));
            assertStringContainsString(
                '/pt-BR/publicacoes/?categoria=' . $portugueseCategory,
                $reverse->getBody()->getContents(),
            );
            assertSame(
                [$englishCategory],
                $posts->categories($targetLocale),
            );
            assertSame(
                [$portugueseCategory],
                $posts->categories($originalLocale),
            );
            assertSame(
                1,
                $posts->statistics()[PostRepository::TOTAL_COUNT],
            );
            assertSame(
                1,
                $posts->statistics()[PostRepository::PUBLISHED_COUNT],
            );

            $aliasPrefix = '/pt/publicacoes/';
            $canonicalPrefix = '/pt-BR/publicacoes/';
            $shortArticle = $aliasPrefix . $slug;
            $target = $canonicalPrefix . $slug;
            $redirect = $tester->sendRequest(new ServerRequest(uri: $shortArticle));
            assertSame(
                308,
                $redirect->getStatusCode(),
            );
            assertSame(
                $target,
                $redirect->getHeaderLine(Header::LOCATION),
            );
            $article = $tester->sendRequest(new ServerRequest(uri: $target));
            assertSame(
                200,
                $article->getStatusCode(),
            );
            assertStringContainsString(
                'rel="canonical" href="https://guesant.net/pt-BR/publicacoes/' . $slug . '/"',
                $article->getBody()->getContents(),
            );

            $portuguesePage = $tester->sendRequest(new ServerRequest(uri: '/pt-BR/publicacoes/' . $slug . '/'));
            assertSame(
                200,
                $portuguesePage->getStatusCode(),
            );
            assertStringContainsString(
                'href="/en-US/posts/' . $slug . '-english/"',
                $portuguesePage->getBody()->getContents(),
            );

            $englishPage = $tester->sendRequest(new ServerRequest(uri: '/en-US/posts/' . $slug . '-english/'));
            assertSame(
                200,
                $englishPage->getStatusCode(),
            );
            assertStringContainsString(
                'English published',
                $englishPage->getBody()->getContents(),
            );
        } finally {
            $posts->delete($slug);
        }
    }
}
