<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Shared account handling for the admin pages that create or remove users.
 */
class AdminAkun
{
    /**
     * Initial password given to every account an admin creates (the user is expected to change it).
     */
    public const PASSWORD_AWAL = 'password123';

    /**
     * Create an active account with the initial password and return its id.
     */
    public static function buat(string $role, string $username, string $email): int
    {
        return DB::table('akun')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make(self::PASSWORD_AWAL),
            'role' => $role,
            'is_aktif' => true,
        ]);
    }

    /**
     * Sign the account out everywhere by removing its database sessions.
     */
    public static function cabutSesi(int $idAkun): void
    {
        DB::table('sessions')
            ->where('user_id', $idAkun)
            ->delete();
    }

    /**
     * Remove an account together with its sessions.
     */
    public static function hapus(int $idAkun): void
    {
        self::cabutSesi($idAkun);

        DB::table('akun')->where('id_akun', $idAkun)->delete();
    }
}
