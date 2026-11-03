<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdReportController extends Controller
{
    public function store(Request $request, Ad $ad): RedirectResponse
    {
        abort_unless($ad->published_at, 404);

        $data = $request->validate([
            'reason' => ['required', 'in:scam,wrong_info,duplicate,other'],
            'details' => ['nullable', 'string', 'max:2000'],
        ], [
            'reason.required' => 'Изберете причина.',
            'reason.in' => 'Изберете причина.',
            'details.max' => 'Детайлите са твърде дълги.',
        ]);

        $ad->reports()->create([
            'user_id' => $request->user()?->id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        return back()->with('success', 'Благодарим — ще прегледаме сигнала.');
    }
}
