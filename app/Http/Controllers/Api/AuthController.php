<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        // Registrasi publik hanya untuk buyer. Seller dibuat oleh admin.
        $user = User::create($v + ['role' => 'buyer', 'is_active' => true]);

        return response()->json([
            'message' => 'Registrasi berhasil',
            'user' => $user,
            'token' => $user->createToken('sandar_auth_token')->plainTextToken,
        ], 201);
    }

    public function login(Request $request)
    {
        $v = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $v['email'])->first();

        if (!$user || !Hash::check($v['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }
        if (!$user->is_active) {
            return response()->json(['message' => 'Akun Anda dinonaktifkan. Hubungi admin kantin.'], 403);
        }

        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user,
            'token' => $user->createToken('sandar_auth_token')->plainTextToken,
        ]);
    }

    public function me(Request $request) { return response()->json(['user' => $request->user()]); }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil']);
    }
}