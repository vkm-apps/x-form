@once
    <script>
        window.__xFormCountries = window.__xFormCountries || {{ Js::from(\VkmApps\XForm\Support\Countries::all()) }};

        window.xFormPhone = window.xFormPhone || function (config) {
            return {
                opened: false,
                search: '',
                number: '',
                selected: config.defaultCountry || null,
                model: config.model || null,
                isLive: Boolean(config.isLive),
                initialValue: config.initialValue ?? '',

                get countries() {
                    return window.__xFormCountries || [];
                },

                get filteredCountries() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) {
                        return this.countries;
                    }
                    const qNoPlus = q.replace(/^\+/, '');
                    return this.countries.filter((c) =>
                        c.name.toLowerCase().includes(q) ||
                        c.iso.toLowerCase().includes(q) ||
                        c.dial.toLowerCase().includes(q) ||
                        (qNoPlus !== '' && c.dial.slice(1).includes(qNoPlus))
                    );
                },

                get combinedValue() {
                    const num = this.sanitizeNumber(this.number).trim();
                    if (!num) {
                        return '';
                    }
                    return this.selected?.dial ? `${this.selected.dial} ${num}` : num;
                },

                sanitizeNumber(raw) {
                    return String(raw ?? '')
                        .replace(/[^0-9 ]/g, '')
                        .replace(/ +/g, ' ')
                        .replace(/^ +/, '');
                },

                init() {
                    let raw = this.initialValue;
                    if (typeof this.$wire !== 'undefined' && this.model) {
                        const wireVal = this.$wire.get(this.model);
                        if (wireVal !== undefined && wireVal !== null && wireVal !== '') {
                            raw = wireVal;
                        }
                    }

                    this.applyRawValue(raw);

                    this.$watch('opened', (isOpen) => {
                        if (isOpen) {
                            this.$nextTick(() => this.$refs.searchInput?.focus());
                        } else {
                            this.search = '';
                        }
                    });
                },

                applyRawValue(raw) {
                    const str = String(raw ?? '').trim();
                    if (!str) {
                        this.number = '';
                        return;
                    }

                    if (str.startsWith('+')) {
                        const compact = str.replace(/\s+/g, '');
                        let bestMatch = null;
                        for (const c of this.countries) {
                            if (compact.startsWith(c.dial) && (!bestMatch || c.dial.length > bestMatch.dial.length)) {
                                bestMatch = c;
                            }
                        }
                        if (bestMatch) {
                            this.selected = bestMatch;
                            const rest = str.startsWith(bestMatch.dial)
                                ? str.slice(bestMatch.dial.length)
                                : compact.slice(bestMatch.dial.length);
                            this.number = this.sanitizeNumber(rest);
                            return;
                        }
                    }

                    this.number = this.sanitizeNumber(str);
                },

                onInput(e) {
                    const cleaned = this.sanitizeNumber(e.target.value);
                    this.number = cleaned;
                    if (e.target.value !== cleaned) {
                        e.target.value = cleaned;
                    }
                    this.syncWire();
                },

                selectCountry(country) {
                    this.selected = country;
                    this.opened = false;
                    this.search = '';
                    if (this.number.trim() !== '') {
                        this.syncWire();
                    }
                    this.$nextTick(() => this.$refs.phoneInput?.focus());
                },

                syncWire() {
                    if (typeof this.$wire !== 'undefined' && this.model) {
                        this.$wire.set(this.model, this.combinedValue, this.isLive);
                    }
                },
            };
        };
    </script>
@endonce

{{-- Label --}}
@if ($label)
    <x-form.label
        :for="$uuid . '_input'"
        :label="$label"
        :model="$model"
        :modifier="$component->hasModifier($attributes)"
        :icon="$icon"
        :tooltip="$tooltip"
        :help="$help"
        :required="$required"
    />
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
        defaultCountry: {{ Js::from($resolvedCountry) }},
        initialValue: {{ Js::from($value ?? '') }},
    })"
    @keydown.escape.window="opened = false"
    @click.outside="opened = false"
    class="relative w-full flex items-stretch"
>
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
                    <span
                        class="xf-flag xf-flag--{{ $flagStyle }}"
                        :class="`xf-flag-${selected.iso.toLowerCase()}`"
                        aria-hidden="true"
                    ></span>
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
    <input
        x-ref="phoneInput"
        {{
            $component->cleanAttributes($attributes)
                ->whereDoesntStartWith('wire:model')
                ->class([
                    config('x-form.input'),
                    config('x-form.phone.input'),
                    config('x-form.invalid') => $errors->has($rule),
                ])
                ->merge([
                    'id' => $uuid . '_input',
                    'type' => 'tel',
                    'inputmode' => 'tel',
                    'autocomplete' => 'tel-national',
                    'wire:key' => $uuid . '_visible',
                    'placeholder' => $placeholder,
                ])
        }}
        :value="number"
        @input="onInput($event)"

        @if($errors->has($rule))
            aria-invalid="true"
            aria-describedby="error-{{ $uuid }}"
        @endif

        @if ($validate)
            @if ($validate === 'blur')
                @blur="validate"
            @else
                @keyup="validate"
            @endif
        @endif
    />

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
                    class="w-full px-2.5 py-1.5 text-sm rounded-md bg-transparent border {{ config('x-form.dropdown.search.border') }} outline-none"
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
                            <span
                                class="xf-flag xf-flag--{{ $flagStyle }}"
                                :class="`xf-flag-${country.iso.toLowerCase()}`"
                                aria-hidden="true"
                            ></span>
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

{{ $append ?? '' }}

@if ($group)
    </div>
@endif

@error($rule)
    <div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
