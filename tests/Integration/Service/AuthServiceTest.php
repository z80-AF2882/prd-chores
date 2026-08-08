<?php

namespace Chores\Tests\Integration\Service;

use Chores\Model\ExistingPerson;
use Chores\Repository\RevokedTokenRepository;
use Chores\Service\AuthService;
use Chores\Tests\Integration\IntegrationTestCase;
use Chores\Util\ApplicationError;
use Firebase\JWT\JWT;

class AuthServiceTest extends IntegrationTestCase
{
    private ?AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = $this->context->get(AuthService::class);
    }

    public function testHashPassword()
    {
        $p1 = $this->authService->hashPassword("password");
        $p2 = $this->authService->hashPassword("password");
        self::assertNotSame($p1, $p2);
    }

    public function testLogin()
    {
        $result = $this->authService->login(self::ADMIN_EMAIL, self::ADMIN_PASSWORD);
        self:self::assertNotNull($result);
    }

    public function testLoginMissingParams()
    {
        $result = $this->authService->login(null, self::ADMIN_PASSWORD);
        self::assertInstanceOf(ApplicationError::class, $result);
        $result = $this->authService->login("", self::ADMIN_PASSWORD);
        self::assertInstanceOf(ApplicationError::class, $result);
        $result = $this->authService->login(self::ADMIN_EMAIL, null);
        self::assertInstanceOf(ApplicationError::class, $result);
        $result = $this->authService->login(self::ADMIN_EMAIL, "");
        self::assertInstanceOf(ApplicationError::class, $result);
        $result = $this->authService->login(null, "");
        self::assertInstanceOf(ApplicationError::class, $result);
    }

    public function testLoginBadPasswordOrUsername()
    {
        $r1 = $this->authService->login('admin@prdni.si', 'pass124');
        self::assertInstanceOf(ApplicationError::class, $r1);
        $r2 = $this->authService->login('root@prdni.si', 'pass123');
        self::assertInstanceOf(ApplicationError::class, $r2);
        self::assertSame($r1->message, $r2->message);
    }

    public function testLogout()
    {
        $this->beginTransaction();
        try {
            $token = $this->authService->login(self::USER1_EMAIL, self::USER1_PASSWORD);
            self::assertFalse($this->context->get(RevokedTokenRepository::class)->contains($token));
            $this->authService->logout($token);
            self::assertTrue($this->context->get(RevokedTokenRepository::class)->contains($token));
        } finally {
            $this->rollbackTransaction();
        }
    }

    public function testMintAndDecodeToken()
    {
        $tokenString = $this->authService->mintToken(self::USER1_ID);
        self::assertIsString($tokenString);
        $decodedToken = $this->authService->decodeToken($tokenString);
        self::assertNotInstanceOf(ApplicationError::class, $decodedToken);
        self::assertEquals(self::USER1_ID, $decodedToken->sub);
    }

    public function testDecodeBadTokenSubject()
    {
        $now = time();

        $payload = [
            'iss' => $this->context->config['jwt']['issuer'],
            'iat' => $now,
            'exp' => $now + $this->context->config['jwt']['expire'],
        ];

        $noSubjectToken = JWT::encode(
            $payload,
            $this->context->config['jwt']['secret'],
            $this->context->config['jwt']['algorithm'],
        );

        $decodedToken = $this->authService->decodeToken($noSubjectToken);
        self::assertInstanceOf(ApplicationError::class, $decodedToken);

        $payload = [
            'iss' => $this->context->config['jwt']['issuer'],
            'iat' => $now,
            'sub' => new \DateTime(),
            'exp' => $now + $this->context->config['jwt']['expire'],
        ];

        $wrongTypeToken = JWT::encode(
            $payload,
            $this->context->config['jwt']['secret'],
            $this->context->config['jwt']['algorithm'],
        );

        $decodedToken = $this->authService->decodeToken($wrongTypeToken);
        self::assertInstanceOf(ApplicationError::class, $decodedToken);

        $payload = [
            'iss' => $this->context->config['jwt']['issuer'],
            'iat' => $now,
            'sub' => 'seven',
            'exp' => $now + $this->context->config['jwt']['expire'],
        ];

        $badValueToken = JWT::encode(
            $payload,
            $this->context->config['jwt']['secret'],
            $this->context->config['jwt']['algorithm'],
        );

        $decodedToken = $this->authService->decodeToken($badValueToken);
        self::assertInstanceOf(ApplicationError::class, $decodedToken);

    }

    public function testDecodeBadToken()
    {
        $decodedToken = $this->authService->decodeToken("BAD_TOKEN");
        self::assertInstanceOf(ApplicationError::class, $decodedToken);
    }

    public function testAuthenticate()
    {
        $tokenString = $this->authService->mintToken(self::USER1_ID);
        $authPerson = $this->authService->authenticate($tokenString);
        self::assertSame(self::USER1_ID, $authPerson->id);
    }

    public function testAuthenticateEmpty()
    {
        $authPerson = $this->authService->authenticate('');
        self::assertInstanceOf(ApplicationError::class, $authPerson);
    }

    public function testAuthenticateBad()
    {
        $authPerson = $this->authService->authenticate($this->authService->mintToken(12345678));
        self::assertInstanceOf(ApplicationError::class, $authPerson);
        $authPerson = $this->authService->authenticate('BAD_TOKEN');
        self::assertInstanceOf(ApplicationError::class, $authPerson);
    }

    public function testAuthenticateLoggedOut()
    {
        $this->beginTransaction();
        try {
            $token = $this->authService->login(self::USER1_EMAIL, self::USER1_PASSWORD);
            $p = $this->authService->authenticate($token);
            self::assertSame(self::USER1_ID, $p->id);
            $this->authService->logout($token);
            $p = $this->authService->authenticate($token);
            self::assertInstanceOf(ApplicationError::class, $p);
        } finally {
            $this->rollbackTransaction();
        }
    }
}