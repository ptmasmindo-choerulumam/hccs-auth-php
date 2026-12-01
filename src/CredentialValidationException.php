<?php

declare(strict_types=1);

namespace Awakmas\HccsAuth;

use RuntimeException;

final class CredentialValidationException extends RuntimeException
{
    public function __construct(
        private readonly int $statusCode,
        string $message
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
