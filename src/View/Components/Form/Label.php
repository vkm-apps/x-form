<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\View\Component;
use Illuminate\View\View;

class Label extends Component
{
    /**
     * @param  string|null  $for  The id the label is for
     * @param  string|null  $label  The label text (can contain HTML)
     * @param  string|null  $icon  Icon CSS classes to show beside label
     * @param  string|null  $tooltip  Tooltip text
     * @param  string|null  $popover  Popover HTML content (also supports x-slot:popover)
     * @param  bool  $required  Whether the label marks a required field
     */
    public function __construct(
        public ?string $for = null,
        public ?string $label = null,
        public ?string $icon = null,
        public ?string $tooltip = null,
        public ?string $popover = null,
        public bool $required = false
    ) {
        // Ensure $required is boolean
        $this->required = (bool) $required;
    }

    public function render(): View|Closure|string
    {
        return view('x-form::label');
    }
}
