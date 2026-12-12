import { isSafeUrl } from './security.js';

export default function linkModule(editorModule) {
    return {
        linkText: '',
        linkUrl: '',
        linkTarget: '_self',
        selectedLink: null,
        range: null,
        popupId: null,
        popupEl: null,
        toolbarButtonEl: null, // store toolbar button ref if needed
        _outsideClickHandler: null,

        init(editorElement, toolbarButtonSelector = null) {
            this.popupId = 'link-popup-' + editorElement.id;
            // Allow passing toolbar button selector
            if (toolbarButtonSelector) {
                // Accept either an element or selector string
                this.toolbarButtonEl =
                    typeof toolbarButtonSelector === 'string'
                        ? document.querySelector(toolbarButtonSelector)
                        : toolbarButtonSelector;
            }

            editorElement.addEventListener('mouseup', (event) => this.checkForLinkClick(event));

            // Close popup on outside click
            this._outsideClickHandler = (e) => {
                if (
                    this.popupEl &&
                    !this.popupEl.contains(e.target) &&
                    e.target !== this.toolbarButtonEl &&
                    !e.target.closest('a')
                ) {
                    this.closePopup();
                }
            };
            document.addEventListener('click', this._outsideClickHandler);
        },

        destroy() {
            this.closePopup();
            if (this._outsideClickHandler) {
                document.removeEventListener('click', this._outsideClickHandler);
                this._outsideClickHandler = null;
            }
        },

        checkForLinkClick(event) {
            if (event.target.tagName === 'A') {
                this.selectedLink = event.target;
                this.linkText = this.selectedLink.textContent;
                this.linkUrl = this.selectedLink.getAttribute('href') || '';
                this.linkTarget = this.selectedLink.getAttribute('target') || '_self';
                this.range = null;

                this.showLinkPopup();
                this.positionPopup(event.target);
            }
        },

        showPopup(event) {
            // If popup is already visible and triggered by button → toggle it
            if (this.popupEl && event?.currentTarget === this.toolbarButtonEl) {
                this.closePopup();
                return;
            }

            this.selectedLink = null;
            const selection = window.getSelection();
            this.range = selection.rangeCount ? selection.getRangeAt(0) : null;
            this.linkText = this.range?.toString() || '';
            this.linkUrl = '';
            this.linkTarget = '_self';

            this.showLinkPopup();

            // Position depending on trigger
            if (event?.currentTarget === this.toolbarButtonEl) {
                this.positionPopup(this.toolbarButtonEl);
            } else if (this.range) {
                this.positionPopup(this.range);
            }
        },

        showLinkPopup() {
            this.closePopup(); // remove old popup

            const label_class = 'block text-xs font-medium mt-2 mb-1';
            const input_class = 'rounded-md border border-black/5 dark:border-white/10 bg-transparent p-1 w-full text-xs h-7';
            const popup = document.createElement('div');
            popup.id = this.popupId;
            popup.className = 'absolute backdrop-blur-lg bg-white/90 dark:bg-black/90 p-4 shadow-lg border border-dark/5 rounded-md flex flex-col w-64 z-50';
            popup.innerHTML = `
                <label class="${label_class}">URL:</label>
                <input type="text" data-link-url class="${input_class}">
                <label class="${label_class}">Text (Optional):</label>
                <input type="text" data-link-text class="${input_class}">
                <label class="${label_class}">Target:</label>
                <select data-link-target class="${input_class} px-2">
                    <option value="_self">Same Window (_self)</option>
                    <option value="_blank">New Tab (_blank)</option>
                    <option value="_parent">Parent Frame (_parent)</option>
                    <option value="_top">Top Window (_top)</option>
                </select>

                <button type="button" data-insert-link-btn class="mt-3 bg-blue-500 text-sm text-white px-3 py-1 rounded-md hover:cursor-pointer hover:opacity-80">Insert Link</button>
            `;

            // Assign values safely to prevent markup breakout and DOM XSS
            popup.querySelector('[data-link-url]').value = this.linkUrl || '';
            popup.querySelector('[data-link-text]').value = this.linkText || '';
            popup.querySelector('[data-link-target]').value = this.linkTarget || '_self';

            document.body.appendChild(popup);
            this.popupEl = popup;

            popup.querySelector('[data-insert-link-btn]').addEventListener('click', () => this.insertOrUpdateLink());
        },

        closePopup() {
            if (this.popupEl) {
                this.popupEl.remove();
                this.popupEl = null;
            }
        },

        positionPopup(target) {
            const popup = this.popupEl;
            if (!popup) return;

            let rect;
            if (target instanceof Range) {
                rect = target.getBoundingClientRect();
            } else {
                rect = target.getBoundingClientRect();
            }

            const top = rect.bottom + window.scrollY + 6;
            const left = Math.min(rect.left + window.scrollX, window.innerWidth - popup.offsetWidth - 10);

            popup.style.top = `${top}px`;
            popup.style.left = `${left}px`;
        },

        insertOrUpdateLink() {
            if (!this.popupEl) return;
            const textVal = this.popupEl.querySelector('[data-link-text]').value.trim();
            let urlVal = this.popupEl.querySelector('[data-link-url]').value.trim();
            const targetVal = this.popupEl.querySelector('[data-link-target]').value;

            if (!urlVal) return;

            const cleanedSchemeCheck = urlVal.replace(/[\u0000-\u001F\u007F]+/g, '').trim();
            if (/^(javascript|vbscript|data):/i.test(cleanedSchemeCheck)) {
                return;
            }

            if (!/^[a-z][a-z0-9+.-]*:/i.test(urlVal) && !urlVal.startsWith('/') && !urlVal.startsWith('#')) {
                urlVal = `https://${urlVal}`;
            }

            if (!isSafeUrl(urlVal)) {
                return;
            }

            const linkStyle = "color:#007bff;text-decoration:underline;font-weight:bold;transition:color 0.2s;";

            if (this.selectedLink) {
                this.selectedLink.href = urlVal;
                this.selectedLink.target = targetVal;
                if (targetVal === '_blank') {
                    this.selectedLink.rel = 'noopener noreferrer';
                } else {
                    this.selectedLink.removeAttribute('rel');
                }
                this.selectedLink.textContent = textVal || urlVal;
                this.selectedLink.setAttribute("style", linkStyle);
            } else if (this.range) {
                const link = document.createElement('a');
                link.href = urlVal;
                link.target = targetVal;
                if (targetVal === '_blank') {
                    link.rel = 'noopener noreferrer';
                }
                link.textContent = textVal || urlVal;
                link.setAttribute("style", linkStyle);
                this.range.deleteContents();
                this.range.insertNode(link);
            }

            this.closePopup();
            editorModule.save();
        }
    };
}
