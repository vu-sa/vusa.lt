<?php

namespace App\Http\Requests\InstitutionLinks;

use App\Enums\InstitutionRelationKind;
use App\Enums\InstitutionTypeLinkScope;
use App\Models\InstitutionType;
use App\Models\InstitutionTypeLink;
use App\Rules\SoftDeleteRules;
use App\Support\Archive\ArchiveLock;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Links the type in the URL with another type — or with itself, which relates same-type institutions.
 */
class StoreInstitutionTypeLinkRequest extends InstitutionPassesRequest
{
    public function authorize(): bool
    {
        ArchiveLock::authorize($this->route('type'));

        return true;
    }

    public function rules(): array
    {
        return [
            'other_type_id' => ['required', 'integer', SoftDeleteRules::existsOpen('institution_types')],
            'direction' => ['required', Rule::in(['outgoing', 'incoming'])],
            ...$this->passRules(),
            'kind' => ['required', Rule::enum(InstitutionRelationKind::class)],
            'mutual' => ['boolean'],
            'scope' => ['sometimes', Rule::enum(InstitutionTypeLinkScope::class)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && InstitutionTypeLink::query()->where($this->pairKey())->exists()) {
                    $validator->errors()->add('other_type_id', __('Toks tipų ryšys jau yra. Redaguok esamą ryšį.'));
                }
            },
        ];
    }

    /**
     * @return array{source_type_id: int, target_type_id: int, kind: string, mutual: bool, scope: string, passes?: array<string, object>|null}
     */
    public function linkAttributes(): array
    {
        return [
            ...$this->pairKey(),
            'kind' => (string) $this->validated('kind'),
            'mutual' => $this->boolean('mutual'),
            ...$this->passAttributes(),
        ];
    }

    /**
     * Read from input: the after() hook runs before validated() is final.
     *
     * @return array{source_type_id: int, target_type_id: int, scope: string}
     */
    private function pairKey(): array
    {
        /** @var InstitutionType $type */
        $type = $this->route('type');
        $other = (int) $this->input('other_type_id');
        $outgoing = $this->input('direction') === 'outgoing';

        return [
            'source_type_id' => $outgoing ? $type->id : $other,
            'target_type_id' => $outgoing ? $other : $type->id,
            'scope' => (string) $this->input('scope', InstitutionTypeLinkScope::SameTenant->value),
        ];
    }
}
