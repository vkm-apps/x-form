<div wire:key="{{ $uuid }}">
    @if($label && !$isSingle)
        @include('x-form::_label', [
            'for' => $uuid,
            'label' => $label,
            'icon' => $icon,
            'tooltip' => $tooltip,
            'popover' => $popover,
            'required' => $required,
        ])
    @endif

    @error($rule)
        <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror

    @if($isSingle)
        <div class="{{ $layout }}">
            <div class="{{ config('x-form.checkbox.div') }}">
                <input
                    type="checkbox"
                    {{
                        $component->cleanAttributes($attributes)
                            ->class([
                                config('x-form.checkbox.input'),
                                config('x-form.checkbox.invalid') => $errors->has($rule)
                            ])
                            ->merge([
                                'id' => $uuid,
                                'name' => $name,
                                'wire:key' => $uuid,
                            ])
                    }}
                    {!! $component->resolveChoiceWireModel($attributes) !!}
                >

                <label
                    for="{{ $uuid }}"
                    class="{{ config('x-form.checkbox.label') }}"
                >
                   {!! config('x-form.checkbox.icon') !!}
                </label>

                @if($label)
                    <span class="{{ config('x-form.checkbox.title') }} flex items-center gap-1 select-none">
                        {{ $label }}

                        @if($required)
                            <span class="{{ config('x-form.required', 'xf-required') }}" aria-hidden="true">*</span>
                        @endif

                        @if($tooltip && !$popover)
                            <span
                                class="{{ config('x-form.info_trigger') }} ml-0.5"
                                x-tooltip="{{ str($tooltip)->ucfirst() }}"
                                role="tooltip"
                                tabindex="0"
                            >
                                <span class="xf-icon xf-icon-info size-3.5" aria-hidden="true"></span>
                            </span>
                        @endif

                        @if($popover && !$tooltip)
                            <button type="button" x-tooltip.popover class="{{ config('x-form.info_trigger') }} ml-0.5">
                                <span class="xf-icon xf-icon-info size-3.5" aria-hidden="true"></span>

                                <template>
                                    {!! $popover !!}
                                </template>
                            </button>
                        @endif
                    </span>
                @endif
            </div>
        </div>
    @else
        @if($total == 0)
            <div class="{{ config('x-form.checkbox.empty') }}">
                {{ __('0 :results found', ['results' => $label]) }}
            </div>
        @else
            <div class="{{ $layout }}">
                @foreach (collect($list)->chunk($perColumn) as $column)
                    <div
                        @class([
                            'w-full',
                            config('x-form.checkbox.horizontal') => $horizontal,
                            config('x-form.checkbox.vertical') => !$horizontal,
                       ])
                    >
                        @foreach ($column as $title => $id)
                            <div
                                @class([
                                    config('x-form.checkbox.div'),
                                ])
                            >
                                <input
                                    type="checkbox" value="{{ $id }}"
                                    {{
                                        $component->cleanAttributes($attributes)
                                            ->class([
                                                config('x-form.checkbox.input'),
                                                config('x-form.checkbox.invalid') => $errors->has($rule)
                                            ])
                                            ->merge([
                                                'id' => str($name)->slug() . '-' . $id,
                                                'name' => $name,
                                                'wire:key' => str($name)->slug() . '-' . $id,
                                            ])
                                    }}
                                    {!! $component->resolveChoiceWireModel($attributes) !!}
                                >

                                <label
                                    for="{{ str($name)->slug() . '-' . $id }}"
                                    class="{{ config('x-form.checkbox.label') }}"

                                    @if($tooltipKey && isset($item))
                                        x-tooltip="{{ $item[$tooltipKey] }}"
                                    @endif
                                >
                                   {!! config('x-form.checkbox.icon') !!}
                                </label>
                                <span class="{{ config('x-form.checkbox.title') }}">
                                    {{ $title }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
