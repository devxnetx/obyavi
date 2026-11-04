<?php

namespace Database\Seeders\Data;

class CatalogData
{
    public function cities(): array
    {
        return [
            ['София', 'sofia'],
            ['Пловдив', 'plovdiv'],
            ['Варна', 'varna'],
            ['Бургас', 'burgas'],
            ['Русе', 'ruse'],
            ['Стара Загора', 'stara-zagora'],
            ['Плевен', 'pleven'],
            ['Сливен', 'sliven'],
            ['Добрич', 'dobrich'],
            ['Шумен', 'shumen'],
            ['Перник', 'pernik'],
            ['Хасково', 'haskovo'],
            ['Ямбол', 'yambol'],
            ['Пазарджик', 'pazardzhik'],
            ['Благоевград', 'blagoevgrad'],
            ['Велико Търново', 'veliko-tarnovo'],
            ['Враца', 'vratsa'],
            ['Габрово', 'gabrovo'],
            ['Видин', 'vidin'],
            ['Монтана', 'montana'],
            ['Ловеч', 'lovech'],
            ['Разград', 'razgrad'],
            ['Силистра', 'silistra'],
            ['Търговище', 'targovishte'],
            ['Кърджали', 'kardzhali'],
            ['Кюстендил', 'kyustendil'],
            ['Смолян', 'smolyan'],
        ];
    }

    public function categories(): array
    {
        return [
            $this->category('avtomobili', 'Автомобили', 'car', [
                $this->condition(['Нов', 'Употребяван', 'За части']),
                ...$this->makeAndModel($this->mergedMakes()),
                $this->select('color', 'Цвят', $this->colors(), 35, false, false),
            ], [
                $this->category('leki-avtomobili', 'Леки автомобили', 'car', [
                    ...$this->vehicleSpecs(),
                    $this->select('body', 'Купе', ['Седан', 'Хечбек', 'Комби', 'Купе', 'Кабрио', 'Лифтбек'], 85, false, false),
                ]),
                $this->category('dzhipove', 'Джипове', 'car', [
                    ...$this->vehicleSpecs(true),
                    $this->select('body', 'Купе', ['Джип', 'Пикап', 'Ван', 'Кросоувър'], 85, false, false),
                ]),
                $this->category('busove', 'Бусове', 'car', [
                    $this->select('make', 'Марка', ['Mercedes-Benz', 'Ford', 'Iveco', 'Volkswagen', 'Renault'], 20, true, false),
                    $this->dropModel(),
                    $this->number('year', 'Година', 40, true, 1970, 2026),
                    $this->number('mileage', 'Пробег', 50, true, 0, 2000000, 'км'),
                    $this->number('seats', 'Места', 55, true, 2, 60),
                    $this->select('fuel', 'Гориво', ['Дизел', 'Бензин', 'Газ', 'Електричество'], 60),
                    $this->select('gearbox', 'Скоростна кутия', ['Ръчна', 'Автоматична'], 70),
                ]),
                $this->category('mototsikleti', 'Мотоциклети', 'car', [
                    $this->select('kind', 'Тип', ['Мотоциклет', 'Скутер', 'Ендуро', 'ATV'], 15, true),
                    $this->select('make', 'Марка', ['Yamaha', 'Honda', 'BMW', 'Kawasaki', 'Kymco', 'Sym'], 20, true, false),
                    $this->dropModel(),
                    $this->number('year', 'Година', 40, true, 1970, 2026),
                    $this->number('mileage', 'Пробег', 50, true, 0, 500000, 'км'),
                    $this->number('engine', 'Кубатура', 55, true, 50, 2500, 'cc'),
                    $this->select('fuel', 'Гориво', ['Бензин', 'Електричество'], 60),
                ]),
                $this->category('chasti', 'Части', 'car', [
                    $this->select('part', 'Вид част', ['Двигател', 'Купе', 'Електроника', 'Гуми и джанти', 'Интериор'], 20, true),
                    $this->select('origin', 'Произход', ['Оригинална', 'Алтернативна'], 30, false, false),
                ]),
            ]),
            $this->category('imoti', 'Имоти', 'home', [
                $this->number('area', 'Квадратура', 10, true, 5, 1000000, 'м²'),
                $this->select('deal', 'Тип сделка', ['Наем', 'Продажба'], 20, true, false),
            ], [
                $this->category('apartamenti-pod-naem', 'Апартаменти под наем', 'home', $this->apartmentFields()),
                $this->category('apartamenti-za-prodajba', 'Апартаменти за продажба', 'home', $this->apartmentFields([
                    $this->select('construction', 'Строителство', ['Тухла', 'Панел', 'ЕПК', 'Ново строителство'], 60, true),
                ])),
                $this->category('kashti', 'Къщи', 'home', [
                    $this->number('area', 'Квадратура', 10, true, 10, 5000, 'м²'),
                    $this->number('yard', 'Двор', 20, false, 0, 50000, 'м²'),
                    $this->number('rooms', 'Стаи', 25, true, 1, 30),
                    $this->number('floors', 'Етажи', 30, true, 1, 10),
                    $this->select('heating', 'Отопление', ['ТЕЦ', 'Газ', 'Ток', 'Климатик', 'Твърдо гориво'], 40),
                    $this->select('furnishing', 'Обзавеждане', ['Обзаведена', 'Необзаведена', 'Полуобзаведена'], 50),
                    $this->select('construction', 'Строителство', ['Тухла', 'Панел', 'ЕПК', 'Ново строителство'], 60, true),
                ]),
                $this->category('stai', 'Стаи', 'home', [
                    $this->number('area', 'Квадратура', 5, true, 5, 80, 'м²'),
                    $this->select('room_type', 'Тип', ['Стая в апартамент', 'Самостоятелна стая'], 10, true),
                    $this->select('furnishing', 'Обзавеждане', ['Обзаведена', 'Необзаведена'], 20),
                    $this->number('floor', 'Етаж', 30, false, 0, 30, null, false),
                ]),
                $this->category('ofisi', 'Офиси', 'home', [
                    $this->number('area', 'Квадратура', 10, true, 5, 10000, 'м²'),
                    $this->number('floor', 'Етаж', 20, false, 0, 50),
                    $this->select('heating', 'Отопление', ['ТЕЦ', 'Газ', 'Ток', 'Климатик'], 30),
                    $this->select('furnishing', 'Обзавеждане', ['Обзаведен', 'Необзаведен', 'Полуобзаведен'], 40),
                ]),
                $this->category('partzeli', 'Парцели', 'home', [
                    $this->number('area', 'Квадратура', 10, true, 50, 1000000, 'м²'),
                    $this->select('regulation', 'Регулация', ['В регулация', 'Извън регулация'], 20, true),
                    $this->select('purpose', 'Предназначение', ['Жилищно строителство', 'Земеделска земя', 'Промишлен терен', 'Гора'], 30, true),
                ]),
            ]),
            $this->category('elektronika', 'Електроника', 'device', [
                $this->condition(['Нов', 'Употребяван', 'За ремонт']),
            ], [
                $this->category('telefoni', 'Телефони', 'device', [
                    $this->select('brand', 'Марка', ['Apple', 'Samsung', 'Xiaomi', 'Huawei', 'Google', 'Nokia'], 20, true),
                    $this->select('storage', 'Памет', ['64 GB', '128 GB', '256 GB', '512 GB'], 30, true),
                    $this->select('ram', 'RAM', ['4 GB', '6 GB', '8 GB', '12 GB', '16 GB'], 40),
                    $this->select('color', 'Цвят', $this->colors(), 50, false, false),
                ]),
                $this->category('laptopi', 'Лаптопи', 'device', [
                    $this->select('brand', 'Марка', ['Apple', 'Lenovo', 'Dell', 'HP', 'Asus', 'Acer'], 20, true),
                    $this->select('ram', 'RAM', ['8 GB', '16 GB', '32 GB', '64 GB'], 30, true),
                    $this->select('disk', 'Диск', ['256 GB', '512 GB', '1 TB', '2 TB'], 40, true),
                    $this->select('size', 'Диагонал', ['13"', '14"', '15"', '16"', '17"'], 50, true),
                ]),
                $this->category('televizori', 'Телевизори', 'device', [
                    $this->select('brand', 'Марка', ['Samsung', 'LG', 'Sony', 'Philips', 'TCL'], 20, true),
                    $this->select('size', 'Диагонал', ['32"', '43"', '50"', '55"', '65"', '75"'], 30, true),
                    $this->select('screen', 'Тип екран', ['LED', 'QLED', 'OLED'], 40),
                ]),
                $this->category('tableti', 'Таблети', 'device', [
                    $this->select('brand', 'Марка', ['Apple', 'Samsung', 'Lenovo', 'Huawei'], 20, true),
                    $this->select('storage', 'Памет', ['64 GB', '128 GB', '256 GB', '512 GB'], 30, true),
                    $this->select('ram', 'RAM', ['4 GB', '6 GB', '8 GB', '12 GB'], 40),
                    $this->select('size', 'Диагонал', ['8"', '10"', '11"', '12"'], 50, true),
                ]),
            ]),
            $this->category('kompyutri-i-periferiya', 'Компютри и периферия', 'chip', [
                $this->condition(['Нов', 'Употребяван', 'За ремонт']),
            ], [
                $this->category('nastolni-kompyutri', 'Настолни компютри', 'chip', [
                    $this->select('brand', 'Марка', ['Apple', 'Dell', 'HP', 'Lenovo', 'Asus', 'Acer', 'Друга'], 20, true),
                    $this->select('ram', 'RAM', ['8 GB', '16 GB', '32 GB', '64 GB', '128 GB'], 30, true),
                    $this->select('disk', 'Диск', ['256 GB', '512 GB', '1 TB', '2 TB', '4 TB'], 40, true),
                ]),
                $this->category('ram-pamet', 'RAM памет', 'memory', [
                    $this->select('kind', 'Тип', ['DDR3', 'DDR4', 'DDR5'], 20, true),
                    $this->select('ram', 'Обем', ['8 GB', '16 GB', '32 GB', '64 GB', '128 GB'], 30, true),
                    $this->select('brand', 'Марка', ['Kingston', 'Corsair', 'G.Skill', 'Crucial', 'Samsung', 'Друга'], 40, true),
                ]),
                $this->category('diskove', 'Дискове', 'chip', [
                    $this->select('kind', 'Вид', ['SSD', 'NVMe', 'HDD', 'Външен'], 20, true),
                    $this->select('disk', 'Обем', ['256 GB', '512 GB', '1 TB', '2 TB', '4 TB', '8 TB'], 30, true),
                    $this->select('brand', 'Марка', ['Samsung', 'Western Digital', 'Seagate', 'Kingston', 'Crucial', 'Друга'], 40, true),
                ]),
                $this->category('mishki', 'Мишки', 'chip', [
                    $this->select('kind', 'Вид', ['Жична', 'Безжична', 'Геймърска'], 20, true),
                    $this->select('brand', 'Марка', ['Logitech', 'Razer', 'SteelSeries', 'Apple', 'Друга'], 30, true),
                ]),
                $this->category('klaviaturi', 'Клавиатури', 'chip', [
                    $this->select('kind', 'Вид', ['Механична', 'Мембранна', 'Безжична'], 20, true),
                    $this->select('brand', 'Марка', ['Logitech', 'Keychron', 'Razer', 'Apple', 'Друга'], 30, true),
                ]),
                $this->category('monitori', 'Монитори', 'monitor', [
                    $this->select('brand', 'Марка', ['Dell', 'LG', 'Samsung', 'Asus', 'BenQ', 'Друга'], 20, true),
                    $this->select('size', 'Диагонал', ['24"', '27"', '32"', '34"'], 30, true),
                    $this->select('screen', 'Резолюция', ['Full HD', 'QHD', '4K'], 40, true),
                ]),
                $this->category('videokarti', 'Видеокарти', 'chip', [
                    $this->select('brand', 'Марка', ['NVIDIA', 'AMD', 'Intel'], 20, true),
                    $this->select('ram', 'Памет', ['4 GB', '6 GB', '8 GB', '12 GB', '16 GB', '24 GB'], 30, true),
                ]),
                $this->category('protsesori', 'Процесори', 'chip', [
                    $this->select('brand', 'Марка', ['Intel', 'AMD'], 20, true),
                    $this->select('kind', 'Сокет', ['LGA1700', 'LGA1851', 'AM4', 'AM5'], 30, true),
                ]),
                $this->category('platki', 'Дънни платки', 'chip', [
                    $this->select('brand', 'Марка', ['ASUS', 'MSI', 'Gigabyte', 'ASRock', 'Друга'], 20, true),
                    $this->select('kind', 'Сокет', ['LGA1700', 'LGA1851', 'AM4', 'AM5'], 30, true),
                ]),
                $this->category('zahranvaniya', 'Захранвания', 'chip', [
                    $this->number('power', 'Мощност', 20, true, 200, 2000, 'W', false),
                    $this->select('brand', 'Марка', ['Corsair', 'Seasonic', 'be quiet!', 'Chieftec', 'Друга'], 30, true),
                ]),
                $this->category('kutii', 'Кутии', 'chip', [
                    $this->select('kind', 'Формат', ['Mini-ITX', 'Micro-ATX', 'Mid-Tower', 'Full-Tower'], 20, true),
                ]),
                $this->category('ohlazhdane', 'Охлаждане', 'chip', [
                    $this->select('kind', 'Вид', ['Въздушно', 'Водно', 'Вентилатор'], 20, true),
                ]),
                $this->category('slushalki', 'Слушалки', 'chip', [
                    $this->select('kind', 'Вид', ['Жични', 'Безжични', 'Геймърски', 'С микрофон'], 20, true),
                    $this->select('brand', 'Марка', ['Sony', 'Logitech', 'HyperX', 'Apple', 'Друга'], 30, true),
                ]),
                $this->category('ueb-kameri', 'Уеб камери', 'chip', [
                    $this->select('screen', 'Резолюция', ['720p', '1080p', '2K', '4K'], 20, true),
                    $this->select('brand', 'Марка', ['Logitech', 'Razer', 'Microsoft', 'Друга'], 30, true),
                ]),
                $this->category('printeri', 'Принтери', 'chip', [
                    $this->select('kind', 'Вид', ['Лазерен', 'Мастиленоструен', 'Многофункционален'], 20, true),
                    $this->select('brand', 'Марка', ['HP', 'Canon', 'Epson', 'Brother', 'Друга'], 30, true),
                ]),
                $this->category('kabeli-i-adapteri', 'Кабели и адаптери', 'chip', [
                    $this->select('kind', 'Вид', ['HDMI', 'DisplayPort', 'USB', 'Захранващ', 'Адаптер'], 20, true),
                ]),
            ]),
            $this->category('dom-i-gradina', 'Дом и градина', 'sofa', [
                $this->condition(['Ново', 'Употребявано', 'За ремонт']),
            ], [
                $this->category('mebeli', 'Мебели', 'sofa', [
                    $this->select('kind', 'Вид', ['Диван', 'Легло', 'Маса', 'Гардероб', 'Стол', 'Кухненски комплект'], 20, true),
                    $this->select('material', 'Материал', ['Дърво', 'Текстил', 'Кожа', 'Метал', 'ПДЧ'], 30),
                    $this->select('color', 'Цвят', $this->colors(), 40, false, false),
                ]),
                $this->category('uredi', 'Домакински уреди', 'sofa', [
                    $this->select('kind', 'Вид', ['Хладилник', 'Пералня', 'Печка', 'Съдомиялна', 'Прахосмукачка'], 20, true),
                    $this->select('brand', 'Марка', ['Bosch', 'Samsung', 'LG', 'Whirlpool', 'Beko', 'AEG'], 30, true),
                    $this->select('energy', 'Енергиен клас', ['A', 'B', 'C', 'D', 'E'], 40, false, false),
                ]),
                $this->category('gradina', 'Градина', 'sofa', [
                    $this->select('kind', 'Вид', ['Инструменти', 'Растения', 'Мебели за двор', 'Барбекю'], 20, true),
                ]),
            ]),
            $this->category('moda', 'Мода', 'shirt', [
                $this->condition(['Ново', 'Като ново', 'Употребявано']),
                $this->select('gender', 'Пол', ['Мъж', 'Жена', 'Унисекс'], 15, true),
                $this->select('color', 'Цвят', $this->colors(), 16, true),
            ], [
                $this->category('drehi', 'Дрехи', 'shirt', [
                    $this->select('kind', 'Вид', ['Яке', 'Панталон', 'Рокля', 'Блуза', 'Пуловер', 'Палто'], 20, true),
                    $this->select('size', 'Размер', ['XS', 'S', 'M', 'L', 'XL', 'XXL'], 30, true),
                ]),
                $this->category('obuvki', 'Обувки', 'shirt', [
                    $this->select('kind', 'Вид', ['Кецове', 'Официални', 'Боти', 'Сандали'], 20, true),
                    $this->select('size', 'Номер', ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46'], 30, true),
                ]),
            ]),
            $this->category('deca', 'За децата', 'baby', [
                $this->condition(['Ново', 'Употребявано']),
            ], [
                $this->category('detski-drehi', 'Дрехи и обувки', 'baby', [
                    $this->select('gender', 'Пол', ['Момче', 'Момиче', 'Унисекс'], 10, true),
                    $this->select('kind', 'Вид', ['Дрехи', 'Обувки', 'Яке', 'Аксесоар'], 15, true),
                    $this->select('size', 'Размер', ['62', '68', '74', '80', '86', '92', '98', '104', '110', '116', '122', '128'], 20, true),
                ]),
                $this->category('kolichki', 'Колички', 'baby', [
                    $this->select('kind', 'Вид', ['Количка', 'Столче за кола', 'Легло', 'Кошара'], 20, true),
                    $this->select('brand', 'Марка', ['Chicco', 'Cybex', 'Peg Perego', 'Joie', 'Друга'], 30, true),
                ]),
                $this->category('igrachki', 'Играчки', 'baby', [
                    $this->select('kind', 'Вид', ['Кукла', 'Конструктор', 'Кола', 'Пъзел', 'Плюшена', 'Друга'], 10, true),
                    $this->select('age', 'Възраст', ['0–2', '3–5', '6–8', '9+'], 20, true),
                ]),
            ]),
            $this->category('sport', 'Спорт и хоби', 'sport', [
                $this->condition(['Нов', 'Употребяван']),
            ], [
                $this->category('velosipedi', 'Велосипеди', 'sport', [
                    $this->select('kind', 'Вид', ['Планински', 'Шосеен', 'Градски', 'Електрически'], 20, true),
                    $this->select('size', 'Рамка', ['XS', 'S', 'M', 'L', 'XL'], 30, true),
                    $this->select('wheel', 'Гуми', ['20"', '24"', '26"', '27.5"', '29"'], 40, true, false),
                ]),
                $this->category('fitnes', 'Фитнес', 'sport', [
                    $this->select('kind', 'Вид', ['Пейка', 'Дъмбели', 'Бягаща пътека', 'Велоергометър', 'Лост'], 20, true),
                    $this->select('place', 'Място', ['За дома', 'За зала'], 30, true),
                ]),
                $this->category('kamping', 'Къмпинг', 'sport', [
                    $this->select('kind', 'Вид', ['Палатка', 'Спален чувал', 'Раница', 'Котлон'], 20, true),
                    $this->number('seats', 'Места', 30, true, 1, 12),
                ]),
            ]),
            $this->category('zhivotni', 'Животни', 'paw', [
                $this->select('sex', 'Пол', ['Мъжко', 'Женско'], 10, true),
                $this->select('age', 'Възраст', ['Бебе', 'Млад', 'Възрастен'], 20, true),
            ], [
                $this->category('kucheta', 'Кучета', 'paw', $this->petFields()),
                $this->category('kotki', 'Котки', 'paw', $this->petFields()),
                $this->category('drugi-zhivotni', 'Други животни', 'paw', [
                    $this->text('breed', 'Вид', 10, true),
                    $this->select('age', 'Възраст', ['Бебе', 'Млад', 'Възрастен'], 20, true),
                ]),
            ]),
            $this->category('rabota', 'Работа', 'briefcase', [
                $this->select('experience', 'Опит', ['Без опит', 'До 1 година', '1–3 години', 'Над 3 години'], 10),
                $this->number('salary', 'Заплата', 40, false, 0, 20000, '€', false),
            ], [
                $this->category('pulna-zaetost', 'Пълно работно време', 'briefcase', $this->jobFields()),
                $this->category('pochasova', 'Почасова заетост', 'briefcase', $this->jobFields()),
                $this->category('staj', 'Стаж', 'briefcase', $this->jobFields()),
            ]),
            $this->category('uslugi', 'Услуги', 'wrench', [
                $this->select('place', 'Място', ['При клиента', 'При изпълнителя', 'Онлайн'], 5, true),
            ], [
                $this->category('remonti', 'Ремонти', 'wrench', [
                    $this->select('kind', 'Вид', ['Ремонт на жилище', 'ВиК', 'Електро', 'Дограма'], 10, true),
                ]),
                $this->category('transport', 'Транспорт', 'wrench', [
                    $this->select('kind', 'Вид', ['Преместване', 'Товарни превози', 'Пътни превози'], 10, true),
                    $this->select('range', 'Обхват', ['В града', 'В страната', 'Международно'], 20, true),
                ]),
                $this->category('obuchenie', 'Обучение', 'wrench', [
                    $this->select('kind', 'Предмет', ['Езици', 'Музика', 'Шофиране', 'Училищни предмети'], 10, true),
                ]),
                $this->category('krasota', 'Красота', 'wrench', [
                    $this->select('kind', 'Вид', ['Фризьор', 'Маникюр', 'Козметика'], 10, true),
                ]),
            ]),
        ];
    }

    public function ads(): array
    {
        return [
            [
                'category' => 'leki-avtomobili',
                'city' => 'София',
                'title' => 'BMW 320d, 2016, автоматик',
                'description' => 'Сервизна история и кожен салон. Колата е в движение и се намира в София.',
                'price' => 14500,
                'hours_ago' => 20,
                'values' => ['condition' => 'Употребяван', 'make' => 'BMW', 'model' => '320', 'year' => 2016, 'mileage' => 180000, 'fuel' => 'Дизел', 'gearbox' => 'Автоматична', 'power' => 190],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'Пловдив',
                'title' => 'Audi A4 2.0 TFSI',
                'description' => 'Един собственик, автоматична скоростна кутия, редовно обслужвана в Пловдив.',
                'price' => 18900,
                'hours_ago' => 48,
                'values' => ['condition' => 'Употребяван', 'make' => 'Audi', 'model' => 'A4', 'year' => 2018, 'mileage' => 120000, 'fuel' => 'Бензин', 'gearbox' => 'Автоматична', 'power' => 190],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'Варна',
                'title' => 'VW Golf 1.6 TDI',
                'description' => 'Икономичен дизел с ръчни скорости. Прегледан, готов за път от Варна.',
                'price' => 9800,
                'hours_ago' => 72,
                'values' => ['condition' => 'Употребяван', 'make' => 'Volkswagen', 'model' => 'Golf', 'year' => 2014, 'mileage' => 210000, 'fuel' => 'Дизел', 'gearbox' => 'Ръчна', 'power' => 105],
            ],
            [
                'category' => 'apartamenti-pod-naem',
                'city' => 'София',
                'title' => 'Двустаен апартамент под наем в центъра',
                'description' => 'Обзаведен двустаен на ТЕЦ, близо до спирка. Свободен от следващата седмица.',
                'price' => 650,
                'hours_ago' => 5,
                'values' => ['area' => 68, 'rooms' => '2-стаен', 'floor' => 4, 'furnishing' => 'Обзаведен', 'heating' => 'ТЕЦ'],
            ],
            [
                'category' => 'apartamenti-za-prodajba',
                'city' => 'Пловдив',
                'title' => 'Тристаен тухлен апартамент в Пловдив',
                'description' => 'Светъл тристаен с климатик, тухлена сграда, полуобзаведен.',
                'price' => 145000,
                'hours_ago' => 30,
                'values' => ['area' => 92, 'rooms' => '3-стаен', 'floor' => 6, 'furnishing' => 'Полуобзаведен', 'heating' => 'Климатик', 'construction' => 'Тухла'],
            ],
            [
                'category' => 'telefoni',
                'city' => 'София',
                'title' => 'iPhone 13, 128 GB',
                'description' => 'Батерия в добро състояние, без следи от ремонт. Продава се с кутия.',
                'price' => 480,
                'hours_ago' => 1,
                'values' => ['condition' => 'Употребяван', 'brand' => 'Apple', 'storage' => '128 GB', 'ram' => '4 GB'],
            ],
            [
                'category' => 'mebeli',
                'city' => 'Бургас',
                'title' => 'Ъглов диван, три места',
                'description' => 'Текстилен ъглов диван, чист и без скъсвания. Вдигане от адрес в Бургас.',
                'price' => 280,
                'hours_ago' => 96,
                'values' => ['condition' => 'Употребявано', 'kind' => 'Диван', 'material' => 'Текстил'],
            ],
            [
                'category' => 'velosipedi',
                'city' => 'Русе',
                'title' => 'Планински велосипед 29 цола',
                'description' => 'Алуминиева рамка размер M, дискови спирачки, каран след градско каране.',
                'price' => 520,
                'hours_ago' => 26,
                'values' => ['condition' => 'Употребяван', 'kind' => 'Планински', 'size' => 'M', 'wheel' => '29"'],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'Бургас',
                'title' => 'Skoda Octavia 1.6',
                'description' => 'Семеен автомобил с дълга сервизна история.',
                'price' => 6200,
                'hours_ago' => 400,
                'values' => ['condition' => 'Употребяван', 'make' => 'Skoda', 'model' => 'Octavia', 'year' => 2012, 'mileage' => 240000, 'fuel' => 'Дизел', 'gearbox' => 'Ръчна', 'power' => 105],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'Русе',
                'title' => 'Ford Focus 1.0',
                'description' => 'Малка градска кола, един собственик.',
                'price' => 7900,
                'hours_ago' => 500,
                'values' => ['condition' => 'Употребяван', 'make' => 'Ford', 'model' => 'Focus', 'year' => 2015, 'mileage' => 160000, 'fuel' => 'Бензин', 'gearbox' => 'Ръчна', 'power' => 125],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'Плевен',
                'title' => 'Toyota Yaris',
                'description' => 'Икономична и поддържана, кара се всеки ден.',
                'price' => 8400,
                'hours_ago' => 600,
                'values' => ['condition' => 'Употребяван', 'make' => 'Toyota', 'model' => 'Yaris', 'year' => 2016, 'mileage' => 140000, 'fuel' => 'Бензин', 'gearbox' => 'Автоматична', 'power' => 100],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'Стара Загора',
                'title' => 'Hyundai i30',
                'description' => 'Комби с климатик и нови гуми.',
                'price' => 9100,
                'hours_ago' => 700,
                'values' => ['condition' => 'Употребяван', 'make' => 'Hyundai', 'model' => 'i30', 'year' => 2017, 'mileage' => 130000, 'fuel' => 'Дизел', 'gearbox' => 'Ръчна', 'power' => 110],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'София',
                'title' => 'BMW X5 xDrive',
                'description' => 'Запазен салон, автоматик, кара се предимно извън града.',
                'price' => 28000,
                'hours_ago' => 800,
                'values' => ['condition' => 'Употребяван', 'make' => 'BMW', 'model' => 'X5', 'year' => 2015, 'mileage' => 190000, 'fuel' => 'Дизел', 'gearbox' => 'Автоматична', 'power' => 258],
            ],
            [
                'category' => 'leki-avtomobili',
                'city' => 'Видин',
                'title' => 'Opel Corsa, дълго карана',
                'description' => 'Дълго карана градска кола, в движение, с редовна поддръжка.',
                'price' => 2200,
                'hours_ago' => 2000,
                'values' => ['condition' => 'Употребяван', 'make' => 'Opel', 'model' => 'Corsa', 'year' => 2008, 'mileage' => 280000, 'fuel' => 'Бензин', 'gearbox' => 'Ръчна', 'power' => 80],
            ],
        ];
    }

    private function category(string $slug, string $name, string $icon, array $attributes = [], array $children = []): array
    {
        return compact('slug', 'name', 'icon', 'attributes', 'children');
    }

    private function colors(): array
    {
        return ['Бял', 'Черен', 'Сив', 'Сребрист', 'Син', 'Червен', 'Зелен', 'Кафяв', 'Бежов', 'Жълт', 'Друг'];
    }

    private function condition(array $labels): array
    {
        return $this->select('condition', 'Състояние', $labels, 10, false);
    }

    private function select(string $key, string $name, array $labels, int $sort, bool $card = false, bool $required = true): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'type' => 'select',
            'is_required' => $required,
            'is_filterable' => true,
            'show_on_card' => $card,
            'show_on_page' => true,
            'sort' => $sort,
            'options' => array_map(fn (string $label) => ['label' => $label], $labels),
        ];
    }

    private function number(string $key, string $name, int $sort, bool $card, ?int $min, ?int $max, ?string $unit = null, bool $required = true): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'type' => 'number',
            'unit' => $unit,
            'is_required' => $required,
            'is_filterable' => true,
            'show_on_card' => $card,
            'show_on_page' => true,
            'sort' => $sort,
            'min' => $min,
            'max' => $max,
            'options' => [],
        ];
    }

    private function text(string $key, string $name, int $sort, bool $required = false): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'type' => 'text',
            'is_required' => $required,
            'is_filterable' => false,
            'show_on_card' => false,
            'show_on_page' => true,
            'sort' => $sort,
            'options' => [],
        ];
    }

    private function makeAndModel(array $makes): array
    {
        $models = [];

        foreach ($makes as $make => $items) {
            foreach ($items as $model) {
                $models[] = ['label' => $model, 'parent' => $make];
            }
        }

        return [
            $this->select('make', 'Марка', array_keys($makes), 20, true, false),
            [
                'key' => 'model',
                'name' => 'Модел',
                'type' => 'select',
                'is_required' => false,
                'is_filterable' => true,
                'show_on_card' => true,
                'show_on_page' => true,
                'sort' => 30,
                'depends_on' => 'make',
                'options' => $models,
            ],
        ];
    }

    private function dropModel(): array
    {
        return [
            'key' => 'model',
            'name' => 'Модел',
            'type' => 'select',
            'is_required' => false,
            'is_filterable' => false,
            'show_on_card' => false,
            'show_on_page' => false,
            'sort' => 30,
            'options' => [],
        ];
    }

    private function vehicleSpecs(bool $withDrive = false): array
    {
        $fields = [
            $this->number('year', 'Година', 40, true, 1970, 2026),
            $this->number('mileage', 'Пробег', 50, true, 0, 2000000, 'км'),
            $this->select('fuel', 'Гориво', ['Бензин', 'Дизел', 'Газ', 'Хибрид', 'Електричество'], 60),
            $this->select('gearbox', 'Скоростна кутия', ['Ръчна', 'Автоматична'], 70),
            $this->number('power', 'Мощност', 80, false, 20, 1500, 'к.с.', false),
        ];

        if ($withDrive) {
            $fields[] = $this->select('drive', 'Задвижване', ['4x4', 'Предно', 'Задно'], 90);
        }

        return $fields;
    }

    private function apartmentFields(array $extra = []): array
    {
        return [
            $this->number('area', 'Квадратура', 10, true, 10, 1000, 'м²'),
            $this->select('rooms', 'Стаи', ['1-стаен', '2-стаен', '3-стаен', '4-стаен', 'Многостаен'], 20, true),
            $this->number('floor', 'Етаж', 30, true, 0, 40),
            $this->select('furnishing', 'Обзавеждане', ['Обзаведен', 'Необзаведен', 'Полуобзаведен'], 40),
            $this->select('heating', 'Отопление', ['ТЕЦ', 'Газ', 'Ток', 'Климатик', 'Твърдо гориво'], 50),
            ...$extra,
        ];
    }

    private function petFields(): array
    {
        return [
            $this->text('breed', 'Порода', 10, true),
            $this->select('sex', 'Пол', ['Мъжко', 'Женско'], 20, true),
            $this->select('age', 'Възраст', ['Бебе', 'Млад', 'Възрастен'], 30, true),
        ];
    }

    private function jobFields(): array
    {
        return [
            $this->text('position', 'Позиция', 20, true),
            $this->select('field', 'Отрасъл', ['Търговия', 'Транспорт', 'Строителство', 'Офис', 'Здравеопазване', 'IT'], 30, true),
        ];
    }

    private function carMakes(): array
    {
        return [
            'BMW' => ['320', '520', 'X3', 'X5'],
            'Audi' => ['A3', 'A4', 'A6', 'Q5'],
            'Mercedes-Benz' => ['C-класа', 'E-класа', 'GLC'],
            'Volkswagen' => ['Golf', 'Passat', 'Tiguan'],
            'Toyota' => ['Corolla', 'RAV4', 'Yaris'],
            'Opel' => ['Astra', 'Corsa'],
            'Skoda' => ['Octavia', 'Fabia'],
            'Ford' => ['Focus', 'Kuga'],
            'Peugeot' => ['308', '3008'],
            'Hyundai' => ['Tucson', 'i30'],
        ];
    }

    private function mergedMakes(): array
    {
        $makes = $this->carMakes();

        foreach ($this->suvMakes() as $make => $models) {
            $makes[$make] = array_values(array_unique([...($makes[$make] ?? []), ...$models]));
        }

        return $makes;
    }

    private function suvMakes(): array
    {
        return [
            'BMW' => ['X3', 'X5'],
            'Audi' => ['Q5', 'Q7'],
            'Mercedes-Benz' => ['GLC', 'GLE'],
            'Toyota' => ['RAV4', 'Land Cruiser'],
            'Volkswagen' => ['Tiguan', 'Touareg'],
            'Hyundai' => ['Tucson', 'Santa Fe'],
            'Kia' => ['Sportage'],
            'Skoda' => ['Kodiaq'],
        ];
    }
}
