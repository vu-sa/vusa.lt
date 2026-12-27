<?php

namespace App\Actions;

use App\Models\Form;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class CreateForm
{
    public const array ATTRIBUTES = [
        'name', 'description', 'path', 'publish_time', 'close_time', 'closed_message', 'is_anonymous',
    ];

    public const array FIELD_ATTRIBUTES = [
        'label', 'description', 'type', 'subtype', 'options', 'is_required',
        'default_value', 'placeholder', 'order', 'use_model_options', 'option_source',
    ];

    public static function execute(array $data): Form
    {
        return DB::transaction(function () use ($data): Form {
            $form = new Form(Arr::only($data, self::ATTRIBUTES));
            $form->tenant()->associate($data['tenant_id']);
            $form->save();

            foreach ($data['form_fields'] ?? [] as $field) {
                $form->formFields()->create(Arr::only($field, self::FIELD_ATTRIBUTES));
            }

            return $form;
        });
    }
}
