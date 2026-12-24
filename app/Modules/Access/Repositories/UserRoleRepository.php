<?php

declare(strict_types=1);

namespace App\Modules\Access\Repositories;

use App\Core\Database\DatabaseManager;
use InvalidArgumentException;
use PDO;

final class UserRoleRepository
{
    public function __construct(
        private readonly DatabaseManager $database
    ) {
    }

    // Assign a role to a user.
    public function assign(int|string $userId, int|string $roleId): bool
    {
        $userId = $this->validateId($userId, 'User ID');
        $roleId = $this->validateId($roleId, 'Role ID');

        if ($this->exists($userId, $roleId)) {
            return false;
        }

        $statement = $this->database->connection()->prepare("
            INSERT INTO role_user (user_id, role_id)
            VALUES (:user_id, :role_id)
        ");

        return $statement->execute([
            'user_id' => $userId,
            'role_id' => $roleId,
        ]);
    }

    // Remove a role from a user.
    public function remove(int|string $userId, int|string $roleId): bool
    {
        $statement = $this->database->connection()->prepare("
            DELETE FROM role_user
            WHERE user_id = :user_id
            AND role_id = :role_id
        ");

        $statement->execute([
            'user_id' => $this->validateId($userId, 'User ID'),
            'role_id' => $this->validateId($roleId, 'Role ID'),
        ]);

        return $statement->rowCount() > 0;
    }

    // Get all roles assigned to a user.
    public function getRoles(int|string $userId): array
    {
        $statement = $this->database->connection()->prepare("
            SELECT roles.*
            FROM roles
            INNER JOIN role_user
                ON role_user.role_id = roles.id
            WHERE role_user.user_id = :user_id
            ORDER BY roles.id DESC
        ");

        $statement->execute([
            'user_id' => $this->validateId($userId, 'User ID'),
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all users assigned to a role.
    public function getUsers(int|string $roleId): array
    {
        $statement = $this->database->connection()->prepare("
            SELECT users.*
            FROM users
            INNER JOIN role_user
                ON role_user.user_id = users.id
            WHERE role_user.role_id = :role_id
            ORDER BY users.id DESC
        ");

        $statement->execute([
            'role_id' => $this->validateId($roleId, 'Role ID'),
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Count active users assigned to a role.
    public function countActiveUsersByRole(int|string $roleId): int
    {
        $statement = $this->database->connection()->prepare("
            SELECT COUNT(*)
            FROM role_user
            INNER JOIN users
                ON users.id = role_user.user_id
            WHERE role_user.role_id = :role_id
            AND users.status = 'active'
        ");

        $statement->execute([
            'role_id' => $this->validateId($roleId, 'Role ID'),
        ]);

        return (int) $statement->fetchColumn();
    }

    // Replace all roles assigned to a user.
    public function sync(int|string $userId, array $roleIds): void
    {
        $userId = $this->validateId($userId, 'User ID');

        $roleIds = array_values(array_unique(array_map(
            fn(mixed $id): int => $this->validateId($id, 'Role ID'),
            $roleIds
        )));

        $connection = $this->database->connection();
        $ownsTransaction = !$connection->inTransaction();

        if ($ownsTransaction) {
            $connection->beginTransaction();
        }

        try {
            $delete = $connection->prepare("
                DELETE FROM role_user
                WHERE user_id = :user_id
            ");

            $delete->execute(['user_id' => $userId]);

            $insert = $connection->prepare("
                INSERT INTO role_user (user_id, role_id)
                VALUES (:user_id, :role_id)
            ");

            foreach ($roleIds as $roleId) {
                $insert->execute([
                    'user_id' => $userId,
                    'role_id' => $roleId,
                ]);
            }

            if ($ownsTransaction) {
                $connection->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    // Check whether a role is assigned to a user.
    public function exists(int|string $userId, int|string $roleId): bool
    {
        $statement = $this->database->connection()->prepare("
            SELECT 1
            FROM role_user
            WHERE user_id = :user_id
            AND role_id = :role_id
            LIMIT 1
        ");

        $statement->execute([
            'user_id' => $this->validateId($userId, 'User ID'),
            'role_id' => $this->validateId($roleId, 'Role ID'),
        ]);

        return $statement->fetchColumn() !== false;
    }

    // Validate database identifiers.
    private function validateId(int|string $id, string $field): int
    {
        $validated = filter_var($id, FILTER_VALIDATE_INT);

        if ($validated === false || $validated < 1) {
            throw new InvalidArgumentException(
                "{$field} must be a positive integer."
            );
        }

        return $validated;
    }
}
