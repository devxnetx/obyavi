<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\AdView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ViewHistory
{
    public const SESSION = 'viewed_ad_ids';

    public const GUEST_LIMIT = 15;

    public const USER_LIMIT = 30;

    public const PREVIEW = 5;

    public function record(Request $request, Ad $ad): void
    {
        if ($user = $request->user()) {
            AdView::query()->updateOrCreate(
                ['user_id' => $user->id, 'ad_id' => $ad->id],
                ['viewed_at' => now()],
            );
            $this->trim($user);

            return;
        }

        if (! $request->hasSession()) {
            return;
        }

        $ids = array_values(array_filter(
            $this->sessionIds($request),
            fn (int $id) => $id !== $ad->id,
        ));
        array_unshift($ids, $ad->id);
        $request->session()->put(self::SESSION, array_slice($ids, 0, self::GUEST_LIMIT));
    }

    public function ads(Request $request, ?int $limit = null): Collection
    {
        $ids = $request->user()
            ? $this->userIds($request->user())
            : $this->publishedIds($this->sessionIds($request));
        $ids = array_slice($ids, 0, $limit ?? ($request->user() ? self::USER_LIMIT : self::GUEST_LIMIT));

        if ($ids === []) {
            return collect();
        }

        return Ad::query()
            ->published()
            ->withCard()
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Ad $ad) => array_search($ad->id, $ids, true))
            ->values();
    }

    public function claim(Request $request, User $user): void
    {
        if (! $request->hasSession()) {
            return;
        }

        foreach ($this->publishedIds($this->sessionIds($request)) as $index => $id) {
            AdView::query()->updateOrCreate(
                ['user_id' => $user->id, 'ad_id' => $id],
                ['viewed_at' => now()->subSeconds($index)],
            );
        }

        $request->session()->forget(self::SESSION);
        $this->trim($user);
    }

    /** @return list<int> */
    private function userIds(User $user): array
    {
        return $user->viewedAds()
            ->published()
            ->orderByPivot('viewed_at', 'desc')
            ->limit(self::USER_LIMIT)
            ->pluck('ads.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function trim(User $user): void
    {
        $stale = AdView::query()
            ->where('user_id', $user->id)
            ->orderByDesc('viewed_at')
            ->orderByDesc('id')
            ->skip(self::USER_LIMIT)
            ->take(1000)
            ->pluck('id');

        if ($stale->isNotEmpty()) {
            AdView::query()->whereIn('id', $stale)->delete();
        }
    }

    /** @return list<int> */
    private function sessionIds(Request $request): array
    {
        return array_values(array_unique(array_map('intval', (array) $request->session()->get(self::SESSION, []))));
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function publishedIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $published = Ad::query()->published()->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();

        return array_values(array_filter($ids, fn (int $id) => in_array($id, $published, true)));
    }
}
