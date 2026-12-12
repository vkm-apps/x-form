<?php

namespace VkmApps\XForm\Rules;

use BackedEnum;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use InvalidArgumentException;
use VkmApps\XForm\Support\Countries;
use VkmApps\XForm\Support\Languages;
use WeakMap;

class CountryRule implements ValidationRule
{
    /** @var WeakMap<object, array<string, array{key: string, replace: array<string, string>}>>|null */
    private static ?WeakMap $failures = null;

    public function __construct(
        protected string $mode = 'iso',
    ) {
        $this->mode = strtolower(trim($mode)) ?: 'iso';

        if (! in_array($this->mode, ['iso', 'tel', 'locale', 'language'], true)) {
            throw new InvalidArgumentException("Unsupported country validation mode [{$this->mode}]. Expected: iso, tel, locale, or language.");
        }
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
        if ($value instanceof BackedEnum) {
            $value = (string) $value->value;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            return ['key' => $this->failureKey(), 'replace' => []];
        }

        $str = trim((string) $value);
        if ($str === '') {
            return ['key' => $this->failureKey(), 'replace' => []];
        }

        $valid = match ($this->mode) {
            'tel' => Countries::dialExists($str),
            'language' => Languages::exists($str),
            'locale' => $this->isValidLocale($str),
            default => Countries::exists($str),
        };

        return $valid ? null : ['key' => $this->failureKey(), 'replace' => []];
    }

    /**
     * Entry point for Validator::extend('country', ...).
     *
     * @param  array<int, string>  $parameters
     */
    public static function validateExtension(string $attribute, mixed $value, array $parameters, ValidatorContract $validator): bool
    {
        $mode = $parameters[0] ?? 'iso';
        $rule = new self($mode);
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
     * Entry point for Validator::replacer('country', ...).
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

        if ($message === 'validation.country') {
            return trans("x-form::validation.{$failure['key']}", ['attribute' => $displayAttr] + $failure['replace']);
        }

        return $message;
    }

    private function isValidLocale(string $value): bool
    {
        if (! preg_match('/^([a-z]{2,3})[_-]([A-Z]{2})$/i', $value, $matches)) {
            return false;
        }

        return Languages::exists($matches[1]) && Countries::exists($matches[2]);
    }

    private function failureKey(): string
    {
        return match ($this->mode) {
            'tel' => 'country_tel',
            'language' => 'country_language',
            'locale' => 'country_locale',
            default => 'country',
        };
    }

    /**
     * @return WeakMap<object, array<string, array{key: string, replace: array<string, string>}>>
     */
    private static function failures(): WeakMap
    {
        return self::$failures ??= new WeakMap();
    }
}
