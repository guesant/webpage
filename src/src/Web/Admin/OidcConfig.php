<?php

declare(strict_types=1);

namespace App\Web\Admin;

use App\Environment;

final readonly class OidcConfig
{
    private const ISSUER_ENV = 'ADMIN_OIDC_ISSUER';
    private const CLIENT_ID_ENV = 'ADMIN_OIDC_CLIENT_ID';
    private const CLIENT_SECRET_ENV = 'ADMIN_OIDC_CLIENT_SECRET';
    private const SUBJECT_ENV = 'ADMIN_OIDC_SUBJECT';
    private const DEVELOPMENT_SCHEME = 'http';
    private const SECURE_SCHEME = 'https';
    private const UNSET_OPTION = '';
    private const ISSUER_KEY = 'issuer';
    private const CLIENT_KEY = 'client';
    private const SUBJECT_KEY = 'subject';
    private const LOOPBACK_HOSTS = [
        'localhost',
        '127.0.0.1',
        '[::1]',
    ];

    public string $issuer;
    public string $clientId;
    public string $clientSecret;
    public string $redirectUri;
    public string $subject;

    public function __construct()
    {
        $this->issuer = (string) getenv(self::ISSUER_ENV);
        $this->clientId = (string) getenv(self::CLIENT_ID_ENV);
        $this->clientSecret = (string) getenv(self::CLIENT_SECRET_ENV);
        $this->redirectUri = (string) getenv(Environment::ADMIN_OIDC_REDIRECT_URI);
        $this->subject = (string) getenv(self::SUBJECT_ENV);
    }

    public function configured(): bool
    {
        return $this->clientId !== self::UNSET_OPTION
            && $this->clientSecret !== self::UNSET_OPTION
            && $this->subject !== self::UNSET_OPTION
            && $this->allowsProviderUrl($this->issuer)
            && (self::isHttpsUrl($this->redirectUri) || self::isDevLoopbackUrl($this->redirectUri))
            && parse_url(
                $this->redirectUri,
                PHP_URL_PATH,
            ) === AdminRoute::CALLBACK_PATH
            && parse_url(
                $this->redirectUri,
                PHP_URL_QUERY,
            ) === null
            && parse_url(
                $this->redirectUri,
                PHP_URL_FRAGMENT,
            ) === null;
    }

    public function allowsProviderUrl(?string $url): bool
    {
        return self::isHttpsUrl($url)
            || ($url !== null && self::isDevLoopbackUrl($this->issuer) && self::isDevLoopbackUrl($url)
                && parse_url(
                    $this->issuer,
                    PHP_URL_HOST,
                ) === parse_url(
                    $url,
                    PHP_URL_HOST,
                )
                && parse_url(
                    $this->issuer,
                    PHP_URL_PORT,
                ) === parse_url(
                    $url,
                    PHP_URL_PORT,
                ));
    }

    private static function isDevLoopbackUrl(?string $url): bool
    {
        return $url !== null
            && parse_url(
                $url,
                PHP_URL_SCHEME,
            ) === self::DEVELOPMENT_SCHEME
            && in_array(
                parse_url(
                    $url,
                    PHP_URL_HOST,
                ),
                self::LOOPBACK_HOSTS,
                true,
            )
            && parse_url(
                $url,
                PHP_URL_USER,
            ) === null
            && Environment::isDev();
    }

    private static function isHttpsUrl(?string $url): bool
    {
        return $url !== null
            && parse_url(
                $url,
                PHP_URL_SCHEME,
            ) === self::SECURE_SCHEME
            && is_string(parse_url(
                $url,
                PHP_URL_HOST,
            ))
            && parse_url(
                $url,
                PHP_URL_USER,
            ) === null;
    }

    /** @return array{issuer: string, client: string, subject: string} */
    public function identity(): array
    {
        return [
            self::ISSUER_KEY => $this->issuer,
            self::CLIENT_KEY => $this->clientId,
            self::SUBJECT_KEY => $this->subject,
        ];
    }
}
