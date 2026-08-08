<?php

namespace Chores\Controller;

use Chores\Service\AuthService;
use Chores\Util\ApplicationContext;
use Chores\Util\ApplicationError;
use Chores\Util\Http;
use stdClass;

readonly class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(ApplicationContext $context)
    {
        parent::__construct($context);
        $this->authService = $context->get(AuthService::class);
    }

    public function login(): void
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (!preg_match('/^Basic\s+(.+)$/i', $header, $matches)) {
            Http::outputUnauthorizedError();
            return;
        }

        $decoded = base64_decode($matches[1], true);

        if ($decoded === false || !str_contains($decoded, ':')) {
            Http::outputUnauthorizedError();
            return;
        }

        [$username, $password] = explode(':', $decoded, 2);

        $token = $this->authService->login($username, $password);

        if ($token instanceof ApplicationError) {
            Http::outputError($token);
            return;
        }
        $wrappedJwt = [
            "token" => $token,
            "success" => true,
        ];
        Http::output($wrappedJwt);
    }

    public function logout():void
    {
        $token = $this->auth->getToken();
        if ($token !== null) {
            $this->authService->logout($token);
        }

        Http::outputEmpty();
    }
}