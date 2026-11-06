<?php

namespace App\Support;

class BulgarianAlternate
{
    private const CYRILLIC = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l',
        'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's',
        'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch',
        'ш' => 'sh', 'щ' => 'sht', 'ъ' => 'a', 'ь' => 'y', 'ю' => 'yu', 'я' => 'ya',
    ];

    private const KEYBOARD = [
        'q' => 'я', 'w' => 'в', 'e' => 'е', 'r' => 'р', 't' => 'т', 'y' => 'ъ',
        'u' => 'у', 'i' => 'и', 'o' => 'о', 'p' => 'п', 'a' => 'а', 's' => 'с',
        'd' => 'д', 'f' => 'ф', 'g' => 'г', 'h' => 'х', 'j' => 'й', 'k' => 'к',
        'l' => 'л', 'z' => 'з', 'x' => 'ь', 'c' => 'ц', 'v' => 'ж', 'b' => 'б',
        'n' => 'н', 'm' => 'м',
    ];

    public static function matches(string $haystack, string $needle): bool
    {
        $needles = array_filter(self::keys($needle), fn (string $key) => strlen($key) >= 1);

        if ($needles === []) {
            return false;
        }

        foreach ($needles as $query) {
            foreach (self::keys($haystack) as $form) {
                if (str_contains($form, $query)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function keys(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        return array_values(array_unique(array_filter([
            self::fold($text),
            self::fold(self::keyboard($text)),
        ])));
    }

    public static function fold(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, self::CYRILLIC);
        $text = strtr($text, ['w' => 'v']);

        return preg_replace('/[^a-z0-9]+/', '', $text) ?? '';
    }

    public static function keyboard(string $text): string
    {
        return strtr(mb_strtolower($text), self::KEYBOARD + array_flip(self::KEYBOARD));
    }
}
