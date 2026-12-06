<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Jugador extends Authenticatable
{
    use HasApiTokens, HasFactory;

    public const ROL_JUGADOR = 'jugador';
    public const ROL_ADMIN = 'admin';

    protected $table = 'jugadores';

    protected $fillable = ['nombre', 'password', 'rol'];

    protected $hidden = ['password'];

    protected $casts = [
        'password' => 'hashed',
    ];

    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }
}
