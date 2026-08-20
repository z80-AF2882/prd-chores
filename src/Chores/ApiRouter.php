<?php

namespace Chores;

use Chores\Controller\PersonController;

readonly class ApiRouter
{
    private const ROUTES = [
        ['GET',  '#^/api/person/(\d+)$#',       PersonController::class, 'get'],
        ['POST', '#^/api/person$#',             PersonController::class, 'create'],
    ];

    private string $apiPath;

    public function __construct(
        private ApplicationContext $context
    ) {
        $this->apiPath = $this->context->config['apiPath'] ?? '/api/';
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        if (!str_starts_with($path, $this->apiPath)) {
            $this->notFound($method, $path);
        }
        $path = substr($path, strlen($this->apiPath));

        foreach (self::ROUTES as [$routeMethod, $pattern, $controllerClass, $action]) {
            if ($method !== $routeMethod) {
                continue;
            }

            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }

            $controller = $this->context->get($controllerClass);

            array_shift($matches);

            $controller->$action(...$matches);

            return;
        }

        $this->notFound($method, $path);
    }

    private function notFound(string $method, string $path): void
    {
        http_response_code(404);
        header('Content-Type: application/json');
        $data = [
            'error' => 'Not found',
        ];
        if ($this->context->isDev()) {
            $data['method'] = $method;
            $data['path'] = $path;
        }

        echo json_encode($data);
    }
}