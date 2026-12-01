<?php

declare(strict_types=1);

namespace Awakmas\HccsAuth;

use InvalidArgumentException;

final class HccsCredentialValidator
{
    private readonly string $hccsHasAccessUrl;

    private readonly string $pageName;

    public function __construct(
        private readonly string $hccsMeUrl,
        ?string $hccsHasAccessUrl = null,
        ?string $pageName = null,
        private readonly int $timeoutSeconds = 10
    ) {
        $resolvedHasAccessUrl = trim((string) ($hccsHasAccessUrl ?: getenv('HCCS_HAS_ACCESS_URL') ?: ''));
        if ($resolvedHasAccessUrl === '') {
            $resolvedHasAccessUrl = $this->deriveHasAccessUrl($hccsMeUrl);
        }

        $resolvedPageName = trim((string) ($pageName ?: getenv('HCCS_PAGE_NAME') ?: getenv('HCCS_APP_NAME') ?: ''));
        if ($resolvedPageName === '') {
            throw new InvalidArgumentException('pageName or appName is required via constructor or env HCCS_PAGE_NAME/HCCS_APP_NAME');
        }

        $this->hccsHasAccessUrl = $resolvedHasAccessUrl;
        $this->pageName = $resolvedPageName;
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

        $meStatusCode = $this->performGetStatusCode($this->hccsMeUrl, $authHeader);
        if ($meStatusCode === 401 || $meStatusCode === 403) {
            throw new CredentialValidationException(401, 'invalid credential');
        }
        if ($meStatusCode < 200 || $meStatusCode >= 300) {
            throw new CredentialValidationException(502, 'hccs credential check failed');
        }

        $hasAccessUrl = $this->appendPageQuery($this->hccsHasAccessUrl, $this->pageName);
        $accessStatusCode = $this->performGetStatusCode($hasAccessUrl, $authHeader);
        if ($accessStatusCode === 401 || $accessStatusCode === 403) {
            throw new CredentialValidationException(401, 'invalid credential');
        }
        if ($accessStatusCode === 422) {
            throw new CredentialValidationException(403, 'unauthorized page access');
        }
        if ($accessStatusCode < 200 || $accessStatusCode >= 300) {
            throw new CredentialValidationException(502, 'hccs page access check failed');
        }
    }

    private function deriveHasAccessUrl(string $hccsMeUrl): string
    {
        $trimmed = rtrim($hccsMeUrl, '/');
        if (str_ends_with($trimmed, '/auth/me')) {
            return substr($trimmed, 0, -strlen('/auth/me')).'/auth/has-access-to-page';
        }

        return $trimmed.'/auth/has-access-to-page';
    }

    private function appendPageQuery(string $baseUrl, string $pageName): string
    {
        $separator = str_contains($baseUrl, '?') ? '&' : '?';

        return $baseUrl.$separator.'page='.rawurlencode($pageName);
    }

    /**
     * @throws CredentialValidationException
     */
    private function performGetStatusCode(string $url, string $authHeader): int
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
                'header' => [
                    'Authorization: '.$authHeader,
                    'Accept: application/json',
                ],
            ],
        ]);

        $responseBody = @file_get_contents($url, false, $context);
        $statusCode = $this->extractStatusCode($http_response_header ?? []);
        if ($responseBody === false && $statusCode === 0) {
            throw new CredentialValidationException(502, 'failed to validate credential with hccs');
        }

        return $statusCode;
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
