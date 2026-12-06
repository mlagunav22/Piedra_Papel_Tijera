<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JugadorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'rol' => $this->rol,
            'partidas_jugadas' => $this->when(isset($this->partidas_jugadas), fn () => (int) $this->partidas_jugadas),
            'partidas_ganadas' => $this->when(isset($this->partidas_ganadas), fn () => (int) $this->partidas_ganadas),
            'creado' => $this->created_at?->toIso8601String(),
        ];
    }
}
