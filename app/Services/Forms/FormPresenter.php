<?php

namespace App\Services\Forms;

use App\Enums\FormOptionSource;
use App\Models\Form;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\User;
use App\Services\FormRegistrationVisibilityService;
use App\Settings\FormSettings;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class FormPresenter
{
    /**
     * @param  Collection<int, Form>  $forms
     * @return list<array{
     *     id: string, name: array{lt: string, en: string}, description: array{lt: string, en: string},
     *     tenant_id: int, path: array{lt: string, en: string}, publish_time: string|null,
     *     created_at: string, updated_at: string, deleted_at: string|null, registrations_count: int, public_url: string|null,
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
                'public_url' => $form->trashed() || $form->publish_time?->isFuture() ? null : self::publicUrl($form),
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
     * Public URL of the registration form, in Lithuanian when the current locale has no path of its own.
     */
    public static function publicUrl(Form $form): ?string
    {
        $locale = app()->getLocale();
        $path = $form->getTranslation('path', $locale, false);

        if (blank($path)) {
            $locale = 'lt';
            $path = $form->getTranslation('path', $locale, false);
        }

        if (blank($path)) {
            return null;
        }

        return LocalizedRouteSlugs::route('registrationPage', ['registrationForm' => $path], $locale);
    }

    /**
     * @return array{
     *     id: string, name: string, description: string|null, tenant_id: int, path: string|null,
     *     publish_time: string|null, created_at: string|null, updated_at: string|null, deleted_at: string|null,
     *     form_fields: list<array{
     *         id: int, form_id: string, label: string, description: string|null, type: string, subtype: string|null,
     *         options: array<array-key, mixed>|null, is_required: bool, order: int, default_value: mixed,
     *         placeholder: string|null, use_model_options: bool, option_source: FormOptionSource|null,
     *         options_model: string|null, options_model_field: string|null, created_at: string|null, updated_at: string|null
     *     }>
     * }
     */
    public static function record(Form $form): array
    {
        $locale = app()->getLocale();
        $attributes = $form->attributesToArray();
        $fields = [];

        foreach ($form->formFields as $field) {
            $fieldAttributes = $field->attributesToArray();
            $fields[] = [
                'id' => $field->id,
                'form_id' => $field->form_id,
                'label' => (string) $field->getTranslation('label', $locale),
                'description' => $field->getTranslation('description', $locale),
                'type' => $field->type,
                'subtype' => $field->subtype,
                'options' => $field->options,
                'is_required' => $field->is_required,
                'order' => $field->order,
                'default_value' => $field->getTranslation('default_value', $locale),
                'placeholder' => $field->getTranslation('placeholder', $locale),
                'use_model_options' => $field->use_model_options,
                'option_source' => $field->resolvedOptionSource(),
                'options_model' => $field->options_model,
                'options_model_field' => $field->options_model_field,
                'created_at' => $fieldAttributes['created_at'],
                'updated_at' => $fieldAttributes['updated_at'],
            ];
        }

        return [
            'id' => $form->id,
            'name' => (string) $form->getTranslation('name', $locale),
            'description' => $form->getTranslation('description', $locale),
            'tenant_id' => $form->tenant_id,
            'path' => $form->getTranslation('path', $locale),
            'publish_time' => $attributes['publish_time'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'deleted_at' => $attributes['deleted_at'],
            'form_fields' => $fields,
        ];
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
            $institutionField = $form->optionSourceField(FormOptionSource::Institution);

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
