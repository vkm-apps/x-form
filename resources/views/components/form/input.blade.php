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
            @if($hasLoading)
                wire:loading.attr="data-xf-loading"
                wire:target="{{ $model }}"
                data-xf-loading-style="{{ $component->loadingStyle() }}"
            @endif
        >
            <input
                {{
                    $component->cleanAttributes($attributes)
                        ->class([
                            config('x-form.input'),
                            'rounded-l-none!' => $hasPrepend,
                            'rounded-r-none!' => $hasAppend,
                            'in-data-xf-loading:pr-9' => $hasLoading,
                            config('x-form.invalid') => $errors->has($rule),
                        ])
                        ->merge([
                            'id' => $uuid,
                            'type' => $type,
                            'name' => $name,
                            'wire:key' => $uuid,
                        ])
                }}

                {{-- Accessibility attributes --}}
                @if($errors->has($rule))
                    aria-invalid="true"
                aria-describedby="error-{{ $uuid }}"
                @endif

                {{-- Wire model binding --}}
                {!! $component->resolveWireModel($attributes) !!}

                {{-- Validate condition --}}
                @if ($validate)
                    @if ($validate === 'blur')
                        @blur="validate"
                @else
                    @keyup="validate"
                @endif
                @endif
            />
        </div>

        {{-- Append --}}
        {{ $append }}

        @if ($hasGroup)
    </div>
@endif

@error($rule)
<div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
