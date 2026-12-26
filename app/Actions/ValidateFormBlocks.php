<?php

namespace App\Actions;

use App\Enums\ContentPartEnum;
use App\Models\ContentPart;
use App\Models\Form;
use App\Models\User;
use App\Settings\FormSettings;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ValidateFormBlocks
{
    /** @return array<string, string> */
    public static function errors(array $parts, string $prefix, ?int $contentId, User $user): array
    {
        $parts = array_filter($parts, fn ($part) => is_array($part) && ($part['type'] ?? null) === ContentPartEnum::FORM->value);
        if ($parts === []) {
            return [];
        }

        $stored = $contentId === null ? collect() : ContentPart::query()
            ->where('content_id', $contentId)
            ->where('type', ContentPartEnum::FORM->value)
            ->get(['id', 'options'])
            ->keyBy('id');

        $errors = [];
        $seen = [];
        $changes = [];

        foreach ($parts as $index => $part) {
            $attribute = "{$prefix}.{$index}.options.formId";
            $options = $part['options'] ?? null;
            $formId = is_array($options) ? ($options['formId'] ?? null) : null;

            if (! Str::isUlid($formId)) {
                $errors[$attribute] = __('forms.validation.content.form_unavailable');

                continue;
            }

            $formId = strtolower($formId);
            if (isset($seen[$formId])) {
                $errors[$attribute] = __('forms.validation.content.form_duplicate');

                continue;
            }
            $seen[$formId] = true;

            $id = $part['id'] ?? null;
            $original = is_int($id) || is_string($id) ? $stored->get($id) : null;

            $originalFormId = $original?->options['formId'] ?? null;
            if (! is_string($originalFormId) || strtolower($originalFormId) !== $formId) {
                $changes[$formId] = $attribute;
            }
        }

        if ($changes === []) {
            return $errors;
        }

        $forms = Form::query()->whereKey(array_keys($changes))->with('tenant')->get()->keyBy('id');
        $settings = app(FormSettings::class);

        foreach ($changes as $formId => $attribute) {
            $form = $forms->get($formId);
            if ($form === null || $settings->isSpecialRegistrationForm($formId) || ! $user->can('view', $form)) {
                $errors[$attribute] = __('forms.validation.content.form_unavailable');
            }
        }

        return $errors;
    }

    public static function ensureValid(array $parts, string $prefix, ?int $contentId, User $user): void
    {
        $errors = self::errors($parts, $prefix, $contentId, $user);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
