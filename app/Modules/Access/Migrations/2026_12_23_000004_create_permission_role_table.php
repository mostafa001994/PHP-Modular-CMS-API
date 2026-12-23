<?php

declare(strict_types=1);

use App\Core\Database\Migration;

return new class implements Migration {
    public function up(PDO $connection): void
    {
        $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            $connection->exec("
                CREATE TABLE permission_role (
                    permission_id BIGINT UNSIGNED NOT NULL,
                    role_id BIGINT UNSIGNED NOT NULL,
                    PRIMARY KEY (permission_id, role_id),
                    CONSTRAINT permission_role_permission_id_foreign
                        FOREIGN KEY (permission_id)
                        REFERENCES permissions(id)
                        ON DELETE CASCADE,
                    CONSTRAINT permission_role_role_id_foreign
                        FOREIGN KEY (role_id)
                        REFERENCES roles(id)
                        ON DELETE CASCADE,
                    INDEX permission_role_role_id_index (role_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            return;
        }

        if ($driver === 'sqlite') {
            $connection->exec("
                CREATE TABLE permission_role (
                    permission_id INTEGER NOT NULL,
                    role_id INTEGER NOT NULL,
                    PRIMARY KEY (permission_id, role_id),
                    FOREIGN KEY (permission_id)
                        REFERENCES permissions(id)
                        ON DELETE CASCADE,
                    FOREIGN KEY (role_id)
                        REFERENCES roles(id)
                        ON DELETE CASCADE
                )
            ");

            $connection->exec("
                CREATE INDEX permission_role_role_id_index
                ON permission_role (role_id)
            ");

            return;
        }

        throw new RuntimeException(
            "Unsupported database driver: {$driver}"
        );
    }

    public function down(PDO $connection): void
    {
        $connection->exec('DROP TABLE IF EXISTS permission_role');
    }
};