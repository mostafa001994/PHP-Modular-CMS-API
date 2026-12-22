# PHP Modular CMS API

A modular CMS and RESTful API built with PHP.

## Overview

PHP Modular CMS API is a backend project designed
with a modular architecture and RESTful API approach.

## Requirements

- PHP 8.2 or higher
- MySQL 8.0 or compatible database
- Apache or Nginx

## Project Structure

```text
PHP-Modular-CMS-API/
│
├── bootstrap/
│   └── app.php
│
├── config/
│   └── app.php
│
├── core/
│   └── Http/
│       ├── JsonResponse.php
│       ├── Request.php
│       └── Router.php
│
├── routes/
│   └── api.php
│
├── public/
│   └── index.php
│
├── .gitignore
└── README.md