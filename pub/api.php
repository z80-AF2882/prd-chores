<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Chores\Script\ApiRouter;
use Chores\Util\ApplicationContext;

$config = require __DIR__ . '/../conf/local.php';

$context = new ApplicationContext($config);
$apiRouter = new ApiRouter($context);
$apiRouter->dispatch();
