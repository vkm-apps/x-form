<div
    @if($model)
        wire:key="{{ $uuid }}"
    @endif

    x-data="{
        limit: {{ $limit }},
        get model() {
            try {
                return $wire?.get('{{ $model }}') ?? '';
            } catch (e) {
                const el = document.getElementById('{{ $uuid }}');
                return el ? el.value : '';
            }
        },
        characters() {
            if (this.limit > 0) {
                return this.limit - (this.model?.length ?? 0);
            }
            return this.model?.length ?? 0;
        }
     }"
>
    {{-- Label above textarea (non-floating) --}}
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
    @endphp

    <div
        class="relative w-full rounded-lg"
        @if($hasLoading)
            wire:loading.attr="data-xf-loading"
            wire:target="{{ $model }}"
            data-xf-loading-pos="top"
            data-xf-loading-style="{{ $component->loadingStyle() }}"
        @endif
    >
        <textarea
            {{
                $component->cleanAttributes($attributes)
                    ->class([
                        config('x-form.textarea'),
                        'in-data-xf-loading:pr-9' => $hasLoading,
                        config('x-form.invalid') => $errors->has($rule),
                    ])
                    ->merge([
                        'id' => $uuid,
                        'name' => $name,
                        'rows' => $rows,
                        'x-on:input' => 'characters()',
                    ])
            }}

            {!! $component->resolveWireModel($attributes) !!}
            @if($model)
                wire:key="{{ $uuid }}"
                @if($hasModifier)
                    wire:dirty.class="{{ config('x-form.border-dirty') }}"
                @endif
            @endif

            @if ($tooltip && !$label)
                x-tooltip="{{ $tooltip }}"
            @endif
        ></textarea>
    </div>

    @if ($showCount)
        {{-- Character counter --}}
        <small
            class="mt-1 ms-2 float-end"
            :class="{
                'text-black/60 dark:text-white/60': characters() >= 0,
                'text-red-500': characters() < 0
            }"
        >
            <span x-text="characters()"></span> characters
            <span x-show="limit">left</span>
        </small>
    @endif

    @error($rule)
    <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror
</div>
