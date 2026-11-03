@extends('layouts.app')

@section('title', 'Публикувай — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Нова обява</h1>
        <p class="mt-2 text-sm text-muted">Полетата се сменят според категорията. Подкатегорията включва и характеристиките на главната.</p>

        <form method="post" action="{{ route('ads.store') }}" enctype="multipart/form-data" data-ad-form class="mt-8 space-y-5">
            @csrf

            <div>
                <label for="category" class="mb-1.5 block text-sm text-muted">Категория</label>
                <select id="category" name="category" class="field">
                    @foreach($roots as $root)
                        <optgroup label="{{ $root->name }}">
                            @foreach($root->children as $child)
                                <option value="{{ $child->slug }}" @selected(old('category', $roots->first()->children->first()->slug) === $child->slug)>{{ $child->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('category') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="city_id" class="mb-1.5 block text-sm text-muted">Град</label>
                <select id="city_id" name="city_id" class="field">
                    @foreach($cities as $city)
                        <option value="{{ $city->id }}" @selected((string) old('city_id') === (string) $city->id)>{{ $city->name }}</option>
                    @endforeach
                </select>
                @error('city_id') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="title" class="mb-1.5 block text-sm text-muted">Заглавие</label>
                <input id="title" name="title" value="{{ old('title') }}" class="field" maxlength="120" required>
                @error('title') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="price" class="mb-1.5 block text-sm text-muted">Цена в евро</label>
                <input id="price" name="price" value="{{ old('price') }}" inputmode="numeric" class="field" placeholder="Празно означава по договаряне">
                @error('price') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm text-muted">Телефон</label>
                <input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" inputmode="tel" class="field" placeholder="0888 123 456" required>
                @error('phone') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm text-muted">Описание</label>
                <textarea id="description" name="description" rows="5" class="field h-auto py-3" required>{{ old('description') }}</textarea>
                @error('description') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="photos" class="mb-1.5 block text-sm text-muted">Снимки</label>
                <input id="photos" name="photos[]" type="file" accept="image/*" multiple class="block w-full text-sm text-muted file:mr-3 file:rounded-full file:border-0 file:bg-paper file:px-3 file:py-1.5 file:text-sm file:text-ink">
                <p class="mt-1 text-xs text-muted">До 8 снимки.</p>
                @error('photos') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                @error('photos.*') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            @foreach($roots as $root)
                @foreach($root->children as $child)
                    <fieldset data-category-panel="{{ $child->slug }}" class="space-y-5" @if(old('category', $roots->first()->children->first()->slug) !== $child->slug) hidden @endif>
                        <legend class="text-sm text-muted">{{ $root->name }} · {{ $child->name }}</legend>
                        @foreach($child->effectiveAttributes() as $field)
                            <div>
                                <label class="mb-1.5 block text-sm text-muted" for="field-{{ $child->slug }}-{{ $field->key }}">
                                    {{ $field->name }}@if($field->unit) ({{ $field->unit }})@endif
                                </label>
                                @if($field->type === 'select')
                                    <select
                                        id="field-{{ $child->slug }}-{{ $field->key }}"
                                        name="values[{{ $field->key }}]"
                                        class="field"
                                        data-attribute="{{ $field->key }}"
                                        @if($field->dependsOn) data-depends="{{ $field->dependsOn->key }}" @endif
                                        @disabled(false)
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
                                        @if($field->min_value !== null) min="{{ $field->min_value }}" @endif
                                        @if($field->max_value !== null) max="{{ $field->max_value }}" @endif
                                    >
                                @else
                                    <input id="field-{{ $child->slug }}-{{ $field->key }}" name="values[{{ $field->key }}]" value="{{ old('values.'.$field->key) }}" class="field" maxlength="120">
                                @endif
                                @error('values.'.$field->key) <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </fieldset>
                @endforeach
            @endforeach

            <button type="submit" class="rounded-full bg-paper px-5 py-2.5 text-sm font-medium text-ink transition hover:opacity-80">Публикувай</button>
        </form>
    </div>
@endsection
