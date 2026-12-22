# PHP Modular CMS API

A modular CMS and RESTful API built with PHP.

## Overview

PHP Modular CMS API is a backend project built with a modular architecture and a RESTful API approach.

The project uses a custom lightweight PHP framework architecture inspired by Laravel concepts, including dependency injection, service providers, modular routing, database management, query building, and migrations.

Each module can contain its own routes, providers, models, services, and database migrations.

## Requirements

- PHP 8.2 or higher
- MySQL 8.0 or compatible database
- Apache or Nginx
- Composer 2.x
- PDO PHP extension
- PDO MySQL extension
- PDO SQLite extension (for database tests)

## Installation

Clone the repository:

```bash
git clone https://github.com/mostafa001994/PHP-Modular-CMS-API.git
```

Navigate to the project directory:

```bash
cd PHP-Modular-CMS-API
```

Install dependencies:

```bash
composer install
```

Configure your database connection in:

```text
config/database.php
```

## Console Commands

### Create a migration

```bash
php console make:migration create_test_table User
```

The command creates a migration file inside the specified module's `Migrations` directory.

## Project Structure

```text
PHP-Modular-CMS-API/
│
├── app/
│   ├── Core/
│   │   ├── Application.php
│   │   │
│   │   ├── Container/
│   │   │   └── Container.php
│   │   │
│   │   ├── Database/
│   │   │   ├── DatabaseManager.php
│   │   │   ├── QueryBuilder.php
│   │   │   ├── Migration.php
│   │   │   ├── MigrationManager.php
│   │   │   └── MigrationCreator.php
│   │   │
│   │   ├── Exceptions/
│   │   │   ├── ExceptionHandler.php
│   │   │   └── HttpException.php
│   │   │
│   │   ├── Http/
│   │   │   ├── Request.php
│   │   │   └── Router.php
│   │   │
│   │   ├── Middleware/
│   │   │   └── TestMiddleware.php
│   │   │
│   │   ├── Modules/
│   │   │   └── ModuleManager.php
│   │   │
│   │   ├── Providers/
│   │   │   └── ServiceProvider.php
│   │   │
│   │   └── Validation/
│   │       ├── Validator.php
│   │       └── ValidationException.php
│   │
│   ├── Modules/
│   │   └── User/
│   │       ├── Models/
│   │       │   └── User.php
│   │       │
│   │       ├── Services/
│   │       │   └── UserService.php
│   │       │
│   │       ├── Migrations/
│   │       │
│   │       ├── Routes/
│   │       │   └── api.php
│   │       │
│   │       ├── Providers/
│   │       │   └── UserServiceProvider.php
│   │       │
│   │       └── module.php
│   │
│   └── Providers/
│       └── AppServiceProvider.php
│
├── bootstrap/
│   └── app.php
│
├── config/
│   ├── app.php
│   └── database.php
│
├── routes/
│   └── api.php
│
├── public/
│   └── index.php
│
├── tests/
│   ├── application-test.php
│   ├── module-test.php
│   ├── provider-test.php
│   ├── container-test.php
│   ├── database-test.php
│   ├── query-builder-test.php
│   ├── migration-test.php
│   ├── migration-creator-test.php
│   └── user-model-test.php
│
├── console
├── vendor/
├── composer.json
├── composer.lock
├── .gitignore
└── README.md
```

## Architecture

The project follows a modular architecture with the following core components:

- **Application:** Main application lifecycle and bootstrap management.
- **Container:** Dependency injection and service resolution.
- **Router:** HTTP routing and route parameter handling.
- **Middleware:** Request processing and middleware execution.
- **Validation:** Request data validation.
- **Service Providers:** Application and module service registration.
- **Module Manager:** Module discovery, registration, and route loading.
- **Database Manager:** Database connection management.
- **Query Builder:** Fluent database query construction.
- **Migration Manager:** Database migration execution and rollback.
- **Migration Creator:** Automatic migration file generation.

## User Module

The User module is the first application module.

It currently includes:

- User model
- User service
- User module service provider
- User API routes
- Module-specific migrations

The User model supports basic user operations, including creating, retrieving, updating, and deleting users.

## Database

The project supports MySQL and SQLite through PDO.

Database operations are handled by the custom Query Builder, which uses prepared statements for parameter binding.

Migrations are organized inside individual modules.

## Testing

Run individual tests using PHP:

```bash
php tests/application-test.php
php tests/module-test.php
php tests/provider-test.php
php tests/container-test.php
php tests/database-test.php
php tests/query-builder-test.php
php tests/migration-test.php
php tests/migration-creator-test.php
php tests/user-model-test.php
```

## License

This project is currently under development.
