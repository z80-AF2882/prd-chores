<?php
    require_once __DIR__ . '/../vendor/autoload.php';

use Chores\Bean\PdoBean;

$config = require __DIR__ . '/../conf/local.php';

    $db = new PdoBean($config);

    $pdo = $db->pdo();

    $r = $pdo->query("SELECT * FROM person");

    print_r($r->fetchAll(PDO::FETCH_ASSOC));
    echo "Done!\n";
