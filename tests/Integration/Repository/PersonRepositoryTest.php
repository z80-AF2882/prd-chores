<?php

namespace Chores\Tests\Integration\Repository;

use Chores\Model\Person;
use Chores\Repository\PersonRepository;
use Chores\Tests\Integration\IntegrationTestCase;

class PersonRepositoryTest extends IntegrationTestCase
{

    private PersonRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->context->get(PersonRepository::class);
    }

    public function testFindByIdCaseExisting(): void
    {
        $person = $this->repository->findById(0);
        self::assertNotNull($person);
        self::assertInstanceOf(Person::class, $person);
    }
}
