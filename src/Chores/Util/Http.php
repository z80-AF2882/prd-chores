<?php

namespace Chores\Util;

use LogicException;

final class Http
{
    /**
     * @param mixed $data
     * @param bool $notFoundOnNull
     * @return void
     */
    public static function output(
        mixed $data = null,
        bool $notFoundOnNull = true
    ): void
    {
        if ($data instanceof ApplicationError) {
            self::outputError($data);
            return;
        }

        if ($data === null) {
            http_response_code($notFoundOnNull ? 204 : 404);
            return;
        }

        if (is_string($data)) {
            http_response_code(200);
            header('Content-Type: text/plain');

            echo $data;
            return;
        }

        self::outputJsonImpl($data, 200);
    }

    private static function outputJsonImpl(mixed $data, int $code): void
    {
        try {
            $result =  json_encode($data, JSON_THROW_ON_ERROR);
            http_response_code($code);
            header('Content-Type: application/json');
            echo $result;
        } catch (\JsonException $e) {
            throw new LogicException(previous: $e);
        }
    }


    /**
     * @param mixed $data
     * @return void
     */
    public static function outputEmpty(mixed $data = null): void
    {
        if ($data instanceof ApplicationError) {
            self::outputError($data);
        } else {
            http_response_code(204);
        }
    }

    /**
     * @param ApplicationError|string|null $err
     * @return void
     */
    public static function outputError(ApplicationError|string|null $err): void
    {
        if ($err instanceof ApplicationError) {
            $code = $err->code;
            $message = $err->message;
            $validationMessages = $err->validationMessages;
        } else {
            $code = 400;
            $message = $err ?? "Unknown error";
            $validationMessages = null;
        }
        self::outputErrorImpl($code, $message, $validationMessages);
    }

    /**
     * @return void
     */
    public static function outputBadRequestError(): void
    {
        self::outputErrorImpl(400, 'Bad request');
    }

    /**
     * @return void
     */
    public static function outputUnauthorizedError(): void
    {
        self::outputErrorImpl(401, 'Unauthorized');
    }

    /**
     * @return void
     */
    public static function outputForbiddenError(): void
    {
        self::outputErrorImpl(403, 'Forbidden');
    }

    /**
     * @return void
     */
    public static function outputNotFoundError(): void
    {
        self::outputErrorImpl(404, 'Not Found');
    }

    /**
     * @return void
     */
    public static function outputInternalServerError(): void
    {
        self::outputErrorImpl(500, 'Internal Server Error');
    }

    /**
     * @param int $code
     * @param string|null $message
     * @param array<string, array<int, string>>|null $validationMessages
     * @return void
     */
    private static function outputErrorImpl(int $code, ?string $message = null, ?array $validationMessages = null): void
    {
        $result = [];
        if (!empty($message)) {
            $result['message'] = $message;
        }
        if (!empty($validationMessages)) {
            $result['validationMessages'] = $validationMessages;
        }

        self::outputJsonImpl($result, $code);
    }
}