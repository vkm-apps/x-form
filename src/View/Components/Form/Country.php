<?php

namespace VkmApps\XForm\View\Components\Form;

use BackedEnum;
use Closure;
use Illuminate\Contracts\View\View;
use VkmApps\XForm\Support\Countries;

class Country extends Select
{
    public ?string $flagStyle = null;

    public function __construct(
        string $minWidth = 'revert-layer',
        string $maxHeight = '400px',
        ?array $list = null,
        ?string $uuid = null,
        ?string $name = null,
        ?string $label = null,
        string $placeholder = '-',
        ?string $icon = null,
        ?string $model = null,
        ?string $rule = null,
        ?string $tooltip = null,
        ?string $popover = null,
        ?string $confirm = null,
        ?bool $group = false,
        ?bool $required = false,
        ?bool $searchable = true,
        ?bool $inline = false,
        bool $live = false,
        bool $legacy = false,
        mixed $value = null,
        public string|bool|null $flags = false,
    ) {
        if ($value instanceof BackedEnum) {
            $value = (string) $value->value;
        }

        parent::__construct(
            minWidth: $minWidth,
            maxHeight: $maxHeight,
            list: $list ?? ($legacy ? Countries::toSelectList() : []),
            uuid: $uuid,
            name: $name,
            label: $label,
            placeholder: $placeholder,
            icon: $icon,
            model: $model,
            rule: $rule,
            tooltip: $tooltip,
            popover: $popover,
            confirm: $confirm,
            group: $group,
            value: $value,
            required: $required,
            searchable: $searchable,
            inline: $inline,
            live: $live,
            legacy: $legacy,
        );

        $this->flagStyle = $this->resolveFlagStyle($this->flags);
    }

    public function render(): View|Closure|string
    {
        return $this->legacy ? view('x-form::select') : view('x-form::country');
    }
}
