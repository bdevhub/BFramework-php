<?php

declare(strict_types=1);

namespace BFramework\Validation;

use BFramework\Database\Connection;
use BFramework\Foundation\Application;

class Validator
{
    /** @var array<string, string[]> */
    protected array $errors = [];

    /** @var array<string, mixed> */
    protected array $validated = [];

    protected bool $ran = false;

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     */
    public function __construct(
        protected array $data,
        protected array $rules,
        protected array $messages = []
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     */
    public static function make(array $data, array $rules, array $messages = []): self
    {
        return new self($data, $rules, $messages);
    }

    public function fails(): bool
    {
        $this->run();
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return !$this->fails();
    }

    /**
     * @return array<string, string[]>
     */
    public function errors(): array
    {
        $this->run();
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        $this->run();
        return $this->validated;
    }

    protected function run(): void
    {
        if ($this->ran) {
            return;
        }
        $this->ran = true;

        foreach ($this->rules as $field => $ruleSpec) {
            $rules = is_array($ruleSpec) ? $ruleSpec : explode('|', $ruleSpec);
            $rules = array_values(array_filter(array_map('trim', $rules)));

            $exists = array_key_exists($field, $this->data);
            $value = $exists ? $this->data[$field] : null;
            $isNullable = in_array('nullable', $rules, true);

            if ($isNullable && ($value === null || $value === '')) {
                $this->validated[$field] = $value;
                continue;
            }

            $fieldFailed = false;
            foreach ($rules as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }

                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                $error = $this->evaluateRule($field, $value, $name, $param);
                if ($error !== null) {
                    $customKey = "{$field}.{$name}";
                    $this->errors[$field][] = $this->messages[$customKey] ?? $error;
                    $fieldFailed = true;
                }
            }

            if (!$fieldFailed && $exists) {
                $this->validated[$field] = $value;
            }
        }
    }

    protected function evaluateRule(string $field, mixed $value, string $rule, ?string $param): ?string
    {
        $label = str_replace('_', ' ', $field);

        return match ($rule) {
            'required' => ($value === null || $value === '' || $value === [])
                ? "The {$label} field is required."
                : null,

            'string' => ($value !== null && !is_string($value))
                ? "The {$label} must be a string."
                : null,

            'numeric' => ($value !== null && $value !== '' && !is_numeric($value))
                ? "The {$label} must be a number."
                : null,

            'integer' => ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false)
                ? "The {$label} must be an integer."
                : null,

            'boolean' => ($value !== null && !in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true))
                ? "The {$label} field must be true or false."
                : null,

            'email' => ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false)
                ? "The {$label} must be a valid email address."
                : null,

            'min' => $this->checkMin($label, $value, (int) $param),
            'max' => $this->checkMax($label, $value, (int) $param),

            'confirmed' => (($this->data["{$field}_confirmation"] ?? null) !== $value)
                ? "The {$label} confirmation does not match."
                : null,

            'in' => ($value !== null && $value !== '' && !in_array((string) $value, explode(',', (string) $param), true))
                ? "The selected {$label} is invalid."
                : null,

            'unique' => $this->checkUnique($label, $field, $value, (string) $param),

            default => null,
        };
    }

    protected function checkMin(string $label, mixed $value, int $min): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value) && !is_string($value)) {
            return $value < $min ? "The {$label} must be at least {$min}." : null;
        }
        $length = is_array($value) ? count($value) : mb_strlen((string) $value);
        return $length < $min ? "The {$label} must be at least {$min} characters." : null;
    }

    protected function checkMax(string $label, mixed $value, int $max): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value) && !is_string($value)) {
            return $value > $max ? "The {$label} must not be greater than {$max}." : null;
        }
        $length = is_array($value) ? count($value) : mb_strlen((string) $value);
        return $length > $max ? "The {$label} must not exceed {$max} characters." : null;
    }

    protected function checkUnique(string $label, string $field, mixed $value, string $param): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $parts = explode(',', $param);
        $table = $parts[0] ?? '';
        $column = $parts[1] ?? $field;

        $app = Application::getInstance();
        if ($app === null || $table === '') {
            return null;
        }

        /** @var Connection $db */
        $db = $app->make('db');
        if ($db->table($table)->where($column, '=', $value)->exists()) {
            return "The {$label} has already been taken.";
        }

        return null;
    }
}
