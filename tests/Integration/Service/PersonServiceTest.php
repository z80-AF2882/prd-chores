<?php

namespace Chores\Tests\Integration\Service;

use Chores\Model\BriefReference;
use Chores\Model\ExistingPerson;
use Chores\Repository\PersonRepository;
use Chores\Service\PersonService;
use Chores\Tests\Integration\IntegrationTestCase;
use Chores\Util\ApplicationError;
use PHPUnit\Framework\Attributes\DataProvider;

class PersonServiceTest extends IntegrationTestCase
{
    protected ?PersonService $personService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->personService = $this->context->get(PersonService::class);
    }

    public function testFindById():void
    {
        $person = $this->personService->findById(self::ADMIN_ID);
        self::assertNotNull($person);
        self::assertInstanceOf(BriefReference::class, $person);
        self::assertSame(self::ADMIN_ID, $person->id);
        self::assertEqualsIgnoringCase(self::ADMIN_NAME, $person->name);

        $person = $this->personService->findById(self::USER1_ID);
        self::assertNotNull($person);
        self::assertInstanceOf(BriefReference::class, $person);
        self::assertSame(self::USER1_ID, $person->id);
        self::assertEqualsIgnoringCase(self::USER1_NAME, $person->name);

        $person = $this->personService->findById(-1);
        self::assertNull($person);
    }

    public function testRegister():void
    {
        $this->beginTransaction();
        try {
            $personRepository = $this->context->get(PersonRepository::class);
            $newEmail = self::NEW_EMAIL;
            $newName = self::NEW_NAME;
            $existing = $personRepository->findByNameOrEmail($newName, $newEmail);
            self::assertCount(0, $existing);
            $personId = $this->personService->register($newName, $newEmail, self::NEW_PASSWORD);
            self::assertNotNull($personId);
            self::assertIsInt($personId);
            $existing = $personRepository->findByNameOrEmail($newName, $newEmail);
            self::assertCount(1, $existing);
            $existingById = $personRepository->findById($personId);
            self::assertNotNull($existingById);
            self::assertInstanceOf(BriefReference::class, $existingById);
            self::assertEqualsIgnoringCase(self::NEW_NAME, $existingById->name);
        } finally {
            $this->rollbackTransaction();
        }
    }

    #[DataProvider('existingPersonDataProvider')]
    public function testRegisterExistingNameOrEmail(
        string $name,
        string $email,
    ): void {
        $this->beginTransaction();

        try {
            $personRepository = $this->context->get(PersonRepository::class);

            $existing = $personRepository->findByNameOrEmail($name, $email);
            self::assertCount(1, $existing);

            $result = $this->personService->register(
                $name,
                $email,
                'password'
            );

            self::assertInstanceOf(ApplicationError::class, $result);

            $existing = $personRepository->findByNameOrEmail($name, $email);
            self::assertCount(1, $existing);
        } finally {
            $this->rollbackTransaction();
        }
    }

    public static function existingPersonDataProvider(): array
    {
        return [
            'existing email' => [
                'Other name',
                self::ADMIN_EMAIL,
            ],
            'existing name' => [
                self::USER2_NAME,
                'some@example.com',
            ],
        ];
    }

}