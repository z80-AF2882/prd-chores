<?php

namespace Chores\Tests\Integration\Repository;

use Chores\Repository\RevokedTokenRepository;
use Chores\Tests\Integration\IntegrationTestCase;

class RevokedTokenTest extends IntegrationTestCase
{
    private ?RevokedTokenRepository $revokedTokenRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->revokedTokenRepository = $this->context->get(RevokedTokenRepository::class);
    }

    public function testInsertAndContains(): void
    {
        $this->beginTransaction();
        try {
            $c = $this->revokedTokenRepository->contains("THIS_IS_TOKEN");
            self::assertFalse($c);
            $this->revokedTokenRepository->insert("THIS_IS_TOKEN", time());
            $c = $this->revokedTokenRepository->contains("THIS_IS_TOKEN");
            self::assertTrue($c);
        } finally {
            $this->rollbackTransaction();
        }
    }

    public function testDeleteExpired(): void
    {
        $this->beginTransaction();
        try {
            $tNow = 1786214438;
            $tPast = $tNow - 1;
            $tFuture = $tNow + 1;
            self::assertFalse($this->revokedTokenRepository->contains("TOKEN0"));
            self::assertFalse($this->revokedTokenRepository->contains("TOKEN1"));
            self::assertFalse($this->revokedTokenRepository->contains("TOKEN2"));
            $this->revokedTokenRepository->insert("TOKEN0", $tPast);
            $this->revokedTokenRepository->insert("TOKEN1", $tNow);
            $this->revokedTokenRepository->insert("TOKEN2", $tFuture);
            self::assertTrue($this->revokedTokenRepository->contains("TOKEN0"));
            self::assertTrue($this->revokedTokenRepository->contains("TOKEN1"));
            self::assertTrue($this->revokedTokenRepository->contains("TOKEN2"));
            $this->revokedTokenRepository->deleteExpired($tNow);
            self::assertFalse($this->revokedTokenRepository->contains("TOKEN0"));
            self::assertFalse($this->revokedTokenRepository->contains("TOKEN1"));
            self::assertTrue($this->revokedTokenRepository->contains("TOKEN2"));
            $this->revokedTokenRepository->deleteExpired($tNow + 10);
            self::assertFalse($this->revokedTokenRepository->contains("TOKEN2"));
        } finally {
            $this->rollbackTransaction();
        }
    }

}