<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Chores\Db;
use Chores\MigrationRunner;

$config = require __DIR__ . '/../conf/local.php';
$db = new Db($config);
$pdo = $db->pdo(createSchema: true);

MigrationRunner::run(
    $pdo,
    __DIR__ . '/../assets/sql/migrations'
);