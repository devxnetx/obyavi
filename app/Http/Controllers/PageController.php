<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $page): View
    {
        $pages = [
            'about' => [
                'title' => 'За нас',
                'paragraphs' => [
                    'obyavi е обяви в България. Началната страница е търсене: град, дума, и категориите отдолу.',
                    'Всяка категория пази свои характеристики. Подкатегорията наследява полетата на главната и добавя свои. Леките автомобили имат марка и пробег, телефоните имат памет, апартаментите имат стаи и квадратура.',
                ],
            ],
            'contact' => [
                'title' => 'Контакти',
                'paragraphs' => [
                    'За въпроси пишете на '.config('mail.from.address').'.',
                    'Публикуването на обява минава през вход с Google.',
                ],
            ],
            'privacy' => [
                'title' => 'Поверителност',
                'paragraphs' => [
                    'При вход с Google пазим име, имейл и адреса на снимката, които Google върне. Те се ползват за профила и за обявите, които публикувате.',
                    'Не продаваме тези данни. Сесията е бисквитка, нужна за да останете влезли.',
                ],
            ],
            'cookies' => [
                'title' => 'Бисквитки',
                'paragraphs' => [
                    'Сайтът ползва една сесийната бисквитка, за да държи входа и формулярите. Настройката за бисквитки се пази в браузъра и не отива на сървър.',
                    'Без сесийната бисквитка входът с Google и публикуването не работят.',
                ],
            ],
            'terms' => [
                'title' => 'Условия',
                'paragraphs' => [
                    'Публикувате обяви, за които отговаряте вие. Обявата трябва да е за реална вещ, имот, работа или услуга и да не нарушава закона.',
                    'Цената е в евро. Ако не напишете цена, обявата излиза като „По договаряне“.',
                ],
            ],
        ];

        abort_unless(isset($pages[$page]), 404);

        return view('pages.show', $pages[$page]);
    }

    public function sitemap(): View
    {
        return view('pages.sitemap', [
            'categories' => Category::query()
                ->whereNull('parent_id')
                ->with('children')
                ->orderBy('sort')
                ->get(),
        ]);
    }
}
