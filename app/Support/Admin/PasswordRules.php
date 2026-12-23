<?php

namespace App\Support\Admin;

use Closure;

final class PasswordRules
{
    /** @return array<int, string|Closure(string, mixed, Closure): void> */
    public static function newPassword(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', 'min:'.max(12, config()->integer('admin.password_min')),
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || strlen($value) > self::maximumBytes() || str_contains($value, chr(0))) {
                    $fail('The password exceeds the supported byte limit or contains an invalid character.');
                } elseif (preg_match('/^(?:password|letmein|qwerty|admin|1234567890)[0-9!@#$%]*$/iD', $value) === 1) {
                    $fail('Choose a stronger passphrase.');
                }
            },
        ];
    }

    public static function maximumBytes(): int
    {
        return config('hashing.driver', 'bcrypt') === 'bcrypt' ? 72 : 1024;
    }
}
