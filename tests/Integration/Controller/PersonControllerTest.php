<?php

namespace Chores\Tests\Integration\Controller;

use Chores\Controller\PersonController;
use Chores\Repository\PersonRepository;
use Chores\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class PersonControllerTest extends IntegrationTestCase
{
    private ?PersonController $personController;

    public function setUp(): void
    {
        parent::setUp();
        $this->personController = $this->context->get(PersonController::class);
    }

    public function testGetUnauthenticatedNotAllowed():void
    {
        $this->logout();
        ob_start();
        $this->personController->get(self::USER1_ID);
        ob_get_clean();
        self::assertSame(403, http_response_code());
    }

    public function testGetByAdminAllowed():void
    {
        $this->loginAs(self::ADMIN_ID);
        ob_start();
        $this->personController->get(self::USER1_ID);
        $content = ob_get_clean();
        self::assertSame(200, http_response_code());
        self::assertNotNull($content);
        $content_array = json_decode($content, true);
        self::assertIsArray($content_array);
        self::assertSame(self::USER1_ID, $content_array['id']);
        self::assertEqualsIgnoringCase(self::USER1_NAME, $content_array['name']);
        self::assertArrayNotHasKey('email', $content_array);
        self::assertArrayNotHasKey('password', $content_array);
    }

    public function testGetSelf()
    {
        $this->loginAs(self::USER1_ID);
        ob_start();
        $this->personController->get(1);
        $content = ob_get_clean();
        self::assertSame(200, http_response_code());
        self::assertNotNull($content);
        $content_array = json_decode($content, true);
        self::assertIsArray($content_array);
        self::assertSame(self::USER1_ID, $content_array['id']);
        self::assertEqualsIgnoringCase(self::USER1_NAME, $content_array['name']);
        self::assertArrayNotHasKey('email', $content_array);
        self::assertArrayNotHasKey('password', $content_array);
    }

    public function testGetCrossNotAllowed():void
    {
        $this->loginAs(self::USER1_ID);
        ob_start();
        $this->personController->get(self::USER2_ID);
        ob_get_clean();
        self::assertSame(403, http_response_code());
    }

    public function testRegister(): void
    {
        $this->beginTransaction();
        try {
            $newName = self::NEW_NAME;
            $newEmail = self::NEW_EMAIL;
            $newPassword = self::NEW_PASSWORD;

            $existingRows = $this->context->get(PersonRepository::class)->findByNameOrEmail($newName, $newEmail);
            self::assertCount(0, $existingRows);

            ob_start();
            $this->personController->register([
                "name" => $newName,
                "email" => $newEmail,
                "password" => $newPassword,
            ]);
            $content = ob_get_clean();

            self::assertSame(204, http_response_code());
            self::assertEmpty($content);

            $existingRows = $this->context->get(PersonRepository::class)->findByNameOrEmail($newName, $newEmail);
            self::assertCount(1, $existingRows);

//            $_SERVER['HTTP_AUTHORIZATION'] = base64_encode(self::NEW_NAME . ':' . self::NEW_PASSWORD);
//            ob_start();
//            $this->context->get(AuthController::class)->login();
//            $content = ob_get_clean();
//            self::assertSame(200, http_response_code());
        } finally {
            $this->rollbackTransaction();
        }
    }

    public function testRegisterWithoutData():void
    {
        $this->beginTransaction();
        try {
            ob_start();
            $this->personController->register([]);
            $content = ob_get_clean();
            self::assertSame(400, http_response_code());
        } finally {
            $this->rollbackTransaction();
        }
    }

    /**
     * @return array[]
     */
    public static function existingPersonDataProvider(): array
    {
        return [
            "existing name" => [ self::USER1_NAME, self::NEW_EMAIL, self::NEW_PASSWORD, 1],
            "existing email" => [ self::NEW_NAME, self::USER2_EMAIL, self::NEW_PASSWORD, 1],
            "existing name and email" => [ self::ADMIN_NAME, self::USER2_EMAIL, self::NEW_PASSWORD, 2],
        ];
    }


    #[DataProvider("existingPersonDataProvider")]
    public function testRegisterExistingPersonData(string $newName, string $newEmail, string $newPassword, int $expectedRowCount)
    {
        $this->beginTransaction();
        try {
            $existingRows = $this->context->get(PersonRepository::class)->findByNameOrEmail($newName, $newEmail);
            self::assertCount($expectedRowCount, $existingRows);
            ob_start();
            $this->personController->register([
                "name" => $newName,
                "email" => $newEmail,
                "password" => $newPassword,
            ]);
            $content = ob_get_clean();

            self::assertSame(400, http_response_code());
        } finally {
            $this->rollbackTransaction();
        }
    }
}

