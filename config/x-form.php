<?php

/**
 * --------------------------------------------------------------------------
 * X-Form Configuration
 * --------------------------------------------------------------------------
 *
 * Behavioral settings and semantic CSS class hooks for X-Form components.
 *
 * Visual tokens (padding, border width, radius, colors, dark mode, loading
 * animation speed/colors) are defined as CSS custom properties (--xf-*) in
 * resources/assets/css/x-form.css and can be overridden in your app.css.
 *
 * Every `.xf-*` class lives inside `@layer components`, so you can also append
 * Tailwind utility classes directly to any key below (e.g. `'input' => 'xf-input rounded-none'`).
 */

return [
    'currency' => 'EUR',

    'phone' => [
        'default_country' => null,
        'format' => 'international',
        'common_countries' => ['US', 'GB', 'DE', 'FR', 'GR'],
        'trigger' => 'xf-phone-trigger',
        'input' => 'xf-phone-input',
    ],

    'disk' => [
        'name' => env('XFORM_DISK_NAME', 'media'),
        'filesize' => env('XFORM_MAX_FILESIZE'), // Exposed to env variable safely
        'mime_types' => 'jpg,jpeg,png,gif,webp,svg,ico,pdf,doc,docx,xls,xlsx,csv,txt,rtf,ppt,pptx,avi,mp4,webm,mov,mp3,wav,ogg',
        'virus_scanner_command' => env('XFORM_VIRUS_SCANNER_COMMAND'),
    ],

    'icon_size' => 'size-4',
    'required' => 'xf-required',
    'info_trigger' => 'xf-info-trigger',

    // Loading border & spinner indicator on live-wired fields
    'loading' => [
        'enabled' => true,
        'style' => 'beam', // 'beam' | 'prism' | 'aurora'
    ],

    // Added to any text-like field when validation fails
    'invalid' => 'xf-invalid',

    // Applied (via wire:dirty.class) to a field that has unsaved live changes
    'border-dirty' => 'xf-border-dirty',

    'label' => 'xf-label',
    'input' => 'xf-input',
    'textarea' => 'xf-textarea',

    'password' => [
        // extra end padding so the text never runs under the show/hide button
        'input' => 'xf-password-input',
        'toggle' => 'xf-password-toggle',
    ],

    'code' => [
        'wrap' => 'xf-code-wrap',
        'group' => 'xf-code-group',
        'rounded_l' => 'xf-code-rounded-l',
        'rounded_r' => 'xf-code-rounded-r',
        'input' => 'xf-code-input',
        'separator' => 'xf-code-separator',
        'separator_char' => '•',
    ],

    // Custom dropdown (x-form.select). The real <select> is not rendered: a <button> shows the value.
    // Setting legacy => true on the component falls back to a native <select> using the same 'input' classes.
    'dropdown' => [
        'background' => 'xf-dropdown-menu',
        'input' => 'xf-dropdown-input',
        // extra classes for the trigger <button>
        'button' => 'xf-dropdown-button',
        'item' => 'xf-dropdown-item',
        'search' => [
            'border' => 'xf-dropdown-search-border',
            'input' => 'xf-dropdown-search-input',
        ],
    ],

    'radio' => [
        'label' => 'xf-radio-label',
        'input' => 'xf-radio-input',
        // added to the (visible) radio input when validation fails
        'invalid' => 'xf-radio-invalid',
        'horizontal' => 'xf-choice-horizontal',
        'vertical' => 'xf-choice-vertical',
    ],

    'checkbox' => [
        'div' => 'xf-checkbox-row',
        // the <label> is the visible box; ".peer.is-invalid ~ .xf-checkbox-box" paints it red when the hidden input is invalid
        'label' => 'xf-checkbox-box',
        'input' => 'peer hidden',
        // added to the (hidden) checkbox input when validation fails
        'invalid' => 'is-invalid',
        'horizontal' => 'xf-choice-horizontal',
        'vertical' => 'xf-checkbox-vertical',
        'empty' => 'xf-checkbox-empty',
        'empty_message' => 'xf-checkbox-empty', // legacy alias of "empty"
        'group' => [
            'label' => 'xf-checkbox-group-label',
        ],
        'title' => 'xf-checkbox-title',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 stroke-current transition"><path d="M20 6 9 17l-5-5"/></svg>',
    ],

    'upload' => [
        // native <input type="file"> look: same field look + styled "Choose file" button
        'button' => 'xf-upload-input',
        // custom trigger button (when a "button" slot/prop is used)
        'trigger' => 'xf-upload-trigger',
        'dropzone' => [
            'button' => 'xf-upload-dropzone',
            // classes added while a file is dragged over the zone
            'dragging' => 'xf-upload-dropzone-dragging',
            'title' => 'xf-upload-dropzone-title',
            'subtitle' => 'xf-upload-dropzone-subtitle',
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-8 stroke-current"><path d="M12 13v8"/><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="m8 17 4-4 4 4"/></svg>',
        ],
        'grid' => 'xf-upload-grid',
        'card' => 'xf-upload-card',
        'thumb' => 'xf-upload-thumb',
        'progress_track' => 'xf-upload-progress-track',
        'progress_bar' => 'xf-upload-progress-bar',
        'remove' => 'xf-upload-remove',
    ],

    'error' => 'xf-error',

    // Read-only display block (<x-form.disabled>)
    'disabled' => [
        'class' => 'xf-disabled',
        'style' => '',
        'action' => 'xf-disabled-action',
        'divider' => 'xf-disabled-divider',
    ],

    'editor' => [
        'wrapper' => 'xf-editor-wrapper',
        'toolbar' => 'xf-editor-toolbar',
        'body' => 'xf-editor-body',
    ],

    'search' => [
        'route_name' => 'x-form.search',
        'throttle' => '60,1',
        'debounce' => 300,
        'min_chars' => 2,
        'limit' => 10,
        'token_ttl' => 43200,
        'cache_max_entries' => 100,
        // Accent/case-insensitive collation for normalized matching on MySQL/MariaDB.
        'collation' => 'utf8mb4_unicode_ci',
        // Map short aliases to SearchProvider classes, e.g. 'customers' => \App\Search\CustomerSearch::class,
        'providers' => [],
        'css' => [
            'inline_box' => 'xf-search-inline-box',
            'inline_input' => 'xf-search-inline-input',
            'dropdown' => 'xf-search-menu',
            'list' => 'xf-search-list',
            'item' => 'xf-search-item',
            'item_active' => 'xf-search-item-active',
            'item_selected' => 'xf-search-item-selected',
            'item_check' => 'xf-search-item-check',
            'sublabel' => 'xf-search-sublabel',
            'badge' => 'xf-search-badge',
            'badge_remove' => 'xf-search-badge-remove',
            'clear' => 'xf-search-clear',
            'clear_all' => 'xf-search-clear-all',
            'hint' => 'xf-search-hint',
            'empty' => 'xf-search-empty',
            'load_more' => 'xf-search-load-more',
            'page_btn' => 'xf-search-page-btn',
            'skeleton' => 'xf-search-skeleton',
        ],
    ],
];
