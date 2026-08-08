<?php

namespace Chores\Util;

readonly class ApplicationError
{
    /**
     * @param string|null $message
     * @param array<string, array<int, string>>|null $validationMessages
     * @param int $code
     */
    public function __construct(public ?string $message = null, public ?array $validationMessages = null, public int $code = 400)
    {
    }
}