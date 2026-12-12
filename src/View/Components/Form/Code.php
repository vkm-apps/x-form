<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;

class Code extends FormElement
{
    public int $digits;
    public ?int $split;

    public function __construct(
        int|string|null $digits = 6,
        public ?string $label = null,
        public ?string $model = null,
        public ?string $name = null,
        public ?string $value = null,
        public ?string $icon = null,
        public ?bool $required = false,
        public ?string $tooltip = null,
        public ?string $popover = null,
        public ?string $rule = null,
        public bool $invalid = false,
        public bool $numeric = true,
        int|string|bool|null $split = null,
        public ?string $separator = null,
        public bool $autofocus = false,
        public string|bool $validate = false,
    ) {
        $this->digits = is_numeric($digits) ? (int) $digits : 6;
        if ($this->digits < 1) {
            $this->digits = 6;
        }

        if ($split === false || $split === 0 || $split === '0') {
            $this->split = 0;
        } elseif (is_numeric($split)) {
            $this->split = (int) $split;
        } else {
            // Default split: if even and >= 4, split in half (e.g. 6 -> 3, 4 -> 2, 8 -> 4)
            $this->split = ($this->digits >= 4 && $this->digits % 2 === 0) ? (int) ($this->digits / 2) : 0;
        }

        $this->separator ??= config('x-form.code.separator_char', '•');

        parent::__construct();
    }

    public function render(): View|Closure|string
    {
        return view('x-form::code');
    }
}
