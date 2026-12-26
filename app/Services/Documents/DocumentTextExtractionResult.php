<?php

namespace App\Services\Documents;

use App\Models\DocumentContent;

readonly class DocumentTextExtractionResult
{
    public function __construct(
        public DocumentContent $content,
        public bool $textChanged,
        public bool $skipped = false,
    ) {}
}
