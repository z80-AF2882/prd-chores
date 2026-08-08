<?php

namespace Chores\Controller;

use Chores\ApplicationContext;
use Chores\Service\PersonService;

readonly class PersonController
{
    private PersonService $personService;

    public function __construct(
        private ApplicationContext $context
    ) {
        $this->personService = $this->context->get(PersonService::class);
    }

    public function get(int $id): void
    {
        $person = $this->personService->findById($id);

        if ($person === null) {
            http_response_code(404);
            header('Content-Type: application/json');

            echo json_encode([
                'error' => 'Person not found',
            ]);

            return;
        }

        http_response_code(200);
        header('Content-Type: application/json');

        echo json_encode([
            'id' => $person->id,
            'name' => $person->name,
            'email' => $person->email,
        ]);
    }

    public function create(): void
    {
        // read request body
        // $this->personService->create(...)
        // response...
    }

    public function delete(int $id): void
    {
        $this->personService->delete($id);

        // response...
    }
}