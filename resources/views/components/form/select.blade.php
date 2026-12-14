@php
    $isGrouped = $component->isGrouped();
    $normalizedList = $component->normalizedList();
    $hasInputGroup = !empty($prepend) || !empty($append);
    $plainText = static fn (string $label): string => $html
        ? trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($label), ENT_QUOTES | ENT_HTML5, 'UTF-8')))
        : $label;
@endphp

<div wire:key="{{ $uuid }}">
    @if ($hasInputGroup)
        <div class="input-group">
    @endif

            {{ $prepend }}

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
                $hasLoading = $component->loadingEnabled() && $component->hasModifier($attributes) && $model;
            @endphp

            <div
                class="relative w-full rounded-lg"
                @if($hasLoading)
                    wire:loading.attr="data-xf-loading"
                    wire:target="{{ $model }}"
                    data-xf-loading-style="{{ $component->loadingStyle() }}"
                @endif
            >
                <select
                    {{
                        $component->cleanAttributes($attributes)
                            ->class([
                                config('x-form.dropdown.input'),
                                'in-data-xf-loading:pr-9' => $hasLoading,
                                config('x-form.invalid') => $errors->has($rule)
                            ])->merge([
                                'id' => $uuid,
                                'name' => $name,
                                'wire:key' => str($name)->slug(),
                            ])
                    }}
                    {!! $component->resolveChoiceWireModel($attributes) !!}

                    @if ($tooltip && !$label)
                        x-tooltip="{{ $tooltip }}"
                    @endif

                    @if ($required)
                        @change="validate"
                    @endif
                >
                    {{-- Placeholder Option --}}
                    <option value="" disabled @selected(blank($value))>{{ $placeholder !== '-' ? $placeholder : 'Select an option' }}</option>

                    {{-- Loop through the options --}}
                    @if ($isGrouped)
                        @foreach ($normalizedList as $grp)
                            @if ($grp['selectable'])
                                <option
                                    value="{{ $grp['value'] }}"
                                    class="font-bold"
                                    wire:key="{{ str($name)->slug() . '-g-' . $grp['value'] }}"
                                    @selected((string) $value === $grp['value'])
                                >{{ $plainText($grp['label']) }}</option>
                                @foreach ($grp['items'] as $item)
                                    <option
                                        value="{{ $item['value'] }}"
                                        wire:key="{{ str($name)->slug() . '-' . $item['value'] }}"
                                        @selected((string) $value === $item['value'])
                                    >&nbsp;&nbsp;{{ $plainText($item['label']) }}</option>
                                @endforeach
                            @else
                                <optgroup label="{{ $plainText($grp['label']) }}">
                                    @foreach ($grp['items'] as $item)
                                        <option
                                            value="{{ $item['value'] }}"
                                            wire:key="{{ str($name)->slug() . '-' . $item['value'] }}"
                                            @selected((string) $value === $item['value'])
                                        >{{ $plainText($item['label']) }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    @else
                        @foreach ($normalizedList as $item)
                            <option
                                value="{{ $item['value'] }}"
                                wire:key="{{ str($name)->slug() . '-' . $item['value'] }}"
                                @selected((string) $value === $item['value'])
                            >{{ $plainText($item['label']) }}</option>
                        @endforeach
                    @endif
                </select>
            </div>

            {{ $append }}

    @if ($hasInputGroup)
        </div>
    @endif

    {{-- Display Validation Errors --}}
    @error($rule)
    <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror
</div>
