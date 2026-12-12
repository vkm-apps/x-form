// videoModule.js
// Thin adapter that delegates to the singleton editorVideoModal component.
export default function videoModule(editorModule) {
    return {
        insert() {
            const selection = window.getSelection();
            const range = selection && selection.rangeCount > 0 ? selection.getRangeAt(0) : null;

            window.dispatchEvent(new CustomEvent('editor:open-video-modal', {
                detail: {
                    editor: editorModule,
                    selection: range,
                },
            }));
        },
    };
}
