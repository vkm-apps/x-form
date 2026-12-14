<div wire:key="{{ $uuid }}">

    {{-- LABEL --}}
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

    @php
        $hasModifier = $component->hasModifier($attributes);
        $hasLoading = $component->loadingEnabled() && $hasModifier && $model;
        $liveModifier = $hasModifier ? '.live' : '';
        $timeModifier = ($time || $attributes->has('time')) ? '.time' : '';
        $monthModifier = ($month || $attributes->has('month')) ? '.month' : '';
        $localeModifier = $locale !== 'en' ? '.' . $locale : '';
        $inputClass = trim(config('x-form.input') . ($hasLoading ? ' in-data-xf-loading:pr-9' : '') . ($errors->has($rule) ? ' ' . config('x-form.invalid', '') : ''));
    @endphp

    @if (!$range)
        {{-- ── SINGLE DATE PICKER ─────────────────────────────────────── --}}

        @if ($model)
            {{-- Livewire mode --}}
            <div
                class="relative w-full rounded-lg"
                @if($hasLoading)
                    wire:loading.attr="data-xf-loading"
                    wire:target="{{ $model }}"
                    data-xf-loading-style="{{ $component->loadingStyle() }}"
                @endif
            >
                <input
                    x-datepicker{{ $monthModifier }}{{ $timeModifier }}{{ $liveModifier }}{{ $localeModifier }}
                    data-model="{{ $model }}"
                    type="text"
                    id="{{ $uuid }}"
                    name="{{ $model }}"
                    class="{{ $inputClass }}"
                />
            </div>
        @else
            {{-- Plain form mode: visible text input + hidden ISO input --}}
            <input
                x-datepicker{{ $monthModifier }}{{ $timeModifier }}{{ $liveModifier }}{{ $localeModifier }}
                data-name="{{ $name }}"
                type="text"
                id="{{ $uuid }}"
                class="{{ $inputClass }}"
            />
            <input type="hidden" name="{{ $name }}" />
        @endif

    @else
        {{-- ── RANGE DATE PICKER ──────────────────────────────────────── --}}
        <div class="flex gap-2">

            @if ($model)
                {{-- Livewire range mode: both inputs share data-model --}}
                <div
                    class="relative flex-1 rounded-lg"
                    @if($hasLoading)
                        wire:loading.attr="data-xf-loading"
                        wire:target="{{ $model }}"
                        data-xf-loading-style="{{ $component->loadingStyle() }}"
                    @endif
                >
                    <input
                        x-datepicker.range.start{{ $monthModifier }}{{ $timeModifier }}{{ $liveModifier }}{{ $localeModifier }}
                        data-model="{{ $model }}"
                        data-range-group="{{ $uuid }}"
                        type="text"
                        id="{{ $uuid }}_start"
                        class="{{ $inputClass }}"
                    />
                </div>
                <div
                    class="relative flex-1 rounded-lg"
                    @if($hasLoading)
                        wire:loading.attr="data-xf-loading"
                        wire:target="{{ $model }}"
                        data-xf-loading-style="{{ $component->loadingStyle() }}"
                    @endif
                >
                    <input
                        x-datepicker.range.end{{ $monthModifier }}{{ $timeModifier }}{{ $liveModifier }}{{ $localeModifier }}
                        data-model="{{ $model }}"
                        data-range-group="{{ $uuid }}"
                        type="text"
                        id="{{ $uuid }}_end"
                        class="{{ $inputClass }}"
                    />
                </div>
            @else
                {{-- Plain form range mode: each has its own hidden input --}}
                <input
                    x-datepicker.range.start{{ $monthModifier }}{{ $timeModifier }}{{ $liveModifier }}{{ $localeModifier }}
                    data-name="{{ $name }}_start"
                    data-range-group="{{ $uuid }}"
                    type="text"
                    id="{{ $uuid }}_start"
                    class="{{ $inputClass }}"
                />
                <input type="hidden" name="{{ $name }}_start" />

                <input
                    x-datepicker.range.end{{ $monthModifier }}{{ $timeModifier }}{{ $liveModifier }}{{ $localeModifier }}
                    data-name="{{ $name }}_end"
                    data-range-group="{{ $uuid }}"
                    type="text"
                    id="{{ $uuid }}_end"
                    class="{{ $inputClass }}"
                />
                <input type="hidden" name="{{ $name }}_end" />
            @endif

        </div>
    @endif

    {{-- VALIDATION ERROR --}}
    @error($rule)
    <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror

</div>
