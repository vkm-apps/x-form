<?php

namespace VkmApps\XForm\Support;

use BackedEnum;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber as LibPhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use VkmApps\XForm\Enums\Country;

class Phone
{
    /**
     * Determine whether the input contains illegal characters (emojis, HTML/SQL symbols, stray letters).
     * Allows digits, leading '+', spaces, hyphens, parentheses, dots, slashes, and optional extension ('x' / 'ext').
     */
    public static function hasIllegalCharacters(?string $raw): bool
    {
        if ($raw === null) {
            return false;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return false;
        }

        // Strip trailing valid extension like "x123" or "ext. 123" before checking allowed chars
        $withoutExt = preg_replace('/\s*(?:ext\.?|x)\s*\d+\s*$/i', '', $trimmed);

        return preg_match('/^\+?[\d\s().\/-]+$/', (string) $withoutExt) !== 1;
    }

    /**
     * Trim, reject illegal characters, and convert a leading '00' international dialing prefix to '+'.
     */
    public static function sanitize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || self::hasIllegalCharacters($trimmed)) {
            return null;
        }

        if (str_starts_with($trimmed, '00')) {
            $trimmed = '+' . ltrim(substr($trimmed, 2));
        }

        return $trimmed;
    }

    /**
     * Parse a phone number into a libphonenumber PhoneNumber object, or null if invalid/unparseable.
     */
    public static function parse(?string $number, string|BackedEnum|null $region = null): ?LibPhoneNumber
    {
        $sanitized = self::sanitize($number);
        if ($sanitized === null) {
            return null;
        }

        $iso = self::resolveRegion($region);

        try {
            $util = PhoneNumberUtil::getInstance();
            $parsed = $util->parse($sanitized, $iso);

            return $util->isValidNumber($parsed) ? $parsed : null;
        } catch (NumberParseException) {
            return null;
        }
    }

    /**
     * Validate whether the phone number is valid (globally or within an optional default region).
     */
    public static function isValid(?string $number, string|BackedEnum|null $region = null): bool
    {
        return self::parse($number, $region) !== null;
    }

    /**
     * Normalize a valid phone number to strict E.164 (e.g. '+33210414454'), or null if invalid.
     */
    public static function normalize(?string $number, string|BackedEnum|null $region = null): ?string
    {
        $parsed = self::parse($number, $region);
        if ($parsed === null) {
            return null;
        }

        return PhoneNumberUtil::getInstance()->format($parsed, PhoneNumberFormat::E164);
    }

    /**
     * Format a phone number into 'international' (e.g. '+1 212-555-0199'), 'national', 'e164', or 'rfc3966'.
     */
    public static function format(?string $number, ?string $format = null, string|BackedEnum|null $region = null): ?string
    {
        $parsed = self::parse($number, $region);
        if ($parsed === null) {
            return null;
        }

        $style = strtolower($format ?? (string) config('x-form.phone.format', 'international'));
        $enumFormat = match ($style) {
            'national' => PhoneNumberFormat::NATIONAL,
            'e164' => PhoneNumberFormat::E164,
            'rfc3966' => PhoneNumberFormat::RFC3966,
            default => PhoneNumberFormat::INTERNATIONAL,
        };

        return PhoneNumberUtil::getInstance()->format($parsed, $enumFormat);
    }

    /**
     * Resolve the Country enum for a phone number using libphonenumber's region/area-code inspection.
     * Note: Use only for phone formatting/validation; do not overwrite unrelated address country fields.
     */
    public static function country(?string $number, string|BackedEnum|null $region = null): ?Country
    {
        $parsed = self::parse($number, $region);
        if ($parsed === null) {
            return null;
        }

        $iso = PhoneNumberUtil::getInstance()->getRegionCodeForNumber($parsed);

        return $iso ? Country::tryFrom($iso) : null;
    }

    /**
     * Return the normalized number type string ('mobile', 'fixed', 'fixed_or_mobile', 'toll_free',
     * 'premium', 'shared_cost', 'voip', 'personal', 'pager', 'uan', 'voicemail', 'unknown').
     */
    public static function type(?string $number, string|BackedEnum|null $region = null): ?string
    {
        $parsed = self::parse($number, $region);
        if ($parsed === null) {
            return null;
        }

        return self::mapNumberType(PhoneNumberUtil::getInstance()->getNumberType($parsed));
    }

    /**
     * Return a formatted national example number for the given ISO country code (useful for input placeholders).
     */
    public static function exampleNumber(string|BackedEnum|null $region): ?string
    {
        $iso = self::resolveRegion($region);
        if ($iso === null) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        $example = $util->getExampleNumber($iso);

        return $example ? $util->format($example, PhoneNumberFormat::NATIONAL) : null;
    }

    /**
     * Run the rescue pipeline on a number without a leading '+' or '00' that failed validation for $selectedRegion.
     *
     * Returns:
     *  - ['status' => 'match', 'number' => string, 'e164' => string, 'region' => string] for a single clear region
     *  - ['status' => 'ambiguous', 'regions' => array<int, string>] when multiple regions match
     *  - null when no rescue candidate exists
     *
     * @return array{status: string, number?: string, e164?: string, region?: string, regions?: array<int, string>}|null
     */
    public static function suggest(?string $raw, string|BackedEnum|null $selectedRegion = null): ?array
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || self::hasIllegalCharacters($trimmed)) {
            return null;
        }

        // Only rescue numbers that lacked an explicit international prefix
        if (str_starts_with($trimmed, '+') || str_starts_with($trimmed, '00')) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === null || strlen($digits) < 9 || strlen($digits) > 15) {
            return null;
        }

        // If already valid in selectedRegion, no rescue suggestion is needed
        $iso = self::resolveRegion($selectedRegion);
        if ($iso !== null && self::isValid($trimmed, $iso)) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $parsed = $util->parse('+' . $digits, null);
        } catch (NumberParseException) {
            return null;
        }

        if (! $util->isValidNumber($parsed)) {
            return null;
        }

        $cc = $parsed->getCountryCode();
        $candidates = $cc ? $util->getRegionCodesForCountryCode($cc) : [];
        $validRegions = array_values(array_filter(
            $candidates,
            static fn (string $r): bool => $r !== '001' && $util->isValidNumberForRegion($parsed, $r)
        ));

        if (count($validRegions) === 1) {
            return [
                'status' => 'match',
                'number' => $util->format($parsed, PhoneNumberFormat::INTERNATIONAL),
                'e164' => $util->format($parsed, PhoneNumberFormat::E164),
                'region' => $validRegions[0],
            ];
        }

        if (count($validRegions) > 1) {
            return [
                'status' => 'ambiguous',
                'regions' => $validRegions,
            ];
        }

        $region = $util->getRegionCodeForNumber($parsed);
        if ($region && $region !== '001') {
            return [
                'status' => 'match',
                'number' => $util->format($parsed, PhoneNumberFormat::INTERNATIONAL),
                'e164' => $util->format($parsed, PhoneNumberFormat::E164),
                'region' => $region,
            ];
        }

        return null;
    }

    /**
     * Map libphonenumber PhoneNumberType (enum in v9 or int constant in v8) to a canonical string.
     */
    public static function mapNumberType(PhoneNumberType|int $type): string
    {
        return match ($type) {
            PhoneNumberType::FIXED_LINE => 'fixed',
            PhoneNumberType::MOBILE => 'mobile',
            PhoneNumberType::FIXED_LINE_OR_MOBILE => 'fixed_or_mobile',
            PhoneNumberType::TOLL_FREE => 'toll_free',
            PhoneNumberType::PREMIUM_RATE => 'premium',
            PhoneNumberType::SHARED_COST => 'shared_cost',
            PhoneNumberType::VOIP => 'voip',
            PhoneNumberType::PERSONAL_NUMBER => 'personal',
            PhoneNumberType::PAGER => 'pager',
            PhoneNumberType::UAN => 'uan',
            PhoneNumberType::VOICEMAIL => 'voicemail',
            default => 'unknown',
        };
    }

    private static function resolveRegion(string|BackedEnum|null $region): ?string
    {
        if ($region instanceof BackedEnum) {
            $region = (string) $region->value;
        }

        if ($region === null || trim($region) === '') {
            return null;
        }

        $upper = strtoupper(trim($region));

        return Countries::exists($upper) ? $upper : null;
    }
}
