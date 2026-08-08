<?php

namespace Chores\Util;

use LogicException;

class Validator
{
    /** @var array<string, list<string>> */
    private array $validationMessages;

    /**
     * @param string $message
     */
    public function __construct(private readonly string $message = "Validation failed.")
    {
        $this->validationMessages = [];
    }

    /**
     * @return bool
     */
    public function isErroneous(): bool
    {
        return !empty($this->validationMessages);
    }

    /**
     * @param string $field
     * @param string $message
     * @return void
     */
    public function addError(string $field, string $message): void
    {
        if (!$field) {
            throw new LogicException("Field cannot be empty.");
        }
        if (!$message) {
            throw new LogicException("Message cannot be empty.");
        }
        $this->validationMessages[$field][] = $message;

    }

    /**
     * @param string|null $message
     * @return ApplicationError
     */
    public function getApplicationError(?string $message = null):ApplicationError
    {
        if (!$this->isErroneous()) throw new \LogicException("Validator contains no errors.");
        return new ApplicationError($message ?? $this->message, $this->validationMessages, 400);
    }
}