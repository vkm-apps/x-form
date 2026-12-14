@once
    <script>
        window.xFormSelect = window.xFormSelect || function (config) {
            return {
                opened: false,
                search: '',
                model: '',
                title: config.defaultTitle || '-',
                defaultTitle: config.defaultTitle || '-',
                modelName: config.model || null,
                isLive: Boolean(config.isLive),
                searchable: Boolean(config.searchable),
                html: Boolean(config.html),
                grouped: Boolean(config.grouped),
                initialValue: config.initialValue ?? '',
                rawList: Array.isArray(config.list) ? config.list : [],
                valueMap: null,

                get filteredFlat() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) {
                        return this.rawList;
                    }
                    return this.rawList.filter((item) => item.search.includes(q));
                },

                get filteredGroups() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) {
                        return this.rawList;
                    }

                    const result = [];
                    for (const grp of this.rawList) {
                        if (grp.search.includes(q)) {
                            result.push(grp);
                            continue;
                        }
                        const matched = grp.items.filter((item) => item.search.includes(q));
                        if (matched.length > 0) {
                            result.push({
                                label: grp.label,
                                value: grp.value,
                                selectable: grp.selectable,
                                search: grp.search,
                                items: matched,
                            });
                        }
                    }
                    return result;
                },

                get hasResults() {
                    return this.grouped
                        ? this.filteredGroups.length > 0
                        : this.filteredFlat.length > 0;
                },

                init() {
                    this.valueMap = new Map();
                    if (this.grouped) {
                        for (const grp of this.rawList) {
                            if (grp.selectable && grp.value !== null && grp.value !== '') {
                                this.valueMap.set(String(grp.value), grp.label);
                            }
                            for (const item of grp.items) {
                                this.valueMap.set(String(item.value), item.label);
                            }
                        }
                    } else {
                        for (const item of this.rawList) {
                            this.valueMap.set(String(item.value), item.label);
                        }
                    }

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
                    if (val === undefined || val === null || val === '') {
                        this.model = '';
                        this.title = this.defaultTitle;
                        return;
                    }

                    const key = typeof val === 'boolean' ? String(Number(val)) : String(val);
                    this.model = key;
                    this.title = this.valueMap && this.valueMap.has(key)
                        ? this.valueMap.get(key)
                        : this.defaultTitle;
                },

                isSelected(value) {
                    return this.model !== '' && String(this.model) === String(value);
                },

                selectItem(value, label) {
                    this.model = String(value);
                    this.title = label;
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
    $isGrouped = $component->isGrouped();
    $normalizedList = $component->normalizedList();
    $itemRichClass = $html ? 'whitespace-normal! normal-case! block!' : '';
@endphp

<div
    id="{{ $uuid }}"
    wire:key="{{ $uuid }}"
>
    @if($label)
        @include('x-form::_label', [
            'for' => null,
            'label' => $label,
            'icon' => null,
            'tooltip' => $tooltip,
            'popover' => $popover,
            'required' => $required,
        ])
    @endif

    <div
        class="relative"
        x-data="window.xFormSelect({
            model: {{ Js::from($model) }},
            isLive: {{ $isLive ? 'true' : 'false' }},
            defaultTitle: {{ Js::from($placeholder) }},
            searchable: {{ $searchable ? 'true' : 'false' }},
            html: {{ $html ? 'true' : 'false' }},
            grouped: {{ $isGrouped ? 'true' : 'false' }},
            initialValue: {{ Js::from($value ?? '') }},
            list: {{ Js::from($normalizedList) }},
        })"
        @if($model)
            x-effect="if (typeof $wire !== 'undefined') syncFromValue($wire.get('{{ $model }}'))"
        @endif
        @keyup.escape="opened = false"
        @click.outside="opened = false"
    >
        @if($name)
            <input
                type="hidden"
                name="{{ $name }}"
                :value="model"
            />
        @endif

        @php
            $hasLoading = $component->loadingEnabled() && $isLive && $model;
        @endphp

        <div
            class="relative w-full rounded-lg"
            @if($hasLoading)
                wire:loading.attr="data-xf-loading"
                wire:target="{{ $model }}"
                data-xf-loading-style="{{ $component->loadingStyle() }}"
            @endif
        >
            <button
                type="button"
                x-ref="dropdown"
                @click="opened = !opened"
                {{
                    $component->cleanAttributes($attributes)
                        ->class([
                            config('x-form.dropdown.input'),
                            'in-data-xf-loading:pr-9' => $hasLoading,
                            config('x-form.invalid') => $errors->has($rule)
                        ])->merge([
                            'id' => 'btn_' . $uuid,
                            'class' => config('x-form.dropdown.button', '')
                        ])
                }}
                @if($searchable && !$inline) x-show="!opened" @endif
                :aria-expanded="opened"
                aria-haspopup="listbox"
            >
                @if($icon)
                    @if(str($icon)->contains(['<i', '<svg', '<img', '<span']))
                        {!! $icon !!}
                    @else
                        <i class="{{ $icon }} me-1 shrink-0"></i>
                    @endif
                @endif

                <span
                    class="{{ $html ? 'normal-case' : 'capitalize' }} text-sm bg-transparent! border-none! block w-full min-w-0 text-left whitespace-normal break-words pe-4"
                    @if($html)
                        x-html="title"
                    @else
                        x-text="title"
                    @endif
                ></span>

                <template x-if="model !== ''">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="{{ config('x-form.icon_size') }} shrink-0 @if($hasLoading) not-in-data-xf-loading:block hidden @endif"
                        @click.stop="clearItem()"
                    >
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </template>

                <template x-if="model === ''">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="{{ config('x-form.icon_size') }} shrink-0 @if($hasLoading) not-in-data-xf-loading:block hidden @endif"
                    >
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </template>
            </button>
        </div>

        {{-- Search input is outside dropdown --}}
        @if($searchable && !$inline)
            <input
                x-ref="searchInput"
                type="search"
                {{ $attributes->class([
                        config('x-form.dropdown.input'),
                        config('x-form.invalid') => $errors->has($rule),
                    ])
                 }}
                x-model="search"
                x-show="opened"
                @keyup.escape.stop="opened = false"
            />
        @endif

        <template x-if="opened">
            <div
                class="{{ config('x-form.dropdown.background') }} z-[1040]"
                aria-labelledby="{{ 'btn_' . $uuid }}"
                style="min-width: {{ $minWidth }}; max-height: {{ $maxHeight }};"
                role="listbox"
            >
                {{-- Search is inside dropdown --}}
                @if($searchable && $inline)
                    <div class="xf-dropdown-search-header {{ config('x-form.dropdown.search.border') }}">
                        <input
                            x-ref="searchInput"
                            type="search"
                            class="{{ config('x-form.dropdown.search.input') }}"
                            x-model="search"
                            @keyup.escape.stop="opened = false"
                            placeholder="search..."
                        />
                    </div>
                @endif

                <button
                    type="button"
                    class="{{ config('x-form.dropdown.item') }}"
                    @click="clearItem()"
                >
                    -
                </button>

                @if($isGrouped)
                    <template x-for="(grp, gIdx) in filteredGroups" :key="'g-' + gIdx">
                        <div>
                            <template x-if="grp.selectable">
                                <button
                                    type="button"
                                    class="{{ config('x-form.dropdown.item') }} font-bold! {{ $itemRichClass }}"
                                    :class="{ 'disabled': isSelected(grp.value) }"
                                    @click="selectItem(grp.value, grp.label)"
                                    role="option"
                                    :aria-selected="isSelected(grp.value)"
                                    @if($html)
                                        x-html="grp.label"
                                    @else
                                        x-text="grp.label"
                                    @endif
                                ></button>
                            </template>

                            <template x-if="!grp.selectable">
                                <div
                                    class="xf-dropdown-group-label {{ $html ? 'whitespace-normal' : 'capitalize' }}"
                                    role="presentation"
                                    @if($html)
                                        x-html="grp.label"
                                    @else
                                        x-text="grp.label"
                                    @endif
                                ></div>
                            </template>

                            <template x-for="(item, iIdx) in grp.items" :key="'gi-' + gIdx + '-' + iIdx">
                                <button
                                    type="button"
                                    class="{{ config('x-form.dropdown.item') }} pl-7! {{ $itemRichClass }}"
                                    :class="{ 'disabled': isSelected(item.value) }"
                                    @click="selectItem(item.value, item.label)"
                                    role="option"
                                    :aria-selected="isSelected(item.value)"
                                    @if($html)
                                        x-html="item.label"
                                    @else
                                        x-text="item.label"
                                    @endif
                                ></button>
                            </template>
                        </div>
                    </template>
                @else
                    <template x-for="(item, idx) in filteredFlat" :key="'i-' + idx">
                        <button
                            type="button"
                            class="{{ config('x-form.dropdown.item') }} {{ $itemRichClass }}"
                            :class="{ 'disabled': isSelected(item.value) }"
                            @click="selectItem(item.value, item.label)"
                            role="option"
                            :aria-selected="isSelected(item.value)"
                            @if($html)
                                x-html="item.label"
                            @else
                                x-text="item.label"
                            @endif
                        ></button>
                    </template>
                @endif

                <div
                    x-show="!hasResults"
                    class="px-4 py-3 text-sm opacity-60 text-center"
                >
                    {{ __('No results found') }}
                </div>
            </div>
        </template>

        @error($rule)
        <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
        @enderror
    </div>
</div>
