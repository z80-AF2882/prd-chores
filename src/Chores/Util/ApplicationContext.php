<?php

namespace Chores\Util;

use LogicException;
use ReflectionClass;

class ApplicationContext
{
    /** @var array<class-string, object> */
    private array $beans = [];

    public function __construct(
        /** @var array<string, mixed> */
        public readonly array $config
    )
    {
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function get(string $class): object
    {
        if (isset($this->beans[$class])) {
            $existingBean = $this->beans[$class];
            assert($existingBean instanceof $class);
            return $existingBean;
        }

        $newBean = $this->create($class);
        assert($newBean instanceof $class);

        $this->beans[$class] = $newBean;

        return $newBean;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     * @throws \ReflectionException
     */
    private function create(string $class): object
    {
        $reflection = new ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw new LogicException("Bean {$class} is not instantiable");
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
            return $reflection->newInstance();
        }

        if ($constructor->getNumberOfParameters() === 1) {
            return $reflection->newInstance($this);
        }

        throw new LogicException("Bean {$class} has unsupported constructor");
    }

    public function isDev(): bool
    {
        return $this->config['dev'] ?? false;
    }
}