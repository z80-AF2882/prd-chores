<?php

namespace Chores\Service;

use Chores\Model\BriefReference;
use Chores\Model\Person;
use Chores\Repository\PersonRepository;
use Chores\Repository\RevokedTokenRepository;
use Chores\Util\ApplicationContext;
use Chores\Util\ApplicationError;
use Chores\Util\Validator;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use stdClass;
use Throwable;

readonly class AuthService extends Service
{
    public function __construct(ApplicationContext $context)
    {
        parent::__construct($context);
    }

    public function hashPassword(string $passwordPlain): string
    {
        return password_hash($passwordPlain, PASSWORD_BCRYPT);
    }

    public function login(?string $username, ?string $password): string|ApplicationError
    {
        $validator = new Validator("Login failed");
        if ($username === null || $username === '') {
            $validator->addError("username", "Username is required");
        }
        if ($password === null || $password === '') {
            $validator->addError("password", "Password is required");
        }
        if ($validator->isErroneous()) {
            return $validator->getApplicationError();
        }
        assert($username !== null);
        assert($password !== null);

        $authData = $this->context->get(PersonRepository::class)->findAuthDataByEmail($username);
        if ($authData === null || !password_verify($password, $authData->password)) {
            $validator->addError("username", "Wrong username or password");
            $validator->addError("password", "Wrong username or password");
            return $validator->getApplicationError();
        } else {
            return $this->mintToken($authData->id);
        }
    }

    public function logout(string $token): bool
    {
        $decodedToken = $this->decodeToken($token);
        if ($decodedToken instanceof ApplicationError) {
            return false;
        }
        $this->context->get(RevokedTokenRepository::class)->insert($token, $decodedToken->exp);
        return true;
    }

    public function whoAmI(string $token): string
    {
        $decodedToken = $this->decodeToken($token);
        if ($decodedToken instanceof stdClass) {
            return $decodedToken->sub;
        }
        return "nobody";
    }

    public static function isAdmin(int|null $person): bool
    {
        if ($person === null) {
            return false;
        }

        return $person === 0;
    }

    // TODO this should not exist or be public
    public function mintToken(int $personId): string
    {
        $now = time();

        $payload = [
            'iss' => $this->context->config['jwt']['issuer'],
            'sub' => (string)$personId,
            'adm' => (string)$this->isAdmin($personId),
            'iat' => $now,
            'exp' => $now + $this->context->config['jwt']['expire'],
        ];

        return JWT::encode(
            $payload,
            $this->context->config['jwt']['secret'],
            $this->context->config['jwt']['algorithm'],
        );
    }

    public function decodeToken(string $token): stdClass|ApplicationError
    {
        try {
            $decoded = JWT::decode(
                $token,
                new Key(
                    $this->context->config['jwt']['secret'],
                    $this->context->config['jwt']['algorithm'],
                )
            );
            if ($this->extractSubjectId($decoded) === false) {
                return $this->invalidTokenError();
            }
            return $decoded;
        } catch (Throwable) {
            return $this->invalidTokenError();
        }
    }

    private function extractSubjectId(stdClass $decoded): int|false
    {
        if (!isset($decoded->sub)) {
            return false;
        }

        if (
            !is_int($decoded->sub)
            && !is_string($decoded->sub)
        ) {
            return false;
        }

        if (!ctype_digit((string)$decoded->sub)) {
            return false;
        }

        return (int)$decoded->sub;
    }

    /**
     * @param string $token
     * @return BriefReference<Person>|ApplicationError
     */
    public function authenticate(string $token): BriefReference|ApplicationError
    {
        if ($this->context->get(RevokedTokenRepository::class)->contains($token)) {
            return $this->invalidTokenError();
        }

        $decoded = $this->decodeToken($token);
        if ($decoded instanceof ApplicationError) {
            return $decoded;
        }

        $subjectId = $this->extractSubjectId($decoded);
        if ($subjectId === false) {
            return $this->invalidTokenError();
        }

        $briefPerson = $this->context->get(PersonRepository::class)->findById($subjectId);

        if ($briefPerson === null) {
            return $this->invalidTokenError();
        }

        return $briefPerson;
    }

    public function invalidTokenError(): ApplicationError
    {
        return new ApplicationError("Invalid Token", code: 401);
    }


}