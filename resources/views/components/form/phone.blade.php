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
        uuid: {{ Js::from($uuid) }},
        model: {{ Js::from($model) }},
        isLive: {{ $isLive ? 'true' : 'false' }},
        international: {{ $international ? 'true' : 'false' }},
        defaultCountry: {{ Js::from($resolvedCountry) }},
        commonCountries: {{ Js::from($commonCountries) }},
        staticPlaceholder: {{ Js::from($placeholder ?? '') }},
        examplePlaceholder: {{ Js::from($examplePlaceholder ?? '') }},
        initialValue: {{ Js::from($resolvedValue ?? '') }},
    })"
    @keydown.escape.window="opened = false"
    @click.outside="handleOutsideClick($event)"
    class="w-full"
>
    <div x-ref="phoneWrap" class="relative w-full flex items-stretch">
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
            x-ref="trigger"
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
            $hasLoading = $component->loadingEnabled() && $isLive && $model;
        @endphp
        <div
            class="relative flex-1 rounded-r-lg"
            @if($hasLoading)
                wire:loading.attr="data-xf-loading"
                wire:target="{{ $model }}"
                data-xf-loading-style="{{ $component->loadingStyle() }}"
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
                            'in-data-xf-loading:pr-9' => $hasLoading,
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
                    @keyup="validate($event)"
                @endif
            />
        </div>

        {{-- Lazy-rendered Teleported Searchable Dropdown --}}
        <template x-teleport="body">
            <template x-if="opened">
                <div
                    x-ref="dropdownPanel"
                    :style="dropdownStyle"
                    class="{{ config('x-form.dropdown.background') }} flex flex-col"
                    role="listbox"
                    :aria-activedescendant="activeIndex >= 0 ? `xf-phone-opt-${uid}-${activeIndex}` : null"
                >
                    <div class="xf-dropdown-search-header {{ config('x-form.dropdown.search.border') }}">
                        <input
                            x-ref="searchInput"
                            type="text"
                            x-model="search"
                            @keydown="onSearchKeydown($event)"
                            placeholder="{{ __('Search country, ISO or +code...') }}"
                            class="{{ config('x-form.dropdown.search.input') }}"
                        />
                    </div>

                    <div class="overflow-y-auto flex-1">
                        {{-- Common Countries --}}
                        <template x-if="commonCountriesList.length > 0">
                            <div>
                                <div class="xf-dropdown-group-label" role="presentation">{{ __('Common') }}</div>
                                <template x-for="(country, cIdx) in commonCountriesList" :key="'common-' + country.iso">
                                    <button
                                        type="button"
                                        :id="`xf-phone-opt-${uid}-${cIdx}`"
                                        :data-xf-phone-active="activeIndex === cIdx ? 'true' : null"
                                        @mouseenter="activeIndex = cIdx"
                                        @click="selectCountry(country)"
                                        class="{{ config('x-form.dropdown.item') }}"
                                        :class="{
                                            'xf-search-item-active': activeIndex === cIdx,
                                            'disabled': selected && selected.iso === country.iso
                                        }"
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
                                <div class="xf-dropdown-group-label" style="border-top: 1px solid var(--xf-divider-color);" role="presentation">{{ __('All countries') }}</div>
                            </div>
                        </template>

                        {{-- All / Filtered Countries --}}
                        <template x-for="(country, fIdx) in filteredCountries" :key="country.iso">
                            <button
                                type="button"
                                :id="`xf-phone-opt-${uid}-${commonCountriesList.length + fIdx}`"
                                :data-xf-phone-active="activeIndex === (commonCountriesList.length + fIdx) ? 'true' : null"
                                @mouseenter="activeIndex = commonCountriesList.length + fIdx"
                                @click="selectCountry(country)"
                                class="{{ config('x-form.dropdown.item') }}"
                                :class="{
                                    'xf-search-item-active': activeIndex === (commonCountriesList.length + fIdx),
                                    'disabled': selected && selected.iso === country.iso
                                }"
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
                            class="xf-search-empty"
                        >
                            {{ __('No countries found') }}
                        </div>
                    </div>
                </div>
            </template>
        </template>
    </div>

    {{-- Smart Rescue Suggestion Chip / Ambiguous Hint / Rescued Badge --}}
    <div x-show="suggestion" x-cloak class="mt-1.5">
        <button
            type="button"
            @click="applySuggestion()"
            class="xf-phone-suggestion"
        >
            <span>{{ __('Did you mean') }}</span>
            <strong x-text="suggestion?.number"></strong>?
        </button>
    </div>

    <div x-show="ambiguousHint" x-cloak class="xf-phone-hint">
        {{ __('Check the number or add a country code (e.g., +33).') }}
    </div>

    <div x-show="rescuedBadge" x-cloak class="xf-phone-rescued" x-text="rescuedBadge"></div>
</div>

{{ $append ?? '' }}

@if ($group)
    </div>
@endif

@error($rule)
    <div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
