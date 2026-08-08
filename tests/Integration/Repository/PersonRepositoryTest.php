<?php

namespace Chores\Tests\Integration\Repository;

use Chores\Model\AuthData;
use Chores\Model\BriefReference;
use Chores\Repository\PersonRepository;
use Chores\Tests\Integration\IntegrationTestCase;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;

class PersonRepositoryTest extends IntegrationTestCase
{

    private PersonRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->context->get(PersonRepository::class);
    }

    public function testFindById(): void
    {
        $person = $this->repository->findById(0);
        self::assertNotNull($person);
        self::assertInstanceOf(BriefReference::class, $person);
        self::assertObjectNotHasProperty('password', $person);
    }

    public function testFindByIdNotExisting(): void
    {
        $person = $this->repository->findById(-1);
        self::assertNull($person);
    }

    public static function existingIdAndEmailDataProvider(): array
    {
        return [
            "admin upper" => [ self::ADMIN_ID, strtoupper(self::ADMIN_EMAIL) ],
            "admin lower" => [ self::ADMIN_ID, strtoupper(self::ADMIN_EMAIL) ],
            "user1"  => [ self::USER1_ID, self::USER1_EMAIL ],
            "user2"  => [ self::USER2_ID, self::USER2_EMAIL ],
        ];
    }

    #[DataProvider("existingIdAndEmailDataProvider")]
    public function testFindAuthDataByEmail($id, $email): void
    {
        $authDataLower = $this->repository->findAuthDataByEmail($email);
        self::assertNotNull($authDataLower);
        self::assertInstanceOf(AuthData::class, $authDataLower);
        self::assertSame($id, $authDataLower->id);
        self::assertNotEmpty($authDataLower->password);
    }

    public function testFindByEmailNonExisting(): void
    {
        $person = $this->repository->findAuthDataByEmail('no@example.com');
        self::assertNull($person);
    }

    public function testFindByNameOrEmail(): void
    {
        $rows = $this->repository->findByNameOrEmail('', '');
        self::assertCount(0, $rows);
        $rows = $this->repository->findByNameOrEmail(self::ADMIN_NAME, '');
        self::assertCount(1, $rows);
        self::assertSame(self::ADMIN_ID, $rows[0]->id);
        $rows = $this->repository->findByNameOrEmail('', self::ADMIN_EMAIL);
        self::assertCount(1, $rows);
        self::assertSame(self::ADMIN_ID, $rows[0]->id);
        $rows = $this->repository->findByNameOrEmail(self::ADMIN_NAME, self::ADMIN_EMAIL);
        self::assertCount(1, $rows);
        self::assertSame(self::ADMIN_ID, $rows[0]->id);
        $rows = $this->repository->findByNameOrEmail(self::ADMIN_NAME, self::USER1_EMAIL);
        self::assertCount(2, $rows);
        $rows = $this->repository->findByNameOrEmail(self::ADMIN_NAME, self::USER1_NAME);
        self::assertCount(1, $rows);
    }

    public function testInsert(): void
    {
        $this->beginTransaction();
        try {
            $dummyHash = "HashHash";
            $nonExistingPerson = $this->repository->findAuthDataByEmail(self::NEW_EMAIL);
            self::assertNull($nonExistingPerson);
            $newPersonId = $this->repository->insert(self::NEW_NAME, self::NEW_EMAIL, $dummyHash);
            self::assertNotNull($newPersonId);
            self::assertIsInt($newPersonId);
            $existingPerson = $this->repository->findAuthDataByEmail(self::NEW_EMAIL);
            self::assertNotNull($existingPerson);
            self::assertInstanceOf(AuthData::class, $existingPerson);
            self::assertSame($newPersonId, $existingPerson->id);
            self::assertSame($dummyHash, $existingPerson->password);
        } finally {
            $this->rollbackTransaction();
        }
    }

    public static function missingMapperDataProvider(): array
    {
        return [
            "missing id" => [
                null,
                self::USER1_NAME,
                self::USER1_EMAIL,
                self::USER1_PASSWORD,
            ],
            "missing name" => [
                self::USER1_ID,
                null,
                self::USER1_EMAIL,
                self::USER1_PASSWORD,
            ],
            "missing email" => [
                self::USER1_ID,
                self::USER1_NAME,
                null,
                self::USER1_PASSWORD,
            ],
            "missing password" => [
                self::USER1_ID,
                self::USER1_NAME,
                self::USER1_EMAIL,
                null,
            ]
        ];
    }

    #[DataProvider("missingMapperDataProvider")]
    public function testMapPersonMissing($id, $name, $email, $password): void
    {
        $this->expectException(LogicException::class);
        $data = [];
        if ($id !== null) $data["id"] = $id;
        if ($name !== null) $data["name"] = $name;
        if ($email !== null) $data["email"] = $email;
        if ($password !== null) $data["password"] = $password;
        $this->repository->mapToPerson($data);
    }

    public function testMapPersonNull(): void
    {
        self::expectException(LogicException::class);
        self::assertNull($this->repository->mapToPerson([]));
    }
}
