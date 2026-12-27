<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;

/** Transitional(archive): remove when the admin client no longer reads is_active. */
trait HasActiveFlag
{
    public function initializeHasActiveFlag(): void
    {
        $this->append('is_active');
    }

    protected function isActive(): Attribute
    {
        return Attribute::get(fn (): bool => ! $this->serializedArchiveState());
    }
}
