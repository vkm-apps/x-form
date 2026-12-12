export const TRUSTED_VIDEO_HOSTS = [
    'youtube.com',
    'youtu.be',
    'youtube-nocookie.com',
    'player.vimeo.com',
    'vimeo.com',
];

const DANGEROUS_TAGS = new Set([
    'SCRIPT',
    'NOSCRIPT',
    'STYLE',
    'OBJECT',
    'EMBED',
    'APPLET',
    'BASE',
    'META',
    'LINK',
    'TEMPLATE',
    'FORM',
]);

const URL_ATTRS = new Set([
    'href',
    'src',
    'action',
    'formaction',
    'xlink:href',
]);

const DANGEROUS_STYLE_RE = /expression\s*\(|javascript\s*:|vbscript\s*:|behavior\s*:|-moz-binding/i;
const DATA_IMAGE_RE = /^data:image\/(png|jpe?g|gif|webp|avif);base64,/i;

export function isTrustedVideoUrl(rawUrl) {
    if (typeof rawUrl !== 'string') {
        return false;
    }

    const cleaned = rawUrl.replace(/[\u0000-\u001F\u007F]+/g, '').trim();
    if (!cleaned) {
        return false;
    }

    try {
        const baseOrigin = typeof window !== 'undefined' ? window.location.origin : 'https://localhost';
        const url = new URL(cleaned, baseOrigin);

        if (url.protocol !== 'https:' && url.protocol !== 'http:') {
            return false;
        }

        const hostname = url.hostname.toLowerCase();

        return TRUSTED_VIDEO_HOSTS.some(
            (domain) => hostname === domain || hostname.endsWith('.' + domain)
        );
    } catch {
        return false;
    }
}

export function isSafeUrl(rawUrl, { allowRelative = true, allowMailto = true, allowDataImage = false } = {}) {
    if (typeof rawUrl !== 'string') {
        return false;
    }

    const cleaned = rawUrl.replace(/[\u0000-\u001F\u007F]+/g, '').trim();
    if (!cleaned) {
        return false;
    }

    if (/^data:/i.test(cleaned)) {
        return Boolean(allowDataImage && DATA_IMAGE_RE.test(cleaned));
    }

    const schemeMatch = cleaned.match(/^([a-z][a-z0-9+.-]*):/i);
    if (schemeMatch) {
        const scheme = schemeMatch[1].toLowerCase();
        if (scheme === 'http' || scheme === 'https') {
            return true;
        }
        if (allowMailto && (scheme === 'mailto' || scheme === 'tel')) {
            return true;
        }
        return false;
    }

    if (!allowRelative) {
        return false;
    }

    return /^(\/(?!\/)|\.\/|\.\.\/|#)/.test(cleaned);
}

export function stripDangerousHtml(rootNode) {
    if (!rootNode || !rootNode.children) {
        return;
    }

    for (const el of [...rootNode.children]) {
        const tag = el.tagName ? el.tagName.toUpperCase() : '';

        if (DANGEROUS_TAGS.has(tag)) {
            el.remove();
            continue;
        }

        if (tag === 'IFRAME') {
            const src = el.getAttribute('src') || '';
            if (!isTrustedVideoUrl(src)) {
                el.remove();
                continue;
            }
        }

        for (const attr of [...el.attributes]) {
            const name = attr.name.toLowerCase();

            if (name.startsWith('on')) {
                el.removeAttribute(attr.name);
                continue;
            }

            if (tag === 'IFRAME' && name === 'srcdoc') {
                el.removeAttribute(attr.name);
                continue;
            }

            if (URL_ATTRS.has(name)) {
                const safe = isSafeUrl(attr.value, {
                    allowDataImage: tag === 'IMG',
                    allowMailto: tag === 'A',
                });
                if (!safe) {
                    el.removeAttribute(attr.name);
                }
                continue;
            }

            if (name === 'style' && DANGEROUS_STYLE_RE.test(attr.value)) {
                el.removeAttribute(attr.name);
            }
        }

        stripDangerousHtml(el);
    }
}

export function sanitizeHtmlString(html) {
    if (typeof html !== 'string' || !html) {
        return html;
    }

    const parser = new DOMParser();
    const doc = parser.parseFromString(html, 'text/html');
    stripDangerousHtml(doc.body);

    return doc.body.innerHTML;
}
