<?php

namespace Chores\Model;

final readonly class Person
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $email,
    ) {}
}