<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[\Override]
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->makeHidden([
                'roles',
                'tenants',
                'authored_comments_count',
                'institution_check_ins_count',
                'created_problems_with_trashed_count',
                'has_unended_term',
            ])->toArray(),
            'is_former' => (int) $this->resource->getAttribute('duties_count') > 0
                && ! (bool) $this->resource->getAttribute('has_unended_term'),
            'can_update_identity' => (bool) $request->user()?->can('updateIdentity', $this->resource),
            ...($request->user()?->isSuperAdmin() ? ['last_action' => $this->resource->last_action?->toISOString()] : []),
        ];
    }
}
