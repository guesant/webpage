<?php

declare(strict_types=1);

namespace App\I18n;

use App\Web\Admin\AdminRoute;
use App\Web\Admin\OidcLogin;
use App\Web\Portal\PortalRoute;
use App\Web\ResponsePolicy;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server;
use Yiisoft\Http;
use Yiisoft\I18n\Locale;
use Yiisoft\I18n\LocaleProvider;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\View\WebView;

final readonly class LocaleMiddleware implements Server\MiddlewareInterface
{
    private const SESSION_PREFERENCE = 'i18n.interface_locale';
    private const LOCALE_COOKIE = LocaleRegistry::PREFERENCE_KEY . '=%s; Path=/; Max-Age=31536000; SameSite=Lax';

    public function __construct(
        private LocaleRegistry $registry,
        private LocaleProvider $provider,
        private TranslatorInterface $translator,
        private WebView $view,
        private ResponseFactoryInterface $responses,
        private SessionInterface $session,
    ) {}

    public function process(ServerRequestInterface $request, Server\RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = $request->getUri();
        $path = $uri->getPath();
        $canonical = $this->registry->canonicalPath($path);

        if ($canonical !== $path) {
            $location = PortalRoute::withQuery(
                $canonical,
                $uri->getQuery(),
            );
            return $this->responses->createResponse(Http\Status::PERMANENT_REDIRECT)
                ->withHeader(
                    Http\Header::LOCATION,
                    $location,
                );
        }

        $preference = $this->session->get(self::SESSION_PREFERENCE);
        $locale = $this->registry->resolve(
            $request,
            is_string($preference) ? $preference : null,
        );
        $queryLocale = $request->getQueryParams()[LocaleRegistry::PREFERENCE_KEY] ?? null;
        $normalizedQuery = is_string($queryLocale) ? $this->registry->normalize($queryLocale) : null;

        if ($normalizedQuery !== null && is_array($this->session->get(OidcLogin::IDENTITY))) {
            $this->session->set(
                self::SESSION_PREFERENCE,
                $normalizedQuery,
            );
        }

        $this->provider->set(new Locale($locale));
        $this->translator->setLocale($locale);
        $this->view->setLocale($locale);

        $response = $handler->handle($request);
        $response = $response
            ->withHeader(
                Http\Header::CONTENT_LANGUAGE,
                $locale,
            )
            ->withAddedHeader(
                Http\Header::SET_COOKIE,
                sprintf(
                    self::LOCALE_COOKIE,
                    rawurlencode($locale),
                ),
            );
        return AdminRoute::contains($path)
            ? $response->withHeader(
                Http\Header::CACHE_CONTROL,
                ResponsePolicy::PRIVATE_NO_STORE,
            )
            : $response;
    }
}
