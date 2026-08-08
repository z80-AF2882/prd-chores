<?php

namespace Chores\Bean;

final class AuthBean
{
    private ?int $personId = null;
    private bool $admin = false;
    private ?string $token;

    public function isAuthenticated(): bool
    {
        return $this->personId !== null;
    }

    public function isAdmin(): bool
    {
        return $this->admin;
    }

    public function isPerson(int $personId): bool
    {
        if ($this->personId === null) {
            return false;
        }
        return $personId == $this->personId;
    }


    public function set(int $personId, ?string $token = null): void
    {
        $this->personId = $personId;
        $this->admin = $personId == 0;
        $this->token = $token;
    }

    public function clear(): void
    {
        $this->personId = null;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }
}