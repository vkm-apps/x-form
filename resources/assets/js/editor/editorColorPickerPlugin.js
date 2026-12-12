// editorColorPickerPlugin.js
// Singleton Alpine data component for the shared color picker popover.
// Rendered ONCE per page by <x-form.editor> via @once + x-teleport="body".
// Static palettes are frozen outside Alpine's reactive Proxy to avoid 10x proxy overhead.

const COLOR_PALETTES = Object.freeze({
    neutral: Object.freeze(['#ffffff', '#efefef', '#dcdcdc', '#bdbdbd', '#989898', '#7c7c7c', '#656565', '#525252', '#464646', '#3d3d3d', '#000000']),
    gray:    Object.freeze(['#f6f6f7', '#eeeff1', '#e0e2e5', '#cccfd5', '#b6bac3', '#acaeb9', '#8d8e9e', '#7a7b88', '#64656f', '#53535c', '#313235']),
    red:     Object.freeze(['#fef2f2', '#fee2e2', '#fecaca', '#fca5a5', '#f87171', '#ef4444', '#dc2626', '#b91c1c', '#991b1b', '#7f1d1d', '#6b1e1e']),
    orange:  Object.freeze(['#fff7ed', '#feedd6', '#fcd6ac', '#fab977', '#f79b53', '#f3721c', '#e45812', '#bd4111', '#973515', '#792d15', '#411409']),
    yellow:  Object.freeze(['#fefbec', '#fbf3ca', '#f6e691', '#f1d358', '#efc643', '#e6a21a', '#cc7e13', '#a95a14', '#8a4716', '#713b16', '#411d07']),
    green:   Object.freeze(['#f5f8f5', '#e7f1e7', '#d0e2d0', '#abcaac', '#7eaa80', '#5b8c5d', '#436b45', '#3a5b3b', '#324934', '#2a3d2c', '#132014']),
    aqua:    Object.freeze(['#ebfef6', '#cffce8', '#a3f7d5', '#48eab4', '#2bdca6', '#07c290', '#009e76', '#007e62', '#01644e', '#025242', '#002e26']),
    info:    Object.freeze(['#f0f8fe', '#ddeffc', '#c3e4fa', '#9bd3f5', '#6bbaef', '#489ee9', '#3382dd', '#2a6dcb', '#2858a5', '#264c82', '#223b63']),
    blue:    Object.freeze(['#e9eeff', '#d6e0ff', '#b6c5ff', '#8a9dff', '#5c66ff', '#3a36ff', '#2d14ff', '#2307f2', '#1f0cc7', '#1f149b', '#140c5a']),
    purple:  Object.freeze(['#f3f2fb', '#eae8f7', '#d7d5f0', '#c0bbe6', '#ada0d9', '#9c88cc', '#8b6fbc', '#795ea4', '#624e85', '#51436b', '#31273f']),
    pink:    Object.freeze(['#fff1f5', '#ffe4eb', '#fdcedc', '#fb8cb0', '#f973a1', '#f24184', '#df1f70', '#bc145f', '#9d1455', '#87144f', '#4b0627']),
    rose:    Object.freeze(['#fff2f1', '#ffe4e1', '#ffccc7', '#ffa9a0', '#ff8f83', '#f84d3b', '#e5301d', '#c12514', '#a02214', '#842218', '#480d07']),
});

export default function editorColorPickerPlugin(Alpine) {
    let _ownerEditor = null;
    let _triggerEl = null;
    let _savedRange = null;

    Alpine.data('editorColorPicker', () => ({
        open: false,
        action: 'text', // 'text' | 'background'
        currentColor: '#000000',
        x: 0,
        y: 0,
        palettes: COLOR_PALETTES,

        _clickHandler: null,
        _scrollHandler: null,
        _escHandler: null,

        init() {
            window.addEventListener('editor:open-color-picker', (e) => {
                const { editor, triggerEl, action = 'text', range = null } = e.detail;

                // Toggle closed if clicking the same trigger button again
                if (this.open && _triggerEl === triggerEl && this.action === action) {
                    this.close();
                    return;
                }

                _ownerEditor = editor;
                _triggerEl = triggerEl;
                _savedRange = range ? range.cloneRange() : null;

                this.action = action;
                this.currentColor = action === 'text' ? '#000000' : '#fef08a';
                this.positionNear(triggerEl);
                this.open = true;
            });

            this._clickHandler = (e) => {
                if (!this.open) return;
                if (this.$el.contains(e.target)) return;
                if (_triggerEl && _triggerEl.contains(e.target)) return;
                this.close();
            };

            this._scrollHandler = () => {
                if (this.open && _triggerEl) {
                    this.positionNear(_triggerEl);
                }
            };

            this._escHandler = (e) => {
                if (e.key === 'Escape' && this.open) {
                    this.close();
                }
            };

            document.addEventListener('click', this._clickHandler);
            document.addEventListener('scroll', this._scrollHandler, true);
            document.addEventListener('keydown', this._escHandler);
        },

        destroy() {
            if (this._clickHandler) document.removeEventListener('click', this._clickHandler);
            if (this._scrollHandler) document.removeEventListener('scroll', this._scrollHandler, true);
            if (this._escHandler) document.removeEventListener('keydown', this._escHandler);
        },

        positionNear(el) {
            if (!el) return;
            const rect = el.getBoundingClientRect();
            const popoverWidth = 304;
            const popoverHeight = 320;
            const left = Math.max(8, Math.min(rect.left, window.innerWidth - popoverWidth - 8));
            const fitsBelow = rect.bottom + 8 + popoverHeight < window.innerHeight;
            const top = fitsBelow ? rect.bottom + 8 : Math.max(8, rect.top - popoverHeight - 8);

            this.x = Math.round(left);
            this.y = Math.round(top);
        },

        selectSwatch(color) {
            this.currentColor = color;
        },

        apply(color = null) {
            const chosen = color ?? this.currentColor;
            if (!chosen || !_ownerEditor?.editor) {
                this.close();
                return;
            }

            const editorEl = _ownerEditor.editor;
            const selection = window.getSelection();
            let range = _savedRange;

            if (!range || !editorEl.contains(range.commonAncestorContainer)) {
                range = selection.rangeCount ? selection.getRangeAt(0) : null;
            }

            if (range && editorEl.contains(range.commonAncestorContainer) && !range.collapsed) {
                const span = document.createElement('span');
                if (this.action === 'text') {
                    span.style.color = chosen;
                } else {
                    span.style.backgroundColor = chosen;
                }

                const extracted = range.extractContents();
                span.appendChild(extracted);
                range.insertNode(span);

                selection.removeAllRanges();
                const newRange = document.createRange();
                newRange.setStartAfter(span);
                newRange.collapse(true);
                selection.addRange(newRange);
            } else {
                // Fallback for collapsed cursor: use execCommand so next typed chars inherit color
                editorEl.focus();
                if (range) {
                    selection.removeAllRanges();
                    selection.addRange(range);
                }
                document.execCommand(this.action === 'text' ? 'foreColor' : 'hiliteColor', false, chosen);
            }

            _ownerEditor.save();
            this.close();
        },

        clearColor() {
            if (!_ownerEditor?.editor) {
                this.close();
                return;
            }

            const editorEl = _ownerEditor.editor;
            const selection = window.getSelection();
            if (_savedRange && editorEl.contains(_savedRange.commonAncestorContainer)) {
                selection.removeAllRanges();
                selection.addRange(_savedRange);
            }

            editorEl.focus();
            document.execCommand('removeFormat');
            _ownerEditor.save();
            this.close();
        },

        close() {
            this.open = false;
            _ownerEditor = null;
            _triggerEl = null;
            _savedRange = null;
        },
    }));
}
