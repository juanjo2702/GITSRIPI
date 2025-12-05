<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no autenticado. Inicie sesión nuevamente.',
            ], 401);
        }

        return response()->json([
            'user'              => $user,
            'password_changed'  => (bool) $user->password_changed_at,
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'usuario'   => 'required|string',
            'password'  => 'required|string',
        ]);

        // Ajusta a tu lógica de auth
        if (!Auth::attempt(['usuario' => $request->usuario, 'password' => $request->password])) {
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }

        /** @var \App\Models\Usuario $user */
        $user = Auth::user();

        // Genera token (Sanctum como ejemplo)
        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token'             => $token,
            'user'              => $user,
            'password_changed'  => (bool) $user->password_changed_at,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Sesión cerrada']);
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password'      => 'required|string',
            'password'              => 'required|string|min:6|confirmed',
        ]);

        /** @var \App\Models\Usuario $user */
        $user = $request->user();

        // Verificar que el usuario exista
        if (!$user) {
            return response()->json([
                'message' => 'Usuario no autenticado. Inicie sesión nuevamente.'
            ], 401);
        }

        // Validar la contraseña actual
        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'La contraseña actual es incorrecta'
            ], 422);
        }

        // Actualizar contraseña
        $user->password = Hash::make($validated['password']);
        $user->password_changed_at = now();
        $user->save();

        return response()->json([
            'message'            => 'Contraseña actualizada',
            'user'               => $user,
            'password_changed'   => true,
        ]);
    }
}
