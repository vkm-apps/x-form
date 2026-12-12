// colorPickerModule.js
// Thin adapter that delegates to the singleton editorColorPicker component.
export default function colorPickerModule(editorModule) {
    return {
        openColorPicker(el, action) {
            const selection = window.getSelection();
            const range = selection && selection.rangeCount > 0 ? selection.getRangeAt(0) : null;

            window.dispatchEvent(new CustomEvent('editor:open-color-picker', {
                detail: {
                    editor: editorModule,
                    triggerEl: el,
                    action,
                    range,
                },
            }));
        },
    };
}
