<?php

declare(strict_types=1);

use App\Core\Database\Migration;

return new class implements Migration {
    public function up(\PDO $connection): void
    {
        $driver = $connection->getAttribute(
            \PDO::ATTR_DRIVER_NAME
        );

        if ($driver === 'mysql') {
            $connection->exec("
                CREATE TABLE users (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                    mobile VARCHAR(20) NOT NULL,
                    full_name VARCHAR(150) NULL,
                    password_hash VARCHAR(255) NULL,
                    email VARCHAR(190) NULL,

                    birth_date DATE NULL,

                    gender ENUM(
                        'male',
                        'female',
                        'other',
                        'prefer_not_to_say'
                    ) NULL,

                    avatar_path VARCHAR(255) NULL,

                    status ENUM(
                        'active',
                        'inactive',
                        'blocked'
                    ) NOT NULL DEFAULT 'active',

                    is_admin TINYINT(1) NOT NULL DEFAULT 0,

                    mobile_verified_at DATETIME NULL,
                    last_login_at DATETIME NULL,

                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                    updated_at DATETIME NULL DEFAULT NULL
                        ON UPDATE CURRENT_TIMESTAMP,

                    UNIQUE KEY users_mobile_unique (mobile),
                    UNIQUE KEY users_email_unique (email),
                    INDEX users_status_index (status),
                    INDEX users_is_admin_index (is_admin)
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci
            ");

            return;
        }

        if ($driver === 'sqlite') {
            $connection->exec("
                CREATE TABLE users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,

                    mobile VARCHAR(20) NOT NULL UNIQUE,
                    full_name VARCHAR(150) NULL,
                    password_hash VARCHAR(255) NULL,
                    email VARCHAR(190) NULL UNIQUE,

                    birth_date DATE NULL,

                    gender VARCHAR(30) NULL CHECK (
                        gender IS NULL OR gender IN (
                            'male',
                            'female',
                            'other',
                            'prefer_not_to_say'
                        )
                    ),

                    avatar_path VARCHAR(255) NULL,

                    status VARCHAR(20) NOT NULL DEFAULT 'active'
                        CHECK (status IN (
                            'active',
                            'inactive',
                            'blocked'
                        )),

                    is_admin INTEGER NOT NULL DEFAULT 0
                        CHECK (is_admin IN (0, 1)),

                    mobile_verified_at DATETIME NULL,
                    last_login_at DATETIME NULL,

                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NULL
                )
            ");

            $connection->exec("
                CREATE INDEX users_status_index
                ON users (status)
            ");

            $connection->exec("
                CREATE INDEX users_is_admin_index
                ON users (is_admin)
            ");

            return;
        }

        throw new RuntimeException(
            "Unsupported database driver: {$driver}"
        );
    }

    public function down(\PDO $connection): void
    {
        $connection->exec('DROP TABLE IF EXISTS users');
    }
};
