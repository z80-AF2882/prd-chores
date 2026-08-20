<?php

namespace Chores;

use ReflectionClass;

class ApplicationContext
{
    /** @var array<class-string, object> */
    private array $beans = [];

    public function __construct(
        public readonly array $config
    ) {
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function get(string $class): object
    {
        if (isset($this->beans[$class])) {
            return $this->beans[$class];
        }

        $bean = $this->create($class);

        $this->beans[$class] = $bean;

        return $bean;
    }

    private function create(string $class): object
    {
        $reflection = new ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw new RuntimeException(
                "Bean {$class} is not instantiable"
            );
        }

        return $reflection->newInstance($this);
    }

    public function isDev()
    {
        return $this->config['dev'] ?? false;
    }
}