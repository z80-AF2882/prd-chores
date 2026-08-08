<?php

namespace Chores\Tests\Unit\Service;

use Chores\Service\AuthService;
use PHPUnit\Framework\TestCase;

class AuthServiceTest extends TestCase
{
    function testIsAdmin()
    {
        self::assertFalse(AuthService::isAdmin(null));
        self::assertFalse(AuthService::isAdmin(-1));
        self::assertTrue(AuthService::isAdmin(0));
        self::assertFalse(AuthService::isAdmin(1));
        self::assertFalse(AuthService::isAdmin(PHP_INT_MAX));
    }
}