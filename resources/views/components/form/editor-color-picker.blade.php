{{--
    Singleton color picker popover.

    Auto-injected by <x-form.editor> using @once + x-teleport="body".
    Shared by all <x-form.editor> instances on the page via the custom window
    event 'editor:open-color-picker'.
--}}
<div
    x-data="editorColorPicker"
    x-show="open"
    x-transition:enter="transition ease-out duration-120"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    x-transition:leave="transition ease-in duration-75"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-95"
    :style="{ position: 'fixed', left: x + 'px', top: y + 'px' }"
    class="w-[304px] rounded-2xl bg-white dark:bg-zinc-900 border border-gray-200/80 dark:border-zinc-700/80 shadow-2xl p-3.5 z-[9999] select-none space-y-3"
    wire:ignore
    x-cloak
>
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span
                class="size-4 rounded-full border border-black/15 dark:border-white/20 shrink-0"
                :style="{ backgroundColor: currentColor }"
            ></span>
            <span
                class="text-xs font-semibold text-gray-800 dark:text-zinc-100"
                x-text="action === 'text' ? '{{ __('Text Color') }}' : '{{ __('Highlight Color') }}'"
            ></span>
        </div>

        <button
            type="button"
            @click="clearColor()"
            class="text-[11px] font-medium text-gray-500 hover:text-gray-800 dark:text-zinc-400 dark:hover:text-zinc-200 px-2 py-0.5 rounded-md hover:bg-gray-100 dark:hover:bg-zinc-800 transition cursor-pointer"
        >
            {{ __('Reset') }}
        </button>
    </div>

    {{-- Custom Color & Hex Input --}}
    <div class="flex items-center gap-2 bg-gray-50 dark:bg-zinc-950/60 border border-gray-200/80 dark:border-zinc-800 rounded-xl p-1.5">
        <input
            type="color"
            x-model="currentColor"
            class="size-7 rounded-lg border-0 bg-transparent cursor-pointer p-0 [&::-webkit-color-swatch-wrapper]:p-0 [&::-webkit-color-swatch]:rounded-md [&::-webkit-color-swatch]:border [&::-webkit-color-swatch]:border-black/10"
            aria-label="{{ __('Pick custom color') }}"
        />
        <input
            type="text"
            x-model="currentColor"
            @keydown.enter.prevent="apply()"
            class="flex-1 bg-transparent text-xs font-mono uppercase text-gray-700 dark:text-zinc-200 focus:outline-none px-1"
            placeholder="#000000"
            maxlength="9"
        />
    </div>

    {{-- Swatch Grid (12 palettes x 11 shades) --}}
    <div class="grid grid-cols-12 gap-1">
        <template x-for="(palette, key) in palettes" :key="key">
            <div class="flex flex-col gap-1">
                <template x-for="colVal in palette" :key="colVal">
                    <button
                        type="button"
                        @click="selectSwatch(colVal)"
                        @dblclick="apply(colVal)"
                        :style="{ backgroundColor: colVal }"
                        :class="currentColor.toLowerCase() === colVal.toLowerCase() ? 'ring-2 ring-blue-500 ring-offset-1 dark:ring-offset-zinc-900 scale-110 z-10' : 'hover:scale-110'"
                        class="h-4 w-full rounded-sm border border-black/10 dark:border-white/10 transition-transform cursor-pointer"
                        :title="colVal"
                    ></button>
                </template>
            </div>
        </template>
    </div>

    {{-- Actions --}}
    <div class="flex items-center justify-end gap-1.5 pt-1 border-t border-gray-100 dark:border-zinc-800">
        <button
            type="button"
            @click="close()"
            class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-600 dark:text-zinc-300 hover:bg-gray-100 dark:hover:bg-zinc-800 transition cursor-pointer"
        >
            {{ __('Cancel') }}
        </button>
        <button
            type="button"
            @click="apply()"
            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition cursor-pointer"
        >
            {{ __('Apply') }}
        </button>
    </div>
</div>
