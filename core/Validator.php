<?php

declare(strict_types=1);

final class Validator
{
    private const MAX_PASSWORD_BYTES = 72;

    private array $errors = [];

    public function requiredString(
        mixed $value,
        string $label,
        int $minimumLength,
        int $maximumLength,
        bool $trim = true
    ): ?string {
        if (!is_string($value)) {
            $this->errors[] = $label . ' is required.';
            return null;
        }

        $cleanValue = $trim ? trim($value) : $value;
        $length = $this->length($cleanValue);

        if ($length === null) {
            $this->errors[] = $label . ' contains invalid characters.';
            return null;
        }

        if ($length < $minimumLength || $length > $maximumLength) {
            $this->errors[] = sprintf(
                '%s must be between %d and %d characters.',
                $label,
                $minimumLength,
                $maximumLength
            );
            return null;
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $cleanValue) === 1) {
            $this->errors[] = $label . ' contains invalid characters.';
            return null;
        }

        return $cleanValue;
    }

    public function email(mixed $value): ?string
    {
        $email = $this->requiredString($value, 'Email address', 3, 255);
        if ($email === null) {
            return null;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[] = 'Enter a valid email address.';
            return null;
        }

        return strtolower($email);
    }

    public function password(mixed $value, int $minimumLength = 8): ?string
    {
        $password = $this->requiredString(
            $value,
            'Password',
            $minimumLength,
            128,
            false
        );

        if ($password !== null && strlen($password) > self::MAX_PASSWORD_BYTES) {
            $this->errors[] = 'Password cannot exceed 72 bytes.';
            return null;
        }

        return $password;
    }

    public function mustMatch(mixed $value, mixed $confirmation, string $label): void
    {
        if (!is_string($value) || !is_string($confirmation) || $value !== $confirmation) {
            $this->errors[] = $label . ' values do not match.';
        }
    }

    public function firstError(): ?string
    {
        return $this->errors[0] ?? null;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    private function length(string $value): ?int
    {
        $matches = [];
        $result = preg_match_all('/./us', $value, $matches);

        return $result === false ? null : $result;
    }
}
