<?php

namespace Chores\Repository;

use Chores\Model\AuthData;
use Chores\Model\BriefReference;
use Chores\Model\Person;
use Chores\Util\ApplicationContext;
use PDO;

/**
 * @extends ModelRepository<Person>
 */
final class PersonRepository extends ModelRepository
{

    public function __construct(ApplicationContext $context)
    {
        parent::__construct($context, Person::class);
    }

    /**
     * @param int $id
     * @return BriefReference<Person>|null
     */
    public function findById(int $id): ?BriefReference
    {
        return $this->fetchOne("
            SELECT person_id as id, name
            FROM person
            WHERE person_id = ?
        ", [$id], $this->mapToBriefReference(...));
    }

    /**
     * @param string $email
     * @return AuthData|null
     */
    public function findAuthDataByEmail(string $email): ?AuthData
    {
        return $this->fetchOne("
            SELECT person_id as id, password
            FROM person
            WHERE lower(email) = lower(?)
        ", [$email], $this->mapToAuthData(...));
    }

    /**
     * @param string $name
     * @param string $email
     * @return array<Person>
     */
    public function findByNameOrEmail(string $name, string $email): array
    {
        return $this->fetchAll("
            select person_id as id, name, email, password 
            from person 
            where lower(name) = lower(?) or lower(email) = lower(?)
        ", [$name, $email], $this->mapToPerson(...));
    }

    /**
     * @param string $name
     * @param string $email
     * @param string $passwordHash
     * @return int
     */
    public function insert(string $name, string $email, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO person(name, email, password)
            VALUES (lower(?), lower(?), ?)            
            RETURNING person_id
        ");

        $stmt->execute([
            $name,
            $email,
            $passwordHash
        ]);

        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r['person_id'];
    }

    /**
     * @param array<string, mixed> $row
     * @return Person
     */
    public function mapToPerson(array $row): Person
    {
        if ($this->context->isDev()) {
            self::checkMapClass($row, Person::class);
        }
        return new Person(
            id: (int)$row['id'],
            name: $row['name'],
            email: $row['email'],
            password: $row['password'],
        );
    }

    /**
     * @param array<string, mixed> $row
     * @return AuthData
     */
    public function mapToAuthData(array $row): AuthData
    {
        if ($this->context->isDev()) {
            self::checkMapClass($row, AuthData::class);
        }
        return new AuthData(
            id: (int)$row['id'],
            password: $row['password'],
        );
    }

}