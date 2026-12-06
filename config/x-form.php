<?php

/**
 * --------------------------------------------------------------------------
 * X-Form Configuration
 * --------------------------------------------------------------------------
 *
 * This configuration file defines the styling, behavior, and icons used
 * by the X-Form components throughout the application.
 */
$icon_size = 'size-4';

/**
 * --------------------------------------------------------------------------
 * Quick appearance tuning
 * --------------------------------------------------------------------------
 * Change these values to adjust every text-like field (input, textarea, date,
 * money, password, dropdown button, upload) at once.
 *
 *  - padding      : inner spacing            (e.g. 'px-4 py-3', 'px-2.5 py-1.5')
 *  - border_width : border thickness         (e.g. 'border', 'border-2')
 *  - rounded      : corner radius            (e.g. 'rounded-md', 'rounded-xl')
 *  - text_size    : font size                (e.g. 'text-sm', 'text-base')
 *  - accent       : focus colour (light / dark) used by focus + ring
 *
 * All colours use black/white (or accent) with opacity, so they adapt to any
 * background. Always write full class names (Tailwind must see them).
 */
$ui = [
    'padding'      => 'px-3 py-2',
    'border_width' => 'border-2',
    'rounded'      => 'rounded-lg',
    'text_size'    => 'text-sm',
    'accent'       => [
        'border' => 'focus:border-blue-600 dark:focus:border-blue-400',
        'ring'   => 'focus:ring-blue-600/30 dark:focus:ring-blue-400/30',
    ],
];

$base = [
    'typography' => [
        'text_color' => 'text-black/80 dark:text-white/90',
        'text_size' => $ui['text_size'],
    ],
    'layout' => [
        'flex_center' => 'flex items-center gap-2',
        'rounded'     => $ui['rounded'],
        'transition'  => 'transition-all duration-200',
    ],
    'inputs' => [
        'bg' => 'bg-transparent',
        'border' => $ui['border_width'] . ' border-black/30 dark:border-white/35',
        'placeholder' => 'placeholder:text-black/45 dark:placeholder:text-white/45',
        // Hover only applies to enabled fields, so disabled ones stay still.
        'hover' => 'enabled:hover:border-black/50 dark:enabled:hover:border-white/60',
        // Accent border + ring with an offset (ring offset is transparent => works on any background)
        'focus' => 'outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-transparent ' . $ui['accent']['border'] . ' ' . $ui['accent']['ring'],
        // Native :disabled / disabled attribute state: border, faded, not-allowed cursor.
        'disabled' => 'disabled:cursor-not-allowed disabled:opacity-50',
        // Invalid state. Important modifiers (!) so it always wins over hover / focus / dark colours.
        'invalid' => 'border-red-600/80! hover:border-red-600! focus:border-red-600! focus:ring-red-600/30! dark:border-red-400/80! dark:hover:border-red-400! dark:focus:border-red-400! dark:focus:ring-red-400/30!',
        'min_height' => [
            'input' => 'min-h-5',
            'disabled' => 'min-h-7',
        ],
    ],
    'states' => [
        // Read-only display block (<x-form.disabled>): same look as a disabled input, but readable (no opacity).
        'disabled_bg' => 'bg-transparent ' . $ui['border_width'] . ' border-black/30 dark:border-white/35',
        'disabled_text' => $ui['text_size'] . ' text-black/70 dark:text-white/70',
    ],
    // Checkbox / radio visuals (unchanged design)
    'check_radio' => 'flex items-center justify-center cursor-pointer rounded-sm border border-black/20 dark:border-white/20 transition peer-checked:border-black/70 dark:peer-checked:border-white/30 dark:peer-checked:bg-white/10 peer-checked:[&>svg]:flex peer-checked:[&>svg]:opacity-100',
    'choice' => [
        'horizontal' => 'flex flex-row items-center space-x-2 mt-1.5 pe-4',
        'vertical' => 'flex flex-col gap-2 mt-1',
    ],
    'required' => "after:content-['*'] after:text-red-500 before:mr-2",
    'hover_pointer' => 'hover:cursor-pointer',
];

// Core look shared by every text-like field (no display utilities, so it is safe on <textarea>, <select>, <button>)
$field_core = implode(' ', [
    'w-full',
    $ui['padding'],
    $base['typography']['text_size'],
    $base['typography']['text_color'],
    $base['inputs']['bg'],
    $base['inputs']['border'],
    $base['layout']['rounded'],
    $base['inputs']['placeholder'],
    $base['inputs']['hover'],
    $base['inputs']['focus'],
    $base['inputs']['disabled'],
    $base['layout']['transition'],
]);

// <input> based fields
$standard_input_classes = $base['layout']['flex_center'] . ' ' . $field_core;

$code_rounded_l = 'rounded-l-lg';
$code_rounded_r = 'rounded-r-lg';

$code_input_classes = implode(' ', [
    'w-11 p-2 text-center text-sm font-medium',
    $base['typography']['text_color'],
    $base['inputs']['bg'],
    $base['inputs']['border'],
    $base['inputs']['hover'],
    $base['inputs']['focus'],
    $base['inputs']['disabled'],
    $base['layout']['transition'],
    'focus:z-10 focus:relative hover:z-5 hover:relative',
]);

return [
    'currency' => 'EUR',

    'phone' => [
        'default_country' => null,
        'trigger' => implode(' ', [
            'shrink-0 inline-flex items-center gap-1.5',
            $ui['padding'],
            $base['typography']['text_size'],
            $base['typography']['text_color'],
            $base['inputs']['bg'],
            $base['inputs']['border'],
            'border-r-0 rounded-l-lg',
            $base['inputs']['hover'],
            $base['inputs']['focus'],
            $base['inputs']['disabled'],
            $base['layout']['transition'],
            $base['hover_pointer'],
        ]),
        'input' => 'rounded-l-none!',
    ],

    'disk' => [
        'name' => env('XFORM_DISK_NAME', 'media'),
        'filesize' => env('XFORM_MAX_FILESIZE'), // Exposed to env variable safely
        'mime_types' => 'jpg,jpeg,png,gif,webp,svg,ico,pdf,doc,docx,xls,xlsx,csv,txt,rtf,ppt,pptx,avi,mp4,webm,mov,mp3,wav,ogg',
        'virus_scanner_command' => env('XFORM_VIRUS_SCANNER_COMMAND'),
    ],

    'icon_size' => $icon_size,
    'required' => $base['required'],

    // Added to any text-like field when validation fails
    'invalid' => $base['inputs']['invalid'],

    // Applied (via wire:dirty.class) to a field that has unsaved live changes
    'border' => 'border-amber-500/70!',

    'label' => implode(' ', [
        'block capitalize w-full mb-1.5 tracking-wide font-semibold',
        $base['typography']['text_color'],
        $base['typography']['text_size'],
    ]),

    'input' => $standard_input_classes,
    'textarea' => 'block min-h-20 resize-y ' . $field_core,

    'password' => [
        // extra end padding so the text never runs under the show/hide button
        'input' => 'pe-10',
        'toggle' => 'absolute inset-y-0 right-0 px-3 flex items-center focus:outline-none text-black/40 hover:text-black/70 dark:text-white/40 dark:hover:text-white/70 hover:cursor-pointer',
    ],

    'code' => [
        'wrap' => 'flex items-center gap-3',
        'group' => 'inline-flex -space-x-0.5',
        'rounded_l' => $code_rounded_l,
        'rounded_r' => $code_rounded_r,
        'input' => $code_input_classes,
        'separator' => 'text-black/50 dark:text-white/50 text-xl font-bold select-none px-1',
        'separator_char' => '•',
    ],

    // Custom dropdown (x-form.select). The real <select> is not rendered: a <button> shows the value.
    // Setting dropdown => false on the component falls back to a native <select> using the same 'input' classes.
    'dropdown' => [
        'background' => 'scrollbar-thin min-w-48 py-1 px-0 text-sm text-left list-none ' . $ui['rounded'] . ' shadow-lg bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md border border-black/20 dark:border-white/25 absolute w-full overflow-x-hidden overflow-y-auto z-50 ' . $base['typography']['text_color'],
        'input' => implode(' ', [
            $standard_input_classes,
            $base['hover_pointer'],
        ]),
        // extra classes for the trigger <button>
        'button' => 'text-start',
        'item' => implode(' ', [
            'flex items-center w-full text-left gap-3 pl-4 py-2 clear-both capitalize font-normal whitespace-nowrap border-none rounded-none',
            $base['typography']['text_size'],
            $base['typography']['text_color'],
            $base['hover_pointer'],
            'hover:bg-black/5 hover:dark:bg-white/10',
            // currently selected item (component adds the "disabled" class)
            '[&.disabled]:bg-black/5 dark:[&.disabled]:bg-white/10 [&.disabled]:font-semibold [&.disabled]:cursor-default',
        ]),
        'search' => [
            'border' => 'border-black/30 dark:border-white/30',
        ],
    ],

    'radio' => [
        'label' => implode(' ', [$base['typography']['text_size'], $base['typography']['text_color']]),
        'input' => 'relative w-4 h-4 ' . $base['check_radio'],
        // added to the (visible) radio input when validation fails
        'invalid' => 'outline-2 outline-offset-2 outline-red-500/70 rounded-full',
        'horizontal' => $base['choice']['horizontal'],
        'vertical' => $base['choice']['vertical'],
    ],

    'checkbox' => [
        'div' => 'flex items-center space-x-2 my-1',
        // the <label> is the visible box; "peer-[.is-invalid]" paints it red when the hidden input is invalid
        'label' => 'relative w-5 h-5 peer-[.is-invalid]:border-red-500/80! ' . $base['check_radio'],
        'input' => 'peer hidden',
        // added to the (hidden) checkbox input when validation fails
        'invalid' => 'is-invalid',
        'horizontal' => $base['choice']['horizontal'],
        'vertical' => 'flex flex-col',
        'empty' => 'capitalize text-zinc-500 dark:text-zinc-300',
        'empty_message' => 'capitalize text-zinc-500 dark:text-zinc-300', // legacy alias of "empty"
        'group' => [
            'label' => 'dark:text-zinc-200 font-bold hover:cursor-pointer relative mb-1',
        ],
        'title' => "{$base['typography']['text_color']} text-xs",
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 stroke-black/80 dark:stroke-white/70 opacity-0 peer-checked:opacity-100 transition"><path d="M20 6 9 17l-5-5"/></svg>',
    ],

    'upload' => [
        // native <input type="file"> look: same field look + styled "Choose file" button
        'button' => implode(' ', [
            $field_core,
            'mt-1.5 file:cursor-pointer file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-black/10 dark:file:bg-white/10 file:text-black/70 dark:file:text-white hover:file:bg-black/15 dark:hover:file:bg-white/20',
        ]),
        // custom trigger button (when a "button" slot is used)
        'trigger' => implode(' ', [
            $ui['padding'],
            $ui['rounded'],
            'bg-zinc-200 dark:bg-zinc-900 flex items-center gap-2 hover:cursor-pointer hover:opacity-80',
        ]),
        'dropzone' => [
            'button' => implode(' ', [
                $base['layout']['flex_center'],
                $base['layout']['rounded'],
                'flex-col items-center justify-center w-full h-64 ' . $ui['border_width'] . ' border-black/30 dark:border-white/35 hover:cursor-pointer bg-transparent hover:border-black/50 dark:hover:border-white/60 hover:bg-black/5 dark:hover:bg-white/5 transition',
            ]),
            // classes added while a file is dragged over the zone
            'dragging' => 'bg-blue-500/10 border-blue-500/70!',
            'title' => implode(' ', [$base['typography']['text_color'], $base['typography']['text_size']]),
            'subtitle' => implode(' ', [$base['typography']['text_color'], $base['typography']['text_size']]),
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-8 fill-none stroke-black/80 dark:stroke-white/80"><path d="M12 13v8"/><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="m8 17 4-4 4 4"/></svg>',
        ],
    ],

    'error' => 'mt-1 text-sm text-red-600 dark:text-red-400',

    // Read-only display block (<x-form.disabled>)
    'disabled' => [
        'class' => implode(' ', [
            $base['layout']['flex_center'],
            'w-full text-start truncate ' . $ui['padding'],
            $base['inputs']['min_height']['disabled'],
            $base['states']['disabled_bg'],
            $base['states']['disabled_text'],
            $base['layout']['rounded'],
            'space-x-2',
        ]),
        'style' => '',
        'action' => 'w-full hover:opacity-80 ' . $base['layout']['transition'],
        'divider' => 'mx-2 h-5 w-px bg-black/10 dark:bg-white/10',
    ],

    'icons' => [
        'copy' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>',
        'link' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
        'email' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>',
        'phone' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>',
        'fax' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>',
        'map' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>',
        'info' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><line x1="12" x2="12" y1="16" y2="12"/><line x1="12" x2="12.01" y1="8" y2="8"/></svg>',
        'folder' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $icon_size . '"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>',
    ],
];
