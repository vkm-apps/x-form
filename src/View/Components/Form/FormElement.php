<?php

namespace VkmApps\XForm\View\Components\Form;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

abstract class FormElement extends Component
{
    public self $component;
    public string $wire = 'wire:model';
    public ?string $uuid = null;
    public ?string $name = null;
    public ?string $model = null;
    public ?string $rule = null;
    public ?string $modifier = null;
    public ?string $prepend = null;
    public ?string $append = null;

    /** @var array<string, int> */
    protected static array $usedUuids = [];

    public static function resetUsedUuids(): void
    {
        self::$usedUuids = [];
    }

    public function __construct()
    {
        $this->component = $this;
        $this->name ??= $this->model;
        $this->rule ??= $this->model ?? $this->name;

        if ($this->model && $this->modifier) {
            $this->modifier = '.' . ltrim($this->modifier, '.');
        }

        if ($this->uuid === null) {
            $baseUuid = ($this->model || $this->name)
                ? md5(($this->model ?? '') . '_' . ($this->name ?? ''))
                : md5(uniqid('xf_', true));

            $count = (self::$usedUuids[$baseUuid] ?? 0) + 1;
            self::$usedUuids[$baseUuid] = $count;

            $this->uuid = $count === 1 ? $baseUuid : "{$baseUuid}_{$count}";
        }
    }

    /**
     * Resolve the wire:model binding directive for standard inputs.
     * Supports:
     * - live="1000" or live="1000ms"
     * - live.1000 or live.300
     * - live
     * - change
     * - blur
     * - default: wire:model
     */
    public function resolveWireModel(\Illuminate\View\ComponentAttributeBag $attributes): ?string
    {
        if (!$this->model) {
            return null;
        }

        // 1. Check for live="1000" or live="300"
        if ($attributes->has('live')) {
            $liveVal = $attributes->get('live');
            if (is_numeric($liveVal)) {
                return "wire:model.live.debounce.{$liveVal}ms=\"{$this->model}\"";
            }
            if (is_string($liveVal) && preg_match('/^\d+ms$/', $liveVal)) {
                return "wire:model.live.debounce.{$liveVal}=\"{$this->model}\"";
            }
        }

        // 2. Check for dot syntax: live.1000, live.300, live.500ms
        foreach ($attributes->whereStartsWith('live.')->getAttributes() as $key => $value) {
            $ms = substr($key, 5);
            if (is_numeric($ms)) {
                return "wire:model.live.debounce.{$ms}ms=\"{$this->model}\"";
            }
            if (preg_match('/^\d+ms$/', $ms)) {
                return "wire:model.live.debounce.{$ms}=\"{$this->model}\"";
            }
        }

        // 3. Simple live
        if ($attributes->has('live')) {
            return "wire:model.live=\"{$this->model}\"";
        }

        // 4. Change
        if ($attributes->has('change')) {
            return "wire:model.live.change=\"{$this->model}\"";
        }

        // 5. Blur
        if ($attributes->has('blur')) {
            return "wire:model.live.blur=\"{$this->model}\"";
        }

        // 6. Default deferred
        return "wire:model=\"{$this->model}\"";
    }

    /**
     * Resolve the wire:model binding directive for choice inputs (checkbox, radio, select).
     * Only 'live' is supported and translates to wire:model.live.change.
     */
    public function resolveChoiceWireModel(\Illuminate\View\ComponentAttributeBag $attributes): ?string
    {
        if (!$this->model) {
            return null;
        }

        if ($attributes->has('live') || $this->hasLiveModifier($attributes)) {
            return "wire:model.live.change=\"{$this->model}\"";
        }

        return "wire:model=\"{$this->model}\"";
    }

    /**
     * Check if any live, change, or blur modifier is present.
     */
    public function hasModifier(\Illuminate\View\ComponentAttributeBag $attributes): bool
    {
        return $attributes->has('live')
            || $attributes->has('change')
            || $attributes->has('blur')
            || $this->hasLiveModifier($attributes);
    }

    /**
     * Check if any live.* dot syntax attribute is present.
     */
    public function hasLiveModifier(\Illuminate\View\ComponentAttributeBag $attributes): bool
    {
        return !empty($attributes->whereStartsWith('live.')->getAttributes());
    }

    /**
     * Strip modifier attributes so they don't leak into rendered HTML elements.
     */
    public function cleanAttributes(\Illuminate\View\ComponentAttributeBag $attributes): \Illuminate\View\ComponentAttributeBag
    {
        return $attributes->whereDoesntStartWith('live')->except(['change', 'blur']);
    }

    /**
     * Whether x-form's loading overlay is enabled globally.
     */
    public function loadingEnabled(): bool
    {
        return (bool) config('x-form.loading.enabled', true);
    }

    /**
     * Resolve the configured loading border animation style.
     */
    public function loadingStyle(): string
    {
        $style = strtolower((string) config('x-form.loading.style', 'beam'));

        return in_array($style, ['prism', 'beam', 'aurora'], true) ? $style : 'beam';
    }

    /**
     * Normalize the flag attribute into base/utility CSS classes, or null when disabled.
     */
    protected function resolveFlagStyle(string|bool|null $flag): ?string
    {
        if ($flag === null || $flag === false || $flag === '' || $flag === 'false' || $flag === '0') {
            return null;
        }

        if ($flag === true || $flag === 'true' || $flag === '1') {
            return 'xf-flag';
        }

        $trimmed = trim($flag);
        $normalized = strtolower($trimmed);

        return match ($normalized) {
            'default' => 'xf-flag',
            'rounded' => 'xf-flag rounded-sm',
            'circular' => 'xf-flag xf-flag--square rounded-full',
            default => str_contains($trimmed, 'xf-flag') ? $trimmed : 'xf-flag ' . $trimmed,
        };
    }

    abstract public function render(): View|Closure|string;
}
