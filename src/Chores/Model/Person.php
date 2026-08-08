<?php

namespace Chores\Model;

readonly class Person
{
    public function __construct(
        public int    $id,
        public string $name,
        public string $email,
        public string $password,
    )
    {
    }
}