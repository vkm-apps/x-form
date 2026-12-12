@php
    $for ??= null;
    $icon ??= null;
    $tooltip ??= null;
    $popover ??= null;
    $required = (bool) ($required ?? false);
    $hasPopover = $popover instanceof \Illuminate\View\ComponentSlot
        ? $popover->isNotEmpty()
        : filled($popover);
@endphp

<label
    @if($for) for="{{ e($for) }}" @endif
    class="flex items-center gap-1 {{ config('x-form.label') }}"
>
    {{-- Label icon --}}
    @if($icon)
        <i class="{{ $icon }} inline-block" aria-hidden="true"></i>
    @endif

    {{-- Label text --}}
    <span>{!! $label !!}</span>

    {{-- Required asterisk (rendered before tooltip/popover) --}}
    @if($required)
        <span class="{{ config('x-form.required', 'xf-required') }}" aria-hidden="true">*</span>
    @endif

    {{-- Tooltip icon --}}
    @if($tooltip && !$hasPopover)
        <span
            class="{{ config('x-form.info_trigger') }} ml-0.5"
            x-tooltip="{{ str($tooltip)->ucfirst() }}"
            role="tooltip"
            tabindex="0"
        >
            <span class="xf-icon xf-icon-info size-3.5" aria-hidden="true"></span>
        </span>
    @endif

    {{-- Popover --}}
    @if($hasPopover && !$tooltip)
        <button type="button" x-tooltip.popover class="{{ config('x-form.info_trigger') }} ml-0.5">
            <span class="xf-icon xf-icon-info size-3.5" aria-hidden="true"></span>

            <template>
                {!! $popover !!}
            </template>
        </button>
    @endif
</label>
