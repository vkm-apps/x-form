<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use VkmApps\XForm\Support\FileManagerContext;

class Editor extends Component
{
    public bool $withFilemanager;
    public bool $renderFilemanager;

    public function __construct(
        public ?string $uuid = null,
        public ?string $label = null,
        public ?string $content = null,
        public ?string $model = null,
        public ?string $watchFor = null,
        public ?string $rule = null,
        public ?string $disk = null,
    ) {
        $this->rule ??= $this->model;

        $baseId = $this->model
            ? str_replace(['.', '[', ']'], '-', $this->model)
            : 'editor';

        $this->uuid ??= $baseId . '-' . Str::lower(Str::random(6));

        $context = app(FileManagerContext::class);

        $this->withFilemanager = $context->isEnabled();
        $this->disk = $this->disk ?: ($context->disk() ?: config('x-form.disk.name'));
        $this->renderFilemanager = $this->withFilemanager
            && $this->disk !== null
            && $context->shouldRenderForDisk($this->disk);
    }

    public function render(): View|Closure|string
    {
        return view('x-form::editor');
    }
}
