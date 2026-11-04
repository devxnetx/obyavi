<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.notifications', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->update([
            'subscribe_price_digest' => $request->boolean('subscribe_price_digest'),
            'subscribe_new_listings_digest' => $request->boolean('subscribe_new_listings_digest'),
            'subscribe_news' => $request->boolean('subscribe_news'),
        ]);

        return redirect()->route('notifications.edit')->with('status', 'Известията са запазени.');
    }
}
