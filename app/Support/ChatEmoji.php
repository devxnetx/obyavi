<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

class ChatEmoji
{
    /**
     * @return array<string, string>
     */
    public static function tokens(): array
    {
        return [
            ":'(" => '😢',
            ':-D' => '😃',
            ':D' => '😃',
            ':-d' => '😃',
            ':d' => '😃',
            'xD' => '😆',
            'XD' => '😆',
            ':-)' => '🙂',
            ':)' => '🙂',
            ';-)' => '😉',
            ';)' => '😉',
            ':-(' => '🙁',
            ':(' => '🙁',
            ':-P' => '😛',
            ':P' => '😛',
            ':-p' => '😛',
            ':p' => '😛',
            ':-O' => '😮',
            ':O' => '😮',
            ':-o' => '😮',
            ':o' => '😮',
            ':*' => '😘',
            '<3' => '❤️',
            ':|' => '😐',
        ];
    }

    /**
     * @return list<string>
     */
    public static function picker(): array
    {
        return array_values(array_unique(array_values(self::tokens())));
    }

    public static function plain(?string $body): string
    {
        $text = (string) $body;

        foreach (self::tokens() as $token => $emoji) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($token, '/').'(?![\p{L}\p{N}])/u';
            $text = preg_replace($pattern, $emoji, $text) ?? $text;
        }

        return $text;
    }

    public static function html(?string $body): HtmlString
    {
        return new HtmlString(e(self::plain($body)));
    }
}
