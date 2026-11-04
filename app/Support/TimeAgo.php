<?php

namespace App\Support;

use Carbon\CarbonInterface;

class TimeAgo
{
    public static function short(?CarbonInterface $time): string
    {
        if ($time === null) {
            return '';
        }

        $minutes = (int) abs($time->diffInMinutes(now()));

        if ($minutes < 1) {
            return 'сега';
        }

        if ($minutes < 60) {
            return 'преди '.$minutes.' мин';
        }

        $hours = (int) abs($time->diffInHours(now()));

        if ($hours < 24) {
            return 'преди '.$hours.' ч';
        }

        $days = (int) abs($time->diffInDays(now()));

        if ($days < 7) {
            return 'преди '.$days.' '.($days === 1 ? 'ден' : 'дни');
        }

        return 'преди '.intdiv($days, 7).' седм.';
    }

    public static function presence(?CarbonInterface $time): ?string
    {
        if ($time === null) {
            return null;
        }

        if ($time->greaterThan(now()->subMinutes(2))) {
            return 'онлайн';
        }

        return self::short($time);
    }

    public static function day(CarbonInterface $time): string
    {
        $clock = $time->format('H:i');

        if ($time->isToday()) {
            return 'Днес '.$clock;
        }

        if ($time->isYesterday()) {
            return 'Вчера '.$clock;
        }

        return $time->locale('bg')->translatedFormat('j F').' '.$clock;
    }
}
