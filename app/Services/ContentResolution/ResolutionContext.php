<?php

namespace App\Services\ContentResolution;

use App\Models\Tenant;
use App\Models\User;

/**
 * Everything a resolver needs about *where* it's rendering that isn't in the
 * content part itself: which tenant's page this is, which locale to resolve
 * against, and the subdomain to build public URLs with.
 */
final readonly class ResolutionContext
{
    public function __construct(
        public Tenant $tenant,
        public string $locale,
        public string $subdomain,
        public bool $isPreview = false,
        public ?User $previewUser = null,
    ) {}
}
