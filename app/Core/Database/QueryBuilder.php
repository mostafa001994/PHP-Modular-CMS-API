<?php

declare(strict_types=1);

namespace App\Core\Database;

use InvalidArgumentException;
use PDO;
use RuntimeException;

class QueryBuilder
{
    private array $columns = ['*'];

    private array $conditions = [];

    private array $bindings = [];

    private array $orders = [];

    private ?int $limitValue = null;

    private ?int $offsetValue = null;

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $table
    ) {
        $this->validateIdentifier($table);
    }

    public function select(string ...$columns): self
    {
        if ($columns === []) {
            throw new InvalidArgumentException(
                'At least one column must be provided.'
            );
        }

        foreach ($columns as $column) {
            if ($column !== '*') {
                $this->validateIdentifier($column);
            }
        }

        $this->columns = $columns;

        return $this;
    }

    public function where(
        string $column,
        mixed $operator,
        mixed $value = null
    ): self {
        return $this->addCondition('AND', $column, $operator, $value, func_num_args());
    }

    public function orWhere(
        string $column,
        mixed $operator,
        mixed $value = null
    ): self {
        return $this->addCondition('OR', $column, $operator, $value, func_num_args());
    }

    private function addCondition(
        string $boolean,
        string $column,
        mixed $operator,
        mixed $value,
        int $argumentCount
    ): self {
        $this->validateIdentifier($column);

        if ($argumentCount === 2) {
            $value = $operator;
            $operator = '=';
        }

        if (!is_string($operator)) {
            throw new InvalidArgumentException(
                'Invalid where operator.'
            );
        }

        $operator = strtoupper(trim($operator));

        $allowedOperators = [
            '=', '!=', '<>', '>', '>=', '<', '<=',
            'LIKE', 'NOT LIKE',
        ];

        if (!in_array($operator, $allowedOperators, true)) {
            throw new InvalidArgumentException(
                "Unsupported where operator: {$operator}"
            );
        }

        $this->conditions[] = [
            'boolean' => $boolean,
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
        ];

        $this->bindings[] = $value;

        return $this;
    }

    public function orderBy(
        string $column,
        string $direction = 'ASC'
    ): self {
        $this->validateIdentifier($column);

        $direction = strtoupper(trim($direction));

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException(
                'Order direction must be ASC or DESC.'
            );
        }

        $this->orders[] = [
            'column' => $column,
            'direction' => $direction,
        ];

        return $this;
    }

    public function limit(int $limit): self
    {
        if ($limit < 0) {
            throw new InvalidArgumentException(
                'Limit cannot be negative.'
            );
        }

        $this->limitValue = $limit;

        return $this;
    }

    public function offset(int $offset): self
    {
        if ($offset < 0) {
            throw new InvalidArgumentException(
                'Offset cannot be negative.'
            );
        }

        $this->offsetValue = $offset;

        return $this;
    }

    public function paginate(
        int $perPage = 10,
        int $page = 1
    ): array {
        if ($perPage < 1) {
            throw new InvalidArgumentException(
                'Per page must be greater than zero.'
            );
        }

        if ($page < 1) {
            throw new InvalidArgumentException(
                'Page must be greater than zero.'
            );
        }

        $total = $this->count();

        $lastPage = max(1, (int) ceil($total / $perPage));

        $currentPage = min($page, $lastPage);

        $originalLimit = $this->limitValue;
        $originalOffset = $this->offsetValue;

        $this->limitValue = $perPage;
        $this->offsetValue = ($currentPage - 1) * $perPage;

        try {
            $data = $this->get();
        } finally {
            $this->limitValue = $originalLimit;
            $this->offsetValue = $originalOffset;
        }

        return [
            'data' => $data,
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
        ];
    }

    public function get(): array
    {
        [$sql, $bindings] = $this->buildSelectQuery();

        $statement = $this->pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchAll();
    }

    public function first(): ?array
    {
        $originalLimit = $this->limitValue;

        $this->limitValue = 1;

        try {
            return $this->get()[0] ?? null;
        } finally {
            $this->limitValue = $originalLimit;
        }
    }

    public function find(mixed $id): ?array
    {
        return $this->where('id', $id)->first();
    }

    public function insert(array $data): string|false
    {
        if ($data === []) {
            throw new InvalidArgumentException(
                'Insert data cannot be empty.'
            );
        }

        $columns = array_keys($data);

        foreach ($columns as $column) {
            if (!is_string($column)) {
                throw new InvalidArgumentException(
                    'Invalid insert column.'
                );
            }

            $this->validateIdentifier($column);
        }

        $columnList = implode(
            ', ',
            array_map(
                fn (string $column): string => $this->quoteIdentifier($column),
                $columns
            )
        );

        $placeholders = implode(
            ', ',
            array_fill(0, count($columns), '?')
        );

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdentifier($this->table),
            $columnList,
            $placeholders
        );

        $statement = $this->pdo->prepare($sql);
        $statement->execute(array_values($data));

        return $this->pdo->lastInsertId();
    }

    public function update(array $data): int
    {
        if ($data === []) {
            throw new InvalidArgumentException(
                'Update data cannot be empty.'
            );
        }

        if ($this->conditions === []) {
            throw new RuntimeException(
                'Update requires at least one where condition.'
            );
        }

        $sets = [];

        foreach ($data as $column => $value) {
            if (!is_string($column)) {
                throw new InvalidArgumentException(
                    'Invalid update column.'
                );
            }

            $this->validateIdentifier($column);

            $sets[] = $this->quoteIdentifier($column) . ' = ?';
        }

        $sql = sprintf(
            'UPDATE %s SET %s',
            $this->quoteIdentifier($this->table),
            implode(', ', $sets)
        );

        [$whereSql, $whereBindings] = $this->buildWhereClause();

        $sql .= $whereSql;

        $statement = $this->pdo->prepare($sql);

        $statement->execute([
            ...array_values($data),
            ...$whereBindings,
        ]);

        return $statement->rowCount();
    }

    public function delete(): int
    {
        if ($this->conditions === []) {
            throw new RuntimeException(
                'Delete requires at least one where condition.'
            );
        }

        $sql = sprintf(
            'DELETE FROM %s',
            $this->quoteIdentifier($this->table)
        );

        [$whereSql, $bindings] = $this->buildWhereClause();

        $sql .= $whereSql;

        $statement = $this->pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->rowCount();
    }

    public function count(): int
    {
        $sql = sprintf(
            'SELECT COUNT(*) FROM %s',
            $this->quoteIdentifier($this->table)
        );

        [$whereSql, $bindings] = $this->buildWhereClause();

        $sql .= $whereSql;

        $statement = $this->pdo->prepare($sql);
        $statement->execute($bindings);

        return (int) $statement->fetchColumn();
    }

    private function buildSelectQuery(): array
    {
        $columns = implode(
            ', ',
            array_map(
                fn (string $column): string =>
                    $column === '*'
                        ? '*'
                        : $this->quoteIdentifier($column),
                $this->columns
            )
        );

        $sql = sprintf(
            'SELECT %s FROM %s',
            $columns,
            $this->quoteIdentifier($this->table)
        );

        [$whereSql, $bindings] = $this->buildWhereClause();

        $sql .= $whereSql;

        if ($this->orders !== []) {
            $orders = [];

            foreach ($this->orders as $order) {
                $orders[] = $this->quoteIdentifier($order['column'])
                    . ' ' . $order['direction'];
            }

            $sql .= ' ORDER BY ' . implode(', ', $orders);
        }

        if ($this->limitValue !== null) {
            $sql .= ' LIMIT ' . $this->limitValue;
        } elseif ($this->offsetValue !== null) {
            $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

            $sql .= $driver === 'sqlite'
                ? ' LIMIT -1'
                : ' LIMIT 18446744073709551615';
        }

        if ($this->offsetValue !== null) {
            $sql .= ' OFFSET ' . $this->offsetValue;
        }

        return [$sql, $bindings];
    }

    private function buildWhereClause(): array
    {
        if ($this->conditions === []) {
            return ['', []];
        }

        $parts = [];
        $bindings = [];

        foreach ($this->conditions as $index => $condition) {
            $prefix = $index === 0
                ? ''
                : ' ' . $condition['boolean'] . ' ';

            $parts[] = $prefix
                . $this->quoteIdentifier($condition['column'])
                . ' ' . $condition['operator']
                . ' ?';

            $bindings[] = $condition['value'];
        }

        return [
            ' WHERE ' . implode('', $parts),
            $bindings,
        ];
    }

    private function validateIdentifier(string $identifier): void
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException(
                "Invalid database identifier: {$identifier}"
            );
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        $this->validateIdentifier($identifier);

        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        return match ($driver) {
            'mysql' => "`{$identifier}`",
            'sqlite' => "\"{$identifier}\"",
            default => throw new RuntimeException(
                "Unsupported database driver: {$driver}"
            ),
        };
    }
}
