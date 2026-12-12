<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Legacy table editor modal component (no-op).
 *
 * `<x-form.editor>` now auto-injects `x-form::editor-modal` once per page via
 * `@once` + `x-teleport="body"`, so `<x-form.editor-modal />` is kept as a safe
 * no-op for backwards compatibility and will not trigger premature
 * `editorTableModal` Alpine evaluation or duplicate modals.
 */
class EditorModal extends Component
{
    public function render(): View|Closure|string
    {
        return '';
    }
}
