<?php

namespace Chores\Repository;

use Chores\Bean\PdoBean;
use Chores\Util\ApplicationContext;
use LogicException;
use PDO;
use ReflectionClass;

abstract class Repository
{
    protected readonly PdoBean $db;
    protected readonly PDO $pdo;

    public function __construct(
        protected readonly ApplicationContext $context
    ) {
        $this->db = $context->get(PdoBean::class);
        $this->pdo = $this->db->pdo;
    }

    /**
     * @template T
     * @param array<int, mixed> $params
     * @param callable(array<string, mixed>): T $mappingFunc
     * @return T|null
     */
    protected function fetchOne(
        string $query,
        array $params,
        callable $mappingFunc
    ): mixed {
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result === false) {
            return null;
        }
        return $mappingFunc($result);
    }

    /**
     * @template T
     * @param array<int, mixed> $params
     * @param callable(array<string, mixed>): T $mappingFunc
     * @return array<T>
     */
    protected function fetchAll(
        string $query,
        array $params,
        callable $mappingFunc
    ): array {
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            $mappingFunc,
            $rows
        );
    }

    /**
     * @param array<string, mixed> $row
     * @param class-string $class
     */
    protected function checkMapClass(array $row, string $class): void
    {
        $reflection = new ReflectionClass($class);

        $missing = [];

        foreach ($reflection->getProperties() as $property) {
            if ("modelClass" === $property->getName()) {
                continue;
            }
            $name = $property->getName();

            if (!array_key_exists($name, $row)) {
                $missing[] = $name;
            }
        }

        if ($missing) {
            throw new LogicException(
                sprintf(
                    'Missing properties for %s: %s',
                    $class,
                    implode(', ', $missing)
                )
            );
        }
    }
}