<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\User;
use App\Services\AdPublisher;
use Database\Seeders\Data\CatalogData;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();

        $user = User::query()->create([
            'name' => 'Демо',
            'email' => 'demo@obyavi.test',
            'password' => 'password',
            'phone' => '0888123456',
            'email_verified_at' => now(),
            ...self::profile($sofia->id),
        ]);

        $publisher = app(AdPublisher::class);

        foreach ((new CatalogData)->ads() as $ad) {
            $category = Category::query()->where('slug', $ad['category'])->firstOrFail();
            $city = City::query()->where('name', $ad['city'])->firstOrFail();

            $created = $publisher->create($user, [
                'category' => $category->slug,
                'city_id' => $city->id,
                'title' => $ad['title'],
                'description' => $ad['description'],
                'phone' => $user->phone,
                'price' => $ad['price'],
                'values' => $this->values($category, $ad['values']),
            ]);

            $created->update([
                'published_at' => now()->subHours($ad['hours_ago']),
            ]);

            foreach (self::imageFiles()[$ad['title']] ?? [] as $sort => $file) {
                $created->images()->create([
                    'path' => 'images/ads/'.$file,
                    'sort' => $sort,
                ]);
            }
        }
    }

    public static function profile(?int $cityId): array
    {
        return [
            'slug' => 'demo',
            'about' => 'Демо е публичен профил на продавач. Тук са контактите, описанието и всички активни обяви на акаунта.',
            'website' => 'https://example.com',
            'address' => 'бул. Витоша №1',
            'city_id' => $cityId,
            'cover' => 'images/sellers/demo-cover.svg',
            'is_verified' => true,
            'verified_at' => now(),
            'member_since_year' => 2024,
        ];
    }

    public static function imageFiles(): array
    {
        return [
            'BMW 320d, 2016, автоматик' => ['bmw-320d.jpg', 'bmw-320d-rear.jpg', 'bmw-320d-interior.jpg'],
            'Audi A4 2.0 TFSI' => ['audi-a4.jpg'],
            'VW Golf 1.6 TDI' => ['vw-golf.jpg'],
            'Двустаен апартамент под наем в центъра' => ['apartment-rent.jpg'],
            'Тристаен тухлен апартамент в Пловдив' => ['apartment-sale.jpg'],
            'iPhone 13, 128 GB' => ['iphone.jpg'],
            'Ъглов диван, три места' => ['sofa.jpg'],
            'Планински велосипед 29 цола' => ['bicycle.jpg'],
            'Skoda Octavia 1.6' => ['skoda-octavia.jpg'],
            'Ford Focus 1.0' => ['ford-focus.jpg'],
            'Toyota Yaris' => ['toyota-yaris.jpg'],
            'Hyundai i30' => ['hyundai-i30.jpg'],
            'BMW X5 xDrive' => ['bmw-x5.jpg'],
            'Opel Corsa, дълго карана' => ['opel-corsa.jpg'],
        ];
    }

    private function values(Category $category, array $labelled): array
    {
        $fields = $category->effectiveAttributes();
        $resolved = [];

        foreach ($labelled as $key => $value) {
            $field = $fields->firstWhere('key', $key);

            if (! $field) {
                throw new RuntimeException('Unknown field '.$key.' on '.$category->slug);
            }

            if ($field->type !== 'select') {
                $resolved[$key] = $value;

                continue;
            }

            $options = $field->options;

            if ($field->depends_on_attribute_id) {
                $parent = $fields->firstWhere('id', $field->depends_on_attribute_id);
                $parentLabel = $labelled[$parent->key] ?? null;
                $parentOption = $parent->options->firstWhere('label', $parentLabel);

                if (! $parentOption) {
                    throw new RuntimeException('Missing parent '.$parentLabel.' for '.$key);
                }

                $options = $options->where('parent_option_id', $parentOption->id);
            }

            $option = $options->firstWhere('label', $value);

            if (! $option) {
                throw new RuntimeException('Missing option '.$value.' for '.$key);
            }

            $resolved[$key] = $option->id;
        }

        return $resolved;
    }
}
