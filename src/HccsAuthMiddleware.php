<?php

declare(strict_types=1);

namespace Awakmas\HccsAuth;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HccsAuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly HccsCredentialValidator $validator,
        private readonly ResponseFactoryInterface $responseFactory
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            $this->validator->assertValidAuthorizationHeader($request->getHeaderLine('Authorization'));
        } catch (CredentialValidationException $exception) {
            $response = $this->responseFactory->createResponse($exception->getStatusCode());
            $response->getBody()->write($exception->getMessage());

            return $response;
        }

        return $handler->handle($request);
    }
}
