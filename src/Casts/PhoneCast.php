<?php

namespace VkmApps\XForm\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use VkmApps\XForm\Support\Phone;
use VkmApps\XForm\Support\PhoneNumber;

/**
 * @implements CastsAttributes<PhoneNumber|null, PhoneNumber|string|null>
 */
class PhoneCast implements CastsAttributes
{
    public function __construct(
        protected ?string $defaultRegion = null,
    ) {}

    /**
     * Cast the stored E.164 string to a PhoneNumber value object.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?PhoneNumber
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return new PhoneNumber((string) $value, $this->defaultRegion);
    }

    /**
     * Prepare the given value for storage as E.164.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $raw = $value instanceof PhoneNumber ? $value->e164() : trim((string) $value);
        if ($raw === '') {
            return null;
        }

        return Phone::normalize($raw, $this->defaultRegion) ?? $raw;
    }
}
