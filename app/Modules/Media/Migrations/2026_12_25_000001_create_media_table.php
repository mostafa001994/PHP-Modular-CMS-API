<?php

declare(strict_types=1);

use App\Core\Database\Migration;
use PDO;
use RuntimeException;

return new class implements Migration {
    public function up(PDO $connection): void
    {
        $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            $connection->exec("
                CREATE TABLE media (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                    disk VARCHAR(50) NOT NULL DEFAULT 'local',
                    path VARCHAR(500) NOT NULL,

                    original_name VARCHAR(255) NOT NULL,
                    file_name VARCHAR(255) NOT NULL,

                    mime_type VARCHAR(150) NOT NULL,
                    extension VARCHAR(20) NOT NULL,
                    size BIGINT UNSIGNED NOT NULL,

                    title VARCHAR(190) NULL,
                    alt_text VARCHAR(255) NULL,
                    description TEXT NULL,

                    uploaded_by BIGINT UNSIGNED NULL,

                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NULL DEFAULT NULL
                        ON UPDATE CURRENT_TIMESTAMP,

                    UNIQUE KEY media_disk_path_unique (disk, path),
                    INDEX media_mime_type_index (mime_type),
                    INDEX media_uploaded_by_index (uploaded_by),
                    INDEX media_created_at_index (created_at),

                    CONSTRAINT media_uploaded_by_foreign
                        FOREIGN KEY (uploaded_by)
                        REFERENCES users(id)
                        ON DELETE SET NULL
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci
            ");

            return;
        }

        if ($driver === 'sqlite') {
            $connection->exec("
                CREATE TABLE media (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,

                    disk VARCHAR(50) NOT NULL DEFAULT 'local',
                    path VARCHAR(500) NOT NULL,

                    original_name VARCHAR(255) NOT NULL,
                    file_name VARCHAR(255) NOT NULL,

                    mime_type VARCHAR(150) NOT NULL,
                    extension VARCHAR(20) NOT NULL,
                    size INTEGER NOT NULL CHECK (size >= 0),

                    title VARCHAR(190) NULL,
                    alt_text VARCHAR(255) NULL,
                    description TEXT NULL,

                    uploaded_by INTEGER NULL,

                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NULL,

                    UNIQUE (disk, path),

                    FOREIGN KEY (uploaded_by)
                        REFERENCES users(id)
                        ON DELETE SET NULL
                )
            ");

            $connection->exec("
                CREATE INDEX media_mime_type_index
                ON media (mime_type)
            ");

            $connection->exec("
                CREATE INDEX media_uploaded_by_index
                ON media (uploaded_by)
            ");

            $connection->exec("
                CREATE INDEX media_created_at_index
                ON media (created_at)
            ");

            return;
        }

        throw new RuntimeException(
            "Unsupported database driver: {$driver}"
        );
    }

    public function down(PDO $connection): void
    {
        $connection->exec('DROP TABLE IF EXISTS media');
    }
};