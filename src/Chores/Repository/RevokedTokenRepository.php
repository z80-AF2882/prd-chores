<?php

namespace Chores\Repository;

class RevokedTokenRepository extends Repository
{
    public function insert(string $token, int $expiration): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO revoked_token (string, expiration) values (?, to_timestamp(?))");
        $stmt->execute([$token, $expiration]);
    }

    public function contains(string $token): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM revoked_token WHERE string = ?");
        $stmt->execute([$token]);
        return $stmt->fetchColumn() !== false;
    }

    public function deleteExpired(int $now): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM revoked_token WHERE expiration <= to_timestamp(?)");
        $stmt->execute([$now]);
    }
}