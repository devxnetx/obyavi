<?php

namespace App\Http\Controllers;

use App\Models\UserApiKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiKeyController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.api', [
            'apiKey' => $request->user()->apiKeys()->where('is_active', true)->latest('id')->first(),
            'plainKey' => session('api_key'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $issued = UserApiKey::issue($request->user());

        return redirect()->route('api-keys.show')->with('api_key', $issued['plain']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->apiKeys()->where('is_active', true)->update(['is_active' => false]);

        return redirect()->route('api-keys.show')->with('status', 'Ключът е спрян.');
    }
}
