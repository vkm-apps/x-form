<div wire:key="{{ $uuid }}">
    @if($label)
        <x-form.label
            :label="$label"
            :model="$model"
            :modifier="$component->hasModifier($attributes)"
            :icon="$icon"
            :tooltip="$tooltip"
            :help="$help"
            :required="$required"
        />
    @endif

    @error($rule)
        <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror

    <div class="{{ $layout }}">
        @foreach($list as $category => $items)
            <div class="w-full mb-5"
                 x-data="{
                    updateHeaderState() {
                        const checkboxes = Array.from($el.querySelectorAll('input[type=\'checkbox\']:not([data-group-header])'));
                        const header = $el.querySelector('input[data-group-header]');
                        if (header && checkboxes.length > 0) {
                            header.checked = checkboxes.every(cb => cb.checked);
                        }
                    },
                    toggleAll(checked) {
                        const checkboxes = Array.from($el.querySelectorAll('input[type=\'checkbox\']:not([data-group-header])'));
                        checkboxes.forEach(cb => {
                            if (cb.checked !== checked) {
                                cb.checked = checked;
                                cb.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        });
                    }
                 }"
                 x-init="updateHeaderState()"
                 @change="updateHeaderState()"
            >
                <div class="flex items-center space-x-2 mb-2">
                    <input type="checkbox" data-group-header
                           class="{{ config('x-form.checkbox.input') }}"
                           id="header-{{ str($category)->slug() }}-{{ $uuid }}"
                           @if($toggle)
                               wire:click="{{ "$toggle('$category')" }}"
                           @else
                               @change="toggleAll($el.checked)"
                           @endif
                    >
                    <label for="header-{{ str($category)->slug() }}-{{ $uuid }}" class="{{ config('x-form.checkbox.label') }}">
                        {!! config('x-form.checkbox.icon') !!}
                    </label>

                    <span class="{{ config('x-form.checkbox.group.label') }} select-none font-bold text-sm">
                        {{ Str::headline($category) }}
                    </span>
                </div>

                <div class="{{ config('x-form.checkbox.vertical') }}">
                    <div wire:key="{{ $uuid }}-{{ str($category)->slug() }}">
                        @if(empty($items))
                            <div class="{{ config('x-form.checkbox.empty') }}">
                                {{ __('0 :results found', ['results' => $label]) }}
                            </div>
                        @else
                            @foreach ($items as $item)
                                <div class="{{ config('x-form.checkbox.div') }}">
                                    <input type="checkbox" value="{{ $item['id'] }}"
                                       {{
                                           $component->cleanAttributes($attributes)
                                               ->class([
                                                   config('x-form.checkbox.input'),
                                                   config('x-form.checkbox.invalid') => $errors->has($rule)
                                               ])
                                               ->merge([
                                                   'id' => str($name)->slug() . '-' . $item['id'],
                                                   'name' => $name,
                                                   'wire:key' => str($name)->slug() . '-' . $item['id'],
                                               ])
                                       }}
                                       {!! $component->resolveChoiceWireModel($attributes) !!}
                                    >

                                    <label
                                        for="{{ str($name)->slug() . '-' . $item['id'] }}"
                                        class="{{ config('x-form.checkbox.label') }}"

                                        @if($tooltipKey)
                                            x-tooltip="{{ $item[$tooltipKey] }}"
                                        @endif
                                    >
                                        {!! config('x-form.checkbox.icon') !!}
                                    </label>
                                    <span class="{{ config('x-form.checkbox.title') }}">{{ $item['title'] }}</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
