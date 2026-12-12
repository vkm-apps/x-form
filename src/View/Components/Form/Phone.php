<?php

namespace VkmApps\XForm\View\Components\Form;

use BackedEnum;
use Closure;
use Illuminate\Contracts\View\View;
use Stringable;
use VkmApps\XForm\Support\Countries;
use VkmApps\XForm\Support\Phone as PhoneHelper;

class Phone extends FormElement
{
    /** @var array{iso: string, name: string, dial: string, flag: string, language: string, locale: string}|null */
    public ?array $resolvedCountry = null;

    public ?string $flagStyle = null;

    public ?string $resolvedValue = null;

    public ?string $examplePlaceholder = null;

    public function __construct(
        public ?string $label = null,
        public ?string $model = null,
        public ?string $placeholder = null,
        public ?string $icon = null,
        public ?bool $required = false,
        public ?string $tooltip = null,
        public ?string $popover = null,
        public ?string $rule = null,
        public bool $invalid = false,
        public bool $border = true,
        public string|bool|null $group = false,
        public string|bool $validate = false,
        public BackedEnum|string|null $defaultCountry = null,
        public Stringable|string|null $value = null,
        public string|bool|null $flags = false,
        public bool $international = false,
    ) {
        parent::__construct();

        $iso = $this->defaultCountry instanceof BackedEnum
            ? (string) $this->defaultCountry->value
            : ($this->defaultCountry ?? config('x-form.phone.default_country', 'GR'));

        $this->resolvedCountry = Countries::findByIso($iso);
        $this->resolvedValue = $this->value !== null ? (string) $this->value : null;
        $this->examplePlaceholder = $this->placeholder ?? PhoneHelper::exampleNumber($iso);
        $this->flagStyle = $this->resolveFlagStyle($this->flags);
    }

    public function render(): View|Closure|string
    {
        return view('x-form::phone');
    }
}
