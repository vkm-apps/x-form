import selectionHelpers from './modules/selectionModule.js';
import textActionsModule from './modules/textActionsModule.js';
import colorPickerModule from './modules/colorPickerModule.js';
import imageModule from './modules/imageModule.js';
import linkModule from './modules/linkModule.js';
import videoModule from './modules/videoModule.js';
import cleanupModule from './modules/cleanupModule.js';
import tableModule from './modules/tableModule.js';
import { sanitizeHtmlString } from './modules/security.js';

// Single shared selectionchange listener across all editor instances on the page
const activeEditors = new Set();
let selectionListenerBound = false;

function ensureSelectionListener() {
    if (selectionListenerBound) return;
    selectionListenerBound = true;

    document.addEventListener('selectionchange', () => {
        const selection = window.getSelection();
        if (!selection || selection.rangeCount === 0) return;

        const range = selection.getRangeAt(0);
        for (const instance of activeEditors) {
            if (instance.editor && instance.editor.contains(range.commonAncestorContainer)) {
                instance.action?.updateFormattingState();
                instance.image?.setLastSelection(range);
                break;
            }
        }
    });
}

export default function editorPlugin(Alpine) {
    Alpine.data('editor', (id, model, $wire, watchFor = null) => ({
        id,
        model: model,
        wire: $wire,
        watchFor: watchFor,
        get editor() {
            return this.$refs.editor;
        },
        content: null,
        activeDropdown: null,
        _lastSavedHtml: undefined,

        // Modules (only `action` needs Alpine reactivity for toolbar active states)
        action: null,
        color: null,
        link: null,
        image: null,
        video: null,
        selection: null,
        cleanup: null,
        table: null,

        _dropdownClickHandler: null,

        // Persist sanitized HTML to Livewire
        flushSave() {
            if (!this.$refs.editor || !this.$wire || !this.model) return;
            const rawHtml = this.$refs.editor.innerHTML === '<br>' ? null : this.$refs.editor.innerHTML;
            const cleanHtml = rawHtml === null ? null : sanitizeHtmlString(rawHtml);
            this._lastSavedHtml = cleanHtml;
            this.$wire.set(this.model, cleanHtml, false);
        },

        // Debounced save to Livewire on typing
        save: Alpine.debounce(function () {
            this.flushSave();
        }, 500),

        init() {
            this.content = this.wire?.get(this.model) ?? null;

            // Populate editor from Livewire state if Blade $content was not passed
            if (this.editor && this.content !== null && this.editor.innerHTML.trim() === '') {
                this.editor.innerHTML = sanitizeHtmlString(this.content);
            }
            this._lastSavedHtml = this.content;

            this.loadModules();
            this.bindDropdownListeners();

            activeEditors.add(this);
            ensureSelectionListener();

            // Sync external/server-side Livewire updates into contenteditable
            if (this.wire && this.model) {
                this.$watch(`$wire.${this.model}`, (value) => {
                    if (value === this._lastSavedHtml) return;
                    this._lastSavedHtml = value;
                    this.content = value;
                    if (this.editor) {
                        this.editor.innerHTML = sanitizeHtmlString(value ?? '');
                    }
                    this.image?.clearSelection();
                });
            }

            // Support dynamic model changes like artists.dance that may change to artists.pop
            if (this.watchFor) {
                this.$watch(`$wire.${this.watchFor}`, (value) => {
                    const parts = this.model.split('.');
                    parts[parts.length - 1] = value;
                    this.model = parts.join('.');

                    this.content = this.$wire.get(this.model);
                    this._lastSavedHtml = this.content;
                    if (this.editor) this.editor.innerHTML = sanitizeHtmlString(this.content ?? '');
                    this.image?.clearSelection();
                });
            }
        },

        destroy() {
            activeEditors.delete(this);

            if (this._dropdownClickHandler) {
                document.removeEventListener('click', this._dropdownClickHandler);
                this._dropdownClickHandler = null;
            }

            this.link?.destroy?.();
        },

        loadModules() {
            this.selection = selectionHelpers(this);
            this.color = colorPickerModule(this);
            this.action = Alpine.reactive(textActionsModule(this));
            this.image = imageModule(this);
            this.link = linkModule(this);
            this.video = videoModule(this);
            this.table = tableModule(this);
            this.cleanup = cleanupModule(this);

            if (this.link.init) {
                this.link.init(this.editor, this.$refs.linkBtn);
            }
        },

        bindDropdownListeners() {
            // Close toolbar dropdowns on outside click
            this._dropdownClickHandler = (e) => {
                if (!this.activeDropdown) return;
                const trigger = e.target.closest('[data-dropdown-trigger]');
                const menu = e.target.closest('[data-dropdown-menu]');
                if (!trigger && !menu) {
                    this.activeDropdown = null;
                }
            };

            document.addEventListener('click', this._dropdownClickHandler);
        },

        // Called from Alpine @paste.prevent directive on the contenteditable
        handlePaste(e) {
            const text = (e.clipboardData || window.clipboardData).getData('text/plain');
            document.execCommand('insertText', false, text);
            this.save();
        },
    }));
}
