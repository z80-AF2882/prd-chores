<?php

namespace Chores\Controller;

use Chores\Service\PersonService;
use Chores\Util\ApplicationContext;
use Chores\Util\Http;

readonly class PersonController extends Controller
{
    private PersonService $personService;

    public function __construct(ApplicationContext $context)
    {
        parent::__construct($context);
        $this->personService = $context->get(PersonService::class);
    }

    public function get(int $id): void
    {
        if (!($this->auth->isAdmin() || $this->auth->isPerson($id))) {
            Http::outputForbiddenError();
            return;
        }
        $person = $this->personService->findById($id);

        Http::output($person, notFoundOnNull: false);
    }

    /**
     * @param array<string, mixed> $data
     * @return void
     */
    public function register(array $data): void
    {
        $name = $data['name'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        $result = $this->personService->register($name, $email, $password);
        Http::outputEmpty($result);
    }
}