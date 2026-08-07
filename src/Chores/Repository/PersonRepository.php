<?php

namespace Chores\Repository;

use Chores\Model\Person;
use PDO;

final class PersonRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findById(int $id): ?Person
    {
        $stmt = $this->pdo->prepare("
            SELECT person_id, name, email
            FROM person
            WHERE person_id = ?
        ");

        $stmt->execute([$id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->map($row) : null;
    }

    /**
     * @return Person[]
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query("
            SELECT person_id, name, email
            FROM person
            ORDER BY name
        ");

        return array_map(
            fn(array $row) => $this->map($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function insert(string $name, string $email): Person
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO person(name, email)
            VALUES (?, ?)
            RETURNING person_id, name, email
        ");

        $stmt->execute([
            $name,
            $email,
        ]);

        return $this->map($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function update(Person $person): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE person
            SET
                name = ?,
                email = ?
            WHERE person_id = ?
        ");

        $stmt->execute([
            $person->name,
            $person->email,
            $person->id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM person
            WHERE person_id = ?
        ");

        $stmt->execute([$id]);
    }

    private function map(array $row): Person
    {
        return new Person(
            id: (int)$row['person_id'],
            name: $row['name'],
            email: $row['email'],
        );
    }
}