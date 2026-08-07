<?php
    require_once __DIR__ . '/../vendor/autoload.php';

    use Chores\Db;

    $config = require __DIR__ . '/../conf/local.php';

    $db = new Db($config);

    $con = $db->pdo();

    $r = $con->query("SELECT * FROM person");

    print_r($r->fetchAll(PDO::FETCH_ASSOC));
    echo "Done!\n";
