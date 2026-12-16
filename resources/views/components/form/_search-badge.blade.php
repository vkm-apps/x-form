@php
    $badgeSlot ??= null;
    $hasBadgeSlot = $badgeSlot instanceof \Illuminate\View\ComponentSlot
        ? $badgeSlot->isNotEmpty()
        : filled($badgeSlot);
@endphp

<template x-for="(badge, cIdx) in selected" :key="'badge-' + badge.value">
    <span role="listitem" class="{{ config('x-form.search.css.badge', 'xf-search-badge') }}">
        @if ($hasBadgeSlot)
            {{ $badgeSlot }}
        @else
            <span x-text="badge.label"></span>
        @endif
        <button
            type="button"
            @click.stop="removeBadge(cIdx)"
            class="{{ config('x-form.search.css.badge_remove', 'xf-search-badge-remove') }}"
            :aria-label="'Remove ' + badge.label"
        >
            <svg class="size-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
            </svg>
        </button>
    </span>
</template>
