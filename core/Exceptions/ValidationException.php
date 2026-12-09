<?php

declare(strict_types=1);

namespace BFramework\Exceptions;

use RuntimeException;

class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string[]> $errors
     * @param array<string, mixed> $oldInput
     */
    public function __construct(
        protected array $errors,
        protected array $oldInput = [],
        string $message = 'The given data was invalid.'
    ) {
        parent::__construct($message, 422);
    }

    /**
     * @return array<string, string[]>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function oldInput(): array
    {
        return $this->oldInput;
    }
}
