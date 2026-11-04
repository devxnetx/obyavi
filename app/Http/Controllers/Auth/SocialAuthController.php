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
    private array $providers = ['google', 'facebook', 'apple'];

    public function redirect(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, $this->providers, true), 404);

        if (! $this->configured($provider)) {
            return $this->backToAuth($this->label($provider).' още няма клиентски ключове. Добавете ги в .env и регистрирайте адреса за връщане.');
        }

        try {
            return Socialite::driver($provider)->redirect();
        } catch (Throwable) {
            return $this->backToAuth($this->label($provider).' не може да започне вход. Проверете ключовете и адреса за връщане.');
        }
    }

    public function callback(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, $this->providers, true), 404);

        if (! $this->configured($provider)) {
            return $this->backToAuth($this->label($provider).' още няма клиентски ключове. Добавете ги в .env и регистрирайте адреса за връщане.');
        }

        try {
            $driver = Socialite::driver($provider);

            if ($provider === 'apple') {
                $driver = $driver->stateless();
            }

            $socialUser = $driver->user();
        } catch (Throwable) {
            return $this->backToAuth($this->label($provider).' не върна профил. Проверете адреса за връщане и опитайте отново.');
        }

        $account = SocialAccount::query()
            ->where('provider', $provider)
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

        if (! $socialUser->getEmail()) {
            return $this->backToAuth($this->label($provider).' акаунтът няма имейл.');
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
            'provider' => $provider,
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

    private function configured(string $provider): bool
    {
        $config = config('services.'.$provider);

        if (! filled($config['client_id'] ?? null)) {
            return false;
        }

        if (filled($config['client_secret'] ?? null)) {
            return true;
        }

        return $provider === 'apple'
            && filled($config['team_id'] ?? null)
            && filled($config['key_id'] ?? null)
            && filled($config['private_key'] ?? null);
    }

    private function label(string $provider): string
    {
        return match ($provider) {
            'facebook' => 'Facebook',
            'apple' => 'Apple',
            default => 'Google',
        };
    }

    private function backToAuth(string $message): RedirectResponse
    {
        $previous = url()->previous();
        $allowed = [route('login'), route('register')];
        $target = in_array($previous, $allowed, true) ? $previous : route('login');

        return redirect()->to($target)->with('error', $message);
    }

    private function syncAvatar(User $user, ?string $avatar): void
    {
        if ($avatar && $avatar !== $user->avatar) {
            $user->update(['avatar' => $avatar]);
        }
    }
}
