<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Stringable;
use VkmApps\XForm\Support\Phone;

class PhoneText extends Component
{
    public string $formatted = '';

    public ?string $countryIso = null;

    public ?string $flagClasses = null;

    public function __construct(
        public Stringable|string|null $value = null,
        public ?string $format = null,
        public ?string $defaultCountry = null,
        public string|bool|null $flag = false,
        public bool $square = false,
    ) {
        $raw = $value !== null ? trim((string) $value) : '';
        if ($raw !== '') {
            $this->formatted = Phone::format($raw, $this->format, $this->defaultCountry) ?? $raw;
            $this->countryIso = Phone::country($raw, $this->defaultCountry)?->iso();
        }

        if ($flag === true || $flag === 'true' || $flag === '1') {
            $this->flagClasses = 'xf-flag';
        } elseif (is_string($flag) && trim($flag) !== '' && ! in_array(strtolower(trim($flag)), ['false', '0'], true)) {
            $trimmed = trim($flag);
            $this->flagClasses = match (strtolower($trimmed)) {
                'default' => 'xf-flag',
                'rounded' => 'xf-flag rounded-sm',
                'circular' => 'xf-flag xf-flag--square rounded-full',
                default => str_contains($trimmed, 'xf-flag') ? $trimmed : 'xf-flag ' . $trimmed,
            };
        }
    }

    public function render(): View|Closure|string
    {
        return view('x-form::phone-text');
    }
}
