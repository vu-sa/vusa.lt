<?php

namespace App\Services\Forms;

use App\Actions\GetFormUsages;
use App\Enums\FormOptionSource;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FormOptionResolver;
use App\Services\FormRegistrationVisibilityService;
use App\Services\ModelAuthorizer;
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
     *     close_time: string|null, is_anonymous: bool,
     *     usages: list<array{type: 'page'|'news'|'homepage', id: int, title: string, public_url: string|null, edit_url: string|null}>,
     *     created_at: string, updated_at: string, deleted_at: string|null, registrations_count: int, public_url: string|null,
     *     force_delete_blocked_reason: string|null, tenant: array{id: int, shortname: string},
     *     can: array{view: bool, update: bool, delete: bool, embed: bool}
     * }>
     */
    public static function tableRows(Collection $forms, User $user, FormRegistrationVisibilityService $registrationVisibility): array
    {
        $rows = [];
        $usages = GetFormUsages::execute($forms->pluck('id')->values()->all(), $user);

        foreach ($forms as $form) {
            $isShared = $registrationVisibility->isSharedRegistrationForm($form);
            $registrationsCount = $isShared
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
                'close_time' => $attributes['close_time'] ?? null,
                'is_anonymous' => $form->is_anonymous,
                'usages' => $usages[$form->id],
                'public_url' => $form->isPublished() ? self::publicUrl($form) : null,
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
                    'view' => $canView = $user->can('view', $form),
                    'update' => $user->can('update', $form),
                    'delete' => $user->can('delete', $form),
                    'embed' => $canView && ! $isShared && ! $form->trashed(),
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
     *     close_time: string|null, is_anonymous: bool,
     *     usages: list<array{type: 'page'|'news'|'homepage', id: int, title: string, public_url: string|null, edit_url: string|null}>,
     *     form_fields: list<array{
     *         id: int, form_id: string, label: string, description: string|null, type: string, subtype: string|null,
     *         options: array<array-key, mixed>|null, is_required: bool, order: int, default_value: mixed,
     *         placeholder: string|null, use_model_options: bool, option_source: FormOptionSource|null,
     *         options_model: string|null, options_model_field: string|null, created_at: string|null, updated_at: string|null
     *     }>
     * }
     */
    public static function record(Form $form, User $user): array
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
            'close_time' => $attributes['close_time'] ?? null,
            'is_anonymous' => $form->is_anonymous,
            'usages' => GetFormUsages::execute([$form->id], $user)[$form->id],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'deleted_at' => $attributes['deleted_at'],
            'form_fields' => $fields,
        ];
    }

    /**
     * @return array{
     *     id: string, name: string, description: string|null, is_closed: bool, closed_message: string|null,
     *     form_fields: list<array{
     *         id: int, label: string, description: string|null, placeholder: string|null,
     *         default_value: string|int|float|bool|null, type: string, subtype: string|null, is_required: bool,
     *         option_source: FormOptionSource|null,
     *         options: list<string|int|float|array{value: string|int|float, label: string|int|float|array<string, string|int|float|null>|null}>|null
     *     }>
     * }
     */
    public static function publicDefinition(Form $form, FormOptionResolver $optionResolver, ?string $preselectedInstitutionId = null): array
    {
        $locale = $form->getLocale();
        $closed = $form->isClosed();
        $fields = [];

        if (! $closed) {
            foreach ($form->loadMissing('formFields')->formFields->sortBy(['order', 'id']) as $field) {
                $source = $field->resolvedOptionSource();
                $default = $field->getTranslation('default_value', $locale);

                $fields[] = [
                    'id' => $field->id,
                    'label' => (string) $field->getTranslation('label', $locale),
                    'description' => $field->getTranslation('description', $locale),
                    'placeholder' => $field->getTranslation('placeholder', $locale),
                    'default_value' => is_scalar($default) ? $default : null,
                    'type' => $field->type,
                    'subtype' => $field->subtype,
                    'is_required' => $field->is_required,
                    'option_source' => $source,
                    'options' => $source === null ? self::staticOptions($field) : $optionResolver->optionsFor($form, $field, $preselectedInstitutionId)->values()->all(),
                ];
            }
        }

        return [
            'id' => $form->id,
            'name' => (string) $form->getTranslation('name', $locale),
            'description' => $form->getTranslation('description', $locale),
            'is_closed' => $closed,
            'closed_message' => self::closedMessage($form, $locale),
            'form_fields' => $fields,
        ];
    }

    public static function closedMessage(Form $form, string $locale): ?string
    {
        $message = $form->getTranslation('closed_message', $locale);

        return filled($message) ? (string) $message : null;
    }

    /** @return list<string|int|float|array{value: string|int|float, label: string|int|float|array<string, string|int|float|null>|null}>|null */
    private static function staticOptions(FormField $field): ?array
    {
        if ($field->options === null) {
            return null;
        }

        $options = [];
        foreach ($field->options as $option) {
            if (is_string($option) || is_int($option) || is_float($option)) {
                $options[] = $option;
            } elseif (is_array($option) && (is_string($option['value'] ?? null) || is_int($option['value'] ?? null) || is_float($option['value'] ?? null))) {
                $label = $option['label'] ?? null;
                if (is_array($label)) {
                    $label = array_filter(
                        $label,
                        fn ($value, $locale) => is_string($locale) && ($value === null || is_string($value) || is_int($value) || is_float($value)),
                        ARRAY_FILTER_USE_BOTH,
                    );
                } elseif (! is_string($label) && ! is_int($label) && ! is_float($label)) {
                    $label = null;
                }

                $options[] = ['value' => $option['value'], 'label' => $label];
            }
        }

        return $options;
    }

    /** @return array{canPick: bool, canCreate: bool} */
    public static function blockPermissions(User $user, ModelAuthorizer $authorizer, Tenant $tenant): array
    {
        return [
            'canPick' => $user->can('viewAny', Form::class),
            'canCreate' => $authorizer->scope($user, 'forms.create.padalinys')->allowsTenant($tenant),
        ];
    }

    /** @return array{canPick: bool, canCreate: bool, createTenantIds: list<int>|null} */
    public static function blockCreatePermissions(User $user, ModelAuthorizer $authorizer): array
    {
        $scope = $authorizer->scope($user, 'forms.create.padalinys');
        $tenantIds = $scope->isAllScope ? null : $scope->tenantIds()->map(intval(...))->values()->all();

        return [
            'canPick' => $user->can('viewAny', Form::class),
            'canCreate' => $tenantIds !== [],
            'createTenantIds' => $tenantIds,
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
