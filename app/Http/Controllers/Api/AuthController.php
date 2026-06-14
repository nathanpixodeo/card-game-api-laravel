<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DeckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|min:2|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string',
            'password' => 'required|string|min:6',
            'password_confirm' => 'required|string|same:password',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->first()], 400);
        }

        $user = User::create([
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'customer',
        ]);

        return response()->json(['user' => $user], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->first()], 400);
        }

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['error' => 'Username and Password are incorrect'], 401);
        }

        $token = $user->createToken('access-token', ['*'], now()->addHour())->plainTextToken;
        $refreshToken = $user->createToken('refresh-token', ['*'], now()->addDays(3650))->plainTextToken;

        return response()->json([
            'user' => $user,
            'jwt' => $token,
            'rjwt' => $refreshToken,
            'result' => 'success',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['result' => 'success']);
    }

    public function refreshToken(Request $request): JsonResponse
    {
        $request->validate(['refreshToken' => 'required|string']);

        $token = $request->user()->tokens()
            ->where('token', hash('sha256', $request->refreshToken))
            ->first();

        if (!$token) {
            return response()->json(['message' => 'Invalid refresh token.'], 403);
        }

        $token->delete();
        $newAccessToken = $request->user()->createToken('access-token', ['*'], now()->addHour())->plainTextToken;

        return response()->json(['accessToken' => $newAccessToken]);
    }
}
