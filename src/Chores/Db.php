<?php

namespace Chores;

use PDO;

final class Db
{
    private $config;

    public function __construct($config)
    {
        $this->config = $config;
    }

    public function pdo(bool $createSchema = false): PDO
    {
        $db = $this->config['db'];

        $pdo = new PDO(
            "pgsql:host={$db['host']};port={$db['port']};dbname={$db['database']}",
            $db['user'],
            $db['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        $schema = $db['schema'];
        if ($createSchema) {
            $pdo->exec("CREATE SCHEMA IF NOT EXISTS {$schema}");
        }
        $pdo->exec('SET search_path TO "' . str_replace('"', '""', $schema) . '", public');

        return $pdo;
    }
}