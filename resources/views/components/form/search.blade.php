@once
    <script>
        window.__xFormSearchCache = window.__xFormSearchCache || (function () {
            const maxEntries = {{ (int) config('x-form.search.cache_max_entries', 100) }};
            const map = new Map();
            return {
                get(key) {
                    if (!map.has(key)) return undefined;
                    const val = map.get(key);
                    map.delete(key);
                    map.set(key, val);
                    return val;
                },
                set(key, val) {
                    if (map.has(key)) map.delete(key);
                    else if (map.size >= maxEntries) {
                        const oldest = map.keys().next().value;
                        if (oldest !== undefined) map.delete(oldest);
                    }
                    map.set(key, val);
                }
            };
        })();

        window.xFormSearch = window.xFormSearch || function (config) {
            return {
                query: '',
                open: false,
                loading: false,
                items: [],
                hasMore: false,
                nextOffset: null,
                total: null,
                currentPage: 1,
                lastPage: 1,
                activeIndex: -1,
                anchorWidth: 0,
                selected: Array.isArray(config.initialSelected) ? config.initialSelected : [],
                announcement: '',
                _debounceTimer: null,
                _abortController: null,

                badgeColor(color) {
                    return {
                        gray: 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
                        green: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
                        red: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                        yellow: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
                        blue: 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                        purple: 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300',
                    }[color] || 'bg-gray-100 text-gray-700';
                },

                init() {
                    this.$watch('open', (isOpen) => {
                        if (isOpen && this.$refs.anchorEl) this.anchorWidth = this.$refs.anchorEl.offsetWidth;
                    });
                    if (!config.multiple && config.mode === 'select' && this.selected.length > 0) {
                        this.query = this.selected[0].label ?? '';
                    }

                    if (typeof this.$wire !== 'undefined' && config.modelName) {
                        const wireVal = this.$wire.get(config.modelName);
                        if (this.selected.length === 0 && wireVal !== undefined && wireVal !== null && wireVal !== '' && (!Array.isArray(wireVal) || wireVal.length > 0)) {
                            this.resolvePresetValues(Array.isArray(wireVal) ? wireVal : [wireVal]);
                        }

                        if (typeof this.$wire.watch === 'function') {
                            this.$wire.watch(config.modelName, (newVal) => {
                                this.handleExternalWireChange(newVal);
                            });
                        }
                    }
                },

                handleExternalWireChange(newVal) {
                    if (config.mode !== 'select') return;
                    const isEmpty = newVal === null || newVal === undefined || newVal === '' || (Array.isArray(newVal) && newVal.length === 0);
                    if (isEmpty) {
                        this.selected = [];
                        this.query = '';
                        return;
                    }
                    const incoming = (Array.isArray(newVal) ? newVal : [newVal]).map(String);
                    const current = this.selected.map((s) => String(s.value));
                    if (incoming.length === current.length && incoming.every((v, i) => v === current[i])) {
                        return;
                    }
                    this.resolvePresetValues(incoming);
                },

                async resolvePresetValues(values) {
                    try {
                        const res = await fetch(config.endpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken(),
                            },
                            body: JSON.stringify({
                                token: config.token,
                                resolve: values,
                            }),
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.selected = Array.isArray(data.items) ? data.items : [];
                        if (!config.multiple && this.selected.length > 0) {
                            this.query = this.selected[0].label ?? '';
                        }
                    } catch (_) {
                        // Silent fallback on preset lookup failure
                    }
                },

                csrfToken() {
                    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || config.csrf || '';
                },

                isSelected(item) {
                    const val = String(item.value);
                    return this.selected.some((s) => String(s.value) === val);
                },

                onInput() {
                    clearTimeout(this._debounceTimer);
                    const term = this.query.trim();

                    if (!config.multiple && config.mode === 'select' && term === '' && this.selected.length > 0) {
                        this.clearSelection(false);
                    }

                    if (term.length < config.min) {
                        this.abortPending();
                        this.loading = false;
                        this.items = [];
                        this.hasMore = false;
                        this.nextOffset = null;
                        this.open = false;
                        this.activeIndex = -1;
                        return;
                    }

                    this._debounceTimer = setTimeout(() => {
                        this.fetchResults(term, 0, false);
                    }, config.debounce);
                },

                abortPending() {
                    if (this._abortController) {
                        this._abortController.abort();
                        this._abortController = null;
                    }
                },

                async fetchResults(term, offset = 0, append = false) {
                    const cacheKey = `${config.token}::${term}::${offset}`;
                    const cached = window.__xFormSearchCache.get(cacheKey);
                    if (cached) {
                        this.applyResponse(cached, append);
                        return;
                    }

                    this.abortPending();
                    this._abortController = new AbortController();
                    this.loading = true;
                    if (!append) {
                        this.open = true;
                    }

                    try {
                        const res = await fetch(config.endpoint, {
                            method: 'POST',
                            signal: this._abortController.signal,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken(),
                            },
                            body: JSON.stringify({
                                token: config.token,
                                q: term,
                                offset: offset,
                            }),
                        });

                        if (!res.ok) {
                            this.loading = false;
                            return;
                        }

                        const data = await res.json();
                        window.__xFormSearchCache.set(cacheKey, data);
                        this.applyResponse(data, append);
                    } catch (err) {
                        if (err.name !== 'AbortError') {
                            this.loading = false;
                        }
                    }
                },

                applyResponse(data, append) {
                    this.loading = false;
                    const incoming = Array.isArray(data.items) ? data.items : [];
                    this.items = append ? [...this.items, ...incoming] : incoming;
                    this.hasMore = Boolean(data.has_more);
                    this.nextOffset = data.next_offset ?? null;
                    this.total = data.total ?? null;
                    this.currentPage = data.current_page ?? 1;
                    this.lastPage = data.last_page ?? 1;
                    this.open = true;
                    if (!append) {
                        this.activeIndex = this.items.length > 0 ? 0 : -1;
                    }
                    this.announcement = this.items.length === 0
                        ? 'No results found'
                        : `${this.items.length} result${this.items.length === 1 ? '' : 's'} available`;
                },

                loadMore() {
                    if (!this.hasMore || this.loading || this.nextOffset === null) return;
                    this.fetchResults(this.query.trim(), this.nextOffset, true);
                },

                goToPage(page) {
                    if (this.loading || page < 1 || page > this.lastPage) return;
                    const offset = (page - 1) * config.limit;
                    this.fetchResults(this.query.trim(), offset, false);
                },

                selectItem(item) {
                    if (!item) return;

                    if (config.mode === 'links') {
                        this.open = false;
                        if (item.url && /^(https?:\/\/|\/(?!\/))/i.test(item.url)) {
                            if (config.navigate && window.Livewire?.navigate) {
                                window.Livewire.navigate(item.url);
                            } else {
                                window.location.assign(item.url);
                            }
                        }
                        return;
                    }

                    if (config.mode === 'action') {
                        this.open = false;
                        this.$dispatch('x-form:search-action', { item, model: config.modelName });
                        return;
                    }

                    if (config.multiple) {
                        const exists = this.isSelected(item);
                        if (!exists) {
                            this.selected = [...this.selected, item];
                            this.syncWire();
                        }
                        this.query = '';
                        this.items = [];
                        this.open = false;
                        this.activeIndex = -1;
                        this.$nextTick(() => this.$refs.input?.focus());
                    } else {
                        this.selected = [item];
                        this.query = item.label ?? '';
                        this.open = false;
                        this.activeIndex = -1;
                        this.syncWire();
                    }
                },

                removeChip(index) {
                    this.selected = this.selected.filter((_, i) => i !== index);
                    this.syncWire();
                    this.$nextTick(() => this.$refs.input?.focus());
                },

                clearSelection(refocus = true) {
                    this.selected = [];
                    this.query = '';
                    this.items = [];
                    this.open = false;
                    this.activeIndex = -1;
                    this.syncWire();
                    if (refocus) {
                        this.$nextTick(() => this.$refs.input?.focus());
                    }
                },

                syncWire() {
                    if (typeof this.$wire === 'undefined' || !config.modelName) return;
                    const payload = config.multiple
                        ? this.selected.map((s) => s.value)
                        : (this.selected[0]?.value ?? null);
                    this.$wire.set(config.modelName, payload, config.isLive);
                },

                onKeydown(e) {
                    if (e.key === 'Backspace' && config.multiple && this.query === '' && this.selected.length > 0) {
                        this.removeChip(this.selected.length - 1);
                        return;
                    }

                    if (!this.open) {
                        if (e.key === 'ArrowDown' && this.items.length > 0) {
                            e.preventDefault();
                            this.open = true;
                            this.activeIndex = 0;
                        }
                        return;
                    }

                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (this.items.length > 0) {
                            this.activeIndex = (this.activeIndex + 1) % this.items.length;
                            this.scrollActiveIntoView();
                        }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (this.items.length > 0) {
                            this.activeIndex = (this.activeIndex - 1 + this.items.length) % this.items.length;
                            this.scrollActiveIntoView();
                        }
                    } else if (e.key === 'Enter') {
                        if (this.activeIndex >= 0 && this.items[this.activeIndex]) {
                            e.preventDefault();
                            this.selectItem(this.items[this.activeIndex]);
                        }
                    } else if (e.key === 'Escape') {
                        e.preventDefault();
                        this.open = false;
                        this.activeIndex = -1;
                    } else if (e.key === 'Tab') {
                        this.open = false;
                    }
                },

                scrollActiveIntoView() {
                    this.$nextTick(() => {
                        const el = document.getElementById(`option-${config.uuid}-${this.activeIndex}`);
                        el?.scrollIntoView({ block: 'nearest' });
                    });
                },
            };
        };
    </script>
@endonce

@php
    $isLive = $live || $attributes->has('live') || $component->hasLiveModifier($attributes);
    $token = $component->searchToken();
    $endpointUrl = $component->endpointUrl();

    // Resolve initial selected items server-side for edit forms
    $initialWireValue = null;
    if (isset($__livewire) && $model) {
        $initialWireValue = data_get($__livewire, $model);
    }
    $initialSelected = $component->resolveInitialSelection($initialWireValue);

    $searchConfig = [
        'uuid' => $uuid,
        'token' => $token,
        'endpoint' => $endpointUrl,
        'csrf' => csrf_token(),
        'modelName' => $model,
        'mode' => $mode,
        'multiple' => $multiple,
        'results' => $results,
        'limit' => $limit,
        'debounce' => $debounce,
        'min' => $min,
        'isLive' => $isLive,
        'navigate' => $navigate,
        'initialSelected' => $initialSelected,
    ];
@endphp

{{-- Label --}}
@if ($label)
    @include('x-form::_label', [
        'for' => $uuid,
        'label' => $label,
        'icon' => $icon,
        'tooltip' => $tooltip,
        'popover' => $popover,
        'required' => $required,
    ])
@endif

@if ($group)
    <div @class([
        'flex items-center',
        'text-sm' => $group == 'sm',
        'text-lg' => $group == 'lg',
        'text-xl' => $group == 'xl',
    ])>
@endif

{{ $prepend }}

<div
    wire:ignore
    wire:key="xf-search-{{ $uuid }}"
    x-data="xFormSearch({{ Js::from($searchConfig) }})"
    @click.window="if (open && !$root.contains($event.target) && !document.getElementById('listbox-{{ $uuid }}')?.contains($event.target)) open = false"
    class="relative w-full"
>
    {{-- Hidden form inputs for standard non-Livewire POST forms --}}
    @if ($name && $mode === 'select')
        @if ($multiple)
            <template x-for="(item, idx) in selected" :key="'hidden-' + idx + '-' + item.value">
                <input type="hidden" name="{{ $name }}[]" :value="item.value">
            </template>
        @else
            <input type="hidden" name="{{ $name }}" :value="selected[0]?.value ?? ''">
        @endif
    @endif

    {{-- Multi-select chips --}}
    @if ($multiple && $mode === 'select')
        <div x-show="selected.length > 0" x-cloak class="flex flex-wrap gap-1.5 mb-1.5">
            <template x-for="(chip, cIdx) in selected" :key="'chip-' + chip.value">
                <span class="{{ config('x-form.search.chip') }}">
                    @if (isset($chip))
                        {{ $chip }}
                    @else
                        <span x-text="chip.label"></span>
                    @endif
                    <button
                        type="button"
                        @click="removeChip(cIdx)"
                        class="{{ config('x-form.search.chip_remove') }}"
                        :aria-label="'Remove ' + chip.label"
                    >
                        <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </span>
            </template>
        </div>
    @endif

    {{-- Input wrapper with magnetic loading ring/beam --}}
    @php
        $hasLoading = $component->loadingEnabled();
    @endphp
    <div
        x-ref="anchorEl"
        class="relative w-full rounded-lg"
        @if ($hasLoading)
            :data-xf-loading="loading ? '' : null"
            data-xf-loading-style="{{ $component->loadingStyle() }}"
        @endif
    >
        <input
            x-ref="input"
            x-model="query"
            @input="onInput()"
            @keydown="onKeydown($event)"
            @focus="if (items.length > 0 && query.trim().length >= {{ $min }}) open = true"
            {{
                $component->cleanAttributes($attributes)
                    ->except([
                        'provider', 'mode', 'multiple', 'results', 'limit', 'debounce', 'min', 'value',
                        'display-value', 'displayValue', 'display-values', 'displayValues',
                        'context', 'endpoint', 'navigate', 'wire:model', 'wire:model.live',
                    ])
                    ->class([
                        config('x-form.input'),
                        'pr-9',
                        config('x-form.invalid') => $invalid || $errors->has($rule),
                    ])
                    ->merge([
                        'id' => $uuid,
                        'type' => 'text',
                        'autocomplete' => 'off',
                        'placeholder' => $placeholder,
                        'role' => 'combobox',
                        'aria-autocomplete' => 'list',
                        'aria-controls' => "listbox-{$uuid}",
                    ])
            }}
            :aria-expanded="open.toString()"
            :aria-activedescendant="activeIndex >= 0 ? `option-{{ $uuid }}-${activeIndex}` : null"
            :aria-busy="loading.toString()"
            @if ($errors->has($rule))
                aria-invalid="true"
                aria-describedby="error-{{ $uuid }}"
            @endif
        />

        {{-- Clear button for single-select when not loading --}}
        @if ($mode === 'select' && ! $multiple)
            <button
                type="button"
                x-show="!loading && (query.length > 0 || selected.length > 0)"
                x-cloak
                @click="clearSelection()"
                aria-label="Clear selection"
                class="xf-search-clear"
            >
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        @endif
    </div>

    {{-- Screen-reader live region --}}
    <div class="sr-only" aria-live="polite" x-text="announcement"></div>

    {{-- Dropdown listbox: teleported to <body> and positioned by Alpine Anchor (flips/shifts with page scroll) --}}
    <template x-teleport="body">
    <div
        x-show="open"
        x-cloak
        x-anchor.bottom-start.offset.4.flip.shift="$refs.anchorEl"
        x-transition.opacity.duration.150ms
        id="listbox-{{ $uuid }}"
        role="listbox"
        :aria-busy="loading.toString()"
        :style="`width:${anchorWidth}px`"
        class="{{ config('x-form.dropdown.background') }} z-50 max-h-72"
    >
        {{-- Loading skeleton --}}
        <div x-show="loading && items.length === 0">
            @if (isset($loadingSlot))
                {{ $loadingSlot }}
            @else
                <div class="px-4 py-2.5 space-y-2.5" aria-hidden="true">
                    <div class="space-y-1.5">
                        <div class="xf-search-skeleton w-2/3"></div>
                        <div class="xf-search-skeleton w-1/2 opacity-60"></div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="xf-search-skeleton w-3/4"></div>
                        <div class="xf-search-skeleton w-2/5 opacity-60"></div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="xf-search-skeleton w-1/2"></div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Empty state --}}
        <div x-show="!loading && items.length === 0" class="{{ config('x-form.search.empty') }}">
            @if (isset($empty))
                {{ $empty }}
            @else
                <span>No results found.</span>
            @endif
        </div>

        {{-- Results list --}}
        <template x-for="(item, index) in items" :key="'opt-' + index + '-' + item.value">
            <div
                :id="`option-{{ $uuid }}-${index}`"
                role="option"
                :aria-selected="(activeIndex === index || isSelected(item)).toString()"
                @mouseenter="activeIndex = index"
                @click="selectItem(item)"
                :class="{
                    'xf-search-item-active': activeIndex === index,
                    'disabled': isSelected(item)
                }"
                class="{{ config('x-form.dropdown.item') }} flex-row! items-center! gap-3!"
            >
                @if (isset($row))
                    {{ $row }}
                @else
                    {{-- Optional image (left) --}}
                    <template x-if="item.image">
                        <img
                            :src="item.image"
                            alt=""
                            loading="lazy"
                            referrerpolicy="no-referrer"
                            x-on:error="$el.style.visibility = 'hidden'"
                            class="size-9 shrink-0 rounded-sm object-cover bg-black/5"
                        >
                    </template>

                    {{-- Label + sublabel, vertically centered next to the image --}}
                    <span class="flex min-w-0 flex-1 flex-col justify-center gap-0.5">
                        <span class="truncate font-medium leading-tight" x-text="item.label"></span>
                        <span
                            x-show="item.sublabel"
                            class="xf-search-sublabel truncate leading-tight"
                            x-text="item.sublabel"
                        ></span>
                    </span>

                    {{-- Trailing (right): custom text/badge, else arrow when url is set --}}
                    <template x-if="item.trailing">
                        <span
                            class="ml-auto shrink-0 text-xs"
                            :class="item.trailing.badge
                                ? 'rounded-full px-2 py-0.5 font-medium ' + badgeColor(item.trailing.color)
                                : 'xf-search-sublabel'"
                            x-text="item.trailing.text"
                        ></span>
                    </template>
                    <template x-if="!item.trailing && item.url">
                        <svg class="ml-auto size-4 shrink-0 opacity-50" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                        </svg>
                    </template>
                @endif
            </div>
        </template>

        {{-- Result volume footer: limit hint / load more / paginate --}}
        @if ($results === 'limit')
            <div x-show="hasMore" class="{{ config('x-form.search.hint') }}">
                Showing top {{ $limit }} results. Type more characters to refine your search.
            </div>
        @elseif ($results === 'more')
            <button
                type="button"
                x-show="hasMore"
                @click="loadMore()"
                :disabled="loading"
                class="{{ config('x-form.search.load_more') }}"
            >
                <span x-show="!loading">Load more results</span>
                <span x-show="loading">Loading...</span>
            </button>
        @elseif ($results === 'paginate')
            <div x-show="lastPage > 1" class="{{ config('x-form.search.hint') }} flex items-center justify-between gap-2">
                <span x-text="`Page ${currentPage} of ${lastPage} (${total ?? 0} total)`"></span>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        @click="goToPage(currentPage - 1)"
                        :disabled="currentPage <= 1 || loading"
                        class="xf-search-page-btn"
                    >Prev</button>
                    <button
                        type="button"
                        @click="goToPage(currentPage + 1)"
                        :disabled="currentPage >= lastPage || loading"
                        class="xf-search-page-btn"
                    >Next</button>
                </div>
            </div>
        @endif
    </div>
    </template>
</div>

{{ $append }}

@if ($group)
    </div>
@endif

@error($rule)
    <div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
