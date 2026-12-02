<?php

namespace App\Support;

use App\Models\Akun;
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
     * Sign the account out everywhere by removing its API tokens.
     */
    public static function cabutToken(int $idAkun): void
    {
        DB::table('personal_access_tokens')
            ->where('tokenable_type', Akun::class)
            ->where('tokenable_id', $idAkun)
            ->delete();
    }

    /**
     * Remove an account together with its tokens.
     */
    public static function hapus(int $idAkun): void
    {
        self::cabutToken($idAkun);

        DB::table('akun')->where('id_akun', $idAkun)->delete();
    }
}
