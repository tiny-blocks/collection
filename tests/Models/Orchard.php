<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use PDO;
use PDOStatement;
use RuntimeException;

final readonly class Orchard
{
    private function __construct(private PDO $database)
    {
    }

    public static function create(): Orchard
    {
        return new Orchard(database: new PDO(dsn: 'sqlite::memory:'));
    }

    public function fruits(): PDOStatement
    {
        return $this->database->query("SELECT 'pear' UNION ALL SELECT 'fig'", PDO::FETCH_COLUMN, 0)
            ?: throw new RuntimeException(message: 'The query failed.');
    }
}
