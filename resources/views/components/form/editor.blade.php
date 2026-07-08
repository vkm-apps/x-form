@props(['icon_size' => 'size-5'])

<div
    wire:submit.prevent="save" class="p-4"
    x-data="editor('{{ $uuid }}', '{{ $model }}', $wire, '{{ $watchFor }}')"
    @edit-image="image.openImageEditor($event)"
    @insert-image="image.insertImage($event)"
    wire:ignore.self
>
    @if($label)
        <div class="{{ config('x-form.label') }}">{{ $label }}</div>
    @endif

    {{-- ACTIONS --}}
    <div
        class="flex flex-wrap space-x-2 items-center bg-black/5 dark:bg-white/10 px-3 border border-black/5 dark:border-white/20 border-b-0 shadow rounded-t-md"
        x-cloak
        wire:ignore
    >
        {{-- PARAGRAPH --}}
        <button
            type="button"
            @click="action.paragraph(), open = false"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Paragraph Format') }}"
        >
            <x-form.icon name="paragraph" :class="$icon_size" />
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
                class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
                title="{{ __('Change headings (H1,H2,H3...)') }}"
            >
                <x-form.icon name="headings" :class="$icon_size" />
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
                class="bg-white shadow-lg border border-gray-200 rounded-sm flex flex-col z-[999]"
            >
                <template x-for="h in [1,2,3,4,5,6]" :key="h">
                    <button
                        type="button"
                        @click="action.heading(h), activeDropdown = null"
                        class="w-full text-sm px-5 py-1 hover:bg-gray-100 hover:cursor-pointer text-black"
                        :style="{ 'font-size': (30 - (h/0.3)) + 'px' }"
                    >
                        Heading <span x-text="h"></span>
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
                class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
                title="{{ __('Text Cases') }}"
            >
                <x-form.icon name="textcase" class="size-6" />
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
                class="bg-white shadow-lg border border-gray-200 rounded-sm flex flex-col z-[999] text-black"
            >
                <button
                    type="button"
                    @click="action.uppercase(), activeDropdown = null"
                    class="w-full text-sm px-5 py-1 hover:bg-gray-100 hover:cursor-pointer"
                >UPPERCASE
                </button>
                <button
                    type="button"
                    @click="action.lowercase(), activeDropdown = null"
                    class="w-full text-sm px-5 py-1 hover:bg-gray-100 hover:cursor-pointer"
                >lowercase
                </button>
                <button
                    type="button"
                    @click="action.titlecase(), activeDropdown = null"
                    class="w-full text-sm px-5 py-1 hover:bg-gray-100 hover:cursor-pointer"
                >Title Case
                </button>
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
                class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
                title="{{ __('Text Size') }}"
            >
                <x-form.icon name="fontsize" :class="$icon_size" />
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
                class="bg-white shadow-lg border border-gray-200 rounded-sm flex flex-col z-[999] text-black"
            >
                <template x-for="px in [10,12,14,16,18,20,22]" :key="px">
                    <button
                        type="button"
                        @click="action.fontsize(px), activeDropdown = null"
                        class="w-full px-5 py-1 hover:bg-gray-100 hover:cursor-pointer"
                        :style="{ 'font-size': px + 'px' }"
                    >
                        <span x-text="px"></span>px
                    </button>
                </template>
            </div>
        </div>

        {{-- BOLD --}}
        <button
            type="button"
            @click="action.toggleBold()"
            :class="{'bg-gray-300': action.isBold}"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Bold') }}"
        >
            <x-form.icon name="bold" :class="$icon_size" />
        </button>

        {{-- ITALIC --}}
        <button
            type="button"
            @click="action.toggleItalic()"
            :class="{'bg-gray-300': action.isItalic}"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Italic') }}"
        >
            <x-form.icon name="italic" :class="$icon_size" />
        </button>

        {{-- UNDERLINE --}}
        <button
            type="button"
            @click="action.toggleUnderline()"
            :class="{'bg-gray-300': action.isUnderline}"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Underline') }}"
        >
            <x-form.icon name="underline" :class="$icon_size" />
        </button>

        {{-- STRIKETHROUGH --}}
        <button
            type="button"
            @click="action.toggleStrikethrough()"
            :class="{'bg-gray-300': action.isStrikethrough}"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Strikethrough') }}"
        >
            <x-form.icon name="strikethrough" :class="$icon_size" />
        </button>

        {{-- FONT SUPERSCRIPT --}}
        <button
            type="button"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            @click="action.toggleSuperscript()"
            title="{{ __('Superscript') }}"
        >
            <x-form.icon name="superscript" :class="$icon_size" />
        </button>

        {{-- FONT SUBSCRIPT --}}
        <button
            type="button"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            @click="action.toggleSubscript()"
            title="{{ __('Subscript') }}"
        >
            <x-form.icon name="subscript" :class="$icon_size" />
        </button>

        {{-- CODE --}}
        <button
            type="button"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            @click="action.toggleFormat('code')"
            title="{{ __('Code Block') }}"
        >
            <x-form.icon name="code" :class="$icon_size" />
        </button>

        <div>
            {{-- TEXT COLOR --}}
            <button
                id="{{ $uuid }}_text_picker"
                type="button" @click="color.openColorPicker($el, 'text')"
                class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
                x-ref="text_picker"
                title="{{ __('Text Color') }}"
            >
                <x-form.icon name="textcolor" :class="$icon_size" />
            </button>

            {{-- BG COLOR --}}
            <button
                id="{{ $uuid }}_bg_picker"
                type="button" @click="color.openColorPicker($el, 'background')"
                class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
                x-ref="bg_picker"
                title="{{ __('Background Color') }}"
            >
                <x-form.icon name="backgroundcolor" :class="$icon_size" />
            </button>
        </div>

        {{-- TEXT ALIGNMENT --}}
        <div>
            <button
                type="button"
                x-ref="alignmentButton"
                data-dropdown-trigger
                @click="activeDropdown = (activeDropdown === 'alignment' ? null : 'alignment')"
                :aria-expanded="activeDropdown === 'alignment'"
                aria-haspopup="true"
                class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
                title="{{ __('Text Alignment') }}"
            >
                <x-form.icon name="alignment" :class="$icon_size" />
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
                class="bg-white shadow-lg border border-gray-200 rounded-sm flex flex-col z-[999] text-black"
            >
                <button
                    type="button"
                    @click="action.alignLeft(), activeDropdown = null"
                    class="w-full px-5 py-1 hover:bg-gray-100 hover:cursor-pointer"
                >
                    <x-form.icon name="alignleft" :class="$icon_size" />
                </button>

                <button
                    type="button"
                    @click="action.alignCenter(), activeDropdown = null"
                    class="w-full px-5 py-1 hover:bg-gray-100 hover:cursor-pointer"
                >
                    <x-form.icon name="aligncenter" :class="$icon_size" />
                </button>

                <button
                    type="button"
                    @click="action.alignRight(), activeDropdown = null"
                    class="w-full px-5 py-1 hover:bg-gray-100 hover:cursor-pointer"
                >
                    <x-form.icon name="alignright" :class="$icon_size" />
                </button>
            </div>
        </div>

        {{-- BULLETED LIST --}}
        <button
            type="button"
            @click="action.toggleList('ul', 'disc')"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Bullet List') }}"
        >
            <x-form.icon name="ul" :class="$icon_size" />
        </button>

        {{-- NUMBERED LIST --}}
        <button
            type="button"
            @click="action.toggleList('ol', 'decimal')"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Numbered List') }}"
        >
            <x-form.icon name="ol" :class="$icon_size" />
        </button>

        <button
            type="button"
            @click="action.toggleList('ol', 'lower-alpha')"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Letter List') }}"
        >
            <x-form.icon name="letter_list" :class="$icon_size" />
        </button>

        {{-- TABLE --}}
        <button
            type="button"
            @click="table.insert()"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Insert Table') }}"
        >
            <x-form.icon name="table" :class="$icon_size" />
        </button>

        {{--
            Auto-inject the singleton table modal on the FIRST editor instance only.
            @once guarantees PHP renders this block exactly once per page request.
            x-teleport="body" makes Alpine physically move the div to <body> at runtime,
            ensuring a clean stacking context (no CSS transform/filter ancestors).
        --}}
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
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Insert Link') }}"
        >
            <x-form.icon name="link" :class="$icon_size" />
        </button>

        {{-- VIDEO INSERT --}}
        <button
            type="button"
            x-ref="videoBtn"
            @click.stop="video.insert()"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
            title="{{ __('Insert Embed Video') }}"
        >
            <x-form.icon name="video" :class="$icon_size" />
        </button>

        <template x-teleport="body">
            <div
                x-show="video.showModal"
                x-trap="video.showModal"
                class="fixed inset-0 flex items-center justify-center backdrop-blur-sm bg-black/50 z-[99999]"
                wire:ignore
                x-cloak
            >
                <div
                    class="bg-white/80 dark:bg-black/90 backdrop-blur-4xl rounded-2xl shadow max-w-4xl w-full p-8 max-h-screen overflow-y-auto"
                >
                    <h2 class="text-lg font-bold mb-4">Add YouTube Video</h2>
                    <div class="flex flex-col gap-4 text-sm">
                        <div>
                            <label class="{{ config('x-form.label') }}">YouTube URL:</label>
                            <div class="p-4 rounded-sm text-sm bg-blue-100 text-blue-900 mb-2">
                                Please enter a valid YouTube video URL (https://www.youtube.com/embed/VIDEO_ID) or paste
                                the
                                embed iframe code. If you use embed code, make sure to check and adjust the width,
                                height,
                                and styles as needed.
                            </div>
                            <textarea x-model="video.youtubeUrl" class="{{ config('x-form.textarea') }}"></textarea>
                        </div>

                        <div>
                            <label class="{{ config('x-form.label') }}">Video Title (Accessibility):</label>
                            <input type="text" x-model="video.videoTitle" class="{{ config('x-form.input') }}">
                        </div>

                        <div>
                            <label class="{{ config('x-form.label') }}">Custom Classes:</label>
                            <input type="text" x-model="video.customClasses" class="{{ config('x-form.input') }}">
                        </div>

                        <div>
                            <label class="{{ config('x-form.label') }}">Custom Styles:</label>
                            <input type="text" x-model="video.customStyles" class="{{ config('x-form.input') }}">
                        </div>
                    </div>

                    <div class="flex justify-end mt-4">
                        <button
                            type="button"
                            @click="video.showModal = false"
                            class="px-4 py-2 mr-2 bg-gray-300 rounded"
                        >{{ __('Cancel') }}</button>
                        <button
                            type="button"
                            @click="video.add()"
                            class="px-4 py-2 bg-blue-500 text-white rounded"
                        >{{ __('Insert') }}</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- IMAGE LINK INSERT --}}
        <div>
            <button
                type="button"
                @click="image.storeSelection(); image.showModal = true"
                class="p-2 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm"
                title="{{ __('Insert Image from URL') }}"
            >
                <x-form.icon name="image" :class="$icon_size" />
            </button>

            <template x-teleport="body">
                <div
                    x-show="image.showModal"
                    x-trap="image.showModal"
                    class="fixed inset-0 flex items-center justify-center backdrop-blur-sm bg-black/50 z-99999"
                    wire:ignore
                    x-cloak
                >
                    <div class="bg-white dark:bg-zinc-900 border border-gray-200/50 dark:border-zinc-800/50 rounded-3xl shadow-xl max-w-4xl w-full p-8 max-h-[90vh] overflow-y-auto transition-all duration-300">

                        {{-- IMAGE INPUTS --}}
                        <div class="w-full my-4 space-y-1.5" x-data>
                            <label
                                for="{{ $uuid }}_image_url"
                                class="{{ config('x-form.label') }} flex items-center gap-1 text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider"
                            >
                                Image URL <span class="text-xs text-red-500">*</span>
                            </label>

                            <input
                                id="{{ $uuid }}_image_url"
                                type="text"
                                x-model="image.src"
                                @input="image.init()"
                                class="{{ config('x-form.input') }} w-full text-sm bg-gray-50 dark:bg-zinc-950/40 border border-gray-200 dark:border-zinc-850 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:focus:ring-blue-950/30 focus:border-blue-500 transition duration-200"
                                placeholder="Enter the url link of the image you would like to insert..."
                            />

                            <!-- Informative hint -->
                            <p class="text-xs text-gray-400 dark:text-zinc-500 mt-1">
                                Please use a
                                <span class="font-medium text-gray-500 dark:text-zinc-400">secure (https)</span> URL to
                                a
                                <span class="font-medium text-gray-500 dark:text-zinc-400">copyright-free</span> image.
                            </p>

                            <!-- Optional: Warning if input doesn't meet https requirement -->
                            <template x-if="image.src && !image.src.startsWith('https://')">
                                <p class="text-xs text-red-500 dark:text-red-400 mt-1 flex items-center gap-1.5">
                                    <span>⚠️</span> URL must start with <span class="font-semibold">https://</span>
                                </p>
                            </template>
                        </div>

                        <!-- Edit Panels & Canvas (Visible only when source is set) -->
                        <div x-show="image.src" class="space-y-6" x-cloak>

                            <!-- Alt Text Input -->
                            <div class="w-full space-y-1.5">
                                <label
                                    for="{{ $uuid }}_image_alt_text"
                                    class="{{ config('x-form.label') }} flex items-center gap-1 text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider"
                                >
                                    ALT Text <span class="text-xs text-red-500">*</span>
                                </label>

                                <input
                                    id="{{ $uuid }}_image_alt_text"
                                    type="text"
                                    x-model="image.alt"
                                    class="{{ config('x-form.input') }} w-full text-sm bg-gray-50 dark:bg-zinc-950/40 border border-gray-200 dark:border-zinc-850 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:focus:ring-blue-950/30 focus:border-blue-500 transition duration-200"
                                    placeholder="Enter the alt title text for your image"
                                />
                            </div>

                            <!-- Image Preview Canvas -->
                            <div class="mt-6 flex justify-center p-6 bg-gray-50 dark:bg-zinc-950 rounded-2xl border border-dashed border-gray-200 dark:border-zinc-800/80 relative overflow-hidden min-h-55 items-center">
                                <!-- Transparent Grid Background for Previews -->
                                <div class="absolute inset-0 opacity-[0.03] dark:opacity-[0.08] bg-[linear-gradient(45deg,#000_25%,transparent_25%),linear-gradient(-45deg,#000_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#000_75%),linear-gradient(-45deg,transparent_75%,#000_75%)] bg-size-[16px_16px] bg-position-[0_0,0_8px,8px_-8px,-8px_0]"></div>

                                <img
                                    x-show="image.src"
                                    :src="image.src"
                                    :style="{
                                      float: image.float,
                                      width: image.width+'px',
                                      height: image.heightAuto ? 'auto' : image.height+'px',
                                      border: image.borderWidth+'px solid '+image.borderColor,
                                      borderRadius: image.borderRadius+'px',
                                      opacity: image.opacity
                                    }"
                                    class="relative z-10 object-contain transition-all duration-200"
                                />

                                <div
                                    x-show="!image.src"
                                    class="text-center relative z-10 flex flex-col items-center gap-2"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="h-10 w-10 text-gray-300 dark:text-zinc-750"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                                        />
                                    </svg>
                                    <span class="text-xs text-gray-400 dark:text-zinc-655 font-medium">Image Preview Canvas</span>
                                </div>
                            </div>

                            <!-- Controls Section -->
                            <div class="w-full flex flex-col gap-4">

                                <!-- Range 1: Resize Panel (Option 1 Two-Row Design) -->
                                <div
                                    x-show="image.range == 1"
                                    class="w-full bg-gray-50/50 dark:bg-zinc-950/20 rounded-2xl p-5 space-y-4"
                                >
                                    <!-- Dimensions inputs & link switches -->
                                    <div class="flex items-center justify-between gap-4">
                                        <!-- Width Input Group -->
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider mb-1">Width</label>
                                            <div class="relative flex items-center bg-white dark:bg-zinc-900/50 border border-gray-200 dark:border-zinc-800 rounded-lg focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 dark:focus-within:ring-blue-950/30 transition px-2.5 py-1.5">
                                                <span class="text-gray-400 text-xs font-semibold mr-1.5 select-none">W</span>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    max="1000"
                                                    step="1"
                                                    x-model="image.width"
                                                    @input="image.changeImageDimensions('w', $el.value)"
                                                    class="w-full text-xs font-semibold bg-transparent border-0 p-0 text-gray-800 dark:text-zinc-100 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                                />
                                                <span class="text-[10px] text-gray-400 font-medium ml-1 select-none">PX</span>
                                            </div>
                                        </div>

                                        <!-- Aspect Ratio Link Toggle -->
                                        <div class="flex items-end h-full pt-5">
                                            <button
                                                type="button"
                                                @click="image.changeConstraint()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg border transition-all duration-200 focus:outline-none"
                                                :class="image.constraint ? 'bg-blue-50 dark:bg-blue-950/30 border-blue-200 dark:border-blue-900 text-blue-600 dark:text-blue-400 shadow-sm shadow-blue-50/50 dark:shadow-none' : 'bg-white dark:bg-zinc-900 border-gray-200 dark:border-zinc-800 text-gray-500 hover:bg-gray-50 dark:hover:bg-zinc-800/80 hover:text-gray-700'"
                                                :title="image.constraint ? 'Aspect Ratio Locked' : 'Aspect Ratio Unlocked'"
                                            >
                                                <!-- Linked -->
                                                <svg
                                                    x-show="image.constraint"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    width="18"
                                                    height="18"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                >
                                                    <path d="M9 17H7A5 5 0 0 1 7 7h2" />
                                                    <path d="M15 7h2a5 5 0 0 1 0 10h-2" />
                                                    <line x1="8" y1="12" x2="16" y2="12" />
                                                </svg>
                                                <!-- Unlinked -->
                                                <svg
                                                    x-show="!image.constraint"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    width="18"
                                                    height="18"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                >
                                                    <path d="M9 17H7A5 5 0 0 1 7 7h2" />
                                                    <path d="M15 7h2a5 5 0 0 1 4 8" />
                                                    <line x1="8" y1="12" x2="12" y2="12" />
                                                    <line x1="3" y1="3" x2="21" y2="21" />
                                                </svg>
                                            </button>
                                        </div>

                                        <!-- Height Input Group -->
                                        <div class="flex-1">
                                            <div class="flex justify-between items-center mb-1">
                                                <label class="block text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider">Height</label>
                                                <button
                                                    type="button"
                                                    @click="image.heightAuto = !image.heightAuto"
                                                    class="text-[9px] font-bold px-1.5 py-0.5 rounded transition tracking-wide focus:outline-none"
                                                    :class="image.heightAuto ? 'bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50 shadow-sm shadow-emerald-50/50 dark:shadow-none' : 'bg-gray-105 text-gray-500 border border-transparent hover:bg-gray-200 dark:bg-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-700'"
                                                >
                                                    AUTO
                                                </button>
                                            </div>
                                            <div
                                                class="relative flex items-center border rounded-lg transition-all duration-200 px-2.5 py-1.5"
                                                :class="image.heightAuto ? 'bg-gray-100 dark:bg-zinc-900 border-gray-200 dark:border-zinc-800 select-none opacity-60' : 'bg-white dark:bg-zinc-900/50 border-gray-200 dark:border-zinc-800 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 dark:focus-within:ring-blue-950/30'"
                                            >
                                                <span class="text-gray-400 text-xs font-semibold mr-1.5">H</span>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    max="1000"
                                                    step="1"
                                                    x-model="image.height"
                                                    :disabled="image.heightAuto"
                                                    @input="image.changeImageDimensions('h', $el.value)"
                                                    class="w-full text-xs font-semibold bg-transparent border-0 p-0 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                                    :class="image.heightAuto ? 'text-gray-400 dark:text-zinc-600' : 'text-gray-800 dark:text-zinc-100'"
                                                    placeholder="Auto"
                                                />
                                                <span class="text-[10px] text-gray-400 font-medium ml-1">PX</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Sliders block -->
                                    <div class="space-y-3 pt-2 border-t border-gray-100 dark:border-zinc-850">
                                        <!-- Width Slider -->
                                        <div class="space-y-1">
                                            <div class="flex justify-between text-[11px] text-gray-400 dark:text-zinc-500 font-medium">
                                                <span>Width Scale</span>
                                                <span
                                                    x-text="image.width + 'px'"
                                                    class="text-gray-600 dark:text-zinc-300 font-semibold"
                                                ></span>
                                            </div>
                                            <div class="flex items-center">
                                                <input
                                                    type="range"
                                                    id="{{ $uuid }}_image_width"
                                                    min="0"
                                                    max="1000"
                                                    step="1"
                                                    x-model="image.width"
                                                    @input.throttle.100ms="image.changeImageDimensions('w', $el.value)"
                                                    class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                                />
                                            </div>
                                        </div>

                                        <!-- Height Slider -->
                                        <div
                                            class="space-y-1 transition-opacity duration-200"
                                            :class="image.heightAuto ? 'opacity-40 pointer-events-none' : ''"
                                        >
                                            <div class="flex justify-between text-[11px] text-gray-400 dark:text-zinc-500 font-medium">
                                                <span>Height Scale</span>
                                                <span
                                                    x-text="image.heightAuto ? 'Auto' : image.height + 'px'"
                                                    class="text-gray-600 dark:text-zinc-300 font-semibold"
                                                ></span>
                                            </div>
                                            <div class="flex items-center">
                                                <input
                                                    type="range"
                                                    id="{{ $uuid }}_image_height"
                                                    min="0"
                                                    max="1000"
                                                    step="1"
                                                    x-model="image.height"
                                                    :disabled="image.heightAuto"
                                                    @input.throttle.100ms="image.changeImageDimensions('h', $el.value)"
                                                    class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Range 2: Border Width & Color Panel -->
                                <div
                                    x-show="image.range == 2"
                                    class="w-full bg-gray-50/50 dark:bg-zinc-950/20 border border-gray-150 dark:border-zinc-800/60 rounded-2xl p-5 space-y-4"
                                >
                                    <div class="flex items-center justify-between gap-4">
                                        <!-- Width Input -->
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider mb-1">Border
                                                Width</label>
                                            <div class="relative flex items-center bg-white dark:bg-zinc-900/50 border border-gray-200 dark:border-zinc-800 rounded-lg focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 dark:focus-within:ring-blue-950/30 transition px-2.5 py-1.5">
                                                <input
                                                    type="number"
                                                    min="0"
                                                    max="100"
                                                    step="1"
                                                    x-model="image.borderWidth"
                                                    class="w-full text-xs font-semibold bg-transparent border-0 p-0 text-gray-800 dark:text-zinc-100 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                                />
                                                <span class="text-[10px] text-gray-400 font-medium ml-1 select-none">PX</span>
                                            </div>
                                        </div>

                                        <!-- Color Picker -->
                                        <div class="shrink-0">
                                            <label class="block text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider mb-1">Border
                                                Color</label>
                                            <div class="flex items-center gap-2 bg-white dark:bg-zinc-900/50 border border-gray-200 dark:border-zinc-800 rounded-lg p-1">
                                                <input
                                                    type="color"
                                                    :value="image.borderColor"
                                                    @input="image.setBorderColor($el.value)"
                                                    class="w-8 h-8 rounded-md border border-gray-200 dark:border-zinc-700 cursor-pointer overflow-hidden p-0 [&::-webkit-color-swatch-wrapper]:p-0 [&::-webkit-color-swatch]:border-0"
                                                />
                                                <span
                                                    x-text="image.borderColor"
                                                    class="text-xs font-mono font-medium text-gray-500 dark:text-zinc-400 pr-2 select-all uppercase"
                                                ></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Slider -->
                                    <div class="space-y-1 pt-2 border-t border-gray-100 dark:border-zinc-850">
                                        <div class="flex justify-between text-[11px] text-gray-400 dark:text-zinc-500 font-medium">
                                            <span>Border Thickness</span>
                                            <span
                                                x-text="image.borderWidth + 'px'"
                                                class="text-gray-600 dark:text-zinc-300 font-semibold"
                                            ></span>
                                        </div>
                                        <div class="flex items-center">
                                            <input
                                                type="range"
                                                id="{{ $uuid }}_image_border"
                                                min="0"
                                                max="100"
                                                step="1"
                                                x-model="image.borderWidth"
                                                class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Range 3: Border Radius Panel -->
                                <div
                                    x-show="image.range == 3"
                                    class="w-full bg-gray-50/50 dark:bg-zinc-950/20 border border-gray-150 dark:border-zinc-800/60 rounded-2xl p-5 space-y-4"
                                >
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider mb-1">Corner
                                                Roundness</label>
                                            <div class="relative flex items-center bg-white dark:bg-zinc-900/50 border border-gray-200 dark:border-zinc-800 rounded-lg focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 dark:focus-within:ring-blue-950/30 transition px-2.5 py-1.5">
                                                <input
                                                    type="number"
                                                    min="0"
                                                    max="100"
                                                    step="1"
                                                    x-model="image.borderRadius"
                                                    class="w-full text-xs font-semibold bg-transparent border-0 p-0 text-gray-800 dark:text-zinc-100 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                                />
                                                <span class="text-[10px] text-gray-400 font-medium ml-1 select-none">PX</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Slider -->
                                    <div class="space-y-1 pt-2 border-t border-gray-100 dark:border-zinc-850">
                                        <div class="flex justify-between text-[11px] text-gray-400 dark:text-zinc-500 font-medium">
                                            <span>Radius Scale</span>
                                            <span
                                                x-text="image.borderRadius + 'px'"
                                                class="text-gray-600 dark:text-zinc-300 font-semibold"
                                            ></span>
                                        </div>
                                        <div class="flex items-center">
                                            <input
                                                type="range"
                                                id="{{ $uuid }}_image_radius"
                                                min="0"
                                                max="100"
                                                step="1"
                                                x-model="image.borderRadius"
                                                class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Range 4: Opacity Panel -->
                                <div
                                    x-show="image.range == 4"
                                    class="w-full bg-gray-50/50 dark:bg-zinc-950/20 border border-gray-150 dark:border-zinc-800/60 rounded-2xl p-5 space-y-4"
                                >
                                    <div class="space-y-1">
                                        <div class="flex justify-between text-[11px] text-gray-400 dark:text-zinc-500 font-medium">
                                            <span>Opacity Level</span>
                                            <span
                                                x-text="Math.round(image.opacity * 100) + '%'"
                                                class="text-gray-600 dark:text-zinc-300 font-semibold"
                                            ></span>
                                        </div>
                                        <div class="flex items-center">
                                            <input
                                                type="range"
                                                id="{{ $uuid }}_image_brightness"
                                                min="0"
                                                max="1"
                                                step="0.1"
                                                x-model="image.opacity"
                                                class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Navigation Tabs Bar (Unified Segmented Control) -->
                                <div class="w-full bg-gray-100/80 dark:bg-zinc-800/80 rounded-2xl p-1 grid grid-cols-4 gap-1.5 border border-gray-200/20">
                                    <button
                                        type="button"
                                        @click="image.setRange(1)"
                                        class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                                        :class="image.range == 1 ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                                    >
                                        Resize
                                    </button>

                                    <button
                                        type="button"
                                        @click="image.setRange(2)"
                                        class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                                        :class="image.range == 2  ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                                    >
                                        Border
                                    </button>

                                    <button
                                        type="button"
                                        @click="image.setRange(3)"
                                        class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                                        :class="image.range == 3 ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                                    >
                                        Radius
                                    </button>

                                    <button
                                        type="button"
                                        @click="image.setRange(4)"
                                        class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                                        :class="image.range == 4 ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                                    >
                                        Opacity
                                    </button>
                                </div>
                            </div>

                            <!-- Image Placement Select -->
                            <div class="w-full space-y-1.5">
                                <label
                                    for="{{ $uuid }}_image_alignment"
                                    class="block text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider"
                                >
                                    Image placement
                                </label>
                                <div class="relative">
                                    <select
                                        id="{{ $uuid }}_image_alignment"
                                        x-model="image.float"
                                        class="w-full text-xs font-semibold bg-gray-55 dark:bg-zinc-950/40 border border-gray-200 dark:border-zinc-850 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:focus:ring-blue-950/30 focus:border-blue-500 transition duration-200 appearance-none cursor-pointer text-gray-700 dark:text-zinc-200"
                                    >
                                        <option value="none">Inline (No Float)</option>
                                        <option value="left">Float Left</option>
                                        <option value="right">Float Right</option>
                                    </select>
                                    <!-- Custom Arrow Icon -->
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 dark:text-zinc-600">
                                        <svg
                                            class="fill-current h-4 w-4"
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 20 20"
                                        >
                                            <path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Modal Actions Group -->
                        <div class="flex items-center justify-between border-t border-gray-100 dark:border-zinc-800/80 pt-6 mt-6 gap-3">
                            <!-- Delete action -->
                            <div>
                                <template x-if="image.selectedImage">
                                    <button
                                        type="button"
                                        @click="image.remove()"
                                        class="bg-red-50 hover:bg-red-100 dark:bg-red-950/20 dark:hover:bg-red-950/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-900/50 font-semibold text-xs tracking-wider uppercase px-4 py-2.5 rounded-xl transition duration-200 cursor-pointer"
                                    >
                                        Remove Image
                                    </button>
                                </template>
                            </div>

                            <!-- Save / Cancel actions -->
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="image.closeModal()"
                                    class="bg-gray-100 hover:bg-gray-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-gray-700 dark:text-zinc-200 font-semibold text-xs tracking-wider uppercase px-4 py-2.5 rounded-xl transition duration-200 cursor-pointer"
                                >
                                    {{ __('Cancel') }}
                                </button>

                                <button
                                    type="button"
                                    @click="image.insertImage()"
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs tracking-wider uppercase px-5 py-2.5 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 cursor-pointer"
                                    x-text="image.selectedImage ? 'Update Image' : 'Insert Image'"
                                >
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- FILE MANAGER INSERT --}}
        @if($withFilemanager)
            <livewire:filemanager :key="'file_manager_' . $uuid" :standalone="false" />
        @endif

        {{-- CLEAR HTML FORMAT --}}
        <button
            type="button"
            @click="cleanup.run()"
            class="p-1 hover:bg-black/5 dark:hover:bg-white/5 text-black dark:text-white hover:cursor-pointer rounded-sm flex items-center gap-1 text-sm"
            title="{{ __('Clear formatting on the selected content') }}"
        >
            <x-form.icon name="cleanup" :class="$icon_size" />
        </button>
    </div>

    {{--
        TABLE CONTEXT MENU
        Placed outside the x-cloak toolbar to avoid the paint-flash bug where Alpine
        removes x-cloak from the toolbar (making all children visible) before it has
        processed x-show on this element. style="display:none" ensures it is invisible
        from the first paint regardless of x-cloak / Alpine initialization order.
        Close logic lives in scoped JS handlers in editor.js — @click.away is intentionally
        absent to prevent cross-editor interference with multiple editors on the same page.
    --}}
    <div
        id="{{ $uuid }}_table_context_menu"
        x-show="table.tableContext.show"
        x-transition.opacity.duration.150ms
        :style="{ position: 'fixed', left: table.tableContext.x + 'px', top: table.tableContext.y + 'px' }"
        style="display:none"
        class="bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-xl rounded-lg p-1.5 space-y-0.5 z-[9999] w-48 text-sm select-none"
        wire:ignore
    >
        <button
            type="button"
            @click="table.addRow('above')"
            class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
        >
            <x-form.icon name="chevron-up" class="size-4" />
            Add Row Above
        </button>
        <button
            type="button"
            @click="table.addRow('below')"
            class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
        >
            <x-form.icon name="chevron-down" class="size-4" />
            Add Row Below
        </button>
        <div class="border-t border-zinc-100 dark:border-zinc-700 my-1"></div>
        <button
            type="button"
            @click="table.addCol('left')"
            class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
        >
            <x-form.icon name="chevron-left" class="size-4" />
            Add Column Left
        </button>
        <button
            type="button"
            @click="table.addCol('right')"
            class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
        >
            <x-form.icon name="chevron-right" class="size-4" />
            Add Column Right
        </button>
        <div class="border-t border-zinc-100 dark:border-zinc-700 my-1"></div>
        <button
            type="button"
            @click="table.openEditModal()"
            class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
        >
            <x-form.icon name="settings" class="size-4" />
            Table Settings
        </button>
        <div class="border-t border-zinc-100 dark:border-zinc-700 my-1"></div>
        <button
            type="button"
            @click="table.deleteRow()"
            class="w-full text-left px-2.5 py-1.5 hover:bg-red-50 dark:hover:bg-red-950/30 text-red-600 dark:text-red-400 rounded-md transition duration-150 flex items-center gap-2 hover:cursor-pointer"
        >
            <x-form.icon name="trash" class="size-4" />
            Delete Row
        </button>
        <button
            type="button"
            @click="table.deleteCol()"
            class="w-full text-left px-2.5 py-1.5 hover:bg-red-50 dark:hover:bg-red-950/30 text-red-600 dark:text-red-400 rounded-md transition duration-150 flex items-center gap-2 hover:cursor-pointer"
        >
            <x-form.icon name="trash" class="size-4" />
            Delete Column
        </button>
    </div>

    {{-- EDITOR --}}

    <div
        id="{{ $uuid }}"
        class="p-4 min-h-60 overflow-auto outline-none bg-black/1 dark:bg-white/10 border dark:text-white border-black/5 dark:border-white/20 rounded-b-md [&>img]:hover:cursor-grab [&>img]:active:cursor-grabbing"
        contenteditable="true"
        @input="save()"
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

    @error($rule)
        <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror
</div>
