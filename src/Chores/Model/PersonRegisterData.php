<?php

namespace Chores\Model;

readonly class PersonRegisterData
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $passwordPlain,
    )
    {
    }
}