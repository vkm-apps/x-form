<?php

namespace VkmApps\XForm\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use InvalidArgumentException;
use libphonenumber\PhoneNumberUtil;
use VkmApps\XForm\Support\Countries;
use VkmApps\XForm\Support\Phone;
use WeakMap;

class PhoneRule implements ValidationRule
{
    private const array ALLOWED_TYPES = ['mobile', 'fixed', 'voip', 'toll_free', 'premium', 'shared_cost', 'personal', 'pager', 'uan', 'voicemail'];

    private const array BLOCKED_MAP = [
        'no_premium' => 'premium',
        'no_toll_free' => 'toll_free',
        'no_shared_cost' => 'shared_cost',
    ];

    /** @var array<int, string> */
    protected array $regions = [];

    /** @var array<int, string> */
    protected array $types = [];

    /** @var array<int, string> */
    protected array $blockedTypes = [];

    /** @var WeakMap<object, array<string, array{key: string, replace: array<string, string>}>>|null */
    private static ?WeakMap $failures = null;

    public function __construct(string ...$parameters)
    {
        foreach ($parameters as $raw) {
            foreach (explode(',', $raw) as $token) {
                $item = trim($token);
                if ($item === '') {
                    continue;
                }

                $lower = strtolower($item);
                $upper = strtoupper($item);

                if (isset(self::BLOCKED_MAP[$lower])) {
                    $this->blockedTypes[] = self::BLOCKED_MAP[$lower];
                } elseif (in_array($lower, self::ALLOWED_TYPES, true)) {
                    $this->types[] = $lower;
                } elseif (preg_match('/^[A-Z]{2}$/', $upper) && Countries::exists($upper)) {
                    $this->regions[] = $upper;
                } else {
                    throw new InvalidArgumentException("Unsupported phone validation parameter [{$item}].");
                }
            }
        }

        $this->regions = array_values(array_unique($this->regions));
        $this->types = array_values(array_unique($this->types));
        $this->blockedTypes = array_values(array_unique($this->blockedTypes));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $failure = $this->evaluate($value);
        if ($failure === null) {
            return;
        }

        $fail(trans("x-form::validation.{$failure['key']}", [
            'attribute' => str_replace('_', ' ', $attribute),
        ] + $failure['replace']));
    }

    /**
     * Evaluate the rule and return failure metadata, or null when valid.
     *
     * @return array{key: string, replace: array<string, string>}|null
     */
    public function evaluate(mixed $value): ?array
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return ['key' => 'phone', 'replace' => []];
        }

        $raw = trim((string) $value);
        if ($raw === '' || Phone::hasIllegalCharacters($raw)) {
            return ['key' => 'phone', 'replace' => []];
        }

        $defaultRegion = count($this->regions) === 1 ? $this->regions[0] : null;
        $parsed = Phone::parse($raw, $defaultRegion);

        if ($parsed === null) {
            $suggestion = Phone::suggest($raw, $defaultRegion);

            if ($suggestion !== null) {
                if ($suggestion['status'] === 'match' && isset($suggestion['number'])) {
                    return [
                        'key' => 'phone_suggest',
                        'replace' => ['suggestion' => $suggestion['number']],
                    ];
                }

                if ($suggestion['status'] === 'ambiguous') {
                    return ['key' => 'phone_ambiguous', 'replace' => []];
                }
            }

            return ['key' => 'phone', 'replace' => []];
        }

        $util = PhoneNumberUtil::getInstance();

        // Enforce region restriction if specified
        if ($this->regions !== []) {
            $regionMatch = false;
            foreach ($this->regions as $region) {
                if ($util->isValidNumberForRegion($parsed, $region)) {
                    $regionMatch = true;
                    break;
                }
            }

            if (! $regionMatch) {
                return [
                    'key' => 'phone_region',
                    'replace' => ['regions' => implode(', ', $this->regions)],
                ];
            }
        }

        $type = Phone::mapNumberType($util->getNumberType($parsed));

        if (in_array($type, $this->blockedTypes, true)) {
            return [
                'key' => 'phone_blocked_type',
                'replace' => ['type' => str_replace('_', ' ', $type)],
            ];
        }

        if ($this->types !== [] && ! $this->matchesAllowedType($type)) {
            return [
                'key' => 'phone_type',
                'replace' => ['types' => implode(', ', $this->types)],
            ];
        }

        return null;
    }

    /**
     * Entry point for Validator::extend('phone', ...).
     *
     * @param  array<int, string>  $parameters
     */
    public static function validateExtension(string $attribute, mixed $value, array $parameters, ValidatorContract $validator): bool
    {
        $rule = new self(...$parameters);
        $failure = $rule->evaluate($value);

        if ($failure === null) {
            return true;
        }

        self::failures()[$validator] = array_merge(
            self::failures()[$validator] ?? [],
            [$attribute => $failure]
        );

        return false;
    }

    /**
     * Entry point for Validator::replacer('phone', ...).
     *
     * @param  array<int, string>  $parameters
     */
    public static function replaceExtension(string $message, string $attribute, string $rule, array $parameters, ValidatorContract $validator): string
    {
        $failure = self::failures()[$validator][$attribute] ?? null;
        if ($failure === null) {
            return $message;
        }

        $displayAttr = method_exists($validator, 'getDisplayableAttribute')
            ? $validator->getDisplayableAttribute($attribute)
            : str_replace('_', ' ', $attribute);

        if ($message === 'validation.phone') {
            return trans("x-form::validation.{$failure['key']}", ['attribute' => $displayAttr] + $failure['replace']);
        }

        foreach ($failure['replace'] as $key => $val) {
            $message = str_replace(':' . $key, $val, $message);
        }

        return $message;
    }

    private function matchesAllowedType(string $actualType): bool
    {
        if (in_array($actualType, $this->types, true)) {
            return true;
        }

        // FIXED_LINE_OR_MOBILE (common in US/CA) satisfies either 'mobile' or 'fixed'
        if ($actualType === 'fixed_or_mobile') {
            return in_array('mobile', $this->types, true) || in_array('fixed', $this->types, true);
        }

        return false;
    }

    /**
     * @return WeakMap<object, array<string, array{key: string, replace: array<string, string>}>>
     */
    private static function failures(): WeakMap
    {
        return self::$failures ??= new WeakMap();
    }
}
