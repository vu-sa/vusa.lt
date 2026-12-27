<?php

namespace App\Services;

use App\Actions\GetTenantsForUpserts;
use App\Enums\LearningAudienceType;
use App\Models\DutyType;
use App\Models\InstitutionType;
use App\Models\Role;
use App\Models\User;

/** What the "Kam skirta" sheet offers, the same for steps and articles. */
class LearningAudienceOptions
{
    public function __construct(private readonly ModelAuthorizer $authorizer) {}

    /** @return array{audienceTypes: list<string>, canTargetEverywhere: bool, tenants: array<int, mixed>, institutionTypes: list<array{id: int, title: string, parent_id: int|null}>, dutyTypes: list<array{id: int, title: string, parent_id: int|null}>, responsibilities: list<array{id: string, title: string}>} */
    public function for(User $user, string $ability, string $locale): array
    {
        $permission = "learningSteps.{$ability}.padalinys";
        $responsibilities = Role::query()->exceptSuperAdmin()->get()
            ->map(fn (Role $role): array => ['id' => (string) $role->id, 'title' => $role->displayTitle($locale)])->all();
        usort($responsibilities, fn (array $a, array $b): int => $a['title'] <=> $b['title']);

        return [
            'audienceTypes' => array_map(fn (LearningAudienceType $type): string => $type->value,
                array_filter(LearningAudienceType::cases(), fn (LearningAudienceType $type): bool => $type !== LearningAudienceType::Purpose)),
            'canTargetEverywhere' => $this->authorizer->scope($user, $permission)->isAllScope,
            'tenants' => GetTenantsForUpserts::execute($user, $permission, $this->authorizer)->all(),
            'institutionTypes' => self::types(InstitutionType::class, $locale),
            'dutyTypes' => self::types(DutyType::class, $locale),
            'responsibilities' => $responsibilities,
        ];
    }

    /**
     * @param  class-string<InstitutionType|DutyType>  $class
     * @return list<array{id: int, title: string, parent_id: int|null}>
     */
    public static function types(string $class, string $locale): array
    {
        $options = [];
        foreach ($class::query()->get(['id', 'title', 'parent_id']) as $type) {
            $options[] = ['id' => $type->id, 'title' => (string) $type->getTranslation('title', $locale), 'parent_id' => $type->parent_id];
        }

        return $options;
    }
}
