<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;
use VkmApps\XForm\Support\Countries;

class Phone extends FormElement
{
    /** @var array{iso: string, name: string, dial: string, flag: string}|null */
    public ?array $resolvedCountry = null;

    public ?string $flagStyle = null;

    public function __construct(
        public ?string $label = null,
        public ?string $model = null,
        public ?string $placeholder = null,
        public ?string $icon = null,
        public ?bool $required = false,
        public ?string $tooltip = null,
        public ?string $help = null,
        public ?string $rule = null,
        public bool $invalid = false,
        public bool $border = true,
        public string|bool|null $group = false,
        public string|bool $validate = false,
        public ?string $defaultCountry = null,
        public ?string $value = null,
        public string|bool|null $flags = false,
    ) {
        parent::__construct();

        $iso = $this->defaultCountry ?? config('x-form.phone.default_country', 'GR');
        $this->resolvedCountry = Countries::findByIso($iso);
        $this->flagStyle = $this->resolveFlagStyle($this->flags);
    }

    public function render(): View|Closure|string
    {
        return view('x-form::phone');
    }
}
