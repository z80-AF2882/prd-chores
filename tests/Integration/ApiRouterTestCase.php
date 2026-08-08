<?php

use Chores\Script\ApiRouter;
use Chores\Tests\Integration\IntegrationTestCase;

final class ApiRouterTestCase extends IntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->router = new ApiRouter($this->context);
    }


    public function testUnknownRouteReturns404(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/api/blah';

        $api = new ApiRouter($this->context);
        $api->dispatch();

        self::assertSame(404, http_response_code());
    }

    public function testRouteToPersonController(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/api/person/0';
        $api = new ApiRouter($this->context);
        $api->dispatch();

        self::assertSame(200, http_response_code());
    }
}