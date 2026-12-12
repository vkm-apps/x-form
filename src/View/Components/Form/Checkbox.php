<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;

class Checkbox extends FormElement
{
    public bool $isSingle = false;

    public function __construct(
        public ?array $list = null,
        public ?int $perColumn = 20,
        public ?int $total = 0,
        public ?string $uuid = null,
        public ?string $name = null,
        public ?string $label = null,
        public ?string $icon = null,
        public ?string $model = null,
        public ?string $modifier = null,
        public ?string $rule = null,
        public ?string $tooltip = null,
        public ?string $popover = null,
        public ?string $tooltipKey = null,
        public ?string $toggle = null,
        public ?string $layout = null,
        public bool $required = false,
        public bool $horizontal = false,
        public bool $grouped = false,
        public bool $group = false,
    ) {
        $this->grouped = $grouped || $group;
        $this->isSingle = is_null($list) && !$this->grouped;

        if ($this->isSingle) {
            $this->total = 1;
        } else {
            $this->list ??= [];
            $this->total = count($this->list);
        }

        $this->layout ??= $horizontal ? config('x-form.checkbox.horizontal') : config('x-form.checkbox.vertical');

        parent::__construct();
    }

    public function render(): View|Closure|string
    {
        if ($this->grouped) {
            return view('x-form::components.form.checkbox-group');
        }

        return view('x-form::checkbox');
    }
}
