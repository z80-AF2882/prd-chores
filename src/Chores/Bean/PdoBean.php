<?php

namespace Chores\Bean;

use Chores\Util\ApplicationContext;
use PDO;

readonly class PdoBean
{
    public PDO $pdo;
    private string $schema;

    public function __construct(ApplicationContext $context)
    {
        $config = $context->config;
        $db = $config['db'];

        $this->pdo = new PDO(
            "pgsql:host={$db['host']};port={$db['port']};dbname={$db['database']}",
            $db['user'],
            $db['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        $this->schema = $db['schema'] ?? 'public';
        $this->pdo->exec('SET search_path TO "' . str_replace('"', '""', $this->schema) . '", public');
    }
}