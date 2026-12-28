<?php

namespace App\Services\Forms;

use App\Actions\GetFormUsages;
use App\Enums\FormOptionSource;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Registration;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FormOptionResolver;
use App\Services\FormRegistrationVisibilityService;
use App\Services\ModelAuthorizer;
use App\Support\LocalizedRouteSlugs;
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
     *         options: list<array{value: string|int|float, label: string}>, is_required: bool, order: int, default_value: mixed,
     *         placeholder: string|null, use_model_options: bool, option_source: FormOptionSource|null,
     *         created_at: string|null, updated_at: string|null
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
                'options' => self::choices($field, $locale),
                'is_required' => $field->is_required,
                'order' => $field->order,
                'default_value' => $field->getTranslation('default_value', $locale),
                'placeholder' => $field->getTranslation('placeholder', $locale),
                'use_model_options' => $field->use_model_options,
                'option_source' => $field->resolvedOptionSource(),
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
     *         options: list<array{value: string|int|float, label: string|array<string, string|null>}>|null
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
                    'options' => $source === null ? self::ownChoices($field) : $optionResolver->optionsFor($form, $field, $preselectedInstitutionId)->values()->all(),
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

    /** @return list<array{value: string|int|float, label: array<string, string|null>}> */
    private static function ownChoices(FormField $field): array
    {
        $choices = [];

        foreach ($field->options ?? [] as $option) {
            if ($option['value'] !== null) {
                $choices[] = ['value' => $option['value'], 'label' => $option['label']];
            }
        }

        return $choices;
    }

    /** @return list<array{value: string|int|float, label: string}> */
    private static function choices(FormField $field, string $locale): array
    {
        return array_map(fn (array $choice): array => [
            'value' => $choice['value'],
            'label' => (string) collect([$choice['label'][$locale] ?? null, ...array_values($choice['label']), $choice['value']])->first(filled(...)),
        ], self::ownChoices($field));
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

    /** @return array{lt: string, en: string} */
    private static function translations(Form $form, string $field): array
    {
        $translations = $form->getTranslations($field);

        return ['lt' => (string) ($translations['lt'] ?? ''), 'en' => (string) ($translations['en'] ?? '')];
    }
}
