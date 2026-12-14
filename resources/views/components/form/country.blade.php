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
                            <i
                                class="{{ $flagStyle }}"
                                :class="`xf-flag-${String(model).toLowerCase()}`"
                                aria-hidden="true"
                            ></i>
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
                        class="{{ config('x-form.icon_size') }} @if($hasLoading) not-in-data-xf-loading:block hidden @endif"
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
                        class="{{ config('x-form.icon_size') }} @if($hasLoading) not-in-data-xf-loading:block hidden @endif"
                    >
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </template>
            </button>
        </div>

        <template x-if="opened">
            <div
                class="{{ config('x-form.dropdown.background') }} z-[1040] top-full left-0 mt-1 flex flex-col"
                aria-labelledby="{{ 'btn_' . $uuid }}"
                style="min-width: {{ $minWidth }}; max-height: {{ $maxHeight }};"
                role="listbox"
            >
                @if($searchable)
                    <div class="xf-dropdown-search-header {{ config('x-form.dropdown.search.border') }}">
                        <input
                            x-ref="searchInput"
                            type="search"
                            x-model="search"
                            @keyup.escape.stop="opened = false"
                            placeholder="{{ __('Search country or ISO...') }}"
                            class="{{ config('x-form.dropdown.search.input') }}"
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
                                <i
                                    class="{{ $flagStyle }}"
                                    :class="`xf-flag-${String(country.iso).toLowerCase()}`"
                                    aria-hidden="true"
                                ></i>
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
