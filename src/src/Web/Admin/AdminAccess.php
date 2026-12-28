<?php

declare(strict_types=1);

namespace App\Web\Admin;

use App\Web\Portal\Locale;
use App\Web\ResponsePolicy;
use Psr\Http\Message;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Http\Header;
use Yiisoft\Http\Method;
use Yiisoft\Http\Status;
use Yiisoft\Session\SessionInterface;

final readonly class AdminAccess implements MiddlewareInterface
{
    public function __construct(
        private Message\ResponseFactoryInterface $responses,
        private OidcConfig $config,
        private SessionInterface $session,
        private Locale $locale,
    ) {}

    public function process(Message\ServerRequestInterface $request, RequestHandlerInterface $handler): Message\ResponseInterface
    {
        if (!$this->config->configured()) {
            $response = $this->responses->createResponse(Status::NOT_FOUND)
                ->withHeader(
                    Header::CONTENT_TYPE,
                    ResponsePolicy::PLAIN_TEXT,
                )
                ->withHeader(
                    Header::CACHE_CONTROL,
                    ResponsePolicy::PRIVATE_NO_STORE,
                );
            $response->getBody()->write($this->locale->translate('auth.identity_provider_unavailable'));
            return $response;
        }

        /** @var array{issuer: string, client: string, subject: string, expires: int}|null $identity */
        $identity = $this->session->get(OidcLogin::IDENTITY);
        $expected = $this->config->identity();

        if ($identity !== null && $identity[OidcLogin::EXPIRES_AT] > time() && array_intersect_key(
            $identity,
            $expected,
        ) === $expected) {
            return $handler->handle($request)->withHeader(
                Header::CACHE_CONTROL,
                ResponsePolicy::NO_STORE,
            );
        }

        $this->session->remove(OidcLogin::IDENTITY);
        $response = $this->responses->createResponse($request->getMethod() === Method::GET ? Status::FOUND : Status::UNAUTHORIZED)
            ->withHeader(
                Header::CACHE_CONTROL,
                ResponsePolicy::NO_STORE,
            );

        return $request->getMethod() === Method::GET
            ? $response->withHeader(
                Header::LOCATION,
                $this->locale->adminPath(AdminRoute::LOGIN),
            )
            : $response;
    }
}
