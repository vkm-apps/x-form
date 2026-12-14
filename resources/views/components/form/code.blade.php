<div
    {{ $component->cleanAttributes($attributes)->class(['w-fit']) }}
    wire:key="{{ $uuid }}_wrapper"
>
    {{-- Label --}}
    @if ($label)
        @include('x-form::_label', [
            'for' => $uuid . '_box_0',
            'label' => $label,
            'icon' => $icon,
            'tooltip' => $tooltip,
            'popover' => $popover,
            'required' => $required,
        ])
    @endif

    {{-- Prepend --}}
    {{ $prepend ?? '' }}

    @php
        $hasErrors = isset($errors) && $errors->has($rule);
        $is_live = $component->hasModifier($attributes);
        $splitCount = $split ?? 0;
        if ($splitCount > 0 && $splitCount < $digits) {
            $groups = array_chunk(range(0, $digits - 1), $splitCount);
        } else {
            $groups = [range(0, $digits - 1)];
        }
    @endphp

    <div
        wire:key="{{ $uuid }}_container"
        x-data="{
            digits: {{ $digits }},
            values: Array({{ $digits }}).fill(''),
            numeric: {{ $numeric ? 'true' : 'false' }},
            isLivewire: {{ $model ? 'true' : 'false' }},

            init() {
                let initial = '';
                @if ($model)
                    try {
                        let wireVal = this.$wire.get('{{ $model }}');
                        if (wireVal !== undefined && wireVal !== null) {
                            initial = String(wireVal);
                        }
                    } catch (e) {}
                @elseif ($value)
                    initial = @js((string) $value);
                @elseif (old($name))
                    initial = @js((string) old($name));
                @endif

                if (initial) {
                    this.setFromString(initial);
                }

                @if ($model)
                    if (this.$wire && typeof this.$wire.$watch === 'function') {
                        this.$wire.$watch('{{ $model }}', (val) => {
                            let str = (val !== null && val !== undefined) ? String(val) : '';
                            if (str !== this.code) {
                                this.setFromString(str);
                            }
                        });
                    }
                @endif
            },

            get code() {
                return this.values.join('');
            },

            setFromString(str) {
                let clean = this.numeric ? String(str).replace(/\D/g, '') : String(str);
                let chars = clean.split('');
                for (let i = 0; i < this.digits; i++) {
                    this.values[i] = chars[i] || '';
                    if (this.$refs['box_' + i]) {
                        this.$refs['box_' + i].value = this.values[i];
                    }
                }
            },

            sync() {
                let val = this.code;
                if (this.$refs.hiddenInput) {
                    this.$refs.hiddenInput.value = val;
                    this.$refs.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                    this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                }

                @if ($model)
                    if (this.isLivewire && this.$wire) {
                        this.$wire.set('{{ $model }}', val, {{ $is_live ? 'true' : 'false' }});
                    }
                @endif

                if (val.length === this.digits) {
                    this.$dispatch('completed', { code: val });
                    this.$dispatch('input', val);
                    this.$dispatch('change', val);
                }
            },

            onInput(i, event) {
                let val = event.target.value;

                // Handle multi-character paste or autocomplete inside a single input
                if (val.length > 1) {
                    if (val.length === 2 && this.values[i]) {
                        // User typed one character over an existing character
                        let prev = this.values[i];
                        let newChar = val.replace(prev, '').slice(-1) || val.slice(-1);
                        val = newChar;
                    } else {
                        let chars = (this.numeric ? val.replace(/\D/g, '') : val).split('');
                        if (chars.length > 0) {
                            let start = (chars.length >= this.digits) ? 0 : i;
                            for (let j = 0; j < chars.length && (start + j) < this.digits; j++) {
                                this.values[start + j] = chars[j];
                                if (this.$refs['box_' + (start + j)]) {
                                    this.$refs['box_' + (start + j)].value = chars[j];
                                }
                            }
                            this.sync();
                            let next = Math.min(start + chars.length, this.digits - 1);
                            this.focusBox(next);
                            return;
                        }
                    }
                }

                // If non-numeric character entered when numeric only
                if (this.numeric && val && !/^\d$/.test(val)) {
                    event.target.value = this.values[i] || '';
                    return;
                }

                this.values[i] = val;
                event.target.value = val;
                this.sync();

                if (val && i < this.digits - 1) {
                    this.focusBox(i + 1);
                }
            },

            onKeyDown(i, event) {
                if (event.key === 'Backspace') {
                    if (!this.values[i] && i > 0) {
                        event.preventDefault();
                        this.values[i - 1] = '';
                        if (this.$refs['box_' + (i - 1)]) {
                            this.$refs['box_' + (i - 1)].value = '';
                        }
                        this.focusBox(i - 1);
                        this.sync();
                    } else if (this.values[i]) {
                        event.preventDefault();
                        this.values[i] = '';
                        event.target.value = '';
                        this.sync();
                    }
                } else if (event.key === 'ArrowLeft' && i > 0) {
                    event.preventDefault();
                    this.focusBox(i - 1);
                } else if (event.key === 'ArrowRight' && i < this.digits - 1) {
                    event.preventDefault();
                    this.focusBox(i + 1);
                } else if (event.key === 'Delete') {
                    event.preventDefault();
                    this.values[i] = '';
                    event.target.value = '';
                    this.sync();
                }
            },

            onPaste(i, event) {
                event.preventDefault();
                let paste = (event.clipboardData || window.clipboardData)?.getData('text');
                if (!paste) return;

                let clean = this.numeric ? paste.replace(/\D/g, '') : paste.trim();
                if (!clean) return;

                let chars = clean.split('');
                let start = (chars.length >= this.digits) ? 0 : i;

                for (let j = 0; j < chars.length && (start + j) < this.digits; j++) {
                    let idx = start + j;
                    this.values[idx] = chars[j];
                    if (this.$refs['box_' + idx]) {
                        this.$refs['box_' + idx].value = chars[j];
                    }
                }

                this.sync();
                let nextFocus = Math.min(start + chars.length, this.digits - 1);
                this.focusBox(nextFocus);
            },

            focusBox(i) {
                this.$nextTick(() => {
                    let el = this.$refs['box_' + i];
                    if (el) {
                        el.focus();
                        el.select();
                    }
                });
            }
        }"
        class="relative"
    >
        {{-- Hidden input for traditional form submissions --}}
        <input
            type="hidden"
            x-ref="hiddenInput"
            id="{{ $uuid }}"
            name="{{ $name }}"
            :value="code"
        />

        {{-- Visible Digit Boxes --}}
        @php
            $hasLoading = $component->loadingEnabled() && $is_live && $model;
        @endphp
        <div
            class="{{ config('x-form.code.wrap', 'flex items-center gap-3') }}"
            @if($hasLoading)
                wire:loading.attr="data-xf-loading"
                wire:target="{{ $model }}"
                data-xf-loading-target="[data-xf-code-group]"
                data-xf-loading-style="{{ $component->loadingStyle() }}"
            @endif
        >
            @foreach ($groups as $groupIndex => $groupIndices)
                @if ($groupIndex > 0 && $separator)
                    <span
                        class="{{ config('x-form.code.separator', 'text-black/50 dark:text-white/50 text-xl font-bold select-none px-1') }}"
                        aria-hidden="true"
                    >{!! $separator !!}</span>
                @endif

                <div data-xf-code-group class="relative {{ config('x-form.code.group', 'inline-flex -space-x-0.5') }} rounded-lg">
                    @foreach ($groupIndices as $i)
                        <input
                            type="text"
                            inputmode="{{ $numeric ? 'numeric' : 'text' }}"
                            pattern="{{ $numeric ? '[0-9]*' : '[a-zA-Z0-9]*' }}"
                            maxlength="1"
                            x-ref="box_{{ $i }}"
                            id="{{ $uuid }}_box_{{ $i }}"
                            aria-label="Digit {{ $i + 1 }} of {{ $digits }}"
                            @if ($loop->parent->first && $loop->first)
                                @if ($autofocus) autofocus @endif
                                autocomplete="one-time-code"
                            @else
                                autocomplete="off"
                            @endif
                            @if ($hasErrors)
                                aria-invalid="true"
                                aria-describedby="error-{{ $uuid }}"
                            @endif
                            :value="values[{{ $i }}]"
                            @input="onInput({{ $i }}, $event)"
                            @keydown="onKeyDown({{ $i }}, $event)"
                            @paste="onPaste({{ $i }}, $event)"
                            @focus="$event.target.select()"
                            class="{{ config('x-form.code.input') }} {{ $loop->first ? config('x-form.code.rounded_l', 'rounded-l-lg') : '' }} {{ $loop->last ? config('x-form.code.rounded_r', 'rounded-r-lg') : '' }} {{ $hasErrors ? config('x-form.invalid') : '' }}"
                        />
                    @endforeach
                </div>
            @endforeach

            @if($hasLoading)
                <span class="inline-flex items-center opacity-0 transition-opacity duration-300 delay-150 in-data-xf-loading:opacity-100 in-data-xf-loading:delay-0" aria-hidden="true">
                    <span class="xf-loading-ring"></span>
                </span>
            @endif
        </div>
    </div>

    {{-- Append --}}
    {{ $append ?? '' }}

    {{-- Validation Error --}}
    @error($rule)
        <div id="error-{{ $uuid }}" class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror
</div>
