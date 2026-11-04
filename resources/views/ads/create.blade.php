@extends('layouts.app')

@section('title', 'Публикувай — obyavi')

@php
    $initialStep = 1;

    if ($errors->any()) {
        $onFirst = false;
        $onSecond = false;
        $onThird = false;

        foreach ($errors->keys() as $key) {
            if (in_array($key, ['title', 'price', 'category', 'city_id', 'phone'], true)) {
                $onFirst = true;
            } elseif ($key === 'description' || $key === 'photos' || str_starts_with($key, 'photos')) {
                $onSecond = true;
            } elseif (str_starts_with($key, 'values')) {
                $onThird = true;
            }
        }

        $initialStep = $onFirst ? 1 : ($onSecond ? 2 : ($onThird ? 3 : 1));
    }

    $selectedCategory = old('category');
    $descriptionOld = (string) old('description', '');
    $tabClass = function (int $step) use ($initialStep): string {
        $base = 'rounded-xl border px-2 py-2 text-left text-xs sm:px-3 sm:text-sm ';

        return $base.($initialStep === $step
            ? 'border-paper bg-panel text-paper'
            : 'border-line text-muted');
    };
@endphp

@section('content')
    <div class="mx-auto w-full max-w-3xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Нова обява</h1>
        <p class="mt-2 text-sm text-muted">Три стъпки. Всяка се проверява, преди да продължите.</p>

        <form method="post" action="{{ route('ads.store') }}" enctype="multipart/form-data" novalidate data-ad-form data-initial-step="{{ $initialStep }}" class="mt-6 space-y-5 rounded-2xl border border-line bg-card p-5 sm:p-6">
            @csrf

            <div class="grid grid-cols-3 gap-2">
                <button type="button" data-goto="1" class="{{ $tabClass(1) }}" @if($initialStep === 1) aria-current="step" @endif>
                    <span class="block text-xs text-muted">Стъпка 1</span>
                    Данни
                </button>
                <button type="button" data-goto="2" class="{{ $tabClass(2) }}" @if($initialStep === 2) aria-current="step" @endif>
                    <span class="block text-xs text-muted">Стъпка 2</span>
                    Снимки и описание
                </button>
                <button type="button" data-goto="3" class="{{ $tabClass(3) }}" @if($initialStep === 3) aria-current="step" @endif>
                    <span class="block text-xs text-muted">Стъпка 3</span>
                    Характеристики
                </button>
            </div>

            <div data-step="1" class="space-y-4" @if($initialStep !== 1) hidden @endif>
                <div class="grid grid-cols-[minmax(0,1fr)_8.5rem] gap-3">
                    <div>
                        <label for="title" class="mb-1.5 block text-sm text-muted">Заглавие</label>
                        <input id="title" name="title" value="{{ old('title') }}" class="field" maxlength="120">
                        <p data-error-for="title" class="mt-1 text-sm text-red-400" @unless($errors->has('title')) hidden @endunless>{{ $errors->first('title') }}</p>
                    </div>
                    <div>
                        <label for="price" class="mb-1.5 block text-sm text-muted">Цена</label>
                        <input id="price" name="price" value="{{ old('price') }}" inputmode="numeric" class="field" placeholder="€">
                        <p data-error-for="price" class="mt-1 text-sm text-red-400" @unless($errors->has('price')) hidden @endunless>{{ $errors->first('price') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="category" class="mb-1.5 block text-sm text-muted">Категория</label>
                        <select id="category" name="category" class="field">
                            <option value="">Изберете</option>
                            @foreach($roots as $root)
                                <optgroup label="{{ $root->name }}">
                                    @foreach($root->children as $child)
                                        <option value="{{ $child->slug }}" @selected($selectedCategory === $child->slug)>{{ $child->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <p data-error-for="category" class="mt-1 text-sm text-red-400" @unless($errors->has('category')) hidden @endunless>{{ $errors->first('category') }}</p>
                    </div>
                    <div>
                        <label for="city_id" class="mb-1.5 block text-sm text-muted">Град</label>
                        <select id="city_id" name="city_id" class="field">
                            <option value="">Изберете</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((string) old('city_id') === (string) $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </select>
                        <p data-error-for="city_id" class="mt-1 text-sm text-red-400" @unless($errors->has('city_id')) hidden @endunless>{{ $errors->first('city_id') }}</p>
                    </div>
                </div>

                <div>
                    <label for="phone" class="mb-1.5 block text-sm text-muted">Телефон</label>
                    <input id="phone" name="phone" value="{{ old('phone', auth()->user()->phoneDisplay()) }}" inputmode="tel" autocomplete="tel" class="field" placeholder="0888 123 456">
                    <p class="mt-1 text-xs text-muted">Запазва се в профила и се попълва при следващите обяви.</p>
                    <p data-error-for="phone" class="mt-1 text-sm text-red-400" @unless($errors->has('phone')) hidden @endunless>{{ $errors->first('phone') }}</p>
                </div>
            </div>

            <div data-step="2" class="space-y-4" @if($initialStep !== 2) hidden @endif>
                <div>
                    <p class="mb-1.5 text-sm text-muted">Снимки</p>
                    <div data-drop class="rounded-2xl border-2 border-dashed border-line">
                        <label for="photos" class="flex min-h-72 cursor-pointer flex-col items-center justify-center px-6 text-center sm:min-h-80">
                            <span class="text-base">Пуснете снимките тук</span>
                            <span class="mt-1 text-sm text-muted">или изберете от устройството</span>
                        </label>
                    </div>
                    <input id="photos" data-photos name="photos[]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="sr-only">
                    <p class="mt-2 text-xs text-muted">До 8 снимки, всяка до 5 MB. Влачете ги, за да ги подредите. Първата е основна.</p>
                    <ul data-photo-list class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-4"></ul>
                    <p data-error-for="photos" class="mt-1 text-sm text-red-400" @unless($errors->has('photos') || $errors->has('photos.*')) hidden @endunless>{{ $errors->first('photos') ?: $errors->first('photos.*') }}</p>
                </div>

                <div>
                    <p class="mb-1.5 text-sm text-muted">Описание</p>
                    <div data-editor class="overflow-hidden rounded-xl border border-line">
                        <div class="flex flex-wrap gap-1 border-b border-line bg-panel px-2 py-2" role="toolbar" aria-label="Форматиране">
                            <button type="button" data-cmd="bold" class="rounded-lg px-2 py-1 text-sm font-medium" title="Удебелен">B</button>
                            <button type="button" data-cmd="italic" class="rounded-lg px-2 py-1 text-sm italic" title="Курсив">I</button>
                            <button type="button" data-cmd="underline" class="rounded-lg px-2 py-1 text-sm underline" title="Подчертан">U</button>
                            <button type="button" data-cmd="insertUnorderedList" class="rounded-lg px-2 py-1 text-sm" title="Списък">Списък</button>
                            <button type="button" data-link class="rounded-lg px-2 py-1 text-sm" title="Връзка">Връзка</button>
                        </div>
                        <div data-editor-body contenteditable="true" role="textbox" aria-multiline="true" class="min-h-48 whitespace-pre-wrap px-3 py-3 text-sm outline-none">@if(str_contains($descriptionOld, '<')){!! \App\Models\Ad::sanitizeHtml($descriptionOld) !!}@else{{ $descriptionOld }}@endif</div>
                    </div>
                    <textarea name="description" data-description hidden>{{ $descriptionOld }}</textarea>
                    <p data-error-for="description" class="mt-1 text-sm text-red-400" @unless($errors->has('description')) hidden @endunless>{{ $errors->first('description') }}</p>
                </div>
            </div>

            <div data-step="3" class="space-y-5" @if($initialStep !== 3) hidden @endif>
                @foreach($roots as $root)
                    @foreach($root->children as $child)
                        <fieldset data-category-panel="{{ $child->slug }}" class="space-y-5" @if($selectedCategory !== $child->slug) hidden @endif>
                            <legend class="text-sm text-muted">{{ $root->name }} · {{ $child->name }}</legend>
                            @forelse($child->effectiveAttributes() as $field)
                                <div>
                                    <label class="mb-1.5 block text-sm text-muted" for="field-{{ $child->slug }}-{{ $field->key }}">
                                        {{ $field->name }}
                                        @if($field->unit)({{ $field->unit }})@endif
                                        @if($field->is_required)<span aria-hidden="true"> *</span>@endif
                                    </label>
                                    @if($field->type === 'select')
                                        <select
                                            id="field-{{ $child->slug }}-{{ $field->key }}"
                                            name="values[{{ $field->key }}]"
                                            class="field"
                                            data-attribute="{{ $field->key }}"
                                            data-label="{{ $field->name }}"
                                            @if($field->is_required) data-required="1" @endif
                                            @if($field->dependsOn) data-depends="{{ $field->dependsOn->key }}" @endif
                                            @disabled($selectedCategory !== $child->slug)
                                        >
                                            <option value="">Изберете</option>
                                            @foreach($field->options as $option)
                                                <option value="{{ $option->id }}" data-parent="{{ $option->parent_option_id }}" @selected((string) old('values.'.$field->key) === (string) $option->id)>{{ $option->label }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($field->type === 'number')
                                        <input
                                            id="field-{{ $child->slug }}-{{ $field->key }}"
                                            name="values[{{ $field->key }}]"
                                            value="{{ old('values.'.$field->key) }}"
                                            inputmode="numeric"
                                            class="field"
                                            data-label="{{ $field->name }}"
                                            @if($field->is_required) data-required="1" @endif
                                            @if($field->min_value !== null) min="{{ $field->min_value }}" @endif
                                            @if($field->max_value !== null) max="{{ $field->max_value }}" @endif
                                            @disabled($selectedCategory !== $child->slug)
                                        >
                                    @else
                                        <input
                                            id="field-{{ $child->slug }}-{{ $field->key }}"
                                            name="values[{{ $field->key }}]"
                                            value="{{ old('values.'.$field->key) }}"
                                            class="field"
                                            maxlength="120"
                                            data-label="{{ $field->name }}"
                                            @if($field->is_required) data-required="1" @endif
                                            @disabled($selectedCategory !== $child->slug)
                                        >
                                    @endif
                                    <p data-field-error class="mt-1 text-sm text-red-400" @unless($selectedCategory === $child->slug && $errors->has('values.'.$field->key)) hidden @endunless>@if($selectedCategory === $child->slug){{ $errors->first('values.'.$field->key) }}@endif</p>
                                </div>
                            @empty
                                <p class="text-sm text-muted">Няма допълнителни характеристики.</p>
                            @endforelse
                        </fieldset>
                    @endforeach
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-line pt-5">
                <button type="button" data-back class="rounded-full border border-line px-5 py-2.5 text-sm" @if($initialStep === 1) hidden @endif>Назад</button>
                <div class="ml-auto flex gap-2">
                    <button type="button" data-next class="rounded-full bg-paper px-5 py-2.5 text-sm font-medium text-ink" @if($initialStep === 3) hidden @endif>Напред</button>
                    <button type="submit" data-publish class="rounded-full bg-paper px-5 py-2.5 text-sm font-medium text-ink" @if($initialStep !== 3) hidden @endif>Публикувай</button>
                </div>
            </div>
        </form>
    </div>

    <div data-publish-overlay hidden class="fixed inset-0 z-50 flex items-center justify-center bg-page/80 px-4" role="status" aria-live="assertive">
        <div class="rounded-2xl border border-line bg-card px-8 py-7 text-center">
            <div data-spinner class="mx-auto h-10 w-10 rounded-full border-2 border-line border-t-paper"></div>
            <p class="mt-4 text-base font-medium">Обявата се създава</p>
        </div>
    </div>
@endsection
