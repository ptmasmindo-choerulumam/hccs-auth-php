<?php

declare(strict_types=1);

namespace Awakmas\HccsAuth;

final class HccsCredentialValidator
{
    public function __construct(
        private readonly string $hccsMeUrl,
        private readonly int $timeoutSeconds = 10
    ) {
    }

    /**
     * @throws CredentialValidationException
     */
    public function assertValidAuthorizationHeader(string $authorizationHeader): void
    {
        $authHeader = trim($authorizationHeader);
        if ($authHeader === '') {
            throw new CredentialValidationException(401, 'missing Authorization header');
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
                'header' => [
                    'Authorization: ' . $authHeader,
                    'Accept: application/json',
                ],
            ],
        ]);

        $responseBody = @file_get_contents($this->hccsMeUrl, false, $context);
        $statusCode = $this->extractStatusCode($http_response_header ?? []);

        if ($responseBody === false && $statusCode === 0) {
            throw new CredentialValidationException(502, 'failed to validate credential with hccs');
        }

        if ($statusCode === 401 || $statusCode === 403) {
            throw new CredentialValidationException(401, 'invalid credential');
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new CredentialValidationException(502, 'hccs credential check failed');
        }
    }

    /**
     * @param array<int, string> $responseHeaders
     */
    private function extractStatusCode(array $responseHeaders): int
    {
        if ($responseHeaders === []) {
            return 0;
        }

        if (!preg_match('/^HTTP\/\S+\s+(\d{3})/', $responseHeaders[0], $matches)) {
            return 0;
        }

        return (int) $matches[1];
    }
}
