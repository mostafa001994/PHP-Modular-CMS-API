<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;
use RuntimeException;

class DatabaseManager
{
    private array $connections = [];

    public function __construct(
        private readonly array $config
    ) {
    }


    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder(
            $this->connection(),
            $table
        );
    }

    public function connection(?string $name = null): PDO
    {
        $name ??= $this->config['default'] ?? null;

        if (!is_string($name) || $name === '') {
            throw new RuntimeException(
                'Default database connection is not configured.'
            );
        }

        if (isset($this->connections[$name])) {
            return $this->connections[$name];
        }

        $connectionConfig = $this->config['connections'][$name] ?? null;

        if (!is_array($connectionConfig)) {
            throw new RuntimeException(
                "Database connection [{$name}] is not configured."
            );
        }

        $pdo = $this->createConnection($connectionConfig);

        $this->connections[$name] = $pdo;

        return $pdo;
    }

    private function createConnection(array $config): PDO
    {
        $driver = $config['driver'] ?? null;

        if (!is_string($driver)) {
            throw new RuntimeException(
                'Database driver is not configured.'
            );
        }

        $dsn = match ($driver) {
            'mysql' => $this->mysqlDsn($config),
            'sqlite' => $this->sqliteDsn($config),
            default => throw new RuntimeException(
                "Unsupported database driver: {$driver}"
            ),
        };

        $username = $driver === 'sqlite'
            ? null
            : ($config['username'] ?? null);

        $password = $driver === 'sqlite'
            ? null
            : ($config['password'] ?? null);

        return new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    private function mysqlDsn(array $config): string
    {
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '3306';
        $database = $config['database'] ?? '';
        $charset = $config['charset'] ?? 'utf8mb4';

        if (!is_string($database) || $database === '') {
            throw new RuntimeException(
                'MySQL database name is not configured.'
            );
        }

        return sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            $port,
            $database,
            $charset
        );
    }

    private function sqliteDsn(array $config): string
    {
        $database = $config['database'] ?? null;

        if (!is_string($database) || $database === '') {
            throw new RuntimeException(
                'SQLite database path is not configured.'
            );
        }

        return 'sqlite:' . $database;
    }

    public function disconnect(?string $name = null): void
    {
        if ($name === null) {
            $this->connections = [];

            return;
        }

        unset($this->connections[$name]);
    }

    public function reconnect(?string $name = null): PDO
    {
        $name ??= $this->config['default'] ?? null;

        if (!is_string($name) || $name === '') {
            throw new RuntimeException(
                'Default database connection is not configured.'
            );
        }

        $this->disconnect($name);

        return $this->connection($name);
    }

    public function getConnections(): array
    {
        return array_keys($this->connections);
    }
}