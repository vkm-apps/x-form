/**
 * X-Form core client helper.
 *
 * Dynamically injects Counter-Flow Prism loading overlays into elements only
 * while [data-loading] is active, avoiding idle loading DOM nodes on forms
 * with many fields.
 */

(() => {
    const ATTR = 'data-loading';
    const MARKER = 'data-xf-loading-el';

    const createSpan = (className) => {
        const el = document.createElement('span');
        el.className = className;
        el.setAttribute(MARKER, '');
        el.setAttribute('aria-hidden', 'true');
        return el;
    };

    const mountIntoTarget = (container) => {
        if (container.querySelector(`:scope > [${MARKER}]`)) {
            return;
        }
        container.appendChild(createSpan('xf-loading-beam'));
    };

    const mountDefault = (container) => {
        if (container.querySelector(`:scope > [${MARKER}]`)) {
            return;
        }

        const posClass = container.getAttribute('data-loading-pos') === 'top'
            ? 'top-2.5'
            : 'inset-y-0';

        const ringWrap = createSpan(`xf-loading-ring-wrap ${posClass}`);
        ringWrap.appendChild(createSpan('xf-loading-ring'));

        const frag = document.createDocumentFragment();
        frag.appendChild(createSpan('xf-loading-beam'));
        frag.appendChild(createSpan('xf-loading-beam-reverse'));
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

        const targetSelector = el.getAttribute('data-loading-target');
        const active = el.hasAttribute(ATTR);

        if (targetSelector) {
            el.querySelectorAll(targetSelector).forEach((target) => {
                if (active) {
                    mountIntoTarget(target);
                } else {
                    unmountFrom(target);
                }
            });
            return;
        }

        if (active) {
            mountDefault(el);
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
