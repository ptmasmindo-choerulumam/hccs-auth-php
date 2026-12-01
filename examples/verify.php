<?php

declare(strict_types=1);

require __DIR__ . '/../src/CredentialValidationException.php';
require __DIR__ . '/../src/HccsCredentialValidator.php';

use Awakmas\HccsAuth\CredentialValidationException;
use Awakmas\HccsAuth\HccsCredentialValidator;

putenv('HCCS_PAGE_NAME=admin');

$validator = new HccsCredentialValidator('http://mock-hccs:8080/api/auth/me', null, null, 3);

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
