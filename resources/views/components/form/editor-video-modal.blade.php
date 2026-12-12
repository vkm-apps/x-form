{{--
    Singleton video embed modal.

    Auto-injected by <x-form.editor> using @once + x-teleport="body".
    Shared by all <x-form.editor> instances on the page via 'editor:open-video-modal'.
--}}
<div x-data="editorVideoModal" x-cloak>
    <div
        x-show="showModal"
        x-trap="showModal"
        @keydown.escape.window="if (showModal) closeModal()"
        class="fixed inset-0 flex items-center justify-center backdrop-blur-sm bg-black/50 z-[99999]"
        wire:ignore
        x-cloak
    >
        <div class="bg-white dark:bg-zinc-900 border border-gray-200/70 dark:border-zinc-800 rounded-3xl shadow-2xl max-w-2xl w-full p-6 sm:p-8 max-h-[90vh] overflow-y-auto space-y-5">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-zinc-800 pb-4">
                <h2 class="text-base font-semibold text-gray-900 dark:text-zinc-100 flex items-center gap-2">
                    <span class="xf-icon xf-icon-video size-5 text-blue-600 dark:text-blue-400" aria-hidden="true"></span>
                    <span>{{ __('Add YouTube Video') }}</span>
                </h2>
                <button
                    type="button"
                    @click="closeModal()"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 hover:bg-gray-100 dark:hover:bg-zinc-800 transition cursor-pointer"
                    aria-label="{{ __('Close') }}"
                >
                    &times;
                </button>
            </div>

            <div class="flex flex-col gap-4 text-sm">
                <div class="space-y-1.5">
                    <label class="{{ config('x-form.label') }} text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-zinc-400">YouTube URL or Embed Code</label>
                    <div class="p-3 rounded-xl text-xs bg-blue-50 dark:bg-blue-950/30 border border-blue-100 dark:border-blue-900/40 text-blue-800 dark:text-blue-300">
                        Enter a valid YouTube embed URL (https://www.youtube.com/embed/VIDEO_ID) or paste the embed iframe code.
                    </div>
                    <textarea x-model="youtubeUrl" rows="3" class="{{ config('x-form.textarea') }}" placeholder="https://www.youtube.com/embed/..."></textarea>
                </div>

                <div class="space-y-1.5">
                    <label class="{{ config('x-form.label') }} text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-zinc-400">Video Title (Accessibility)</label>
                    <input type="text" x-model="videoTitle" class="{{ config('x-form.input') }}">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="{{ config('x-form.label') }} text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-zinc-400">Custom Classes</label>
                        <input type="text" x-model="customClasses" class="{{ config('x-form.input') }}">
                    </div>

                    <div class="space-y-1.5">
                        <label class="{{ config('x-form.label') }} text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-zinc-400">Custom Styles</label>
                        <input type="text" x-model="customStyles" class="{{ config('x-form.input') }}">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-gray-100 dark:border-zinc-800 pt-4">
                <button
                    type="button"
                    @click="closeModal()"
                    class="bg-gray-100 hover:bg-gray-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-gray-700 dark:text-zinc-200 font-semibold text-xs tracking-wider uppercase px-4 py-2.5 rounded-xl transition cursor-pointer"
                >{{ __('Cancel') }}</button>
                <button
                    type="button"
                    @click="add()"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs tracking-wider uppercase px-5 py-2.5 rounded-xl shadow-md shadow-blue-500/10 transition cursor-pointer"
                >{{ __('Insert') }}</button>
            </div>
        </div>
    </div>
</div>
