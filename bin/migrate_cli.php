<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Chores\Bean\PdoBean;
use Chores\Script\MigrationRunner;

$config = require __DIR__ . '/../conf/local.php';
$db = new PdoBean($config);
$db->pdo->exec("CREATE SCHEMA IF NOT EXISTS {$this->schema}");

MigrationRunner::run(
    $db->pdo,
    __DIR__ . '/../data/sql'
);