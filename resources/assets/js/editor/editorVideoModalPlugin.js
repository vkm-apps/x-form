// editorVideoModalPlugin.js
// Singleton Alpine data component for the shared video embed modal.
// Rendered ONCE per page by <x-form.editor> via @once + x-teleport="body".
import { isTrustedVideoUrl } from './modules/security.js';

export default function editorVideoModalPlugin(Alpine) {
    let _ownerEditor = null;
    let _savedSelection = null;

    Alpine.data('editorVideoModal', () => ({
        showModal: false,
        youtubeUrl: '',
        videoTitle: '',
        customClasses: '',
        customStyles: '',

        init() {
            window.addEventListener('editor:open-video-modal', (e) => {
                const { editor, selection = null } = e.detail;
                _ownerEditor = editor;
                _savedSelection = selection ? selection.cloneRange() : null;
                this.resetFields();
                this.showModal = true;
            });
        },

        resetFields() {
            this.youtubeUrl = '';
            this.videoTitle = '';
            this.customClasses = '';
            this.customStyles = '';
        },

        closeModal() {
            this.showModal = false;
            this.resetFields();
            _ownerEditor = null;
            _savedSelection = null;
        },

        add() {
            if (!this.youtubeUrl || !_ownerEditor?.editor) {
                return;
            }

            let iframe;
            let pastedIframe = null;
            const trimmedInput = this.youtubeUrl.trim();

            if (trimmedInput.startsWith('<')) {
                try {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(trimmedInput, 'text/html');
                    pastedIframe = doc.querySelector('iframe');
                } catch {
                    pastedIframe = null;
                }
            }

            if (pastedIframe) {
                const src = pastedIframe.getAttribute('src') || '';
                if (!isTrustedVideoUrl(src)) {
                    alert('Invalid or untrusted video iframe source.');
                    return;
                }

                iframe = document.createElement('iframe');
                iframe.src = src;

                const width = pastedIframe.getAttribute('width');
                const height = pastedIframe.getAttribute('height');
                if (width) iframe.setAttribute('width', width);
                if (height) iframe.setAttribute('height', height);
            } else {
                iframe = document.createElement('iframe');

                const embedMatch = this.youtubeUrl.match(/youtube\.com\/embed\/([a-zA-Z0-9_-]+)/);
                if (embedMatch) {
                    iframe.src = `https://www.youtube.com/embed/${embedMatch[1]}`;
                } else {
                    const watchMatch = this.youtubeUrl.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/);
                    if (watchMatch) {
                        iframe.src = `https://www.youtube.com/embed/${watchMatch[1]}`;
                    } else {
                        alert('Invalid YouTube URL. Use a watch URL, youtu.be link, or embed code.');
                        return;
                    }
                }
            }

            iframe.frameBorder = '0';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';

            if (this.customClasses) {
                iframe.className = this.customClasses;
            }

            if (this.customStyles) {
                iframe.style.cssText = this.customStyles;
            }

            if (this.videoTitle) {
                iframe.title = this.videoTitle;
            }

            if (_savedSelection && _ownerEditor.editor.contains(_savedSelection.commonAncestorContainer)) {
                _savedSelection.insertNode(iframe);
            } else {
                _ownerEditor.editor.appendChild(iframe);
            }

            _ownerEditor.save();
            this.closeModal();
        },
    }));
}
