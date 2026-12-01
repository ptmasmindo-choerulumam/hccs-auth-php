# hccs-auth-php

Package Composer untuk validasi credential HCCS dan middleware PSR-15.

## Install

```bash
composer require awakmas/hccs-auth-php
```

## Contoh middleware PSR-15

```php
use Awakmas\HccsAuth\HccsAuthMiddleware;
use Awakmas\HccsAuth\HccsCredentialValidator;
use Nyholm\Psr7\Factory\Psr17Factory;

$validator = new HccsCredentialValidator('http://api/api/auth/me');
$factory = new Psr17Factory();
$middleware = new HccsAuthMiddleware($validator, $factory);
```

## Unit test

```bash
php ./tests/run-tests.php
```
