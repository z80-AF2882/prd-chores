<?php

namespace Chores\Model;

readonly class AuthData
{
    public function __construct(
        public int    $id,
        public string $password,
    )
    {
    }
}