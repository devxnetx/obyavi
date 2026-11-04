<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Въведете име.',
            'email.required' => 'Въведете имейл.',
            'email.email' => 'Въведете валиден имейл.',
            'email.unique' => 'Този имейл вече е регистриран.',
            'password.required' => 'Въведете парола.',
            'password.min' => 'Паролата трябва да е поне 8 символа.',
            'password.confirmed' => 'Паролите не съвпадат.',
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'token' => UserToken::issue($user),
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Въведете имейл.',
            'email.email' => 'Въведете валиден имейл.',
            'password.required' => 'Въведете парола.',
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Грешен имейл или парола.',
            ]);
        }

        return response()->json([
            'token' => UserToken::issue($user),
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('user_token')?->delete();

        return response()->json([
            'message' => 'Излязохте.',
        ]);
    }

    private function userPayload(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'initial' => mb_strtoupper(mb_substr($user->name, 0, 1)),
            'email_verified' => $user->email_verified_at !== null,
        ];
    }
}
