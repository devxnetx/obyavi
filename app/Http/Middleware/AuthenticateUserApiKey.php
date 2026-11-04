<?php

namespace App\Http\Middleware;

use App\Models\UserApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateUserApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');
        $plainKey = str_starts_with($header, 'Bearer ') ? trim(substr($header, 7)) : $request->header('X-API-Key');

        if (! is_string($plainKey) || ! str_starts_with($plainKey, 'ob_')) {
            return response()->json(['message' => 'Invalid or missing API key.'], 401);
        }

        $apiKey = UserApiKey::query()
            ->with('user')
            ->where('key_prefix', substr($plainKey, 0, 12))
            ->where('is_active', true)
            ->first();

        if (! $apiKey || ! $apiKey->matches($plainKey)) {
            return response()->json(['message' => 'Invalid or expired API key.'], 401);
        }

        $apiKey->forceFill(['last_used_at' => now()])->save();
        Auth::setUser($apiKey->user);
        $request->setUserResolver(fn () => $apiKey->user);

        return $next($request);
    }
}
