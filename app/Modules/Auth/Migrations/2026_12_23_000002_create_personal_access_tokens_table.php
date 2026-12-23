<?php

declare(strict_types=1);

use App\Core\Database\Migration;

return new class implements Migration {
    public function up(PDO $connection): void
    {
        $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            $connection->exec("
                CREATE TABLE personal_access_tokens (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id BIGINT UNSIGNED NOT NULL,
                    name VARCHAR(100) NOT NULL DEFAULT 'api-token',
                    token_hash VARCHAR(255) NOT NULL,
                    abilities TEXT NULL,
                    last_used_at DATETIME NULL,
                    expires_at DATETIME NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT personal_access_tokens_user_id_foreign
                        FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE,
                    UNIQUE INDEX personal_access_tokens_token_hash_unique
                        (token_hash),
                    INDEX personal_access_tokens_user_id_index (user_id),
                    INDEX personal_access_tokens_expires_at_index (expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            return;
        }

        if ($driver === 'sqlite') {
            $connection->exec("
                CREATE TABLE personal_access_tokens (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    name VARCHAR(100) NOT NULL DEFAULT 'api-token',
                    token_hash VARCHAR(255) NOT NULL UNIQUE,
                    abilities TEXT NULL,
                    last_used_at DATETIME NULL,
                    expires_at DATETIME NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE
                )
            ");

            $connection->exec("
                CREATE INDEX personal_access_tokens_user_id_index
                ON personal_access_tokens (user_id)
            ");

            $connection->exec("
                CREATE INDEX personal_access_tokens_expires_at_index
                ON personal_access_tokens (expires_at)
            ");

            return;
        }

        throw new RuntimeException(
            "Unsupported database driver: {$driver}"
        );
    }

    public function down(PDO $connection): void
    {
        $connection->exec(
            'DROP TABLE IF EXISTS personal_access_tokens'
        );
    }
};