<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Awakmas\HccsAuth\CredentialValidationException;
use Awakmas\HccsAuth\HccsCredentialValidator;

$validator = new HccsCredentialValidator('http://mock-hccs:8080/api/auth/me', 3);

$validator->assertValidAuthorizationHeader('Bearer valid-token');

$hasInvalidCredentialError = false;
try {
    $validator->assertValidAuthorizationHeader('Bearer invalid-token');
} catch (CredentialValidationException $exception) {
    $hasInvalidCredentialError = $exception->getStatusCode() === 401;
}

if (!$hasInvalidCredentialError) {
    throw new RuntimeException('expected invalid credential to throw status 401');
}

echo "php auth package verified\n";
