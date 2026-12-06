<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    public function partidas(): HasMany
    {
        return $this->hasMany(Partida::class);
    }

    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    public static function estadisticas(): array
    {
        return [
            'partidas as partidas_jugadas' => fn (Builder $q) => $q->where('estado', Partida::FINALIZADA),
            'partidas as partidas_ganadas' => fn (Builder $q) => $q->where('ganador', 'jugador'),
        ];
    }

    public function conEstadisticas(): static
    {
        return $this->loadCount(self::estadisticas());
    }
}
