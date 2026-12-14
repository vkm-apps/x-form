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

@php
    $hasPrepend = isset($prepend) && $prepend->isNotEmpty();
    $hasAppend = isset($append) && $append->isNotEmpty();
    $hasGroup = $group || $hasPrepend || $hasAppend;
    $hasLoading = $component->loadingEnabled() && $component->hasModifier($attributes) && $model;
@endphp

@if ($hasGroup)
    <div
        @class([
            'flex items-stretch',
            'text-sm' => $group == 'sm',
            'text-lg' => $group == 'lg',
            'text-xl' => $group == 'xl',
        ])
    >
        @endif

        {{-- Prepend --}}
        {{ $prepend }}

        <div
            @class([
                'relative w-full rounded-lg',
                'rounded-l-none!' => $hasPrepend,
                'rounded-r-none!' => $hasAppend,
            ])
            x-data="{ show: false }"
            @if($hasLoading)
                wire:loading.attr="data-xf-loading"
                wire:target="{{ $model }}"
                data-xf-loading-style="{{ $component->loadingStyle() }}"
            @endif
        >
            <input
                :type="show ? 'text' : 'password'"
                {{
                    $component->cleanAttributes($attributes)
                        ->class([
                            config('x-form.input'),
                            'rounded-l-none!' => $hasPrepend,
                            'rounded-r-none!' => $hasAppend,
                            config('x-form.password.input'),
                            config('x-form.invalid') => $errors->has($rule),
                        ])
                        ->merge([
                            'id' => $uuid,
                            'name' => $name,
                            'wire:key' => $uuid,
                        ])
                }}

                {{-- Wire model binding --}}
                {!! $component->resolveWireModel($attributes) !!}

                {{-- Tooltip --}}
                @if ($tooltip && !$label)
                    x-tooltip="{{ $tooltip }}"
                @endif

                {{-- Validate condition --}}
                @if ($validate)
                    @if ($validate !== 'blur')
                        @keyup="validate"
                @else
                    @blur="validate"
                @endif
                @endif
            />

            <button
                type="button"
                @click="show = !show"
                class="{{ config('x-form.password.toggle') }} @if($hasLoading) not-in-data-xf-loading:flex hidden @endif"
                tabindex="-1"
            >
                <template x-if="!show">
                    <!-- Eye icon (show password) -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5 lucide lucide-eye-icon lucide-eye"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                </template>
                <template x-if="show">
                    <!-- Eye off icon (hide password) -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5 lucide lucide-eye-off-icon lucide-eye-off"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                </template>
            </button>
        </div>

        {{-- Append --}}
        {{ $append }}

        @if ($hasGroup)
    </div>
@endif

@error($rule)
<div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
