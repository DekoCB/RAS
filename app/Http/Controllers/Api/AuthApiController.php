<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Estudiante;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dni' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('dni', trim($data['dni']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'DNI o contraseña incorrectos.'], 422);
        }

        $token = $user->createToken($data['device_name'] ?? 'flutter_ras')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    private function userPayload(User $user): array
    {
        $estudiante = Estudiante::where('user_id', $user->id)->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'dni' => $user->dni,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values(),
            'estudiante_id' => $estudiante?->id,
        ];
    }
}
