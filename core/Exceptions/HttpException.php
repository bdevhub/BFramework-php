<?php

declare(strict_types=1);

namespace BFramework\Exceptions;

use RuntimeException;
use Throwable;

class HttpException extends RuntimeException
{
    public function __construct(
        protected int $statusCode,
        string $message = '',
        ?Throwable $previous = null
    ) {
        parent::__construct($message !== '' ? $message : $this->defaultMessage($statusCode), 0, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    protected function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            419 => 'Page Expired (CSRF Token Mismatch)',
            422 => 'Unprocessable Entity',
            500 => 'Internal Server Error',
            default => 'HTTP Error',
        };
    }
}
