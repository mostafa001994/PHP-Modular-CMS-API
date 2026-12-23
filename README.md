# PHP Modular CMS API

A modular CMS and RESTful API built with PHP.

## Overview

PHP Modular CMS API is a backend project built with a custom modular architecture and a RESTful API approach.

The project follows a lightweight PHP framework architecture inspired by Laravel concepts, including:

- Dependency Injection Container
- Application Lifecycle and Bootstrap
- Service Providers
- Modular Routing and Module Management
- Middleware Pipeline
- Request Validation and DTOs
- Database Management and Query Builder
- Modular Database Migrations and Seeders
- Authentication and Authorization
- Role-Based Access Control (RBAC)

The architecture is designed to be extensible, maintainable, and suitable for building modular backend applications.

Each module can contain its own controllers, models, services, repositories, requests, DTOs, providers, routes, migrations, and seeders.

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

Configure the database connection in:

```text
config/database.php
```

Run database migrations:

```bash
php console migrate
```

Run database seeders:

```bash
php console db:seed
```

## Console Commands

### Create a Migration

```bash
php console make:migration create_test_table User
```

Creates a migration file inside the specified module's `Migrations` directory.

### Run Migrations

```bash
php console migrate
```

Executes all pending migrations from enabled modules.

### Rollback Migrations

```bash
php console migrate:rollback
```

Rolls back the latest migration batch.

### Run Database Seeders

```bash
php console db:seed
```

Executes seeders from all enabled modules.

Run seeders for a specific module:

```bash
php console db:seed Access
```

Seeders are designed to be reusable and safe to execute repeatedly when their implementations support idempotent operations.



### Super admin assignment command

```bash
php console access:assign-super-admin 09388683852
```

## Project Structure

```text
PHP-Modular-CMS-API/
│
├── app/
│   ├── Core/
│   │   ├── Application.php
│   │   ├── Container/
│   │   ├── Database/
│   │   │   ├── DatabaseManager.php
│   │   │   ├── QueryBuilder.php
│   │   │   ├── Migration.php
│   │   │   ├── MigrationManager.php
│   │   │   ├── MigrationCreator.php
│   │   │   ├── SeederInterface.php
│   │   │   └── SeederManager.php
│   │   ├── DTO/
│   │   ├── Exceptions/
│   │   ├── Http/
│   │   ├── Middleware/
│   │   ├── Modules/
│   │   ├── Providers/
│   │   └── Validation/
│   │
│   ├── Modules/
│   │   ├── User/
│   │   │   ├── Controllers/
│   │   │   ├── DTOs/
│   │   │   ├── Models/
│   │   │   ├── Providers/
│   │   │   ├── Requests/
│   │   │   ├── Resources/
│   │   │   ├── Routes/
│   │   │   ├── Services/
│   │   │   ├── Migrations/
│   │   │   └── module.php
│   │   │
│   │   ├── Auth/
│   │   │   ├── Contracts/
│   │   │   ├── Controllers/
│   │   │   ├── DTOs/
│   │   │   ├── Middleware/
│   │   │   ├── Models/
│   │   │   ├── Providers/
│   │   │   ├── Repositories/
│   │   │   ├── Requests/
│   │   │   ├── Routes/
│   │   │   ├── Services/
│   │   │   ├── Migrations/
│   │   │   └── module.php
│   │   │
│   │   └── Access/
│   │       ├── Controllers/
│   │       ├── Middleware/
│   │       ├── Models/
│   │       ├── Providers/
│   │       ├── Repositories/
│   │       ├── Routes/
│   │       ├── Seeders/
│   │       ├── Services/
│   │       ├── Migrations/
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
├── storage/
│   └── logs/
│
├── tests/
│
├── console
├── vendor/
├── composer.json
├── composer.lock
├── .gitignore
└── README.md
```

## Architecture

The project follows a modular architecture with a custom application core.

### Core Components

- **Application:** Manages application initialization and lifecycle.
- **Container:** Provides dependency injection and automatic dependency resolution.
- **Router:** Handles HTTP routes, route parameters, and middleware registration.
- **Middleware:** Processes requests through a middleware pipeline.
- **Validation:** Provides reusable request validation.
- **DTO:** Transfers structured and type-safe data between application layers.
- **Service Providers:** Register application and module dependencies.
- **Module Manager:** Discovers enabled modules and registers their providers and routes.
- **Database Manager:** Manages PDO database connections.
- **Query Builder:** Provides a fluent database query interface with prepared statements.
- **Migration Manager:** Executes and rolls back module-specific migrations.
- **Migration Creator:** Generates migration files.
- **Seeder Manager:** Discovers and executes module-specific database seeders.

## Modules

### User Module

Responsible for user management.

Features include:

- User model and service
- User CRUD operations
- User profile management
- User repositories and data access
- DTO-based data transfer
- Request validation
- User resources
- Pagination

### Auth Module

Responsible for authentication and token management.

Features include:

- OTP-based authentication
- SMS sender contract
- Configurable OTP verification service
- OTP expiration and attempt limits
- Request cooldown and rate limiting
- Automatic registration for new mobile numbers
- Login for existing users
- Personal access tokens
- Bearer token authentication middleware
- Logout
- Logout from all devices
- Authenticated user endpoint

### Access Module

Responsible for authorization and access control.

Features include:

- Role management
- Permission management
- User-role relationships
- Role-permission relationships
- User access service
- Role middleware
- Permission middleware
- Authenticated user access information
- Initial roles and permissions seeding

The project uses Role-Based Access Control (RBAC) to manage user permissions.

Initial roles include:

- `super_admin`
- `admin`
- `editor`
- `author`
- `customer`

Example permission identifiers:

- `users.view`
- `users.create`
- `users.update`
- `users.delete`
- `posts.view`
- `posts.create`
- `posts.publish`
- `media.view`
- `media.upload`

## Authentication

Authentication is based on mobile number verification using OTP.

The authentication flow:

1. The client requests an OTP.
2. The system generates and sends a verification code.
3. The client submits the mobile number and OTP.
4. The system verifies the code.
5. Existing users are authenticated; new users are registered automatically.
6. An access token is issued.
7. The client uses the Bearer token for protected endpoints.

Example protected request:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

## Authorization

The Access module provides role and permission checks through middleware.

Examples of permission identifiers:

```text
users.view
users.create
users.update
users.delete
posts.publish
media.upload
```

Authentication and authorization are separate concerns:

- Authentication identifies the user.
- Authorization determines what the user is allowed to do.

## Database

The project supports MySQL and SQLite through PDO.

Database operations use prepared statements for parameter binding.

Migrations and seeders are organized inside individual modules, allowing each module to manage its own database structure and initial data.

## Testing

The project includes individual PHP test scripts for core components and modules.

Run tests using PHP:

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

Additional tests can be added as new modules and features are implemented.

## Development Status

This project is actively under development.

Planned modules and improvements include:

- Blog and content management
- Media management
- Additional authorization features
- Expanded API resources and documentation
- Additional automated tests

## License

This project is currently under development.
