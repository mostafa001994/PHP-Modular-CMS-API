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

## Project Structure

```text
PHP-Modular-CMS-API/
│
app/
└── Core/
│    ├── Exceptions/
│    │   ├── ExceptionHandler.php
│    │   └── HttpException.php
│    └── Http/
│    │    ├── JsonResponse.php
│    │    ├── Request.php
│    │    └── Router.php
│    └── Middleware/
│        ├── MiddlewareInterface.php
│        └── MiddlewareDispatcher.php
│
├── bootstrap/
│   └── app.php
│
├── config/
│   └── app.php
│
├── routes/
│   └── api.php
│
├── public/
│   └── index.php
│
├── vendor/
├── composer.json
├── composer.lock
├── .gitignore
└── README.md