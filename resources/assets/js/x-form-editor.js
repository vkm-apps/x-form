/**
 * x-form lazy editor loader.
 *
 * Registers the $xFormLoadEditor Alpine magic so the rich-text editor bundle
 * (./editor/index.js) is code-split by Vite and downloaded only on pages
 * that render <x-form.editor>.
 *
 * For pages with many editors (e.g. 10+), activation is deferred until the
 * editor enters the viewport (IntersectionObserver) or receives user
 * interaction (focusin / pointerdown), preventing main-thread jank on load.
 */

let editorLoadPromise = null;
let editorPluginRegistered = false;
let sharedObserver = null;

function activateEditor(Alpine, wrapper) {
    const target = wrapper?.querySelector('[data-x-form-editor]');
    if (!target || target.dataset.xFormEditorInitialized === '1') {
        return;
    }

    target.dataset.xFormEditorInitialized = '1';
    target.removeAttribute('x-ignore');
    delete target._x_ignore;
    delete target._x_ignoreSelf;
    Alpine.initTree(target);
}

function loadEditorPlugin(Alpine) {
    if (editorPluginRegistered) {
        return Promise.resolve();
    }

    if (!editorLoadPromise) {
        editorLoadPromise = import('./editor/index.js')
            .then((mod) => {
                if (!editorPluginRegistered) {
                    editorPluginRegistered = true;
                    Alpine.plugin(mod.default);
                }
            })
            .catch((err) => {
                editorLoadPromise = null;
                console.error('[x-form] Failed to load editor plugin:', err);
            });
    }

    return editorLoadPromise;
}

function scheduleActivation(Alpine, wrapper) {
    const triggerActivate = () => {
        if (editorPluginRegistered) {
            activateEditor(Alpine, wrapper);
            return;
        }
        loadEditorPlugin(Alpine).then(() => {
            if (editorPluginRegistered) {
                activateEditor(Alpine, wrapper);
            }
        });
    };

    const target = wrapper?.querySelector('[data-x-form-editor]');
    if (!target || target.dataset.xFormEditorInitialized === '1') {
        return;
    }

    // Activate immediately on user interaction
    const onInteract = () => {
        wrapper.removeEventListener('focusin', onInteract);
        wrapper.removeEventListener('pointerdown', onInteract);
        sharedObserver?.unobserve(wrapper);
        triggerActivate();
    };
    wrapper.addEventListener('focusin', onInteract, { once: true });
    wrapper.addEventListener('pointerdown', onInteract, { once: true });

    // Also activate when scrolled near/into the viewport (or via idle callback if no IntersectionObserver)
    if (typeof IntersectionObserver !== 'undefined') {
        if (!sharedObserver) {
            sharedObserver = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        sharedObserver.unobserve(entry.target);
                        entry.target._xFormActivate?.();
                    }
                });
            }, { rootMargin: '200px' });
        }
        wrapper._xFormActivate = triggerActivate;
        sharedObserver.observe(wrapper);
    } else {
        triggerActivate();
    }
}

function registerEditorLoader(Alpine) {
    if (Alpine._xFormEditorLoaderRegistered) {
        return;
    }
    Alpine._xFormEditorLoaderRegistered = true;

    Alpine.magic('xFormLoadEditor', () => (wrapper) => {
        scheduleActivation(Alpine, wrapper);
    });
}

if (window.Alpine) {
    registerEditorLoader(window.Alpine);

    const pendingEditors = document.querySelectorAll('[data-x-form-editor][x-ignore]');
    if (pendingEditors.length > 0) {
        pendingEditors.forEach((el) => scheduleActivation(window.Alpine, el.parentElement));
    }
} else {
    document.addEventListener('alpine:init', () => {
        registerEditorLoader(window.Alpine);
    });
}
