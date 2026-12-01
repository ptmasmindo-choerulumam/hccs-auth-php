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

$validator = new HccsCredentialValidator('http://mock-hccs:8080/api/auth/me', 3);

// valid token should pass
$validator->assertValidAuthorizationHeader('Bearer valid-token');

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
$invalidTokenFailed = false;
try {
    $validator->assertValidAuthorizationHeader('Bearer invalid-token');
} catch (CredentialValidationException $exception) {
    $invalidTokenFailed = $exception->getStatusCode() === 401
        && $exception->getMessage() === 'invalid credential';
}
assertTrue($invalidTokenFailed, 'expected invalid credential validation error');

echo "php unit tests passed\n";
