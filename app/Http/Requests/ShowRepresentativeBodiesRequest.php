<?php

namespace App\Http\Requests;

use App\Enums\TenantType;
use App\Http\Requests\Concerns\DropsInvalidOptionalQuery;
use App\Http\Requests\Concerns\NormalizesBooleanFlags;
use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ShowRepresentativeBodiesRequest extends FormRequest
{
    use DropsInvalidOptionalQuery;
    use NormalizesBooleanFlags;

    public const string ALL_UNITS = 'visi';

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanFlags('all');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // A unit's alias, or ALL_UNITS.
            'padalinys' => ['nullable', 'string', 'max:50'],
            // Links from before `padalinys` existed.
            'all' => ['nullable', 'boolean'],
        ];
    }

    /** The unit whose bodies to list, or null for all of them: www opens on all, a unit's own site on that unit. */
    public function unit(Tenant $site): ?Tenant
    {
        $alias = $this->validated('padalinys');
        $all = $this->validated('all');

        if ($alias === self::ALL_UNITS) {
            return null;
        }

        $unit = $alias === null ? null : Tenant::query()
            ->whereIn('type', [TenantType::Pagrindinis, TenantType::Padalinys])
            ->firstWhere('alias', $alias);

        if ($unit !== null) {
            return $unit;
        }

        return ($all ?? $site->isMain()) ? null : $site;
    }
}
