<?php

declare(strict_types=1);

use App\Core\Database\Migration;

return new class implements Migration {
    public function up(\PDO $connection): void
    {
        // TODO: Define the database changes.
        throw new LogicException('Migration up() has not been implemented.');
    }

    public function down(\PDO $connection): void
    {
        // TODO: Define how to reverse the database changes.
        throw new LogicException('Migration down() has not been implemented.');
    }
};
