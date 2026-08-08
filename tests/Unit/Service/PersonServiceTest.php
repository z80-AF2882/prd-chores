<?php

namespace Chores\Tests\Unit\Service;

use Chores\Model\PersonRegisterData;
use Chores\Service\PersonService;
use Chores\Util\ApplicationError;
use Chores\Util\Validator;
use PHPUnit\Framework\TestCase;

final class PersonServiceTest extends TestCase
{
    public function testValidData(): void
    {
        $validator = new Validator('Unable to register');

        $result = PersonService::registerValidate(
            $validator,
            'John',
            'john@example.com',
            'secret'
        );

        self::assertInstanceOf(PersonRegisterData::class, $result);
        self::assertFalse($validator->isErroneous());
    }

    public static function invalidNameProvider(): array
    {
        return [
            'null' => [null],
            'too-short' => ['abc'],
            'too-long' => [str_repeat('a', 51)],
            'white space' => ['white space'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidNameProvider')]
    public function testInvalidName(?string $name): void
    {
        $validator = new Validator('Unable to register');

        $result = PersonService::registerValidate(
            $validator,
            $name,
            'john@example.com',
            'secret'
        );

        self::assertInstanceOf(ApplicationError::class, $result);
        self::assertTrue($validator->isErroneous());
    }

    public static function validNameProvider(): array
    {
        return [
            'minimum length' => [str_repeat('a', 4)],
            'normal' => ['John'],
            'maximum length' => [str_repeat('a', 50)],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('validNameProvider')]
    public function testValidName(string $name): void
    {
        $validator = new Validator('Unable to register');

        $result = PersonService::registerValidate(
            $validator,
            $name,
            'john@example.com',
            'secret'
        );

        self::assertInstanceOf(PersonRegisterData::class, $result);
        self::assertSame($name, $result->name);
        self::assertFalse($validator->isErroneous());
    }

    public static function invalidEmailProvider(): array
    {
        return [
            'null' => [null],
            'too short' => ['abcd'],
            'too long' => [str_repeat('a', 257)],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidEmailProvider')]
    public function testInvalidEmail(?string $email): void
    {
        $validator = new Validator('Unable to register');

        $result = PersonService::registerValidate(
            $validator,
            'John',
            $email,
            'secret'
        );

        self::assertInstanceOf(ApplicationError::class, $result);
        self::assertTrue($validator->isErroneous());
    }

    public static function validEmailProvider(): array
    {
        return [
            'minimum' => ['a@b.c'],
            'normal' => ['john@example.com']
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('validEmailProvider')]
    public function testValidEmail(string $email): void
    {
        $validator = new Validator('Unable to register');

        $result = PersonService::registerValidate(
            $validator,
            'John',
            $email,
            'secret'
        );

        self::assertInstanceOf(PersonRegisterData::class, $result);
        self::assertSame($email, $result->email);
        self::assertFalse($validator->isErroneous());
    }

    public function testMultipleErrorsAreCollected(): void
    {
        $validator = new Validator('Unable to register');

        $result = PersonService::registerValidate(
            $validator,
            null,
            null,
            null
        );

        self::assertInstanceOf(ApplicationError::class, $result);
        self::assertTrue($validator->isErroneous());

        $err = $validator->getApplicationError();
        self::assertEquals($result, $err);
        self::assertNotNull($err);
        self::assertIsArray($err->validationMessages);
        self::assertArrayHasKey('name', $err->validationMessages);
        self::assertArrayHasKey('email', $err->validationMessages);
    }
}