<?php

namespace Chores\Service;

use Chores\Model\BriefReference;
use Chores\Model\Person;
use Chores\Model\PersonRegisterData;
use Chores\Repository\PersonRepository;
use Chores\Util\ApplicationContext;
use Chores\Util\ApplicationError;
use Chores\Util\Validator;

readonly class PersonService extends Service
{
    private PersonRepository $personRepository;

    public function __construct(
        ApplicationContext $context
    )
    {
        parent::__construct($context);
        $this->personRepository = $this->context->get(PersonRepository::class);
    }

    /**
     * @param int $id
     * @return BriefReference<Person>|null
     */
    public function findById(int $id): ?BriefReference
    {
        return $this->personRepository->findById($id);
    }

    public static function registerValidate(Validator $validator, ?string $name, ?string $email, ?string $passwordPlain):PersonRegisterData|ApplicationError
    {
        if ($name === null || strlen($name) < 4) {
            $validator->addError('name', "Name too short.");
        } elseif (strlen($name) > 50) {
            $validator->addError('name', "Name too long.");
        }
        if ($name === null || !preg_match('/^[A-Za-z][A-Za-z0-9-]{1,63}$/', $name)) {
            $validator->addError(
                'name','Name must start with a letter and contain only letters, digits and hyphens.'
            );
        }
        if ($email === null || strlen($email) < 5) {
            $validator->addError('email', "Email too short.");
        } elseif (strlen($email) > 256) {
            $validator->addError('email', "Email too long.");
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $validator->addError('email', "Invalid email address.");
        }
        if ($passwordPlain === null || strlen($passwordPlain) < 6) {
            $validator->addError('password', "Password must have at least 6 characters.");
        }

        if ($validator->isErroneous()) {
            return $validator->getApplicationError();
        }

        assert($name !== null);
        assert($email !== null);
        assert($passwordPlain !== null);

        return new PersonRegisterData(
            name:$name,
            email:$email,
            passwordPlain:$passwordPlain
        );
    }


    public function register(?string $name, ?string $email, ?string $passwordPlain): int|ApplicationError
    {
        $validator = new Validator("Unable to register");
        $data = self::registerValidate($validator, $name, $email, $passwordPlain);
        if ($data instanceof ApplicationError) {
            return $data;
        }
        return $this->registerImpl($validator, $data);
    }

    private function registerImpl(Validator $validator, PersonRegisterData $data):int|ApplicationError
    {
        $duplicates = $this->personRepository->findByNameOrEmail($data->name, $data->email);
        if (count($duplicates) > 0) {
            $email_exists = false;
            $name_exists = false;
            foreach ($duplicates as $duplicate) {
                if (!strcasecmp($duplicate->name, $data->name)) {
                    $name_exists = true;
                }
                if (!strcasecmp($duplicate->email, $data->email)) {
                    $email_exists = true;
                }
            }
            if ($name_exists) {
                $validator->addError('name', "Name already exists.");
            }
            if ($email_exists) {
                $validator->addError('email', "Email already exists.");
            }
            if ($validator->isErroneous()) {
                return $validator->getApplicationError();
            }
        }

        $passwordHash = $this->context->get(AuthService::class)->hashPassword($data->passwordPlain);

        return $this->personRepository->insert($data->name, $data->email, $passwordHash);
    }
}