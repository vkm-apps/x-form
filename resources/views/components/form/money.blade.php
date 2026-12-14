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
    $is_live = $component->hasModifier($attributes);
    $hasLoading = $component->loadingEnabled() && $is_live && $model;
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
        {{ $prepend ?? '' }}

        <div
            wire:key="{{ $uuid }}_container"
            x-data="{
                displayValue: '',
                rawValue: null,
                isFocused: false,
                decimalSeparator: '{{ $decimalSeparator }}',
                thousandsSeparator: '{{ $thousandsSeparator }}',
                decimals: {{ $decimals }},

                init() {
                    @if($model)
                        if (this.$wire) {
                            this.setFromExternal(this.$wire.get('{{ $model }}'));

                            this.$watch('$wire.{{ $model }}', (value) => {
                                if (!this.isFocused) {
                                    this.setFromExternal(value);
                                }
                            });
                        }
                    @endif
                },

                setFromExternal(value) {
                    let parsed = (value !== null && value !== undefined && value !== '') ? parseFloat(value) : null;
                    if (isNaN(parsed)) parsed = null;
                    this.rawValue = parsed;
                    this.syncDisplay(parsed);
                },

                syncDisplay(num) {
                    if (num === null || num === undefined || isNaN(num)) {
                        this.displayValue = '';
                        return;
                    }
                    this.displayValue = this.formatNumber(num);
                },

                formatNumber(num) {
                    let parts = num.toFixed(this.decimals).split('.');
                    let integerPart = parts[0];
                    let decimalPart = parts[1] || '';
                    if (this.thousandsSeparator) {
                        integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, this.thousandsSeparator);
                    }
                    return decimalPart ? integerPart + this.decimalSeparator + decimalPart : integerPart;
                },

                sanitizeEditingValue(val) {
                    if (val === null || val === undefined) return '';
                    // Convert any comma (e.g. numpad decimal on some locales) to dot, strip non-numeric chars
                    let cleaned = String(val).replace(/,/g, '.').replace(/[^0-9.]/g, '');

                    if (this.decimals === 0) {
                        return cleaned.replace(/\./g, '');
                    }

                    const firstDot = cleaned.indexOf('.');
                    if (firstDot !== -1) {
                        const intPart = cleaned.slice(0, firstDot);
                        const decPart = cleaned.slice(firstDot + 1).replace(/\./g, '').slice(0, this.decimals);
                        cleaned = intPart + '.' + decPart;
                    }

                    return cleaned;
                },

                parseCanonicalValue(val) {
                    const cleaned = this.sanitizeEditingValue(val);
                    if (cleaned === '' || cleaned === '.') return null;
                    let parsed = parseFloat(cleaned);
                    return isNaN(parsed) ? null : parsed;
                },

                syncWire(parsed) {
                    @if($model)
                        if (this.$wire) {
                            this.$wire.set('{{ $model }}', parsed, {{ $is_live ? 'true' : 'false' }});
                        }
                    @endif
                },

                onFocus() {
                    this.isFocused = true;
                    this.displayValue = (this.rawValue !== null && this.rawValue !== undefined && !isNaN(this.rawValue))
                        ? String(this.rawValue)
                        : '';
                },

                onInput(e) {
                    const el = e.target;
                    const oldVal = el.value;
                    const start = el.selectionStart;
                    const sanitized = this.sanitizeEditingValue(oldVal);

                    if (sanitized !== oldVal) {
                        const diff = oldVal.length - sanitized.length;
                        el.value = sanitized;
                        this.displayValue = sanitized;
                        if (start !== null) {
                            const newPos = Math.max(0, start - diff);
                            el.setSelectionRange(newPos, newPos);
                        }
                    }

                    let parsed = this.parseCanonicalValue(sanitized);
                    this.rawValue = parsed;
                    this.syncWire(parsed);
                },

                onBlur() {
                    this.isFocused = false;
                    let parsed = this.parseCanonicalValue(this.displayValue);
                    this.rawValue = parsed;
                    this.displayValue = parsed !== null ? this.formatNumber(parsed) : '';
                    this.syncWire(parsed);
                }
            }"
            class="relative w-full flex items-center rounded-lg"
            @if($hasLoading)
                wire:loading.attr="data-xf-loading"
                wire:target="{{ $model }}"
                data-xf-loading-style="{{ $component->loadingStyle() }}"
            @endif
        >
            {{-- Hidden input for traditional form submissions --}}
            <input
                type="hidden"
                id="{{ $uuid }}"
                name="{{ $name }}"
                :value="rawValue"
            />

            {{-- Symbol Prefix --}}
            @if($position === 'prefix')
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 z-1">
                    <span class="text-sm text-black/80 dark:text-white/60 select-none">{!! $symbol !!}</span>
                </div>
            @endif

            {{-- Visible Text Input with Mask --}}
            <input
                {{
                    $component->cleanAttributes($attributes)
                    ->whereDoesntStartWith('wire:model')
                    ->class([
                        config('x-form.input'),
                        'rounded-l-none!' => $hasPrepend,
                        'rounded-r-none!' => $hasAppend,
                        'in-data-xf-loading:pr-9' => $hasLoading,
                        config('x-form.invalid') => $errors->has($rule),
                    ])
                    ->merge([
                        'type' => 'text',
                        'inputmode' => 'decimal',
                        'wire:key' => $uuid . '_visible',
                        'placeholder' => $placeholder,
                    ])
                }}
                x-model="displayValue"
                @focus="onFocus"
                @input="onInput"
                @blur="onBlur(){{ $validate === 'blur' ? '; validate()' : '' }}"
                style="
            @if($position === 'prefix') padding-left: {{ max(1.5, mb_strlen(html_entity_decode($symbol, ENT_QUOTES, 'UTF-8')) * 0.7 + 1) }}rem; @endif
            @if($position === 'suffix') padding-right: {{ max(1.5, mb_strlen(html_entity_decode($symbol, ENT_QUOTES, 'UTF-8')) * 0.7 + 1) }}rem; @endif
        "

                {{-- Accessibility attributes --}}
                @if($errors->has($rule))
                    aria-invalid="true"
                aria-describedby="error-{{ $uuid }}"
                @endif

                {{-- Validate condition (keyup only; blur validation is combined in @blur above) --}}
                @if ($validate && $validate !== 'blur')
                    @keyup="validate"
                @endif
            />

            {{-- Symbol Suffix --}}
            @if($position === 'suffix')
                <div class="pointer-events-none absolute inset-y-0 right-0 items-center pr-3 @if($hasLoading) not-in-data-xf-loading:flex hidden @else flex @endif">
                    <span class="text-sm text-black/50 dark:text-white/60 select-none">{!! $symbol !!}</span>
                </div>
            @endif
        </div>

        {{-- Append --}}
        {{ $append ?? '' }}

        @if ($hasGroup)
    </div>
@endif

@error($rule)
<div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror
