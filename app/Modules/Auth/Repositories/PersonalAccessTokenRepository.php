<?php

declare(strict_types=1);

namespace App\Modules\Auth\Repositories;

use App\Core\Database\DatabaseManager;
use DateTimeImmutable;
use PDO;

final class PersonalAccessTokenRepository
{
    public function __construct(
        private readonly DatabaseManager $database
    ) {
    }

    public function create(
        int|string $userId,
        string $name,
        string $tokenHash,
        array $abilities = ['*'],
        ?DateTimeImmutable $expiresAt = null
    ): int {
        $connection = $this->database->connection();

        $statement = $connection->prepare(
            'INSERT INTO personal_access_tokens (
                user_id,
                name,
                token_hash,
                abilities,
                expires_at
            ) VALUES (
                :user_id,
                :name,
                :token_hash,
                :abilities,
                :expires_at
            )'
        );

        $statement->execute([
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => $tokenHash,
            'abilities' => json_encode(
                $abilities,
                JSON_THROW_ON_ERROR
            ),
            'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
        ]);

        return (int) $connection->lastInsertId();
    }

    public function findByTokenHash(string $tokenHash): ?array
    {
        $statement = $this->database->connection()->prepare(
            'SELECT *
             FROM personal_access_tokens
             WHERE token_hash = :token_hash
             LIMIT 1'
        );

        $statement->execute([
            'token_hash' => $tokenHash,
        ]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result === false ? null : $result;
    }

    public function updateLastUsedAt(int $id): void
    {
        $statement = $this->database->connection()->prepare(
            'UPDATE personal_access_tokens
             SET last_used_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $id,
        ]);
    }

    public function deleteById(int $id): bool
    {
        $statement = $this->database->connection()->prepare(
            'DELETE FROM personal_access_tokens
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $id,
        ]);

        return $statement->rowCount() > 0;
    }

    public function deleteByUserId(int|string $userId): int
    {
        $statement = $this->database->connection()->prepare(
            'DELETE FROM personal_access_tokens
             WHERE user_id = :user_id'
        );

        $statement->execute([
            'user_id' => $userId,
        ]);

        return $statement->rowCount();
    }
}
