<?php

namespace App\Support;

class RequestAsset
{
    public static function from(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $host = rtrim(request()->getSchemeAndHttpHost(), '/');
        $app = rtrim((string) config('app.url'), '/');

        if ($app !== '' && str_starts_with($url, $app)) {
            return $host.substr($url, strlen($app));
        }

        if (! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
            return $host.'/'.ltrim($url, '/');
        }

        return $url;
    }
}
