<?php

namespace Chores\Repository;

use Chores\ApplicationContext;
use Chores\Db;
use PDO;

abstract class Repository
{
    protected readonly Db $db;

    public function __construct(
        protected readonly ApplicationContext $context
    ) {
        $this->db = $context->get(Db::class);
        $this->pdo = $this->db->pdo;
    }
}