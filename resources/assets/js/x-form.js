import './x-form-countries.js';
import './x-form-editor.js';

/**
 * X-Form core client helper.
 *
 * Dynamically injects loading overlays into X-Form elements only while
 * [data-xf-loading] is active, avoiding idle loading DOM nodes on forms
 * and isolating X-Form from Livewire's global [data-loading] attribute.
 */

(() => {
    const ATTR = 'data-xf-loading';
    const MARKER = 'data-xf-loading-el';
    const STYLE_ATTR = 'data-xf-loading-style';

    const createSpan = (className) => {
        const el = document.createElement('span');
        el.className = className;
        el.setAttribute(MARKER, '');
        el.setAttribute('aria-hidden', 'true');
        return el;
    };

    const resolveStyle = (el) => {
        const style = el.getAttribute(STYLE_ATTR)
            || el.closest(`[${STYLE_ATTR}]`)?.getAttribute(STYLE_ATTR)
            || 'beam';

        return style === 'prism' || style === 'aurora' ? style : 'beam';
    };

    const appendBorderOverlays = (parent, style) => {
        if (style === 'beam') {
            parent.appendChild(createSpan('xf-loading-beam-single'));
            return;
        }

        if (style === 'aurora') {
            parent.appendChild(createSpan('xf-loading-aurora'));
            return;
        }

        parent.appendChild(createSpan('xf-loading-beam'));
        parent.appendChild(createSpan('xf-loading-beam-reverse'));
    };

    const mountIntoTarget = (container, style) => {
        if (container.querySelector(`:scope > [${MARKER}]`)) {
            return;
        }

        if (style === 'beam') {
            container.appendChild(createSpan('xf-loading-beam-single'));
        } else if (style === 'aurora') {
            container.appendChild(createSpan('xf-loading-aurora'));
        } else {
            container.appendChild(createSpan('xf-loading-beam'));
        }
    };

    const mountDefault = (container, style) => {
        if (container.querySelector(`:scope > [${MARKER}]`)) {
            return;
        }

        const posClass = container.getAttribute('data-xf-loading-pos') === 'top'
            ? 'top-2.5'
            : 'inset-y-0';

        const ringWrap = createSpan(`xf-loading-ring-wrap ${posClass}`);
        ringWrap.appendChild(createSpan('xf-loading-ring'));

        const frag = document.createDocumentFragment();
        appendBorderOverlays(frag, style);
        frag.appendChild(ringWrap);

        container.appendChild(frag);
    };

    const unmountFrom = (container) => {
        container.querySelectorAll(`:scope > [${MARKER}]`).forEach((node) => node.remove());
    };

    const syncElement = (el) => {
        if (!(el instanceof Element)) {
            return;
        }

        const targetSelector = el.getAttribute('data-xf-loading-target');
        const active = el.hasAttribute(ATTR);
        const style = resolveStyle(el);

        if (targetSelector) {
            el.querySelectorAll(targetSelector).forEach((target) => {
                if (active) {
                    mountIntoTarget(target, style);
                } else {
                    unmountFrom(target);
                }
            });
            return;
        }

        if (active) {
            mountDefault(el, style);
        } else {
            unmountFrom(el);
        }
    };

    const initObserver = () => {
        if (window.__xFormLoadingObserver || !document.body) {
            return;
        }

        document.querySelectorAll(`[${ATTR}]`).forEach(syncElement);

        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                if (mutation.type === 'attributes' && mutation.attributeName === ATTR) {
                    syncElement(mutation.target);
                }
            }
        });

        observer.observe(document.body, {
            attributes: true,
            subtree: true,
            attributeFilter: [ATTR],
        });

        window.__xFormLoadingObserver = observer;
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initObserver, { once: true });
    } else {
        initObserver();
    }
})();
