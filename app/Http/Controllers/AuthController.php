<?php

namespace App\Http\Controllers;

use App\Http\Resources\JugadorResource;
use App\Models\Jugador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function registro(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:30', 'unique:jugadores,nombre'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $jugador = Jugador::create([
            'nombre' => $datos['nombre'],
            'password' => $datos['password'],
            'rol' => Jugador::ROL_JUGADOR,
        ]);

        return response()->json([
            'jugador' => new JugadorResource($jugador),
            'token' => $jugador->createToken('api')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $jugador = Jugador::where('nombre', $datos['nombre'])->first();

        if (! $jugador || ! Hash::check($datos['password'], $jugador->password)) {
            return response()->json(['mensaje' => 'Nombre o contraseña incorrectos.'], 401);
        }

        return response()->json([
            'jugador' => new JugadorResource($jugador),
            'token' => $jugador->createToken('api')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }

    public function perfil(Request $request): JsonResource
    {
        return new JugadorResource($request->user()->conEstadisticas());
    }
}
