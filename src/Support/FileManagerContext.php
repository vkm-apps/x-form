<?php

namespace VkmApps\XForm\Support;

use ReflectionClass;
use VkmApps\XForm\Attributes\FileManager as FileManagerAttribute;

class FileManagerContext
{
    protected bool $enabled = false;
    protected ?string $disk = null;

    /** @var array<string, bool> */
    protected array $renderedDisks = [];

    public function enable(?string $disk = null): void
    {
        $this->enabled = true;

        if ($disk !== null) {
            $this->disk = $disk;
        }
    }

    public function resolveFromObject(object $component): void
    {
        $reflection = new ReflectionClass($component);

        while ($reflection !== false) {
            $attributes = $reflection->getAttributes(FileManagerAttribute::class);

            if ($attributes !== []) {
                /** @var FileManagerAttribute $instance */
                $instance = $attributes[0]->newInstance();
                $this->enable($instance->disk);

                return;
            }

            $reflection = $reflection->getParentClass();
        }
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function disk(): ?string
    {
        return $this->disk;
    }

    public function shouldRenderForDisk(string $disk): bool
    {
        if (isset($this->renderedDisks[$disk])) {
            return false;
        }

        $this->renderedDisks[$disk] = true;

        return true;
    }

    public function resetRenderedDisks(): void
    {
        $this->renderedDisks = [];
    }

    public function reset(): void
    {
        $this->enabled = false;
        $this->disk = null;
        $this->renderedDisks = [];
    }
}
