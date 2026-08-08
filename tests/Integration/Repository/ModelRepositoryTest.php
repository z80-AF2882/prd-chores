<?php

namespace Chores\Tests\Integration\Repository;

use Chores\Model\BriefReference;
use Chores\Model\Person;
use Chores\Repository\ModelRepository;
use Chores\Tests\Integration\IntegrationTestCase;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;

class ModelRepositoryTest extends IntegrationTestCase
{
    private ModelRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new ModelRepository($this->context, Person::class);
    }

    public function testMapToBriefReference(): void
    {
        $ref = $this->repository->mapToBriefReference([
            "id" => self::USER1_ID,
            "name" => self::USER2_EMAIL,
        ]);
        self::assertInstanceOf(BriefReference::class, $ref);
        self::assertSame(self::USER1_ID, $ref->id);
        self::assertSame(self::USER2_EMAIL, $ref->name);
    }

    public static function missingDataMapToBriefReferenceDataProvider(): array
    {
        return [
            "missing id" => [
                null,
                self::USER1_NAME

            ],
            "missing name" => [
                self::USER1_ID,
                null
            ]
        ];
    }

    #[DataProvider("missingDataMapToBriefReferenceDataProvider")]
    public function testMapToBriefReferenceMissingData($id, $name): void
    {
        $this->expectException(LogicException::class);
        $data = [];
        if ($id !== null) $data["id"] = $id;
        if ($name !== null) $data["name"] = $name;
        $this->repository->mapToBriefReference($data);
    }

    public function testMapToBriefNull(): void
    {
        self::expectException(LogicException::class);
        self::assertNull($this->repository->mapToBriefReference([]));
    }
}