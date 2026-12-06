<?php

namespace VkmApps\XForm\View\Components\Form;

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
        ?string $help = null,
        ?string $confirm = null,
        ?bool $group = false,
        ?bool $required = false,
        ?bool $searchable = true,
        ?bool $inline = false,
        bool $live = false,
        bool $dropdown = true,
        mixed $value = null,
        public string|bool|null $flags = false,
    ) {
        parent::__construct(
            minWidth: $minWidth,
            maxHeight: $maxHeight,
            list: $list ?? ($dropdown ? [] : Countries::toSelectList()),
            uuid: $uuid,
            name: $name,
            label: $label,
            placeholder: $placeholder,
            icon: $icon,
            model: $model,
            rule: $rule,
            tooltip: $tooltip,
            help: $help,
            confirm: $confirm,
            group: $group,
            value: $value,
            required: $required,
            searchable: $searchable,
            inline: $inline,
            live: $live,
            dropdown: $dropdown,
        );

        $this->flagStyle = $this->resolveFlagStyle($this->flags);
    }

    public function render(): View|Closure|string
    {
        return $this->dropdown ? view('x-form::country') : view('x-form::select');
    }
}
