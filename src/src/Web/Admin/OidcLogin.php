<?php

declare(strict_types=1);

namespace App\Web\Admin;

use App\Web\Portal\Locale;
use App\Web\ResponsePolicy;
use Exception;
use Facile\JoseVerifier\JWK\JwksProviderBuilder;
use Facile\OpenIDClient\Client\ClientBuilder;
use Facile\OpenIDClient\Client\ClientInterface;
use Facile\OpenIDClient\Client\Metadata\ClientMetadata;
use Facile\OpenIDClient\Issuer\IssuerBuilder;
use Facile\OpenIDClient\Issuer\Metadata\Provider\MetadataProviderBuilder;
use Facile\OpenIDClient\Service\AuthorizationService;
use Facile\OpenIDClient\Service\Builder\AuthorizationServiceBuilder;
use Facile\OpenIDClient\Session\AuthSession;
use GuzzleHttp\Client;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Yiisoft\Http\Header;
use Yiisoft\Http\Status;
use Yiisoft\Session\SessionInterface;

final readonly class OidcLogin
{
    private const CHALLENGE_BYTES = 32;
    private const HANDSHAKE_TTL_SECONDS = 600;
    private const IDENTITY_TTL_SECONDS = 3600;
    public const EXPIRES_AT = 'expires';
    private const STATE = 'state';
    private const NONCE = 'nonce';
    private const VERIFIER = 'code_verifier';
    private const CODE_PARAMETER = 'code';
    private const CODE_FLOW = 'code';
    private const AUTHORIZATION_ERROR = 'error';
    private const ISSUER_PARAMETER = 'iss';
    private const SUBJECT_CLAIM = 'sub';
    private const PKCE_HASH = 'sha256';
    private const BASE64_ALPHABET_SUFFIX = '+/';
    private const URL_SAFE_SUFFIX = '-_';
    private const BASE64_PADDING = '=';
    private const DISCOVERY_PATH = '/.well-known/openid-configuration';
    private const TRAILING_SLASH = '/';
    private const HOME_PATH = '/';
    private const REFERRER_POLICY = 'no-referrer';
    private const INCOMPLETE_CLIENT = 'Cliente OIDC incompleto.';
    private const INVALID_PROVIDER = 'Configuração OIDC do provedor inválida.';
    private const PENDING = 'admin.oidc.pending';
    public const IDENTITY = 'admin.oidc.identity';

    private const AUTHORIZATION_OPTIONS = [
        'scope' => 'openid',
        'response_type' => self::CODE_FLOW,
        'response_mode' => 'query',
    ];
    private const PKCE_METHOD = 'S256';
    private const PKCE_CHALLENGE = 'code_challenge';
    private const PKCE_METHOD_PARAMETER = 'code_challenge_method';
    private const CLIENT_ID = 'client_id';
    private const CLIENT_SECRET = 'client_secret';
    private const REDIRECT_URIS = 'redirect_uris';
    private const MISSING_AUTHORIZATION_CODE = '';
    private const MISSING_CLIENT_OPTION = '';
    private const NO_MESSAGE = '';
    private const CLIENT_METADATA = [
        'response_types' => [self::CODE_FLOW],
        'id_token_signed_response_alg' => 'RS256',
        'token_endpoint_auth_method' => 'client_secret_basic',
    ];

    public function __construct(
        private OidcConfig $config,
        private SessionInterface $session,
        private ResponseFactoryInterface $responses,
        private RequestFactoryInterface $requests,
        private Client $http,
        private Locale $locale,
    ) {}

    public function start(): ResponseInterface
    {
        if (!$this->config->configured()) {
            return $this->reply(
                Status::NOT_FOUND,
                $this->locale->translate('auth.identity_provider_unavailable'),
            );
        }

        $state = bin2hex(random_bytes(self::CHALLENGE_BYTES));
        $nonce = bin2hex(random_bytes(self::CHALLENGE_BYTES));
        $verifier = bin2hex(random_bytes(self::CHALLENGE_BYTES));

        try {
            [$service, $client] = $this->provider();
            $destination = $service->getAuthorizationUri(
                $client,
                [
                    ...self::AUTHORIZATION_OPTIONS,
                    self::STATE => $state,
                    self::NONCE => $nonce,
                    self::PKCE_CHALLENGE => self::challenge($verifier),
                    self::PKCE_METHOD_PARAMETER => self::PKCE_METHOD,
                ],
            );
        } catch (Exception) {
            return $this->reply(
                Status::BAD_GATEWAY,
                $this->locale->translate('auth.identity_provider_unavailable'),
            );
        }

        $this->session->set(
            self::PENDING,
            [
                self::STATE => $state,
                self::NONCE => $nonce,
                self::VERIFIER => $verifier,
                self::EXPIRES_AT => time() + self::HANDSHAKE_TTL_SECONDS,
            ],
        );

        return $this->reply(Status::FOUND)->withHeader(
            Header::LOCATION,
            $destination,
        );
    }

    private static function challenge(string $verifier): string
    {
        $digest = hash(
            self::PKCE_HASH,
            $verifier,
            true,
        );
        $encoded = strtr(
            base64_encode($digest),
            self::BASE64_ALPHABET_SUFFIX,
            self::URL_SAFE_SUFFIX,
        );

        return rtrim(
            $encoded,
            self::BASE64_PADDING,
        );
    }

    public function callback(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->config->configured()) {
            return $this->reply(
                Status::NOT_FOUND,
                $this->locale->translate('auth.identity_provider_unavailable'),
            );
        }

        /** @var array{state: string, nonce: string, code_verifier: string, expires: int}|null $pending */
        $pending = $this->session->get(self::PENDING);
        $query = $request->getQueryParams();
        $state = $query[self::STATE] ?? null;
        $code = $query[self::CODE_PARAMETER] ?? null;

        if ($pending === null || !is_string($state) || !hash_equals(
            $pending[self::STATE],
            $state,
        )) {
            return $this->reply(
                Status::BAD_REQUEST,
                $this->locale->translate('auth.login_expired'),
            );
        }

        $this->session->remove(self::PENDING);

        if ($pending[self::EXPIRES_AT] <= time() || !is_string($code) || $code === self::MISSING_AUTHORIZATION_CODE || isset($query[self::AUTHORIZATION_ERROR])
            || (isset($query[self::ISSUER_PARAMETER]) && $query[self::ISSUER_PARAMETER] !== $this->config->issuer)
        ) {
            return $this->reply(
                Status::BAD_REQUEST,
                $this->locale->translate('auth.login_expired'),
            );
        }

        try {
            [$service, $client] = $this->provider();
            $authSession = AuthSession::fromArray([
                self::STATE => $pending[self::STATE],
                self::NONCE => $pending[self::NONCE],
                self::VERIFIER => $pending[self::VERIFIER],
            ]);
            $tokens = $service->callback(
                $client,
                [self::CODE_PARAMETER => $code],
                $this->config->redirectUri,
                $authSession,
            );
            $claims = $tokens->claims();
        } catch (Exception) {
            return $this->reply(
                Status::BAD_REQUEST,
                $this->locale->translate('auth.login_failed'),
            );
        }

        if ($tokens->getIdToken() === null || ($claims[self::SUBJECT_CLAIM] ?? null) !== $this->config->subject) {
            return $this->reply(
                Status::FORBIDDEN,
                $this->locale->translate('auth.access_denied'),
            );
        }

        $this->session->regenerateId();
        $this->session->set(
            self::IDENTITY,
            $this->config->identity() + [self::EXPIRES_AT => time() + self::IDENTITY_TTL_SECONDS],
        );

        return $this->reply(Status::SEE_OTHER)->withHeader(
            Header::LOCATION,
            $this->locale->adminPath(AdminRoute::DASHBOARD),
        );
    }

    public function logout(): ResponseInterface
    {
        $this->session->remove(self::PENDING);
        $this->session->remove(self::IDENTITY);
        $this->session->regenerateId();
        return $this->reply(Status::SEE_OTHER)->withHeader(
            Header::LOCATION,
            $this->locale->path(self::HOME_PATH),
        );
    }

    /** @return array{AuthorizationService, ClientInterface} */
    private function provider(): array
    {
        $clientId = $this->config->clientId;
        $redirectUri = $this->config->redirectUri;

        if ($clientId === self::MISSING_CLIENT_OPTION || $redirectUri === self::MISSING_CLIENT_OPTION) {
            throw new RuntimeException(self::INCOMPLETE_CLIENT);
        }

        $issuer = (new IssuerBuilder())
            ->setMetadataProviderBuilder((new MetadataProviderBuilder())->setHttpClient($this->http))
            ->setJwksProviderBuilder((new JwksProviderBuilder())->withHttpClient($this->http))
            ->build(rtrim(
                $this->config->issuer,
                self::TRAILING_SLASH,
            ) . self::DISCOVERY_PATH);

        $metadata = $issuer->getMetadata();

        if ($metadata->getIssuer() !== $this->config->issuer
            || !$this->config->allowsProviderUrl($metadata->getAuthorizationEndpoint())
            || !$this->config->allowsProviderUrl($metadata->getTokenEndpoint())
            || !$this->config->allowsProviderUrl($metadata->getJwksUri())
        ) {
            throw new RuntimeException(self::INVALID_PROVIDER);
        }

        $client = (new ClientBuilder())->setIssuer($issuer)->setHttpClient($this->http)
            ->setClientMetadata(ClientMetadata::fromArray([
                self::CLIENT_ID => $clientId,
                self::CLIENT_SECRET => $this->config->clientSecret,
                self::REDIRECT_URIS => [$redirectUri],
                ...self::CLIENT_METADATA,
            ]))->build();
        $builder = new AuthorizationServiceBuilder();
        $builder->setHttpClient($this->http)->setRequestFactory($this->requests);

        return [
            $builder->build(),
            $client,
        ];
    }

    private function reply(int $status, string $message = self::NO_MESSAGE): ResponseInterface
    {
        $response = $this->responses->createResponse($status)->withHeader(
            Header::CACHE_CONTROL,
            ResponsePolicy::NO_STORE,
        )
            ->withHeader(
                Header::REFERRER_POLICY,
                self::REFERRER_POLICY,
            );

        if ($message !== self::NO_MESSAGE) {
            $response->getBody()->write($message);
            return $response->withHeader(
                Header::CONTENT_TYPE,
                ResponsePolicy::PLAIN_TEXT,
            );
        }

        return $response;
    }
}
