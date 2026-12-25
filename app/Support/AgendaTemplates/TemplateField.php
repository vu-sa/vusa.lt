<?php

namespace App\Support\AgendaTemplates;

use App\Enums\TemplateFieldKind;
use BackedEnum;

final readonly class TemplateField
{
    /** @param class-string<BackedEnum>|null $options */
    public function __construct(
        public string $key,
        public TemplateFieldKind $kind,
        public ?string $options = null,
        public bool $required = false,
        public ?string $group = null,
        public ?int $maxLength = null,
    ) {}
}
