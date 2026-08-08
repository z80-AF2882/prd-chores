<?php

namespace Chores\Script;

use Chores\Bean\AuthBean;
use Chores\Controller\PersonController;
use Chores\Model\ApiRouterEntry;
use Chores\Service\AuthService;
use Chores\Util\ApplicationContext;
use Chores\Util\ApplicationError;
use Chores\Util\Http;
use JsonException;


readonly class ApiRouter
{
    /**
     * @var array<int, ApiRouterEntry<mixed>>
     */
    private array $routes;
    private string $apiPath;

    public function __construct(
        private ApplicationContext $context
    )
    {
        $this->apiPath = $this->context->config['apiPath'] ?? '/api/';
        $this->routes = [
            new ApiRouterEntry('GET', '#^/api/person/(\d+)$#', PersonController::class, 'get'),
            new ApiRouterEntry('POST', '#^/api/person$#', PersonController::class, 'register', decodeJson: true, restrictToAuthenticated: false),
        ];
    }

    public function dispatch(): void
    {
        try {
            $this->dispatchImpl();
        } catch (\Throwable $exception) {
            if ($this->context->isDev()) {
                error_log((string)$exception);
            }
            Http::outputInternalServerError();
        }
    }

    private function dispatchImpl(): void
    {
        $bearerToken = $this->getBearerToken();
        if ($bearerToken === false) {
            Http::outputUnauthorizedError();
            return;
        }

        if (empty($bearerToken)) {
            $this->context->get(AuthBean::class)->clear();
            $authenticated = false;
        } else {
            $auth_person = $this->context->get(AuthService::class)->authenticate($bearerToken);
            if ($auth_person instanceof ApplicationError) {
                Http::outputError($auth_person);
                return;
            }
            $this->context->get(AuthBean::class)->set($auth_person->id, token: $bearerToken);
            $authenticated = true;
        }

        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if (!$path) {
            Http::outputNotFoundError();
            return;
        }
        if (!str_starts_with($path, $this->apiPath)) {
            Http::outputNotFoundError();
            return;
        }
        $path = substr($path, strlen($this->apiPath));

        foreach ($this->routes as $route) {
            $routeMethod = $route->method;
            $pattern = $route->pattern;
            $controllerClass = $route->controllerClass;
            $action = $route->controllerMethod;
            $decodeJson = $route->decodeJson;
            $restrictToAuthenticated = $route->restrictToAuthenticated;

            if ($method !== $routeMethod) {
                continue;
            }

            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }

            if ($restrictToAuthenticated !== null) {
                if ($restrictToAuthenticated && !$authenticated) {
                    Http::outputUnauthorizedError();
                    return;
                }
                if (!$restrictToAuthenticated && $authenticated) {
                    Http::outputError("You are already authenticated.");
                    return;
                }
            }

            if ($decodeJson) {
                $content = file_get_contents('php://input');
                if ($content === false) {
                    Http::outputBadRequestError();
                    return;
                }
                try {
                    $decodedJson = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
                } catch (JsonException $e) {
                    Http::outputBadRequestError();
                    return;
                }
            }

            $controller = $this->context->get($controllerClass);

            array_shift($matches);


            if ($decodeJson) {
                if (!$decodedJson) {
                    Http::outputError("Bad input.");
                    return;
                }
                $controller->$action($decodedJson, ...$matches);
            } else {
                $controller->$action(...$matches);
            }

            return;
        }

        Http::outputNotFoundError();
    }


    private function getBearerToken(): string|null|false
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if ($header === '') {
            return null;
        }

        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return false;
        }

        return $matches[1];
    }
}