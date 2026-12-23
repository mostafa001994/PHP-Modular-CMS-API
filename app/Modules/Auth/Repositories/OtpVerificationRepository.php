<?php

declare(strict_types=1);

namespace App\Modules\Auth\Repositories;

use App\Core\Database\DatabaseManager;
use DateTimeImmutable;
use PDO;

final class OtpVerificationRepository
{
    public function __construct(
        private readonly DatabaseManager $database
    ) {
    }

    public function create(
        string $mobile,
        string $codeHash,
        DateTimeImmutable $expiresAt,
        ?string $ip = null,
        ?string $userAgent = null
    ): int {
        $connection = $this->database->connection();

        $statement = $connection->prepare(
            'INSERT INTO otp_verifications (
                mobile,
                code_hash,
                expires_at,
                ip,
                user_agent
            ) VALUES (
                :mobile,
                :code_hash,
                :expires_at,
                :ip,
                :user_agent
            )'
        );

        $statement->execute([
            'mobile' => $mobile,
            'code_hash' => $codeHash,
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
            'ip' => $ip,
            'user_agent' => $userAgent,
        ]);

        return (int) $connection->lastInsertId();
    }

    public function findLatestByMobile(string $mobile): ?array
    {
        $statement = $this->database->connection()->prepare(
            'SELECT *
             FROM otp_verifications
             WHERE mobile = :mobile
             ORDER BY id DESC
             LIMIT 1'
        );

        $statement->execute([
            'mobile' => $mobile,
        ]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result === false ? null : $result;
    }

    public function incrementAttempts(int $id): void
    {
        $statement = $this->database->connection()->prepare(
            'UPDATE otp_verifications
             SET attempts = attempts + 1
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $id,
        ]);
    }

    public function markAsVerified(int $id): void
    {
        $statement = $this->database->connection()->prepare(
            'UPDATE otp_verifications
             SET verified_at = CURRENT_TIMESTAMP
             WHERE id = :id
               AND verified_at IS NULL'
        );

        $statement->execute([
            'id' => $id,
        ]);
    }

    public function countByMobileSince(
        string $mobile,
        DateTimeImmutable $since
    ): int {
        $statement = $this->database->connection()->prepare(
            'SELECT COUNT(*)
             FROM otp_verifications
             WHERE mobile = :mobile
               AND created_at >= :since'
        );

        $statement->execute([
            'mobile' => $mobile,
            'since' => $since->format('Y-m-d H:i:s'),
        ]);

        return (int) $statement->fetchColumn();
    }

    public function countByIpSince(
        string $ip,
        DateTimeImmutable $since
    ): int {
        $statement = $this->database->connection()->prepare(
            'SELECT COUNT(*)
             FROM otp_verifications
             WHERE ip = :ip
               AND created_at >= :since'
        );

        $statement->execute([
            'ip' => $ip,
            'since' => $since->format('Y-m-d H:i:s'),
        ]);

        return (int) $statement->fetchColumn();
    }
}
