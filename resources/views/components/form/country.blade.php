@once
    <script>
        window.__xFormCountries = window.__xFormCountries || {{ Js::from(\VkmApps\XForm\Support\Countries::all()) }};

        window.xFormCountry = window.xFormCountry || function (config) {
            return {
                opened: false,
                search: '',
                model: '',
                title: config.defaultTitle || '-',
                defaultTitle: config.defaultTitle || '-',
                modelName: config.model || null,
                isLive: Boolean(config.isLive),
                searchable: Boolean(config.searchable),
                initialValue: config.initialValue ?? '',
                customItems: Array.isArray(config.customItems) && config.customItems.length ? config.customItems : null,

                get items() {
                    return this.customItems || (window.__xFormCountries || []);
                },

                get filteredItems() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) {
                        return this.items;
                    }
                    return this.items.filter((item) =>
                        item.name.toLowerCase().includes(q) ||
                        String(item.iso).toLowerCase().includes(q)
                    );
                },

                init() {
                    let current = this.initialValue;
                    if (typeof this.$wire !== 'undefined' && this.modelName) {
                        const wireVal = this.$wire.get(this.modelName);
                        if (wireVal !== undefined && wireVal !== null) {
                            current = wireVal;
                        }
                    }

                    this.syncFromValue(current);

                    if (this.searchable) {
                        this.$watch('opened', (isOpen) => {
                            if (isOpen) {
                                this.$nextTick(() => this.$refs.searchInput?.focus());
                            } else {
                                this.search = '';
                            }
                        });
                    }
                },

                syncFromValue(val) {
                    const key = typeof val === 'boolean' ? String(Number(val)) : String(val ?? '');
                    if (!key) {
                        this.model = '';
                        this.title = this.defaultTitle;
                        return;
                    }

                    const upper = key.toUpperCase();
                    const found = this.items.find((item) =>
                        String(item.iso) === key || String(item.iso).toUpperCase() === upper
                    );

                    this.model = found ? String(found.iso) : key;
                    this.title = found ? found.name : this.defaultTitle;
                },

                selectItem(item) {
                    this.model = String(item.iso);
                    this.title = item.name;
                    this.opened = false;
                    this.search = '';

                    if (typeof this.$wire !== 'undefined' && this.modelName) {
                        this.$wire.set(this.modelName, this.model, this.isLive);
                    }
                },

                clearItem() {
                    this.model = '';
                    this.title = this.defaultTitle;
                    this.opened = false;
                    this.search = '';

                    if (typeof this.$wire !== 'undefined' && this.modelName) {
                        this.$wire.set(this.modelName, '', this.isLive);
                    }
                },
            };
        };
    </script>
@endonce

@php
    $isLive = $live || $attributes->has('live') || $component->hasLiveModifier($attributes);
    $customItems = !empty($list)
        ? collect($list)->map(fn ($id, $itemTitle) => ['iso' => (string) $id, 'name' => (string) $itemTitle])->values()->all()
        : [];
@endphp

<div
    id="{{ $uuid }}"
    wire:key="{{ $uuid }}"
>
    @if($label)
        <x-form.label
            :label="$label"
            :model="$model"
            :modifier="$isLive"
            :tooltip="$tooltip"
            :help="$help"
            :required="$required"
        />
    @endif

    <div
        class="relative"
        x-data="window.xFormCountry({
            model: {{ Js::from($model) }},
            isLive: {{ $isLive ? 'true' : 'false' }},
            defaultTitle: {{ Js::from($placeholder) }},
            searchable: {{ $searchable ? 'true' : 'false' }},
            initialValue: {{ Js::from($value ?? '') }},
            customItems: {{ Js::from($customItems) }},
        })"
        @if($model)
            x-effect="syncFromValue($wire.get('{{ $model }}'))"
        @endif
        @keyup.escape="opened = false"
        @click.outside="opened = false"
    >
        <input
            type="hidden"
            name="{{ $name }}"
            :value="model"
        />

        <button
            type="button"
            x-ref="dropdown"
            @click="opened = !opened"
            {{
                $component->cleanAttributes($attributes)
                    ->class([
                        config('x-form.dropdown.input'),
                        config('x-form.invalid') => $errors->has($rule),
                    ])->merge([
                        'id' => 'btn_' . $uuid,
                        'class' => config('x-form.dropdown.button', ''),
                    ])
            }}
            :aria-expanded="opened"
            aria-haspopup="listbox"
        >
            @if($icon)
                @if(str($icon)->contains(['<i', '<svg', '<img', '<span']))
                    {!! $icon !!}
                @else
                    <i class="{{ $icon }} me-1"></i>
                @endif
            @endif

            <span class="capitalize text-sm bg-transparent! border-none! truncate w-full flex items-center gap-2 pe-4">
                @if($flagStyle)
                    <template x-if="model && title !== defaultTitle">
                        <span
                            class="xf-flag xf-flag--{{ $flagStyle }}"
                            :class="`xf-flag-${String(model).toLowerCase()}`"
                            aria-hidden="true"
                        ></span>
                    </template>
                @endif
                <span class="truncate" x-text="title"></span>
            </span>

            <template x-if="title != @js($placeholder)">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="{{ config('x-form.icon_size') }}"
                    @click.stop="clearItem()"
                >
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </template>

            <template x-if="title == @js($placeholder)">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="{{ config('x-form.icon_size') }}"
                >
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </template>
        </button>

        <template x-if="opened">
            <div
                class="{{ config('x-form.dropdown.background') }} z-[1040] top-full left-0 mt-1 flex flex-col"
                aria-labelledby="{{ 'btn_' . $uuid }}"
                style="min-width: {{ $minWidth }}; max-height: {{ $maxHeight }};"
                role="listbox"
            >
                @if($searchable)
                    <div class="p-2 sticky top-0 bg-white/95 dark:bg-zinc-900/95 border-b {{ config('x-form.dropdown.search.border') }}">
                        <input
                            x-ref="searchInput"
                            type="search"
                            x-model="search"
                            @keyup.escape.stop="opened = false"
                            placeholder="{{ __('Search country or ISO...') }}"
                            class="w-full px-2.5 py-1.5 text-sm rounded-md bg-transparent border {{ config('x-form.dropdown.search.border') }} outline-none"
                        />
                    </div>
                @endif

                <div class="overflow-y-auto flex-1">
                    <button
                        type="button"
                        class="{{ config('x-form.dropdown.item') }}"
                        @click="clearItem()"
                    >
                        -
                    </button>

                    <template x-for="country in filteredItems" :key="country.iso">
                        <button
                            type="button"
                            class="{{ config('x-form.dropdown.item') }}"
                            :class="{ 'disabled': model == country.iso }"
                            @click="selectItem(country)"
                            role="option"
                            :aria-selected="model == country.iso"
                        >
                            @if($flagStyle)
                                <span
                                    class="xf-flag xf-flag--{{ $flagStyle }}"
                                    :class="`xf-flag-${String(country.iso).toLowerCase()}`"
                                    aria-hidden="true"
                                ></span>
                            @endif
                            <span x-text="country.name" class="truncate"></span>
                        </button>
                    </template>

                    <div
                        x-show="filteredItems.length === 0"
                        class="px-4 py-3 text-sm opacity-60 text-center"
                    >
                        {{ __('No countries found') }}
                    </div>
                </div>
            </div>
        </template>

        @error($rule)
            <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
        @enderror
    </div>
</div>
