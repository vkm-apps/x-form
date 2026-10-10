{{-- Label --}}
@if ($label)
    <x-form.label
        :for="$uuid"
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

        {{-- Prepend --}}
        {{ $prepend }}

        <input
            {{
                $component->cleanAttributes($attributes)
                    ->class([
                        config('x-form.input'),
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

        {{-- Append --}}
        {{ $append }}

        @if ($group)
    </div>
@endif

@error($rule)
<div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
