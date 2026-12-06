<?php

namespace App\Http\Controllers;

use App\Http\Resources\JugadorResource;
use App\Models\Jugador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class JugadorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->esAdmin(), 403, 'Solo un administrador puede ver todos los jugadores.');

        return JugadorResource::collection(Jugador::orderBy('nombre')->get());
    }

    public function show(Request $request, Jugador $jugador): JugadorResource
    {
        $this->permitirAPropioOAdmin($request, $jugador);

        return new JugadorResource($jugador->conEstadisticas());
    }

    public function update(Request $request, Jugador $jugador): JugadorResource
    {
        $this->permitirAPropioOAdmin($request, $jugador);

        $datos = $request->validate([
            'nombre' => ['sometimes', 'string', 'min:3', 'max:30', Rule::unique('jugadores', 'nombre')->ignore($jugador->id)],
            'password' => ['sometimes', 'string', 'min:6', 'max:100'],
            'rol' => ['sometimes', Rule::in([Jugador::ROL_JUGADOR, Jugador::ROL_ADMIN])],
        ]);

        if (isset($datos['rol']) && ! $request->user()->esAdmin()) {
            abort(403, 'Solo un administrador puede cambiar el rol.');
        }

        $jugador->update($datos);

        return new JugadorResource($jugador);
    }

    public function destroy(Request $request, Jugador $jugador): JsonResponse
    {
        $this->permitirAPropioOAdmin($request, $jugador);

        $jugador->tokens()->delete();
        $jugador->delete();

        return response()->json(['mensaje' => 'Jugador eliminado.']);
    }

    private function permitirAPropioOAdmin(Request $request, Jugador $jugador): void
    {
        $usuario = $request->user();

        abort_unless(
            $usuario->esAdmin() || $usuario->is($jugador),
            403,
            'No tienes permiso para esta acción.'
        );
    }
}
