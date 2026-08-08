<?php

namespace Chores\Model;

/**
 * @template CONTROLLER
 */
final readonly class ApiRouterEntry
{
    public ?bool $restrictToAuthenticated;
    public bool $decodeJson;

    public function __construct(
        public string $method,
        public string $pattern,
        /** @var class-string<CONTROLLER> */
        public string $controllerClass,
        public string $controllerMethod,
        ?bool         $decodeJson = null,
        ?bool         $restrictToAuthenticated = true
    )
    {
        $this->decodeJson = $decodeJson ?? (strcasecmp($this->method, 'POST') == 0);
        $this->restrictToAuthenticated = $restrictToAuthenticated;
    }
}