<?php

namespace App\Models;

use App\Enums\Resultado;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partida extends Model
{
    use HasFactory;

    public const EN_CURSO = 'en_curso';
    public const FINALIZADA = 'finalizada';

    public const OPCIONES_MEJOR_DE = [1, 3, 5, 7];

    protected $table = 'partidas';

    protected $fillable = ['jugador_id', 'mejor_de', 'estado', 'ganador'];

    protected $casts = [
        'mejor_de' => 'integer',
    ];

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function rondas(): HasMany
    {
        return $this->hasMany(Ronda::class)->orderBy('id');
    }

    public function estaFinalizada(): bool
    {
        return $this->estado === self::FINALIZADA;
    }

    public function victoriasNecesarias(): int
    {
        return intdiv($this->mejor_de, 2) + 1;
    }

    public function victoriasDe(Resultado $quien): int
    {
        return $this->rondas()->where('resultado', $quien->value)->count();
    }
}
