<?php

namespace Chores\Service;

use Chores\ApplicationContext;
use Chores\Model\Person;
use Chores\Repository\PersonRepository;

readonly class PersonService
{
    private PersonRepository $personRepository;

    public function __construct(
        private ApplicationContext $context
    )
    {
        $this->personRepository = $this->context->get(PersonRepository::class);
    }

    public function findById(int $id): ?Person
    {
        return $this->personRepository->findById($id);
    }
}