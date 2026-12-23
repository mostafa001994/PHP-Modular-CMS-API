<?php

declare(strict_types=1);

namespace App\Modules\Access\Repositories;

use App\Core\Database\DatabaseManager;
use InvalidArgumentException;
use PDO;

final class RolePermissionRepository
{
    public function __construct(
        private readonly DatabaseManager $database
    ) {
    }

    // Assign a permission to a role.
    public function assign(
        int|string $roleId,
        int|string $permissionId
    ): bool {
        $roleId = $this->validateId($roleId, 'Role ID');
        $permissionId = $this->validateId(
            $permissionId,
            'Permission ID'
        );

        if ($this->exists($roleId, $permissionId)) {
            return false;
        }

        $statement = $this->database->connection()->prepare("
            INSERT INTO permission_role (role_id, permission_id)
            VALUES (:role_id, :permission_id)
        ");

        return $statement->execute([
            'role_id' => $roleId,
            'permission_id' => $permissionId,
        ]);
    }

    // Remove a permission from a role.
    public function remove(
        int|string $roleId,
        int|string $permissionId
    ): bool {
        $statement = $this->database->connection()->prepare("
            DELETE FROM permission_role
            WHERE role_id = :role_id
            AND permission_id = :permission_id
        ");

        $statement->execute([
            'role_id' => $this->validateId($roleId, 'Role ID'),
            'permission_id' => $this->validateId(
                $permissionId,
                'Permission ID'
            ),
        ]);

        return $statement->rowCount() > 0;
    }

    // Get all permissions assigned to a role.
    public function getPermissions(int|string $roleId): array
    {
        $statement = $this->database->connection()->prepare("
            SELECT permissions.*
            FROM permissions
            INNER JOIN permission_role
                ON permission_role.permission_id = permissions.id
            WHERE permission_role.role_id = :role_id
            ORDER BY permissions.id DESC
        ");

        $statement->execute([
            'role_id' => $this->validateId($roleId, 'Role ID'),
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all roles assigned to a permission.
    public function getRoles(int|string $permissionId): array
    {
        $statement = $this->database->connection()->prepare("
            SELECT roles.*
            FROM roles
            INNER JOIN permission_role
                ON permission_role.role_id = roles.id
            WHERE permission_role.permission_id = :permission_id
            ORDER BY roles.id DESC
        ");

        $statement->execute([
            'permission_id' => $this->validateId(
                $permissionId,
                'Permission ID'
            ),
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Replace all permissions assigned to a role.
    public function sync(int|string $roleId, array $permissionIds): void
    {
        $roleId = $this->validateId($roleId, 'Role ID');

        $permissionIds = array_values(array_unique(array_map(
            fn(mixed $id): int =>
                $this->validateId($id, 'Permission ID'),
            $permissionIds
        )));

        $connection = $this->database->connection();
        $ownsTransaction = !$connection->inTransaction();

        if ($ownsTransaction) {
            $connection->beginTransaction();
        }

        try {
            $delete = $connection->prepare("
                DELETE FROM permission_role
                WHERE role_id = :role_id
            ");

            $delete->execute(['role_id' => $roleId]);

            $insert = $connection->prepare("
                INSERT INTO permission_role (role_id, permission_id)
                VALUES (:role_id, :permission_id)
            ");

            foreach ($permissionIds as $permissionId) {
                $insert->execute([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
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

    // Check whether a permission belongs to a role.
    public function exists(
        int|string $roleId,
        int|string $permissionId
    ): bool {
        $statement = $this->database->connection()->prepare("
            SELECT 1
            FROM permission_role
            WHERE role_id = :role_id
            AND permission_id = :permission_id
            LIMIT 1
        ");

        $statement->execute([
            'role_id' => $this->validateId($roleId, 'Role ID'),
            'permission_id' => $this->validateId(
                $permissionId,
                'Permission ID'
            ),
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
