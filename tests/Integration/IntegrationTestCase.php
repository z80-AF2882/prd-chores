<?php

namespace Chores\Tests\Integration;

use Chores\ApplicationContext;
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
}