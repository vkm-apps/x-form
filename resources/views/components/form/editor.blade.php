@props(['icon_size' => 'size-4'])

@php
    $btnBase = 'inline-flex items-center justify-center gap-0.5 p-1.5 rounded-md text-gray-700 dark:text-zinc-200 hover:bg-black/10 dark:hover:bg-white/10 hover:text-gray-950 dark:hover:text-white transition-colors hover:cursor-pointer';
    $btnActive = 'bg-black/10 dark:bg-white/15 text-gray-950 dark:text-white';
    $divider = 'h-5 w-px bg-black/10 dark:bg-white/10 mx-1 shrink-0';
    $dropdownMenu = 'bg-white dark:bg-zinc-900 shadow-xl border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-1.5 flex flex-col gap-0.5 z-[999] text-gray-800 dark:text-zinc-100 min-w-36';
    $dropdownItem = 'w-full text-left text-sm px-2.5 py-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-zinc-800 transition-colors hover:cursor-pointer flex items-center gap-2';
@endphp

<div x-data x-init="$xFormLoadEditor($el)">
<div
    data-x-form-editor
    x-ignore
    x-data="editor('{{ $uuid }}', '{{ $model }}', $wire, '{{ $watchFor }}')"
    @edit-image="image.openImageEditor($event)"
    @insert-image="image.insertImage($event)"
    wire:ignore.self
>
    @if($label)
        <div class="{{ config('x-form.label') }}">{{ $label }}</div>
    @endif

    <div @class([
        config('x-form.editor.wrapper'),
        config('x-form.invalid') => $errors->has($rule),
    ])>
        {{-- TOOLBAR --}}
        <div
            class="{{ config('x-form.editor.toolbar') }}"
            x-cloak
            wire:ignore
        >
            {{-- GROUP 1: Blocks & Typography --}}
            <div class="flex items-center gap-0.5">
                {{-- PARAGRAPH --}}
                <button
                    type="button"
                    @click="action.paragraph(), activeDropdown = null"
                    class="{{ $btnBase }}"
                    title="{{ __('Paragraph Format') }}"
                >
                    <span class="xf-icon xf-icon-paragraph {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- HEADINGS --}}
                <div>
                    <button
                        type="button"
                        x-ref="headingsButton"
                        data-dropdown-trigger
                        @click="activeDropdown = (activeDropdown === 'headings' ? null : 'headings')"
                        :aria-expanded="activeDropdown === 'headings'"
                        aria-haspopup="true"
                        :class="activeDropdown === 'headings' ? '{{ $btnActive }}' : ''"
                        class="{{ $btnBase }}"
                        title="{{ __('Change headings (H1, H2, H3...)') }}"
                    >
                        <span class="xf-icon xf-icon-headings {{ $icon_size }}" aria-hidden="true"></span>
                        <span class="xf-icon xf-icon-chevron-down size-3 opacity-60" aria-hidden="true"></span>
                    </button>

                    <div
                        x-show="activeDropdown === 'headings'"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        x-anchor="$refs.headingsButton"
                        data-dropdown-menu
                        class="{{ $dropdownMenu }}"
                    >
                        <template x-for="h in [1,2,3,4,5,6]" :key="h">
                            <button
                                type="button"
                                @click="action.heading(h), activeDropdown = null"
                                class="{{ $dropdownItem }} font-semibold"
                                :style="{ 'font-size': (22 - (h * 1.5)) + 'px' }"
                            >
                                <span>Heading <span x-text="h"></span></span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- FONT SIZE --}}
                <div>
                    <button
                        type="button"
                        x-ref="fontsizeButton"
                        data-dropdown-trigger
                        @click="activeDropdown = (activeDropdown === 'fontsize' ? null : 'fontsize')"
                        :aria-expanded="activeDropdown === 'fontsize'"
                        aria-haspopup="true"
                        :class="activeDropdown === 'fontsize' ? '{{ $btnActive }}' : ''"
                        class="{{ $btnBase }}"
                        title="{{ __('Text Size') }}"
                    >
                        <span class="xf-icon xf-icon-fontsize {{ $icon_size }}" aria-hidden="true"></span>
                        <span class="xf-icon xf-icon-chevron-down size-3 opacity-60" aria-hidden="true"></span>
                    </button>

                    <div
                        x-show="activeDropdown === 'fontsize'"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        x-anchor="$refs.fontsizeButton"
                        data-dropdown-menu
                        class="{{ $dropdownMenu }} min-w-28"
                    >
                        <template x-for="px in [10,12,14,16,18,20,22]" :key="px">
                            <button
                                type="button"
                                @click="action.fontsize(px), activeDropdown = null"
                                class="{{ $dropdownItem }}"
                                :style="{ 'font-size': px + 'px' }"
                            >
                                <span><span x-text="px"></span>px</span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- TEXT CASE CHANGE --}}
                <div>
                    <button
                        type="button"
                        x-ref="textcaseButton"
                        data-dropdown-trigger
                        @click="activeDropdown = (activeDropdown === 'textcase' ? null : 'textcase')"
                        :aria-expanded="activeDropdown === 'textcase'"
                        aria-haspopup="true"
                        :class="activeDropdown === 'textcase' ? '{{ $btnActive }}' : ''"
                        class="{{ $btnBase }}"
                        title="{{ __('Text Cases') }}"
                    >
                        <span class="xf-icon xf-icon-textcase {{ $icon_size }}" aria-hidden="true"></span>
                        <span class="xf-icon xf-icon-chevron-down size-3 opacity-60" aria-hidden="true"></span>
                    </button>

                    <div
                        x-show="activeDropdown === 'textcase'"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        x-anchor="$refs.textcaseButton"
                        data-dropdown-menu
                        class="{{ $dropdownMenu }}"
                    >
                        <button
                            type="button"
                            @click="action.uppercase(), activeDropdown = null"
                            class="{{ $dropdownItem }}"
                        >UPPERCASE</button>
                        <button
                            type="button"
                            @click="action.lowercase(), activeDropdown = null"
                            class="{{ $dropdownItem }}"
                        >lowercase</button>
                        <button
                            type="button"
                            @click="action.titlecase(), activeDropdown = null"
                            class="{{ $dropdownItem }}"
                        >Title Case</button>
                    </div>
                </div>
            </div>

            <span class="{{ $divider }}" aria-hidden="true"></span>

            {{-- GROUP 2: Inline Formatting --}}
            <div class="flex items-center gap-0.5">
                {{-- BOLD --}}
                <button
                    type="button"
                    @click="action.toggleBold()"
                    :class="action.isBold ? '{{ $btnActive }}' : ''"
                    class="{{ $btnBase }}"
                    title="{{ __('Bold') }}"
                >
                    <span class="xf-icon xf-icon-bold {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- ITALIC --}}
                <button
                    type="button"
                    @click="action.toggleItalic()"
                    :class="action.isItalic ? '{{ $btnActive }}' : ''"
                    class="{{ $btnBase }}"
                    title="{{ __('Italic') }}"
                >
                    <span class="xf-icon xf-icon-italic {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- UNDERLINE --}}
                <button
                    type="button"
                    @click="action.toggleUnderline()"
                    :class="action.isUnderline ? '{{ $btnActive }}' : ''"
                    class="{{ $btnBase }}"
                    title="{{ __('Underline') }}"
                >
                    <span class="xf-icon xf-icon-underline {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- STRIKETHROUGH --}}
                <button
                    type="button"
                    @click="action.toggleStrikethrough()"
                    :class="action.isStrikethrough ? '{{ $btnActive }}' : ''"
                    class="{{ $btnBase }}"
                    title="{{ __('Strikethrough') }}"
                >
                    <span class="xf-icon xf-icon-strikethrough {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- FONT SUPERSCRIPT --}}
                <button
                    type="button"
                    @click="action.toggleSuperscript()"
                    class="{{ $btnBase }}"
                    title="{{ __('Superscript') }}"
                >
                    <span class="xf-icon xf-icon-superscript {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- FONT SUBSCRIPT --}}
                <button
                    type="button"
                    @click="action.toggleSubscript()"
                    class="{{ $btnBase }}"
                    title="{{ __('Subscript') }}"
                >
                    <span class="xf-icon xf-icon-subscript {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- CODE --}}
                <button
                    type="button"
                    @click="action.toggleFormat('code')"
                    class="{{ $btnBase }}"
                    title="{{ __('Code Block') }}"
                >
                    <span class="xf-icon xf-icon-code {{ $icon_size }}" aria-hidden="true"></span>
                </button>
            </div>

            <span class="{{ $divider }}" aria-hidden="true"></span>

            {{-- GROUP 3: Colors --}}
            <div class="flex items-center gap-0.5">
                {{-- TEXT COLOR --}}
                <button
                    id="{{ $uuid }}_text_picker"
                    type="button"
                    @click="color.openColorPicker($el, 'text')"
                    class="{{ $btnBase }}"
                    x-ref="text_picker"
                    title="{{ __('Text Color') }}"
                >
                    <span class="xf-icon xf-icon-textcolor {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- BG COLOR --}}
                <button
                    id="{{ $uuid }}_bg_picker"
                    type="button"
                    @click="color.openColorPicker($el, 'background')"
                    class="{{ $btnBase }}"
                    x-ref="bg_picker"
                    title="{{ __('Background Color') }}"
                >
                    <span class="xf-icon xf-icon-backgroundcolor {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                @once
                    <template x-teleport="body">
                        @include('x-form::editor-color-picker')
                    </template>
                @endonce
            </div>

            <span class="{{ $divider }}" aria-hidden="true"></span>

            {{-- GROUP 4: Alignment & Lists --}}
            <div class="flex items-center gap-0.5">
                {{-- TEXT ALIGNMENT --}}
                <div>
                    <button
                        type="button"
                        x-ref="alignmentButton"
                        data-dropdown-trigger
                        @click="activeDropdown = (activeDropdown === 'alignment' ? null : 'alignment')"
                        :aria-expanded="activeDropdown === 'alignment'"
                        aria-haspopup="true"
                        :class="activeDropdown === 'alignment' ? '{{ $btnActive }}' : ''"
                        class="{{ $btnBase }}"
                        title="{{ __('Text Alignment') }}"
                    >
                        <span class="xf-icon xf-icon-alignment {{ $icon_size }}" aria-hidden="true"></span>
                        <span class="xf-icon xf-icon-chevron-down size-3 opacity-60" aria-hidden="true"></span>
                    </button>

                    <div
                        x-show="activeDropdown === 'alignment'"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        x-anchor="$refs.alignmentButton"
                        data-dropdown-menu
                        class="{{ $dropdownMenu }}"
                    >
                        <button
                            type="button"
                            @click="action.alignLeft(), activeDropdown = null"
                            class="{{ $dropdownItem }}"
                        >
                            <span class="xf-icon xf-icon-alignleft {{ $icon_size }}" aria-hidden="true"></span>
                            <span>{{ __('Align Left') }}</span>
                        </button>

                        <button
                            type="button"
                            @click="action.alignCenter(), activeDropdown = null"
                            class="{{ $dropdownItem }}"
                        >
                            <span class="xf-icon xf-icon-aligncenter {{ $icon_size }}" aria-hidden="true"></span>
                            <span>{{ __('Align Center') }}</span>
                        </button>

                        <button
                            type="button"
                            @click="action.alignRight(), activeDropdown = null"
                            class="{{ $dropdownItem }}"
                        >
                            <span class="xf-icon xf-icon-alignright {{ $icon_size }}" aria-hidden="true"></span>
                            <span>{{ __('Align Right') }}</span>
                        </button>
                    </div>
                </div>

                {{-- BULLETED LIST --}}
                <button
                    type="button"
                    @click="action.toggleList('ul', 'disc')"
                    class="{{ $btnBase }}"
                    title="{{ __('Bullet List') }}"
                >
                    <span class="xf-icon xf-icon-ul {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- NUMBERED LIST --}}
                <button
                    type="button"
                    @click="action.toggleList('ol', 'decimal')"
                    class="{{ $btnBase }}"
                    title="{{ __('Numbered List') }}"
                >
                    <span class="xf-icon xf-icon-ol {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- LETTER LIST --}}
                <button
                    type="button"
                    @click="action.toggleList('ol', 'lower-alpha')"
                    class="{{ $btnBase }}"
                    title="{{ __('Letter List') }}"
                >
                    <span class="xf-icon xf-icon-letter_list {{ $icon_size }}" aria-hidden="true"></span>
                </button>
            </div>

            <span class="{{ $divider }}" aria-hidden="true"></span>

            {{-- GROUP 5: Insert & Media --}}
            <div class="flex items-center gap-0.5">
                {{-- TABLE --}}
                <button
                    type="button"
                    @click="table.insert()"
                    class="{{ $btnBase }}"
                    title="{{ __('Insert Table') }}"
                >
                    <span class="xf-icon xf-icon-table {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                @once
                    <template x-teleport="body">
                        @include('x-form::editor-modal')
                    </template>
                @endonce

                {{-- LINK INSERT --}}
                <button
                    type="button"
                    x-ref="linkBtn"
                    @click.stop="link.showPopup($event)"
                    class="{{ $btnBase }}"
                    title="{{ __('Insert Link') }}"
                >
                    <span class="xf-icon xf-icon-link {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                {{-- VIDEO INSERT --}}
                <button
                    type="button"
                    x-ref="videoBtn"
                    @click.stop="video.insert()"
                    class="{{ $btnBase }}"
                    title="{{ __('Insert Embed Video') }}"
                >
                    <span class="xf-icon xf-icon-video {{ $icon_size }}" aria-hidden="true"></span>
                </button>

                @once
                    <template x-teleport="body">
                        @include('x-form::editor-video-modal')
                    </template>
                @endonce

                {{-- IMAGE LINK INSERT --}}
                <div>
                    <button
                        type="button"
                        @click="image.storeSelection(); image.openModal()"
                        class="{{ $btnBase }}"
                        title="{{ __('Insert Image from URL') }}"
                    >
                        <span class="xf-icon xf-icon-image {{ $icon_size }}" aria-hidden="true"></span>
                    </button>

                    @once
                        <template x-teleport="body">
                            @include('x-form::editor-image-modal')
                        </template>
                    @endonce
                </div>

                {{-- FILE MANAGER INSERT --}}
                @if($withFilemanager)
                    <button
                        type="button"
                        @click="image.storeSelection(); $dispatch('editor:open-file-manager', { editor: $data, disk: @js($disk) })"
                        class="{{ $btnBase }}"
                        title="{{ __('Open Media Manager') }}"
                    >
                        <span class="xf-icon xf-icon-folder {{ $icon_size }}" aria-hidden="true"></span>
                    </button>
                @endif
            </div>

            <span class="{{ $divider }}" aria-hidden="true"></span>

            {{-- GROUP 6: Clear Formatting --}}
            <button
                type="button"
                @click="cleanup.run()"
                class="{{ $btnBase }}"
                title="{{ __('Clear formatting on the selected content') }}"
            >
                <span class="xf-icon xf-icon-cleanup {{ $icon_size }}" aria-hidden="true"></span>
            </button>
        </div>

        {{-- Singleton table context menu (rendered once per page) --}}
        @once
            <template x-teleport="body">
                @include('x-form::editor-table-context-menu')
            </template>
        @endonce

        {{-- EDITOR --}}
        <div
            id="{{ $uuid }}"
            class="{{ config('x-form.editor.body') }}"
            contenteditable="true"
            @input="save()"
            @blur="flushSave()"
            @click="image.handleClick($event)"
            @dragstart="image.handleDragStart($event)"
            @dragend="image.handleDragEnd($event)"
            @contextmenu="table.handleContextMenu($event)"
            @keydown.tab.prevent="action.changeIndent(!$event.shiftKey)"
            @paste.prevent="handlePaste($event)"
            x-ref="editor"
            wire:ignore
        >
            {!! $content !!}
        </div>
    </div>
</div>

@error($rule)
    <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
@enderror

@if($renderFilemanager)
    <livewire:filemanager :key="'xform_editor_filemanager_' . md5($disk)" :standalone="false" :disk="$disk" />
@endif
</div>
