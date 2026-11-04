<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'cities' => City::query()->orderBy('sort')->get(),
            'suggestedSlug' => $user->slug ?: Str::slug($user->name),
        ]);
    }

    public function ads(Request $request): View
    {
        $user = $request->user();

        return view('profile.ads', [
            'ads' => $user->ads()->with('images')->whereNotNull('published_at')->latest('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge([
            'slug' => Str::lower(trim($request->string('slug')->toString())),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('users', 'slug')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail): void {
                $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

                if (strlen($digits) < 8 || strlen($digits) > 15) {
                    $fail('Въведете валиден телефон.');
                }
            }],
            'about' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url', 'max:255', 'regex:/^https?:\/\//i'],
            'address' => ['nullable', 'string', 'max:160'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'logo' => ['nullable', 'image', 'max:5120'],
            'cover' => ['nullable', 'image', 'max:5120'],
        ], [
            'name.required' => 'Въведете име.',
            'slug.required' => 'Въведете адрес на профила.',
            'slug.regex' => 'Адресът може да съдържа малки латински букви, цифри и тире.',
            'slug.unique' => 'Този адрес вече е зает.',
            'phone.required' => 'Въведете телефон.',
            'website.url' => 'Въведете пълен адрес, например https://example.com.',
            'website.regex' => 'Адресът трябва да започва с http:// или https://.',
            'logo.image' => 'Логото трябва да е снимка.',
            'cover.image' => 'Корицата трябва да е снимка.',
        ]);

        $phone = preg_replace('/\D+/', '', $data['phone']) ?? '';

        $user->fill([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'phone' => $phone,
            'about' => $data['about'] ?? null,
            'website' => $data['website'] ?? null,
            'address' => $data['address'] ?? null,
            'city_id' => $data['city_id'] ?? null,
        ]);

        if ($request->file('logo') instanceof UploadedFile) {
            $this->replaceImage($user, 'avatar', $request->file('logo'), 'logo');
        }

        if ($request->file('cover') instanceof UploadedFile) {
            $this->replaceImage($user, 'cover', $request->file('cover'), 'cover');
        }

        $user->save();

        return redirect()->route('sellers.show', $user)->with('status', 'Профилът е запазен.');
    }

    private function replaceImage(User $user, string $column, UploadedFile $file, string $name): void
    {
        $previous = $user->{$column};
        $extension = $file->guessExtension() ?: 'jpg';
        $user->{$column} = $file->storeAs('sellers/'.$user->id, $name.'.'.$extension, 'public');

        if (! is_string($previous) || str_starts_with($previous, 'images/') || str_starts_with($previous, 'http://') || str_starts_with($previous, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($previous);
    }
}
