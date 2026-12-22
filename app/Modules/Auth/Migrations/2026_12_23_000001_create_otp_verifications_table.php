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
                CREATE TABLE otp_verifications (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                    mobile VARCHAR(20) NOT NULL,
                    code_hash VARCHAR(255) NOT NULL,

                    expires_at DATETIME NOT NULL,
                    verified_at DATETIME NULL,

                    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,

                    ip VARCHAR(45) NULL,
                    user_agent VARCHAR(500) NULL,

                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

                    INDEX otp_verifications_mobile_created_at_index (
                        mobile,
                        created_at
                    ),

                    INDEX otp_verifications_ip_created_at_index (
                        ip,
                        created_at
                    ),

                    INDEX otp_verifications_expires_at_index (
                        expires_at
                    )
                ) ENGINE=InnoDB
                  DEFAULT CHARSET=utf8mb4
                  COLLATE=utf8mb4_unicode_ci
            ");

            return;
        }

        if ($driver === 'sqlite') {
            $connection->exec("
                CREATE TABLE otp_verifications (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,

                    mobile VARCHAR(20) NOT NULL,
                    code_hash VARCHAR(255) NOT NULL,

                    expires_at DATETIME NOT NULL,
                    verified_at DATETIME NULL,

                    attempts INTEGER NOT NULL DEFAULT 0
                        CHECK (attempts >= 0),

                    ip VARCHAR(45) NULL,
                    user_agent VARCHAR(500) NULL,

                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            ");

            $connection->exec("
                CREATE INDEX otp_verifications_mobile_created_at_index
                ON otp_verifications (mobile, created_at)
            ");

            $connection->exec("
                CREATE INDEX otp_verifications_ip_created_at_index
                ON otp_verifications (ip, created_at)
            ");

            $connection->exec("
                CREATE INDEX otp_verifications_expires_at_index
                ON otp_verifications (expires_at)
            ");

            return;
        }

        throw new RuntimeException(
            "Unsupported database driver: {$driver}"
        );
    }

    public function down(\PDO $connection): void
    {
        $connection->exec(
            'DROP TABLE IF EXISTS otp_verifications'
        );
    }
};
