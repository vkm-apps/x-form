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
                multiple: Boolean(config.multiple),
                selected: Array.isArray(config.initialSelected) ? config.initialSelected : [],
                announcement: '',
                token: '',
                ctx: '',
                _debounceTimer: null,
                _abortController: null,
                _tokenEl: null,
                _tokenObserver: null,
                _resizeObserver: null,
                _unwatch: null,
                _resolveSeq: 0,

                badgeColor(color) {
                    return {
                        gray: 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
                        green: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
                        red: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                        yellow: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
                        blue: 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                        purple: 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300',
                    }[color] || 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200';
                },

                init() {
                    this._tokenEl = document.getElementById('xf-token-' + config.uuid);
                    this.token = this._tokenEl?.dataset?.xfToken || '';
                    this.ctx = this._tokenEl?.dataset?.xfCtx || '';

                    if (this._tokenEl && typeof MutationObserver !== 'undefined') {
                        this._tokenObserver = new MutationObserver(() => {
                            const nextToken = this._tokenEl?.dataset?.xfToken || '';
                            const nextCtx = this._tokenEl?.dataset?.xfCtx || '';
                            if (nextToken && nextToken !== this.token) {
                                this.token = nextToken;
                            }
                            if (nextCtx && nextCtx !== this.ctx) {
                                this.ctx = nextCtx;
                                this.onContextChanged();
                            }
                        });
                        this._tokenObserver.observe(this._tokenEl, {
                            attributes: true,
                            attributeFilter: ['data-xf-token', 'data-xf-ctx'],
                        });
                    }

                    if (this.$refs.anchorEl && typeof ResizeObserver !== 'undefined') {
                        this._resizeObserver = new ResizeObserver(() => {
                            if (this.$refs.anchorEl) {
                                this.anchorWidth = this.$refs.anchorEl.offsetWidth;
                            }
                        });
                        this._resizeObserver.observe(this.$refs.anchorEl);
                    }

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

                        const watchFn = typeof this.$wire.$watch === 'function'
                            ? this.$wire.$watch.bind(this.$wire)
                            : (typeof this.$wire.watch === 'function' ? this.$wire.watch.bind(this.$wire) : null);

                        if (watchFn) {
                            this._unwatch = watchFn(config.modelName, (newVal) => {
                                this.handleExternalWireChange(newVal);
                            });
                        }
                    }
                },

                destroy() {
                    clearTimeout(this._debounceTimer);
                    this.abortPending();
                    this._tokenObserver?.disconnect();
                    this._tokenObserver = null;
                    this._resizeObserver?.disconnect();
                    this._resizeObserver = null;
                    if (typeof this._unwatch === 'function') {
                        this._unwatch();
                        this._unwatch = null;
                    }
                },

                onContextChanged() {
                    clearTimeout(this._debounceTimer);
                    this.abortPending();
                    this._resolveSeq++;
                    const wasOpen = this.open;
                    this.loading = false;
                    this.items = [];
                    this.hasMore = false;
                    this.nextOffset = null;
                    this.activeIndex = -1;

                    if (wasOpen && this.query.trim().length >= config.min) {
                        this.fetchResults(this.query.trim(), 0, false);
                    } else {
                        this.open = false;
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
                    const seq = ++this._resolveSeq;
                    try {
                        const res = await fetch(config.endpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken(),
                            },
                            body: JSON.stringify({
                                token: this.token,
                                resolve: values,
                            }),
                        });
                        if (!res.ok || seq !== this._resolveSeq) return;
                        const data = await res.json();
                        if (seq !== this._resolveSeq) return;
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
                    const cacheKey = `${this.ctx || this.token}::${term}::${offset}`;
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
                                token: this.token,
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
                        if (exists) {
                            const val = String(item.value);
                            this.selected = this.selected.filter((s) => String(s.value) !== val);
                            this.syncWire();
                            this.announcement = `${item.label ?? 'Item'} removed. ${this.selected.length} selected`;
                        } else {
                            this.selected = [...this.selected, item];
                            this.syncWire();
                            this.announcement = `${item.label ?? 'Item'} added. ${this.selected.length} selected`;
                        }
                        this.$nextTick(() => this.$refs.input?.focus());
                    } else {
                        this.selected = [item];
                        this.query = item.label ?? '';
                        this.open = false;
                        this.activeIndex = -1;
                        this.syncWire();
                    }
                },

                removeBadge(index) {
                    const removed = this.selected[index];
                    this.selected = this.selected.filter((_, i) => i !== index);
                    this.syncWire();
                    this.announcement = `${removed?.label ?? 'Item'} removed. ${this.selected.length} selected`;
                    this.$nextTick(() => this.$refs.input?.focus());
                },

                clearAll() {
                    this.clearSelection(true);
                    this.announcement = 'All selections cleared';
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
                        this.removeBadge(this.selected.length - 1);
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
    $ctxHash = $component->contextHash();
    $endpointUrl = $component->endpointUrl();

    // Resolve initial selected items server-side for edit forms (skip on Livewire update requests since root is wire:ignored)
    $initialWireValue = null;
    if (isset($__livewire) && $model) {
        $initialWireValue = data_get($__livewire, $model);
    }
    $isLivewireUpdate = isset($__livewire) && request()->hasHeader('X-Livewire');
    $initialSelected = $isLivewireUpdate ? [] : $component->resolveInitialSelection($initialWireValue);

    $isMultiSelect = $multiple && $mode === 'select';
    $isInlineBadges = $isMultiSelect && $badges === 'inline';
    $isInvalid = $invalid || $errors->has($rule);
    $describedBy = trim(implode(' ', array_filter([
        $isMultiSelect ? "badges-{$uuid}" : null,
        $errors->has($rule) ? "error-{$uuid}" : null,
    ])));

    $searchConfig = [
        'uuid' => $uuid,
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
    id="xf-token-{{ $uuid }}"
    data-xf-token="{{ $token }}"
    data-xf-ctx="{{ $ctxHash }}"
    class="contents"
>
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

    {{-- Input wrapper with magnetic loading ring/beam --}}
    @php
        $hasLoading = $component->loadingEnabled();
        $inputClasses = $isInlineBadges
            ? [config('x-form.search.css.inline_input', 'xf-search-inline-input') . ' flex-1 min-w-[120px] bg-transparent outline-none']
            : [
                config('x-form.input'),
                'pr-9',
                config('x-form.invalid') => $isInvalid,
            ];
    @endphp
    <div
        x-ref="anchorEl"
        @if ($isInlineBadges)
            @click="$refs.input?.focus()"
        @endif
        @class([
            'relative w-full rounded-lg',
            config('x-form.search.css.inline_box', 'xf-search-inline-box') => $isInlineBadges,
            config('x-form.invalid') => $isInlineBadges && $isInvalid,
        ])
        @if ($hasLoading)
            :data-xf-loading="loading ? '' : null"
            data-xf-loading-style="{{ $component->loadingStyle() }}"
        @endif
    >
        @if ($isInlineBadges)
            <div id="badges-{{ $uuid }}" role="list" aria-label="Selected items" class="contents">
                @include('x-form::_search-badge', ['badgeSlot' => $badge ?? null])
            </div>
        @endif

        <input
            x-ref="input"
            x-model="query"
            @input="onInput()"
            @keydown="onKeydown($event)"
            @focus="if (items.length > 0 && query.trim().length >= {{ $min }}) open = true"
            {{
                $component->cleanAttributes($attributes)
                    ->except([
                        'provider', 'mode', 'multiple', 'badges', 'results', 'limit', 'debounce', 'min', 'value',
                        'display-value', 'displayValue', 'display-values', 'displayValues',
                        'context', 'endpoint', 'navigate', 'wire:model', 'wire:model.live',
                    ])
                    ->class($inputClasses)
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
            @if ($describedBy !== '')
                aria-describedby="{{ $describedBy }}"
            @endif
            @if ($isInvalid)
                aria-invalid="true"
            @endif
        />

        @if ($isInlineBadges)
            <button
                type="button"
                x-show="selected.length > 0"
                x-cloak
                @click.stop="clearAll()"
                aria-label="Clear all selections"
                class="{{ config('x-form.search.css.clear_all', 'xf-search-clear-all') }} ml-auto shrink-0"
            >
                Clear
            </button>
        @elseif ($mode === 'select' && ! $multiple)
            {{-- Clear button for single-select when not loading --}}
            <button
                type="button"
                x-show="!loading && (query.length > 0 || selected.length > 0)"
                x-cloak
                @click="clearSelection()"
                aria-label="Clear selection"
                class="{{ config('x-form.search.css.clear', 'xf-search-clear') }}"
            >
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        @endif
    </div>

    {{-- Multi-select badge tray below input (default badges="below") --}}
    @if ($isMultiSelect && ! $isInlineBadges)
        <div
            id="badges-{{ $uuid }}"
            role="list"
            aria-label="Selected items"
            x-show="selected.length > 0"
            x-cloak
            class="mt-2 flex flex-wrap items-center gap-1.5"
        >
            @include('x-form::_search-badge', ['badgeSlot' => $badge ?? null])
            <button
                type="button"
                x-show="selected.length > 1"
                x-cloak
                @click="clearAll()"
                aria-label="Clear all selections"
                class="{{ config('x-form.search.css.clear_all', 'xf-search-clear-all') }}"
            >
                Clear all (<span x-text="selected.length"></span>)
            </button>
        </div>
    @endif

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
        @if ($multiple) aria-multiselectable="true" @endif
        :aria-busy="loading.toString()"
        :style="{ width: `${anchorWidth}px` }"
        class="{{ config('x-form.search.css.dropdown', 'xf-search-menu') }}"
    >
        {{-- Loading skeleton --}}
        <div x-show="loading && items.length === 0">
            @if (isset($loadingSlot))
                {{ $loadingSlot }}
            @else
                <div class="px-4 py-2.5 space-y-2.5" aria-hidden="true">
                    <div class="space-y-1.5">
                        <div class="{{ config('x-form.search.css.skeleton', 'xf-search-skeleton') }} w-2/3"></div>
                        <div class="{{ config('x-form.search.css.skeleton', 'xf-search-skeleton') }} w-1/2 opacity-60"></div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="{{ config('x-form.search.css.skeleton', 'xf-search-skeleton') }} w-3/4"></div>
                        <div class="{{ config('x-form.search.css.skeleton', 'xf-search-skeleton') }} w-2/5 opacity-60"></div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="{{ config('x-form.search.css.skeleton', 'xf-search-skeleton') }} w-1/2"></div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Empty state --}}
        <div x-show="!loading && items.length === 0" class="{{ config('x-form.search.css.empty', 'xf-search-empty') }}">
            @if (isset($empty))
                {{ $empty }}
            @else
                <span>No results found.</span>
            @endif
        </div>

        {{-- Results list --}}
        <div class="{{ config('x-form.search.css.list', 'xf-search-list') }}" x-show="items.length > 0">
            <template x-for="(item, index) in items" :key="'opt-' + index + '-' + item.value">
                <div
                    :id="`option-{{ $uuid }}-${index}`"
                    role="option"
                    :aria-selected="(activeIndex === index || isSelected(item)).toString()"
                    @mouseenter="activeIndex = index"
                    @click="selectItem(item)"
                    :class="{
                        '{{ config('x-form.search.css.item_active', 'xf-search-item-active') }}': activeIndex === index,
                        '{{ config('x-form.search.css.item_selected', 'xf-search-item-selected') }}': multiple && isSelected(item),
                        'disabled': !multiple && isSelected(item)
                    }"
                    class="{{ config('x-form.search.css.item', 'xf-search-item') }}"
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
                                class="size-9 shrink-0 rounded-sm object-cover bg-black/5 dark:bg-white/10"
                            >
                        </template>

                        {{-- Label + sublabel, vertically centered next to the image --}}
                        <span class="flex min-w-0 flex-1 flex-col justify-center gap-0.5">
                            <span class="truncate font-medium leading-tight" x-text="item.label"></span>
                            <span
                                x-show="item.sublabel"
                                class="{{ config('x-form.search.css.sublabel', 'xf-search-sublabel') }} truncate leading-tight"
                                x-text="item.sublabel"
                            ></span>
                        </span>

                        {{-- Trailing (right): custom text/badge, else arrow when url is set --}}
                        <template x-if="item.trailing">
                            <span
                                class="ml-auto shrink-0 text-xs"
                                :class="item.trailing.badge
                                    ? 'rounded-full px-2 py-0.5 font-medium ' + badgeColor(item.trailing.color)
                                    : '{{ config('x-form.search.css.sublabel', 'xf-search-sublabel') }}'"
                                x-text="item.trailing.text"
                            ></span>
                        </template>
                        <template x-if="!item.trailing && item.url">
                            <svg class="ml-auto size-4 shrink-0 opacity-50" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                            </svg>
                        </template>
                        @if ($isMultiSelect)
                            <span
                                x-show="isSelected(item)"
                                :class="item.trailing ? 'ml-1.5' : 'ml-auto'"
                                class="xf-icon xf-icon-check {{ config('x-form.search.css.item_check', 'xf-search-item-check') }}"
                                aria-hidden="true"
                            ></span>
                        @endif
                    @endif
                </div>
            </template>
        </div>

        {{-- Result volume footer: limit hint / load more / paginate --}}
        @if ($results === 'limit')
            <div x-show="hasMore" class="{{ config('x-form.search.css.hint', 'xf-search-hint') }}">
                Showing top {{ $limit }} results. Type more characters to refine your search.
            </div>
        @elseif ($results === 'more')
            <button
                type="button"
                x-show="hasMore"
                @click="loadMore()"
                :disabled="loading"
                class="{{ config('x-form.search.css.load_more', 'xf-search-load-more') }}"
            >
                <span x-show="!loading">Load more results</span>
                <span x-show="loading">Loading...</span>
            </button>
        @elseif ($results === 'paginate')
            <div x-show="lastPage > 1" class="{{ config('x-form.search.css.hint', 'xf-search-hint') }} flex items-center justify-between gap-2">
                <span x-text="`Page ${currentPage} of ${lastPage} (${total ?? 0} total)`"></span>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        @click="goToPage(currentPage - 1)"
                        :disabled="currentPage <= 1 || loading"
                        class="{{ config('x-form.search.css.page_btn', 'xf-search-page-btn') }}"
                    >Prev</button>
                    <button
                        type="button"
                        @click="goToPage(currentPage + 1)"
                        :disabled="currentPage >= lastPage || loading"
                        class="{{ config('x-form.search.css.page_btn', 'xf-search-page-btn') }}"
                    >Next</button>
                </div>
            </div>
        @endif
    </div>
    </template>
</div>
</div>

{{ $append }}

@if ($group)
    </div>
@endif

@error($rule)
    <div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
