<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\FunctionalTester;
use HttpSoft\Message\ServerRequest;
use HttpSoft\Message\StreamFactory;
use Yiisoft\Http\Header;

use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertStringContainsString;
use function PHPUnit\Framework\assertStringNotContainsString;

final class HomePageCest
{
    private const ISSUER_ENV = 'ADMIN_OIDC_ISSUER';
    private const CLIENT_ID_ENV = 'ADMIN_OIDC_CLIENT_ID';
    private const SUBJECT_ENV = 'ADMIN_OIDC_SUBJECT';
    private const ORIGINAL_POST_LOCALE = 'pt-BR';
    private const MAINTENANCE_FLAG = 'APP_MAINTENANCE';
    private const MAINTENANCE_NOTICE = 'APP_MAINTENANCE_MESSAGE';
    private const ENV_ASSIGNMENT = '=';
    private const UNSET_ENV_SUFFIX = '';
    private const SESSION_LIFETIME_SECONDS = 60;
    private const CATEGORY_SUFFIX_BYTES = 4;
    private const POST_SUFFIX_BYTES = 5;
    private const ADMIN_POST_PATH = 'https://guesant.example.test/admin/posts/';
    private const EDIT_SUFFIX = '/edit';
    private const ENGLISH_TRANSLATION_SUFFIX = '/translation/en-US';

    public function canonicalLocale(FunctionalTester $tester): void
    {
        $redirects = [
            [
                '/pt',
                '/pt-BR',
            ],
            [
                '/pt-br',
                '/pt-BR',
            ],
            [
                '/PT-BR',
                '/pt-BR',
            ],
            [
                '/en',
                '/en-US',
            ],
            [
                '/pt/publicacoes/pagina/1/?q=test',
                '/pt-BR/publicacoes/pagina/1/?q=test',
            ],
            [
                '/pt-br/publicacoes?page=2',
                '/pt-BR/publicacoes?page=2',
            ],
            [
                'https://evil.example/Pt/sobre?a=1&a=%2F',
                '/pt-BR/sobre?a=1&a=%2F',
            ],
        ];

        foreach ($redirects as [$uri, $target]) {
            $response = $tester->sendRequest(new ServerRequest(uri: $uri));
            assertSame(
                308,
                $response->getStatusCode(),
            );
            assertSame(
                $target,
                $response->getHeaderLine(Header::LOCATION),
            );
            assertSame(
                200,
                $tester->sendRequest(new ServerRequest(uri: $target))->getStatusCode(),
            );
        }

        $nonLocalized = [
            '/pt-BR/me',
            '/en-US/acompanhe/',
            '/pt-BR/posts/',
            '/pt-PT/me',
            '/pt--BR/me',
            '/assets/theme.js',
            '/health',
            '/admin/pt',
        ];

        foreach ($nonLocalized as $uri) {
            $response = $tester->sendRequest(new ServerRequest(uri: $uri));
            assertSame(
                404,
                $response->getStatusCode(),
            );
            assertSame(
                '',
                $response->getHeaderLine(Header::LOCATION),
            );
        }

        $payload = 'data';
        $body = (new StreamFactory())->createStream($payload);
        $request = new ServerRequest(
            method: 'POST',
            uri: '/PT/sobre',
            body: $body,
        );
        $post = $tester->sendRequest($request);
        assertSame(
            'POST',
            $request->getMethod(),
        );
        assertSame(
            $payload,
            $body->getContents(),
        );
        assertSame(
            308,
            $post->getStatusCode(),
        );
        assertSame(
            '/pt-BR/sobre',
            $post->getHeaderLine(Header::LOCATION),
        );
    }

    public function base(FunctionalTester $tester): void
    {
        $response = $tester->sendRequest(
            new ServerRequest(uri: '/pt-BR/'),
        );

        assertSame(
            200,
            $response->getStatusCode(),
        );
        $html = $response->getBody()->getContents();
        assertStringContainsString(
            'rel="canonical" href="https://guesant.net/pt-BR/"',
            $html,
        );
        assertStringContainsString(
            'href="/pt-BR/publicacoes/"',
            $html,
        );
        assertStringContainsString(
            'Textos de Gabriel R. Antunes.',
            $html,
        );
    }

    public function rootRedirect(FunctionalTester $tester): void
    {
        $response = $tester->sendRequest(new ServerRequest(uri: '/?source=test'));

        assertSame(
            302,
            $response->getStatusCode(),
        );
        assertSame(
            '/en-US/?source=test',
            $response->getHeaderLine(Header::LOCATION),
        );
        assertSame(
            'private, no-store',
            $response->getHeaderLine(Header::CACHE_CONTROL),
        );
    }

    public function rootRedirectUsesResolvedLocalePreference(FunctionalTester $tester): void
    {
        $response = $tester->sendRequest(new ServerRequest(
            uri: '/',
            headers: ['Accept-Language' => 'pt-BR, en-US;q=0.5'],
        ));

        assertSame(
            '/pt-BR/',
            $response->getHeaderLine(Header::LOCATION),
        );
    }

    public function languageSwitchPreservesPathAndQuery(FunctionalTester $tester): void
    {
        $response = $tester->sendRequest(new ServerRequest(uri: '/en-US/me?source=test'));

        assertSame(
            200,
            $response->getStatusCode(),
        );
        assertStringContainsString(
            'href="/pt-BR/sobre?source=test"',
            $response->getBody()->getContents(),
        );

        $home = $tester->sendRequest(new ServerRequest(uri: '/en-US/?source=test'));
        $html = $home->getBody()->getContents();
        assertStringContainsString(
            'href="/pt-BR/?source=test"',
            $html,
        );
        assertStringContainsString(
            'rel="canonical" href="https://guesant.net/en-US/?source=test"',
            $html,
        );
    }

    public function englishRoute(FunctionalTester $tester): void
    {
        $response = $tester->sendRequest(new ServerRequest(uri: '/en-US/'));
        $html = $response->getBody()->getContents();

        assertSame(
            200,
            $response->getStatusCode(),
        );
        assertSame(
            'en-US',
            $response->getHeaderLine(Header::CONTENT_LANGUAGE),
        );
        $englishHomeFragments = [
            '<html lang="en-US"',
            'href="/en-US/posts/"',
            'Read the blog',
            'Writing by Gabriel R. Antunes.',
            'hreflang="pt-BR"',
        ];

        foreach ($englishHomeFragments as $fragment) {
            assertStringContainsString(
                $fragment,
                $html,
            );
        }
    }

    public function publicSectionsUseTheRequestedLocale(FunctionalTester $tester): void
    {
        $localizedSections = [
            [
                '/en-US/me',
                'en-US',
                'Projects and writing by Gabriel R. Antunes.',
            ],
            [
                '/pt-BR/sobre',
                'pt-BR',
                'Projetos e textos de Gabriel R. Antunes.',
            ],
            [
                '/pt-BR/curriculo',
                'pt-BR',
                null,
            ],
        ];

        foreach ($localizedSections as [$uri, $language, $content]) {
            $html = $this->localizedPage(
                $tester,
                $uri,
                $language,
            );

            if (is_string($content)) {
                assertStringContainsString(
                    $content,
                    $html,
                );
            }
        }
    }

    public function emptyBlogDoesNotRenderDemonstrationEditorialContent(FunctionalTester $tester): void
    {
        $emptyListings = [
            [
                '/en-US/posts/',
                'en-US',
                'No posts have been published yet.',
            ],
            [
                '/pt-BR/publicacoes/',
                'pt-BR',
                'Ainda não há posts publicados.',
            ],
        ];

        foreach ($emptyListings as [$uri, $language, $emptyMessage]) {
            $html = $this->localizedPage(
                $tester,
                $uri,
                $language,
            );
            assertStringContainsString(
                $emptyMessage,
                $html,
            );
            assertStringNotContainsString(
                'Sample article',
                $html,
            );
            assertStringNotContainsString(
                'Artigo de exemplo',
                $html,
            );
        }
    }

    public function feedsUseLocalizedTitlesAndEditorialDescriptions(FunctionalTester $tester): void
    {
        $english = $tester->sendRequest(new ServerRequest(uri: '/en-US/index.xml'));
        $portuguese = $tester->sendRequest(new ServerRequest(uri: '/pt-BR/publicacoes/atom.xml'));
        $englishBody = $english->getBody()->getContents();
        $portugueseBody = $portuguese->getBody()->getContents();

        assertSame(
            200,
            $english->getStatusCode(),
        );
        assertStringContainsString(
            '<title>Gabriel R. Antunes Blog</title>',
            $englishBody,
        );
        assertStringContainsString(
            '<language>en-US</language>',
            $englishBody,
        );
        assertStringContainsString(
            '/en-US/posts/',
            $englishBody,
        );
        assertSame(
            200,
            $portuguese->getStatusCode(),
        );
        assertStringContainsString(
            '<title>Blog de Gabriel R. Antunes</title>',
            $portugueseBody,
        );
        assertStringContainsString(
            'xml:lang="pt-BR"',
            $portugueseBody,
        );
        assertStringContainsString(
            '/pt-BR/publicacoes/',
            $portugueseBody,
        );
    }

    public function adminAuthenticationUsesTheNegotiatedLocale(FunctionalTester $tester): void
    {
        $response = $tester->sendRequest(new ServerRequest(
            uri: '/admin/auth/login',
            queryParams: ['locale' => 'pt-BR'],
        ));

        assertSame(
            404,
            $response->getStatusCode(),
        );
        assertSame(
            'pt-BR',
            $response->getHeaderLine(Header::CONTENT_LANGUAGE),
        );
        assertSame(
            'private, no-store',
            $response->getHeaderLine(Header::CACHE_CONTROL),
        );
        assertSame(
            'O provedor de identidade está indisponível.',
            $response->getBody()->getContents(),
        );
    }

    public function authenticatedAdminAndTranslationStatesUseLocalizedMessages(FunctionalTester $tester): void
    {
        $settings = [
            self::MAINTENANCE_FLAG => '1',
            self::MAINTENANCE_NOTICE => 'Custom English maintenance text',
            self::ISSUER_ENV => 'https://issuer.example.test',
            self::CLIENT_ID_ENV => 'test-client',
            'ADMIN_OIDC_CLIENT_SECRET' => 'test-secret',
            'ADMIN_OIDC_REDIRECT_URI' => 'https://guesant.example.test/admin/auth/callback',
            self::SUBJECT_ENV => 'test-admin',
        ];
        $previous = [];

        foreach ($settings as $name => $value) {
            $previous[$name] = getenv($name);
            putenv($name . self::ENV_ASSIGNMENT . $value);
        }

        $identity = [
            'issuer' => $settings[self::ISSUER_ENV],
            'client' => $settings[self::CLIENT_ID_ENV],
            'subject' => $settings[self::SUBJECT_ENV],
            'expires' => time() + self::SESSION_LIFETIME_SECONDS,
        ];

        try {
            $maintenanceResponses = [
                [
                    '/en-US/',
                    'en-US',
                    'Custom English maintenance text',
                ],
                [
                    '/pt-BR/',
                    'pt-BR',
                    'Estamos realizando uma manutenção. Por favor, volte mais tarde.',
                ],
            ];

            foreach ($maintenanceResponses as [$uri, $contentLocale, $message]) {
                $maintenance = $tester->sendRequest(new ServerRequest(uri: $uri));
                assertSame(
                    503,
                    $maintenance->getStatusCode(),
                );
                assertSame(
                    $contentLocale,
                    $maintenance->getHeaderLine(Header::CONTENT_LANGUAGE),
                );
                assertStringContainsString(
                    $message,
                    $maintenance->getBody()->getContents(),
                );
            }

            $dashboardMessages = [
                [
                    'en-US',
                    'Admin dashboard',
                    'Quick access',
                ],
                [
                    'pt-BR',
                    'Painel administrativo',
                    'Acesso rápido',
                ],
            ];

            foreach ($dashboardMessages as [$locale, $title, $quickAccess]) {
                $response = $tester->sendAuthenticatedRequest(
                    new ServerRequest(
                        uri: 'https://guesant.example.test/admin',
                        queryParams: ['locale' => $locale],
                    ),
                    $identity,
                );
                $html = $response->getBody()->getContents();

                assertSame(
                    200,
                    $response->getStatusCode(),
                );
                assertSame(
                    $locale,
                    $response->getHeaderLine(Header::CONTENT_LANGUAGE),
                );
                assertStringContainsString(
                    '<html lang="' . $locale . '"',
                    $html,
                );
                assertStringContainsString(
                    $title,
                    $html,
                );
                assertStringContainsString(
                    $quickAccess,
                    $html,
                );

                $modeForm = $tester->sendAuthenticatedRequest(
                    new ServerRequest(
                        uri: 'https://guesant.example.test/admin/operational-mode',
                        queryParams: ['locale' => $locale],
                    ),
                    $identity,
                );
                $modeFormHtml = $modeForm->getBody()->getContents();
                assertSame(
                    200,
                    $modeForm->getStatusCode(),
                );
                assertStringContainsString(
                    'name="messages[en-US]"',
                    $modeFormHtml,
                );
                assertStringContainsString(
                    'name="messages[pt-BR]"',
                    $modeFormHtml,
                );
            }

            $categoryPrefix = 'category-';
            $categoryName = $categoryPrefix . bin2hex(random_bytes(self::CATEGORY_SUFFIX_BYTES));
            $tester->categoryRepository()->findOrCreateId(
                self::ORIGINAL_POST_LOCALE,
                $categoryName,
            );
            $categoryPage = $tester->sendAuthenticatedRequest(
                new ServerRequest(uri: 'https://guesant.example.test/admin/categories'),
                $identity,
            );
            assertSame(
                200,
                $categoryPage->getStatusCode(),
            );
            $categoryHtml = $categoryPage->getBody()->getContents();
            assertStringContainsString(
                $categoryName,
                $categoryHtml,
            );

            $slugPrefix = 'admin-translation-status-';
            $slug = $slugPrefix . bin2hex(random_bytes(self::POST_SUFFIX_BYTES));
            $posts = $tester->postRepository();
            $tester->createPublishedPost(
                $slug,
                self::ORIGINAL_POST_LOCALE,
            );

            try {
                $tester->markLegacyBody($slug);
                $base = self::ADMIN_POST_PATH . $slug;
                $legacyEditorLabels = [
                    'en-US' => 'Content (legacy HTML)',
                    'pt-BR' => 'Conteúdo (HTML legado)',
                ];

                foreach ($legacyEditorLabels as $language => $label) {
                    $editor = $tester->sendAuthenticatedRequest(
                        new ServerRequest(
                            uri: $base . self::EDIT_SUFFIX,
                            queryParams: ['locale' => $language],
                        ),
                        $identity,
                    );
                    assertSame(
                        200,
                        $editor->getStatusCode(),
                    );
                    assertStringContainsString(
                        $label,
                        $editor->getBody()->getContents(),
                    );
                }

                $rejected = $tester->sendAuthenticatedRequest(
                    new ServerRequest(
                        method: 'POST',
                        uri: $base . self::EDIT_SUFFIX,
                        queryParams: ['locale' => 'pt-BR'],
                    ),
                    $identity,
                );
                assertSame(
                    422,
                    $rejected->getStatusCode(),
                );
                assertStringContainsString(
                    'Não foi possível validar o formulário',
                    $rejected->getBody()->getContents(),
                );
                $invalidEdit = $tester->sendAuthenticatedRequest(
                    new ServerRequest(
                        method: 'POST',
                        uri: $base . self::EDIT_SUFFIX,
                        queryParams: ['locale' => 'pt-BR'],
                        parsedBody: [
                            'locale' => 'en-US',
                            'body_markdown' => '<strong>Revisão</strong>',
                        ],
                    ),
                    $identity,
                    withToken: true,
                );
                assertSame(
                    422,
                    $invalidEdit->getStatusCode(),
                );
                $invalidHtml = $invalidEdit->getBody()->getContents();
                assertStringContainsString(
                    'O idioma original não pode ser alterado',
                    $invalidHtml,
                );
                assertStringContainsString(
                    'Conteúdo (HTML legado)',
                    $invalidHtml,
                );
                assertStringContainsString(
                    '&lt;strong&gt;Revisão&lt;/strong&gt;',
                    $invalidHtml,
                );
                $newTranslation = $tester->sendAuthenticatedRequest(
                    new ServerRequest(
                        uri: $base . self::ENGLISH_TRANSLATION_SUFFIX,
                        queryParams: ['locale' => 'pt-BR'],
                    ),
                    $identity,
                );
                assertSame(
                    200,
                    $newTranslation->getStatusCode(),
                );
                $translationHtml = $newTranslation->getBody()->getContents();
                assertStringContainsString(
                    'for="body">Conteúdo</label>',
                    $translationHtml,
                );
                assertStringNotContainsString(
                    'HTML legado',
                    $translationHtml,
                );
                assertSame(
                    true,
                    $tester->saveEnglishDraftTranslation($slug),
                );
                $response = $tester->sendAuthenticatedRequest(
                    new ServerRequest(uri: self::ADMIN_POST_PATH . $slug . self::EDIT_SUFFIX),
                    $identity,
                );
                assertSame(
                    200,
                    $response->getStatusCode(),
                );
                $html = $response->getBody()->getContents();
                assertStringContainsString(
                    'translation-status-heading',
                    $html,
                );
                assertStringContainsString(
                    'Draft',
                    $html,
                );
                assertStringContainsString(
                    'Published',
                    $html,
                );
            } finally {
                $posts->delete($slug);
            }
        } finally {
            foreach ($previous as $name => $value) {
                putenv($name . ($value === false ? self::UNSET_ENV_SUFFIX : self::ENV_ASSIGNMENT . $value));
            }
        }
    }

    public function notFoundResponsesUseTheRequestedLocale(FunctionalTester $tester): void
    {
        $response = $tester->sendRequest(new ServerRequest(uri: '/pt-BR/not-found'));
        $html = $response->getBody()->getContents();

        assertSame(
            404,
            $response->getStatusCode(),
        );
        assertSame(
            'pt-BR',
            $response->getHeaderLine(Header::CONTENT_LANGUAGE),
        );
        assertStringContainsString(
            '<html lang="pt-BR"',
            $html,
        );
        assertStringContainsString(
            'Página não encontrada',
            $html,
        );
    }

    private function localizedPage(FunctionalTester $tester, string $uri, string $language): string
    {
        $response = $tester->sendRequest(new ServerRequest(uri: $uri));

        assertSame(
            200,
            $response->getStatusCode(),
        );
        $html = $response->getBody()->getContents();
        assertStringContainsString(
            '<html lang="' . $language . '"',
            $html,
        );
        return $html;
    }
}
