<?php

namespace Chores\Tests\Integration;

use Chores\Bean\AuthBean;
use Chores\Bean\PdoBean;
use Chores\Model\ExistingPerson;
use Chores\Util\ApplicationContext;
use PHPUnit\Framework\TestCase;

abstract class IntegrationTestCase extends TestCase
{
    protected ApplicationContext $context;
    private ?array $config;


    protected function setUp(): void
    {
        parent::setUp();

        $this->config = require __DIR__ . '/../../conf/local.php';
        $this->context = new ApplicationContext($this->config);
    }


    protected function loginAs(int $personId):void
    {
        $this->context->get(AuthBean::class)->set($personId);
    }

    protected function logout():void
    {
        $this->context->get(AuthBean::class)->clear();
    }



    protected function beginTransaction():void
    {
        $this->context->get(PdoBean::class)->pdo->beginTransaction();
    }

    protected function rollbackTransaction(): void
    {
        $this->context->get(PdoBean::class)->pdo->rollback();
    }

    public const ADMIN_ID = 0;
    public const ADMIN_NAME = 'admin';
    public const ADMIN_EMAIL = 'admin@prdni.si';
    public const ADMIN_PASSWORD = 'pass123';

    public const USER1_ID = 1;
    public const USER1_NAME = 'User1';
    public const USER1_EMAIL = 'user1@prdni.si';
    public const USER1_PASSWORD = 'pass123';

    public const USER2_ID = 2;
    public const USER2_NAME = 'User2';
    public const USER2_EMAIL = 'user2@prdni.si';
    public const USER2_PASSWORD = 'pass123';

    public const NEW_NAME = 'John-Doe';
    public const NEW_EMAIL = 'john@doe.com';
    public const NEW_PASSWORD = 'Pass123!';
}