{{--
    Singleton table context menu.

    Auto-injected by <x-form.editor> using @once + x-teleport="body".
    Shared by all <x-form.editor> instances on the page via the custom window
    events 'editor:open-table-context-menu' and 'editor:close-table-context-menu'.
    The Alpine data component 'editorTableContextMenu' is registered by the JS bundle.
--}}
<div
    x-data="editorTableContextMenu"
    x-show="show"
    x-transition.opacity.duration.150ms
    :style="{ position: 'fixed', left: x + 'px', top: y + 'px' }"
    style="display:none"
    class="bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-xl rounded-lg p-1.5 space-y-0.5 z-[9999] w-48 text-sm select-none"
    wire:ignore
>
    <button
        type="button"
        @click="addRow('above')"
        class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
    >
        <span class="xf-icon xf-icon-chevron-up size-4" aria-hidden="true"></span>
        Add Row Above
    </button>
    <button
        type="button"
        @click="addRow('below')"
        class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
    >
        <span class="xf-icon xf-icon-chevron-down size-4" aria-hidden="true"></span>
        Add Row Below
    </button>
    <div class="border-t border-zinc-100 dark:border-zinc-700 my-1"></div>
    <button
        type="button"
        @click="addCol('left')"
        class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
    >
        <span class="xf-icon xf-icon-chevron-left size-4" aria-hidden="true"></span>
        Add Column Left
    </button>
    <button
        type="button"
        @click="addCol('right')"
        class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
    >
        <span class="xf-icon xf-icon-chevron-right size-4" aria-hidden="true"></span>
        Add Column Right
    </button>
    <div class="border-t border-zinc-100 dark:border-zinc-700 my-1"></div>
    <button
        type="button"
        @click="openEditModal()"
        class="w-full text-left px-2.5 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-700 rounded-md transition duration-150 flex items-center gap-2 text-zinc-700 dark:text-zinc-300 hover:cursor-pointer"
    >
        <span class="xf-icon xf-icon-settings size-4" aria-hidden="true"></span>
        Table Settings
    </button>
    <div class="border-t border-zinc-100 dark:border-zinc-700 my-1"></div>
    <button
        type="button"
        @click="deleteRow()"
        class="w-full text-left px-2.5 py-1.5 hover:bg-red-50 dark:hover:bg-red-950/30 text-red-600 dark:text-red-400 rounded-md transition duration-150 flex items-center gap-2 hover:cursor-pointer"
    >
        <span class="xf-icon xf-icon-trash size-4" aria-hidden="true"></span>
        Delete Row
    </button>
    <button
        type="button"
        @click="deleteCol()"
        class="w-full text-left px-2.5 py-1.5 hover:bg-red-50 dark:hover:bg-red-950/30 text-red-600 dark:text-red-400 rounded-md transition duration-150 flex items-center gap-2 hover:cursor-pointer"
    >
        <span class="xf-icon xf-icon-trash size-4" aria-hidden="true"></span>
        Delete Column
    </button>
</div>
