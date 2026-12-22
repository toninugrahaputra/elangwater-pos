<?php

namespace App\Support;

/**
 * Aturan kata sandi yang dipakai bersama: ganti kata sandi sendiri dan seeder superadmin awal.
 * Panjang minimum untuk akun yang dibuat admin tetap diatur di FormRequest masing-masing.
 */
class PasswordPolicy
{
    public const MIN_LENGTH = 8;

    /** Batas bcrypt: byte setelah ke-72 diabaikan diam-diam, jadi lebih panjang dari ini ditolak. */
    public const MAX_LENGTH = 72;

    private const WEAK = [
        'password', 'password1', 'password123', 'passw0rd', 'admin123', 'admin12345', 'qwerty123',
        'qwertyui', 'qwertyuiop', '12345678', '123456789', '1234567890', 'iloveyou1',
    ];

    public static function isWeak(string $password): bool
    {
        return in_array(mb_strtolower($password), self::WEAK, true);
    }
}
