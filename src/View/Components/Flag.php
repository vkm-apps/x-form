<?php

namespace VkmApps\XForm\View\Components;

use BackedEnum;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use VkmApps\XForm\Support\Countries;

class Flag extends Component
{
    public ?string $resolvedIso = null;

    public ?string $countryName = null;

    public function __construct(
        public string|BackedEnum|null $isoCode = null,
        public bool $square = false,
    ) {
        $raw = $isoCode instanceof BackedEnum ? (string) $isoCode->value : $isoCode;

        if ($raw !== null && trim($raw) !== '') {
            $country = Countries::findByIso($raw);
            if ($country !== null) {
                $this->resolvedIso = strtolower($country['iso']);
                $this->countryName = $country['name'];
            }
        }
    }

    public function render(): View|Closure|string
    {
        return view('x-form::components.flag');
    }
}
