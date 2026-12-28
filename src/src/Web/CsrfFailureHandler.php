<?php

declare(strict_types=1);

namespace App\Web;

use App\Web\Portal\Locale;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Yiisoft\Http\Header;
use Yiisoft\Http\Status;

final readonly class CsrfFailureHandler implements RequestHandlerInterface
{
    public function __construct(private ResponseFactoryInterface $factory, private Locale $locale) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = $this->factory->createResponse(Status::UNPROCESSABLE_ENTITY)
            ->withHeader(
                Header::CONTENT_TYPE,
                ResponsePolicy::PLAIN_TEXT,
            )
            ->withHeader(
                Header::CACHE_CONTROL,
                ResponsePolicy::NO_STORE,
            );
        $response->getBody()->write($this->locale->translate('errors.csrf'));
        return $response;
    }
}
