<?php

namespace App\Services;

use App\Models\SearchHistory;
use App\Models\User;
use Illuminate\Http\Request;

class SearchHistoryService
{
    public function recordRequest(Request $request, string $label): void
    {
        $user = $request->user();
        $label = trim($label);

        if (! $user || $label === '') {
            return;
        }

        $query = collect($request->query())
            ->reject(fn ($value, $key) => $key === 'page' || $value === null || $value === '' || is_array($value))
            ->all();
        ksort($query);

        $url = $request->getPathInfo();

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        $this->record($user, mb_substr($label, 0, 180), $url);
    }

    public function record(User $user, string $label, string $url): void
    {
        $hash = hash('sha256', $url);

        $existing = SearchHistory::query()
            ->where('user_id', $user->id)
            ->where('url_hash', $hash)
            ->first();

        if ($existing) {
            $existing->update([
                'label' => $label,
                'url' => $url,
                'searched_at' => now(),
            ]);
        } else {
            SearchHistory::query()->create([
                'user_id' => $user->id,
                'label' => $label,
                'url' => $url,
                'url_hash' => $hash,
                'searched_at' => now(),
            ]);
        }

        $this->prune($user);
    }

    private function prune(User $user): void
    {
        $keep = SearchHistory::query()
            ->where('user_id', $user->id)
            ->orderByDesc('searched_at')
            ->orderByDesc('id')
            ->limit(20)
            ->pluck('id');

        SearchHistory::query()
            ->where('user_id', $user->id)
            ->whereNotIn('id', $keep)
            ->delete();
    }
}
