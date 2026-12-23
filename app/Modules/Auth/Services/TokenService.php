<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Repositories\PersonalAccessTokenRepository;
use App\Modules\User\Models\User;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

final class TokenService
{
    public function __construct(
        private readonly PersonalAccessTokenRepository $tokens
    ) {
    }

    public function issueForUser(
        User $user,
        string $name = 'api-token',
        array $abilities = ['*'],
        ?DateTimeImmutable $expiresAt = null
    ): array {
        $userId = $user->getId();

        if ($userId === null) {
            throw new InvalidArgumentException(
                'A persisted user is required to issue a token.'
            );
        }

        if (trim($name) === '') {
            throw new InvalidArgumentException(
                'Token name cannot be empty.'
            );
        }

        if ($abilities === []) {
            throw new InvalidArgumentException(
                'At least one token ability is required.'
            );
        }

        if (
            $expiresAt !== null
            && $expiresAt <= new DateTimeImmutable()
        ) {
            throw new InvalidArgumentException(
                'Token expiration must be in the future.'
            );
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $tokenId = $this->tokens->create(
            userId: $userId,
            name: $name,
            tokenHash: $tokenHash,
            abilities: $abilities,
            expiresAt: $expiresAt
        );

        if ($tokenId <= 0) {
            throw new RuntimeException(
                'Unable to create access token.'
            );
        }

        return [
            'id' => $tokenId,
            'token' => $plainToken,
            'name' => $name,
            'abilities' => $abilities,
            'expires_at' => $expiresAt?->format(DATE_ATOM),
        ];
    }

    public function findValidToken(string $plainToken): ?array
    {
        $plainToken = trim($plainToken);

        if (
            $plainToken === ''
            || preg_match('/^[a-f0-9]{64}$/i', $plainToken) !== 1
        ) {
            return null;
        }

        $tokenHash = hash('sha256', $plainToken);

        $token = $this->tokens->findByTokenHash($tokenHash);

        if ($token === null) {
            return null;
        }

        if (!empty($token['expires_at'])) {
            $expiresAt = new DateTimeImmutable($token['expires_at']);

            if ($expiresAt <= new DateTimeImmutable()) {
                return null;
            }
        }

        try {
            $abilities = json_decode(
                $token['abilities'] ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            return null;
        }

        if (!is_array($abilities)) {
            return null;
        }

        $this->tokens->updateLastUsedAt((int) $token['id']);

        return [
            'id' => (int) $token['id'],
            'user_id' => (int) $token['user_id'],
            'name' => $token['name'],
            'abilities' => $abilities,
            'expires_at' => $token['expires_at'],
        ];
    }

    public function revoke(int $tokenId): bool
    {
        if ($tokenId <= 0) {
            throw new InvalidArgumentException(
                'Token ID must be a positive integer.'
            );
        }

        return $this->tokens->deleteById($tokenId);
    }

    public function revokeAllForUser(int|string $userId): int
    {
        return $this->tokens->deleteByUserId($userId);
    }
}
