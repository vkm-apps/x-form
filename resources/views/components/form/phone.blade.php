{{-- Label --}}
@if ($label)
    @include('x-form::_label', [
        'for' => $uuid . '_input',
        'label' => $label,
        'icon' => $icon,
        'tooltip' => $tooltip,
        'popover' => $popover,
        'required' => $required,
    ])
@endif

@if ($group)
    <div
        @class([
            'flex items-center',
            'text-sm' => $group == 'sm',
            'text-lg' => $group == 'lg',
            'text-xl' => $group == 'xl',
        ])
    >
@endif

{{ $prepend ?? '' }}

@php
    $isLive = $component->hasModifier($attributes);
    $isDisabled = $attributes->has('disabled');
@endphp

<div
    wire:key="{{ $uuid }}_container"
    x-data="window.xFormPhone({
        model: {{ Js::from($model) }},
        isLive: {{ $isLive ? 'true' : 'false' }},
        international: {{ $international ? 'true' : 'false' }},
        defaultCountry: {{ Js::from($resolvedCountry) }},
        staticPlaceholder: {{ Js::from($placeholder ?? '') }},
        examplePlaceholder: {{ Js::from($examplePlaceholder ?? '') }},
        initialValue: {{ Js::from($resolvedValue ?? '') }},
    })"
    @keydown.escape.window="opened = false"
    @click.outside="opened = false"
    class="w-full"
>
    <div class="relative w-full flex items-stretch">
        {{-- Hidden input for traditional form submissions --}}
        <input
            type="hidden"
            id="{{ $uuid }}"
            name="{{ $name }}"
            :value="combinedValue"
        />

        {{-- Country Code Trigger --}}
        <button
            type="button"
            @click="if (!{{ $isDisabled ? 'true' : 'false' }}) opened = !opened"
            @if($isDisabled) disabled @endif
            :aria-expanded="opened"
            aria-haspopup="listbox"
            class="{{ config('x-form.phone.trigger') }} {{ $errors->has($rule) ? config('x-form.invalid') : '' }}"
        >
            @if($flagStyle)
                <span class="inline-flex items-center gap-1.5">
                    <template x-if="selected">
                        <i
                            class="{{ $flagStyle }}"
                            :class="`xf-flag-${selected.iso.toLowerCase()}`"
                            aria-hidden="true"
                        ></i>
                    </template>
                    <span x-text="selected ? selected.dial : '+'"></span>
                </span>
            @else
                <span x-text="selected ? selected.dial : '+'"></span>
            @endif
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5 opacity-60 shrink-0">
                <path d="m6 9 6 6 6-6"/>
            </svg>
        </button>

        {{-- Phone Number Input --}}
        @php
            $hasLoading = $isLive && $model;
        @endphp
        <div
            class="relative flex-1 rounded-r-lg"
            @if($hasLoading)
                wire:loading.attr="data-loading"
                wire:target="{{ $model }}"
            @endif
        >
            <input
                x-ref="phoneInput"
                {{
                    $component->cleanAttributes($attributes)
                        ->whereDoesntStartWith('wire:model')
                        ->class([
                            config('x-form.input'),
                            config('x-form.phone.input'),
                            'in-data-loading:pr-9' => $hasLoading,
                            config('x-form.invalid') => $errors->has($rule),
                        ])
                        ->merge([
                            'id' => $uuid . '_input',
                            'type' => 'tel',
                            'inputmode' => 'tel',
                            'autocomplete' => 'tel',
                            'wire:key' => $uuid . '_visible',
                        ])
                }}
                :class="{ '{{ config('x-form.invalid') }}': ambiguousHint }"
                :value="number"
                :placeholder="currentPlaceholder"
                @focus="onFocus()"
                @input="onInput($event)"
                @blur="onBlur()@if($validate === 'blur'); validate($event)@endif"

                @if($errors->has($rule))
                    aria-invalid="true"
                    aria-describedby="error-{{ $uuid }}"
                @endif

                @if ($validate && $validate !== 'blur')
                    @keyup="validate"
                @endif
            />
        </div>

        {{-- Lazy-rendered Searchable Dropdown --}}
        <template x-if="opened">
            <div
                class="{{ config('x-form.dropdown.background') }} top-full left-0 mt-1 max-h-64 flex flex-col"
                role="listbox"
            >
                <div class="p-2 sticky top-0 bg-white/95 dark:bg-zinc-900/95 border-b {{ config('x-form.dropdown.search.border') }}">
                    <input
                        x-ref="searchInput"
                        type="text"
                        x-model="search"
                        placeholder="{{ __('Search country, ISO or +code...') }}"
                        class="{{ config('x-form.dropdown.search.input') }}"
                    />
                </div>

                <div class="overflow-y-auto flex-1">
                    <template x-for="country in filteredCountries" :key="country.iso">
                        <button
                            type="button"
                            @click="selectCountry(country)"
                            class="{{ config('x-form.dropdown.item') }}"
                            :class="{ 'disabled': selected && selected.iso === country.iso }"
                            role="option"
                            :aria-selected="selected && selected.iso === country.iso"
                        >
                            @if($flagStyle)
                                <i
                                    class="{{ $flagStyle }}"
                                    :class="`xf-flag-${country.iso.toLowerCase()}`"
                                    aria-hidden="true"
                                ></i>
                            @endif
                            <span x-text="`${country.name} (${country.iso})`" class="truncate"></span>
                            <span x-text="country.dial" class="ml-auto pr-4 opacity-60 shrink-0 font-mono text-xs"></span>
                        </button>
                    </template>

                    <div
                        x-show="filteredCountries.length === 0"
                        class="px-4 py-3 text-sm opacity-60 text-center"
                    >
                        {{ __('No countries found') }}
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Smart Rescue Suggestion Chip / Ambiguous Hint / Rescued Badge --}}
    <div x-show="suggestion" x-cloak class="mt-1.5">
        <button
            type="button"
            @click="applySuggestion()"
            class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-md border border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300 hover:bg-blue-500/20 transition"
        >
            <span>{{ __('Did you mean') }}</span>
            <strong x-text="suggestion?.number"></strong>?
        </button>
    </div>

    <div x-show="ambiguousHint" x-cloak class="mt-1 text-xs text-amber-600 dark:text-amber-400">
        {{ __('Check the number or add a country code (e.g., +33).') }}
    </div>

    <div x-show="rescuedBadge" x-cloak class="mt-1 text-xs text-emerald-600 dark:text-emerald-400" x-text="rescuedBadge"></div>
</div>

{{ $append ?? '' }}

@if ($group)
    </div>
@endif

@error($rule)
    <div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
