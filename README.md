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

// .env (lihat .env.example):
// HCCS_PAGE_NAME=admin
$validator = new HccsCredentialValidator('http://api/api/auth/me');
$factory = new Psr17Factory();
$middleware = new HccsAuthMiddleware($validator, $factory);
```

## Unit test

```bash
php ./tests/run-tests.php
```

## GitHub Action publish Composer

Workflow: [.github/workflows/publish-composer.yml](/home/choerulumam/awakmas-project/libs/hccs-auth-php/.github/workflows/publish-composer.yml)

Set repository secrets:
- `PACKAGIST_USERNAME`
- `PACKAGIST_TOKEN`

Workflow akan validasi package lalu trigger update package di Packagist saat push tag `v*` atau manual `workflow_dispatch`.
