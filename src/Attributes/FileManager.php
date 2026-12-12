<?php

namespace VkmApps\XForm\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class FileManager
{
    public function __construct(
        public ?string $disk = null,
    ) {}
}
