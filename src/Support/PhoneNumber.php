<?php

namespace VkmApps\XForm\Support;

use JsonSerializable;
use Stringable;
use VkmApps\XForm\Enums\Country;

readonly class PhoneNumber implements JsonSerializable, Stringable
{
    public function __construct(
        private string $raw,
        private ?string $defaultRegion = null,
    ) {}

    public static function make(string|self $value, ?string $defaultRegion = null): self
    {
        return $value instanceof self ? $value : new self($value, $defaultRegion);
    }

    public function e164(): string
    {
        return Phone::normalize($this->raw, $this->defaultRegion) ?? trim($this->raw);
    }

    public function international(): string
    {
        return Phone::format($this->raw, 'international', $this->defaultRegion) ?? trim($this->raw);
    }

    public function national(): string
    {
        return Phone::format($this->raw, 'national', $this->defaultRegion) ?? trim($this->raw);
    }

    public function rfc3966(): string
    {
        return Phone::format($this->raw, 'rfc3966', $this->defaultRegion) ?? trim($this->raw);
    }

    public function format(?string $format = null): string
    {
        return Phone::format($this->raw, $format, $this->defaultRegion) ?? trim($this->raw);
    }

    public function country(): ?Country
    {
        return Phone::country($this->raw, $this->defaultRegion);
    }

    public function type(): ?string
    {
        return Phone::type($this->raw, $this->defaultRegion);
    }

    public function flag(): ?string
    {
        return $this->country()?->flag();
    }

    public function isValid(): bool
    {
        return Phone::isValid($this->raw, $this->defaultRegion);
    }

    public function jsonSerialize(): string
    {
        return $this->e164();
    }

    public function __toString(): string
    {
        return $this->international();
    }
}
