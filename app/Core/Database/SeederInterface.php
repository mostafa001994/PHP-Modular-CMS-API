<?php

declare(strict_types=1);

namespace App\Core\Database;

use App\Core\Application;

interface SeederInterface
{
    public function run(Application $app): void;
}