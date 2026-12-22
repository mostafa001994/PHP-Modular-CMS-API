# PHP Modular CMS API

A modular CMS and RESTful API built with PHP.

## Overview

PHP Modular CMS API is a backend project designed
with a modular architecture and RESTful API approach.

## Requirements

- PHP 8.2 or higher
- MySQL 8.0 or compatible database
- Apache or Nginx
- Composer 2.x



## Migration example
- php console make:migration create_test_table User



## Project Structure

```text
PHP-Modular-CMS-API/
│
app/
├── Core/
|   ├── Application.php
│   ├── Http/
│   ├── Middleware/
│   ├── Exceptions/
|   ├── Validation/
│   ├── Container/
│   ├── Providers/
│   ├── Modules/
|   └── Database/
|        ├── DatabaseManager.php
|        ├── QueryBuilder.php
|        ├── Migrations.php
|        ├── MigrationManager.php
|        └── MigrationCreator.php
|
├── Providers/
|   └── AppServiceProvider.php
|
├── Modules/
│   └── User/
│       ├── Migrations/
|       ├── Routes/
|       ├── Providers/
|       └── module.php
│
├── bootstrap/
│   └── app.php
│
├── config/
│   ├── app.php
│   └── database.php
|
├── routes/
│   └── api.php
│
├── public/
│   └── index.php
├── tests/
│   ├── application-test.php
│   ├── module-test.php
│   ├── provider-test.php
|   ├── container-test.php
│   ├── database-test.php
|   ├── query-builder-test.php
|   ├── migration-test.php
|   ├── migration-creator-test
|
├── vendor/
├── composer.json
├── composer.lock
├── .gitignore
└── README.md