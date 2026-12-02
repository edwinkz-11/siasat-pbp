<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Akun extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The table associated with the model.
     */
    protected $table = 'akun';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'id_akun';

    /**
     * Only created_at is stored on the akun table per the SRS schema.
     */
    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    /**
     * The column name of the password field used during authentication.
     */
    protected $authPasswordName = 'password_hash';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'password_hash',
        'role',
        'is_aktif',
        'last_login',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array{is_aktif: string, last_login: string, created_at: string, password_hash: string}
     */
    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'last_login' => 'datetime',
            'created_at' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    /**
     * Determine whether the account holds one of the allowed roles.
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
