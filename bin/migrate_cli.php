<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Chores\Db;
use Chores\MigrationRunner;

$config = require __DIR__ . '/../conf/local.php';
$db = new Db($config);
$db->createSchema();
$pdo = $db->pdo();

MigrationRunner::run(
    $pdo,
    __DIR__ . '/../assets/sql/migrations'
);