{{--
    Singleton image editor modal.

    Auto-injected by <x-form.editor> using @once + x-teleport="body".
    Shared by all <x-form.editor> instances on the page via the custom window
    event 'editor:open-image-modal'. The Alpine data component 'editorImageModal'
    is registered by the JS bundle.
--}}
<div x-data="editorImageModal" x-cloak>
    <div
        x-show="showModal"
        x-trap="showModal"
        class="fixed inset-0 flex items-center justify-center backdrop-blur-sm bg-black/50 z-99999"
        @keydown.escape.window="if (showModal) closeModal()"
        wire:ignore
        x-cloak
    >
        <div class="bg-white dark:bg-zinc-900 border border-gray-200/50 dark:border-zinc-800/50 rounded-3xl shadow-xl max-w-4xl w-full p-8 max-h-[90vh] overflow-y-auto transition-all duration-300">

            {{-- IMAGE INPUTS --}}
            <div class="w-full my-4 space-y-1.5">
                <label
                    for="xf_editor_image_url"
                    class="{{ config('x-form.label') }} flex items-center gap-1 text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider"
                >
                    Image URL <span class="text-xs text-red-500">*</span>
                </label>

                <input
                    id="xf_editor_image_url"
                    type="text"
                    x-model="src"
                    @input="loadImageDimensions()"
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
                <template x-if="src && !src.startsWith('https://')">
                    <p class="text-xs text-red-500 dark:text-red-400 mt-1 flex items-center gap-1.5">
                        <span>⚠️</span> URL must start with <span class="font-semibold">https://</span>
                    </p>
                </template>
            </div>

            <!-- Edit Panels & Canvas (Visible only when source is set) -->
            <div x-show="src" class="space-y-6" x-cloak>

                <!-- Alt Text Input -->
                <div class="w-full space-y-1.5">
                    <label
                        for="xf_editor_image_alt_text"
                        class="{{ config('x-form.label') }} flex items-center gap-1 text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider"
                    >
                        ALT Text <span class="text-xs text-red-500">*</span>
                    </label>

                    <input
                        id="xf_editor_image_alt_text"
                        type="text"
                        x-model="alt"
                        class="{{ config('x-form.input') }} w-full text-sm bg-gray-50 dark:bg-zinc-950/40 border border-gray-200 dark:border-zinc-850 rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:focus:ring-blue-950/30 focus:border-blue-500 transition duration-200"
                        placeholder="Enter the alt title text for your image"
                    />
                </div>

                <!-- Image Preview Canvas -->
                <div class="mt-6 flex justify-center p-6 bg-gray-50 dark:bg-zinc-950 rounded-2xl border border-dashed border-gray-200 dark:border-zinc-800/80 relative overflow-hidden min-h-55 items-center">
                    <!-- Transparent Grid Background for Previews -->
                    <div class="absolute inset-0 opacity-[0.03] dark:opacity-[0.08] bg-[linear-gradient(45deg,#000_25%,transparent_25%),linear-gradient(-45deg,#000_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#000_75%),linear-gradient(-45deg,transparent_75%,#000_75%)] bg-size-[16px_16px] bg-position-[0_0,0_8px,8px_-8px,-8px_0]"></div>

                    <img
                        x-show="src"
                        :src="src"
                        :style="{
                          float: float,
                          width: width+'px',
                          height: heightAuto ? 'auto' : height+'px',
                          border: borderWidth+'px solid '+borderColor,
                          borderRadius: borderRadius+'px',
                          opacity: opacity
                        }"
                        class="relative z-10 object-contain transition-all duration-200"
                    />

                    <div
                        x-show="!src"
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

                    <!-- Range 1: Resize Panel -->
                    <div
                        x-show="range == 1"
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
                                        x-model="width"
                                        @input="changeImageDimensions('w', $el.value)"
                                        class="w-full text-xs font-semibold bg-transparent border-0 p-0 text-gray-800 dark:text-zinc-100 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                    />
                                    <span class="text-[10px] text-gray-400 font-medium ml-1 select-none">PX</span>
                                </div>
                            </div>

                            <!-- Aspect Ratio Link Toggle -->
                            <div class="flex items-end h-full pt-5">
                                <button
                                    type="button"
                                    @click="changeConstraint()"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg border transition-all duration-200 focus:outline-none"
                                    :class="constraint ? 'bg-blue-50 dark:bg-blue-950/30 border-blue-200 dark:border-blue-900 text-blue-600 dark:text-blue-400 shadow-sm shadow-blue-50/50 dark:shadow-none' : 'bg-white dark:bg-zinc-900 border-gray-200 dark:border-zinc-800 text-gray-500 hover:bg-gray-50 dark:hover:bg-zinc-800/80 hover:text-gray-700'"
                                    :title="constraint ? 'Aspect Ratio Locked' : 'Aspect Ratio Unlocked'"
                                >
                                    <!-- Linked -->
                                    <svg
                                        x-show="constraint"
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
                                        x-show="!constraint"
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
                                        @click="heightAuto = !heightAuto"
                                        class="text-[9px] font-bold px-1.5 py-0.5 rounded transition tracking-wide focus:outline-none"
                                        :class="heightAuto ? 'bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/50 shadow-sm shadow-emerald-50/50 dark:shadow-none' : 'bg-gray-105 text-gray-500 border border-transparent hover:bg-gray-200 dark:bg-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-700'"
                                    >
                                        AUTO
                                    </button>
                                </div>
                                <div
                                    class="relative flex items-center border rounded-lg transition-all duration-200 px-2.5 py-1.5"
                                    :class="heightAuto ? 'bg-gray-100 dark:bg-zinc-900 border-gray-200 dark:border-zinc-800 select-none opacity-60' : 'bg-white dark:bg-zinc-900/50 border-gray-200 dark:border-zinc-800 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 dark:focus-within:ring-blue-950/30'"
                                >
                                    <span class="text-gray-400 text-xs font-semibold mr-1.5">H</span>
                                    <input
                                        type="number"
                                        min="0"
                                        max="1000"
                                        step="1"
                                        x-model="height"
                                        :disabled="heightAuto"
                                        @input="changeImageDimensions('h', $el.value)"
                                        class="w-full text-xs font-semibold bg-transparent border-0 p-0 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                        :class="heightAuto ? 'text-gray-400 dark:text-zinc-600' : 'text-gray-800 dark:text-zinc-100'"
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
                                        x-text="width + 'px'"
                                        class="text-gray-600 dark:text-zinc-300 font-semibold"
                                    ></span>
                                </div>
                                <div class="flex items-center">
                                    <input
                                        type="range"
                                        id="xf_editor_image_width"
                                        min="0"
                                        max="1000"
                                        step="1"
                                        x-model="width"
                                        @input.throttle.100ms="changeImageDimensions('w', $el.value)"
                                        class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                    />
                                </div>
                            </div>

                            <!-- Height Slider -->
                            <div
                                class="space-y-1 transition-opacity duration-200"
                                :class="heightAuto ? 'opacity-40 pointer-events-none' : ''"
                            >
                                <div class="flex justify-between text-[11px] text-gray-400 dark:text-zinc-500 font-medium">
                                    <span>Height Scale</span>
                                    <span
                                        x-text="heightAuto ? 'Auto' : height + 'px'"
                                        class="text-gray-600 dark:text-zinc-300 font-semibold"
                                    ></span>
                                </div>
                                <div class="flex items-center">
                                    <input
                                        type="range"
                                        id="xf_editor_image_height"
                                        min="0"
                                        max="1000"
                                        step="1"
                                        x-model="height"
                                        :disabled="heightAuto"
                                        @input.throttle.100ms="changeImageDimensions('h', $el.value)"
                                        class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Range 2: Border Width & Color Panel -->
                    <div
                        x-show="range == 2"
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
                                        x-model="borderWidth"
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
                                        :value="borderColor"
                                        @input="setBorderColor($el.value)"
                                        class="w-8 h-8 rounded-md border border-gray-200 dark:border-zinc-700 cursor-pointer overflow-hidden p-0 [&::-webkit-color-swatch-wrapper]:p-0 [&::-webkit-color-swatch]:border-0"
                                    />
                                    <span
                                        x-text="borderColor"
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
                                    x-text="borderWidth + 'px'"
                                    class="text-gray-600 dark:text-zinc-300 font-semibold"
                                ></span>
                            </div>
                            <div class="flex items-center">
                                <input
                                    type="range"
                                    id="xf_editor_image_border"
                                    min="0"
                                    max="100"
                                    step="1"
                                    x-model="borderWidth"
                                    class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Range 3: Border Radius Panel -->
                    <div
                        x-show="range == 3"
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
                                        x-model="borderRadius"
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
                                    x-text="borderRadius + 'px'"
                                    class="text-gray-600 dark:text-zinc-300 font-semibold"
                                ></span>
                            </div>
                            <div class="flex items-center">
                                <input
                                    type="range"
                                    id="xf_editor_image_radius"
                                    min="0"
                                    max="100"
                                    step="1"
                                    x-model="borderRadius"
                                    class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Range 4: Opacity Panel -->
                    <div
                        x-show="range == 4"
                        class="w-full bg-gray-50/50 dark:bg-zinc-950/20 border border-gray-150 dark:border-zinc-800/60 rounded-2xl p-5 space-y-4"
                    >
                        <div class="space-y-1">
                            <div class="flex justify-between text-[11px] text-gray-400 dark:text-zinc-500 font-medium">
                                <span>Opacity Level</span>
                                <span
                                    x-text="Math.round(opacity * 100) + '%'"
                                    class="text-gray-600 dark:text-zinc-300 font-semibold"
                                ></span>
                            </div>
                            <div class="flex items-center">
                                <input
                                    type="range"
                                    id="xf_editor_image_brightness"
                                    min="0"
                                    max="1"
                                    step="0.1"
                                    x-model="opacity"
                                    class="w-full h-1.5 bg-gray-200 dark:bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-blue-600 dark:accent-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Tabs Bar -->
                    <div class="w-full bg-gray-100/80 dark:bg-zinc-800/80 rounded-2xl p-1 grid grid-cols-4 gap-1.5 border border-gray-200/20">
                        <button
                            type="button"
                            @click="setRange(1)"
                            class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                            :class="range == 1 ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                        >
                            Resize
                        </button>

                        <button
                            type="button"
                            @click="setRange(2)"
                            class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                            :class="range == 2 ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                        >
                            Border
                        </button>

                        <button
                            type="button"
                            @click="setRange(3)"
                            class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                            :class="range == 3 ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                        >
                            Radius
                        </button>

                        <button
                            type="button"
                            @click="setRange(4)"
                            class="py-2.5 px-3 text-xs font-semibold rounded-xl transition-all duration-200 focus:outline-none flex items-center justify-center gap-1.5 cursor-pointer"
                            :class="range == 4 ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 dark:hover:text-zinc-300'"
                        >
                            Opacity
                        </button>
                    </div>
                </div>

                <!-- Image Placement Select -->
                <div class="w-full space-y-1.5">
                    <label
                        for="xf_editor_image_alignment"
                        class="block text-[11px] font-semibold text-gray-400 dark:text-zinc-500 uppercase tracking-wider"
                    >
                        Image placement
                    </label>
                    <div class="relative">
                        <select
                            id="xf_editor_image_alignment"
                            x-model="float"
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
                    <template x-if="hasSelectedImage">
                        <button
                            type="button"
                            @click="remove()"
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
                        @click="closeModal()"
                        class="bg-gray-100 hover:bg-gray-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-gray-700 dark:text-zinc-200 font-semibold text-xs tracking-wider uppercase px-4 py-2.5 rounded-xl transition duration-200 cursor-pointer"
                    >
                        {{ __('Cancel') }}
                    </button>

                    <button
                        type="button"
                        @click="insertImage()"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs tracking-wider uppercase px-5 py-2.5 rounded-xl shadow-md shadow-blue-500/10 hover:shadow-lg transition-all duration-200 cursor-pointer"
                        x-text="hasSelectedImage ? 'Update Image' : 'Insert Image'"
                    >
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
