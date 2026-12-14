<?php

namespace App\Services\Forms;

use App\Enums\FormOptionSource;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\User;
use App\Services\FormRegistrationVisibilityService;
use App\Settings\FormSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class FormPresenter
{
    /**
     * @param  Collection<int, Form>  $forms
     * @return list<array{
     *     id: string, name: array{lt: string, en: string}, description: array{lt: string, en: string},
     *     tenant_id: int, path: array{lt: string, en: string}, publish_time: string|null,
     *     created_at: string, updated_at: string, deleted_at: string|null, registrations_count: int,
     *     force_delete_blocked_reason: string|null, tenant: array{id: int, shortname: string},
     *     can: array{view: bool, update: bool, delete: bool}
     * }>
     */
    public static function tableRows(Collection $forms, User $user, FormRegistrationVisibilityService $registrationVisibility): array
    {
        $rows = [];

        foreach ($forms as $form) {
            $registrationsCount = $registrationVisibility->isSharedRegistrationForm($form)
                ? $registrationVisibility->count($form, $user)
                : (int) $form->registrations_count;

            $attributes = $form->attributesToArray();
            $rows[] = [
                'id' => $form->id,
                'name' => self::translations($form, 'name'),
                'description' => self::translations($form, 'description'),
                'tenant_id' => $form->tenant_id,
                'path' => self::translations($form, 'path'),
                'publish_time' => $attributes['publish_time'],
                'created_at' => $attributes['created_at'],
                'updated_at' => $attributes['updated_at'],
                'deleted_at' => $attributes['deleted_at'],
                'registrations_count' => $registrationsCount,
                // Appended only on trash rows, so attributesToArray() has already computed it there.
                'force_delete_blocked_reason' => $attributes['force_delete_blocked_reason'] ?? null,
                'tenant' => [
                    'id' => $form->tenant->id,
                    'shortname' => $form->tenant->shortname,
                ],
                'can' => [
                    'view' => $user->can('view', $form),
                    'update' => $user->can('update', $form),
                    'delete' => $user->can('delete', $form),
                ],
            ];
        }

        return $rows;
    }

    /**
     * @param  Builder<Registration>  $registrationQuery
     * @return array{registrations: Collection<int, Registration>, institutions: Collection<int, Institution>}
     */
    public static function registrationPanel(Form $form, Builder $registrationQuery): array
    {
        $registrations = $registrationQuery
            ->with('fieldResponses')
            ->latest()
            ->get();

        $institutions = collect();
        if (app(FormSettings::class)->student_rep_registration_form_id === $form->id) {
            $institutionField = $form->formFields->first(fn (FormField $field) => $field->resolvedOptionSource() === FormOptionSource::Institution);

            if ($institutionField) {
                $institutionIds = $registrations->flatMap(function ($registration) use ($institutionField): array {
                    $institutionId = $registration->fieldResponses->firstWhere('form_field_id', $institutionField->id)?->getValue();

                    return $institutionId ? [$institutionId] : [];
                })->unique();

                $institutions = Institution::whereIn('id', $institutionIds)->get(['id', 'name']);
            }
        }

        return [
            'registrations' => $registrations,
            'institutions' => $institutions,
        ];
    }

    /** @return array{lt: string, en: string} */
    private static function translations(Form $form, string $field): array
    {
        $translations = $form->getTranslations($field);

        return ['lt' => (string) ($translations['lt'] ?? ''), 'en' => (string) ($translations['en'] ?? '')];
    }
}
