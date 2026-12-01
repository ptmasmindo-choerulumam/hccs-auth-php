<?php

declare(strict_types=1);

require __DIR__ . '/../src/CredentialValidationException.php';
require __DIR__ . '/../src/HccsCredentialValidator.php';

use Awakmas\HccsAuth\CredentialValidationException;
use Awakmas\HccsAuth\HccsCredentialValidator;

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function resetStats(): void
{
    @file_get_contents('http://mock-hccs:8080/api/test/reset-stats');
}

function readStats(): array
{
    $raw = @file_get_contents('http://mock-hccs:8080/api/test/stats');
    if ($raw === false) {
        return ['meCalls' => 0, 'hasAccessCalls' => 0];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return ['meCalls' => 0, 'hasAccessCalls' => 0];
    }

    return $decoded;
}

putenv('HCCS_PAGE_NAME=admin');

$validator = new HccsCredentialValidator('http://mock-hccs:8080/api/auth/me', null, null, 3);

// valid token should pass
resetStats();
$validator->assertValidAuthorizationHeader('Bearer valid-token');
$statsAfterSuccess = readStats();
assertTrue((int) ($statsAfterSuccess['meCalls'] ?? 0) === 1, 'expected /auth/me called once');
assertTrue((int) ($statsAfterSuccess['hasAccessCalls'] ?? 0) === 1, 'expected /auth/has-access-to-page called once');

// missing token should fail with 401
$missingTokenFailed = false;
try {
    $validator->assertValidAuthorizationHeader('');
} catch (CredentialValidationException $exception) {
    $missingTokenFailed = $exception->getStatusCode() === 401
        && $exception->getMessage() === 'missing Authorization header';
}
assertTrue($missingTokenFailed, 'expected missing token validation error');

// invalid token should fail with 401
resetStats();
$invalidTokenFailed = false;
try {
    $validator->assertValidAuthorizationHeader('Bearer invalid-token');
} catch (CredentialValidationException $exception) {
    $invalidTokenFailed = $exception->getStatusCode() === 401
        && $exception->getMessage() === 'invalid credential';
}
assertTrue($invalidTokenFailed, 'expected invalid credential validation error');
$statsAfterInvalid = readStats();
assertTrue((int) ($statsAfterInvalid['meCalls'] ?? 0) === 1, 'expected /auth/me called once on invalid token');
assertTrue((int) ($statsAfterInvalid['hasAccessCalls'] ?? 0) === 0, 'expected no /auth/has-access-to-page call when /auth/me fails');

echo "php unit tests passed\n";
