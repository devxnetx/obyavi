<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $socialUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->with('error', 'Google не върна профил. Добавете адреса за връщане в Google Cloud и опитайте отново.');
        }

        if (! $socialUser->getEmail()) {
            return redirect()->route('login')->with('error', 'Google акаунтът няма имейл.');
        }

        $account = SocialAccount::query()
            ->where('provider', 'google')
            ->where('provider_id', $socialUser->getId())
            ->first();

        if ($account) {
            $account->update([
                'avatar' => $socialUser->getAvatar(),
                'token' => $socialUser->token,
                'refresh_token' => $socialUser->refreshToken,
            ]);
            $this->syncAvatar($account->user, $socialUser->getAvatar());
            Auth::login($account->user, remember: true);

            return redirect()->intended(route('home'));
        }

        $user = User::query()->where('email', $socialUser->getEmail())->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'Потребител',
                'email' => $socialUser->getEmail(),
                'email_verified_at' => now(),
                'avatar' => $socialUser->getAvatar(),
            ]);
        }

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_id' => $socialUser->getId(),
            'avatar' => $socialUser->getAvatar(),
            'token' => $socialUser->token,
            'refresh_token' => $socialUser->refreshToken,
        ]);

        $this->syncAvatar($user, $socialUser->getAvatar());
        Auth::login($user, remember: true);

        return redirect()->intended(route('home'));
    }

    public function logout(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function syncAvatar(User $user, ?string $avatar): void
    {
        if ($avatar && $avatar !== $user->avatar) {
            $user->update(['avatar' => $avatar]);
        }
    }
}
