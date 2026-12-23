<?php

declare(strict_types=1);

use App\Core\Database\Migration;

return new class implements Migration {
    public function up(PDO $connection): void
    {
        $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            $connection->exec("
                CREATE TABLE role_user (
                    role_id BIGINT UNSIGNED NOT NULL,
                    user_id BIGINT UNSIGNED NOT NULL,
                    PRIMARY KEY (role_id, user_id),
                    CONSTRAINT role_user_role_id_foreign
                        FOREIGN KEY (role_id)
                        REFERENCES roles(id)
                        ON DELETE CASCADE,
                    CONSTRAINT role_user_user_id_foreign
                        FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE,
                    INDEX role_user_user_id_index (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            return;
        }

        if ($driver === 'sqlite') {
            $connection->exec("
                CREATE TABLE role_user (
                    role_id INTEGER NOT NULL,
                    user_id INTEGER NOT NULL,
                    PRIMARY KEY (role_id, user_id),
                    FOREIGN KEY (role_id)
                        REFERENCES roles(id)
                        ON DELETE CASCADE,
                    FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE
                )
            ");

            $connection->exec("
                CREATE INDEX role_user_user_id_index
                ON role_user (user_id)
            ");

            return;
        }

        throw new RuntimeException(
            "Unsupported database driver: {$driver}"
        );
    }

    public function down(PDO $connection): void
    {
        $connection->exec('DROP TABLE IF EXISTS role_user');
    }
};