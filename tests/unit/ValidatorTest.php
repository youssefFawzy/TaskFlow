<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/core/Validator.php';

return [
    [
        'id' => 'VAL-001',
        'class' => 'Validator::email',
        'scenario' => 'Valid email is trimmed and normalized to lowercase',
        'input' => "'  USER.Name@Example.COM  '",
        'expected' => "'user.name@example.com', no errors",
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->email('  USER.Name@Example.COM  ') === 'user.name@example.com'
                && !$validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-002',
        'class' => 'Validator::email',
        'scenario' => 'Malformed email is rejected',
        'input' => "'person@'",
        'expected' => 'null with validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->email('person@') === null && $validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-003',
        'class' => 'Validator::email',
        'scenario' => 'Non-string email is rejected',
        'input' => 'integer 42',
        'expected' => 'null with validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->email(42) === null && $validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-004',
        'class' => 'Validator::requiredString',
        'scenario' => 'Empty required value is rejected',
        'input' => "string containing spaces; trim enabled",
        'expected' => 'null with validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->requiredString('   ', 'Name', 1, 100) === null
                && $validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-005',
        'class' => 'Validator::requiredString',
        'scenario' => 'Maximum allowed string length is accepted',
        'input' => '100 ASCII characters; range 1..100',
        'expected' => '100-character value, no errors',
        'run' => static function (): bool {
            $validator = new Validator();
            $value = str_repeat('a', 100);
            return $validator->requiredString($value, 'Name', 1, 100) === $value
                && !$validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-006',
        'class' => 'Validator::requiredString',
        'scenario' => 'Value one character above maximum is rejected',
        'input' => '101 ASCII characters; maximum 100',
        'expected' => 'null with validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->requiredString(str_repeat('a', 101), 'Name', 1, 100) === null
                && $validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-007',
        'class' => 'Validator::requiredString',
        'scenario' => 'Unicode length is measured in characters',
        'input' => "'ééé' with range 3..3",
        'expected' => 'value accepted, no errors',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->requiredString('ééé', 'Name', 3, 3) === 'ééé'
                && !$validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-008',
        'class' => 'Validator::requiredString',
        'scenario' => 'Malformed UTF-8 is rejected',
        'input' => "invalid byte sequence '\\xC3'",
        'expected' => 'null with validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->requiredString("\xC3", 'Name', 1, 10) === null
                && $validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-009',
        'class' => 'Validator::password',
        'scenario' => 'Password at minimum length is accepted',
        'input' => "'12345678' (8 characters)",
        'expected' => 'password returned, no errors',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->password('12345678') === '12345678'
                && !$validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-010',
        'class' => 'Validator::password',
        'scenario' => 'Password below minimum length is rejected',
        'input' => "'1234567' (7 characters)",
        'expected' => 'null with validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->password('1234567') === null && $validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-011',
        'class' => 'Validator::password',
        'scenario' => 'Password at bcrypt byte limit is accepted',
        'input' => '72 ASCII bytes',
        'expected' => 'password returned, no errors',
        'run' => static function (): bool {
            $validator = new Validator();
            $password = str_repeat('p', 72);
            return $validator->password($password) === $password && !$validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-012',
        'class' => 'Validator::password',
        'scenario' => 'Password above bcrypt byte limit is rejected',
        'input' => '73 ASCII bytes',
        'expected' => 'null with validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            return $validator->password(str_repeat('p', 73)) === null
                && $validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-013',
        'class' => 'Validator::mustMatch',
        'scenario' => 'Matching password confirmation is accepted',
        'input' => "'StrongPass1!' and identical confirmation",
        'expected' => 'no validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            $validator->mustMatch('StrongPass1!', 'StrongPass1!', 'Password');
            return !$validator->hasErrors();
        },
    ],
    [
        'id' => 'VAL-014',
        'class' => 'Validator::mustMatch',
        'scenario' => 'Mismatched password confirmation is rejected',
        'input' => "'StrongPass1!' and 'StrongPass2!'",
        'expected' => 'validation error',
        'run' => static function (): bool {
            $validator = new Validator();
            $validator->mustMatch('StrongPass1!', 'StrongPass2!', 'Password');
            return $validator->hasErrors();
        },
    ],
];
