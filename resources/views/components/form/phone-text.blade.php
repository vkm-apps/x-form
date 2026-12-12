<span {{ $attributes->class(['inline-flex items-center gap-1.5']) }}>
    @if ($flagClasses && $countryIso)
        <x-flag :iso-code="$countryIso" :square="$square" class="{{ $flagClasses }}" />
    @endif
    <span>{{ $formatted }}</span>
</span>
