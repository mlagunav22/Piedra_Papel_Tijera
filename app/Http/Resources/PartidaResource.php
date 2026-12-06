<?php

namespace App\Http\Resources;

use App\Enums\Resultado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartidaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mejor_de' => $this->mejor_de,
            'estado' => $this->estado,
            'ganador' => $this->ganador,
            'marcador' => [
                'jugador' => $this->victoriasDe(Resultado::Jugador),
                'maquina' => $this->victoriasDe(Resultado::Maquina),
            ],
            'rondas' => RondaResource::collection($this->whenLoaded('rondas')),
            'creada' => $this->created_at?->toIso8601String(),
        ];
    }
}
