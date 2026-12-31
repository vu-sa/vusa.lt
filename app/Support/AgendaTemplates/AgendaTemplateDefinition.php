<?php

namespace App\Support\AgendaTemplates;

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** @phpstan-type AgendaTemplateSchema array{key: string, label: string, always_private: bool, requires_confirmation: bool, title_hint: string, title_example: string, fields: list<array{key: string, kind: string, required: bool, group: string|null, max_length: int|null, label: string, help: string|null, example: string|null, shared: bool, options: list<array{value: string, label: string, aliases: list<string>}>}>, replaces: list<string>, types: list<AgendaItemType>, default_type: AgendaItemType|null, fixed: array<string, bool>} */
abstract class AgendaTemplateDefinition
{
    abstract protected function template(): AgendaItemTemplate;

    /** @return list<TemplateField> */
    abstract public function fields(): array;

    /** @param array<string, string|null> $data */
    abstract public function title(array $data): ?string;

    /** Whether a link between institutions may send these items on to another body. */
    public function canBePassed(): bool
    {
        return true;
    }

    /** Off where most of the body's items rightly have no template, so counting them says nothing. */
    public function countsPlainItems(): bool
    {
        return true;
    }

    public function passFilterField(): ?string
    {
        return null;
    }

    /**
     * Fields the statistics may group by. Never free text, which can identify a person.
     *
     * @return list<string>
     */
    public function statisticsFields(): array
    {
        return array_column(array_filter($this->fields(), fn (TemplateField $field): bool => $field->required && $field->options !== null), 'key');
    }

    /** @return list<string> */
    public function carriedFields(): array
    {
        return array_column(array_filter($this->fields(), fn (TemplateField $field): bool => $field->required), 'key');
    }

    /**
     * The students' own words the next body may read before it takes the item up.
     *
     * @return list<string>
     */
    public function sharedPositionFields(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function carriedRules(string $prefix): array
    {
        $rules = $this->rules($prefix);
        $fields = $this->carriedFields();
        $rules[$prefix] = ['required', 'array:'.implode(',', $fields)];

        return array_intersect_key($rules, array_flip([$prefix, ...array_map(fn (string $field): string => "{$prefix}.{$field}", $fields)]));
    }

    public function requiresConfirmation(): bool
    {
        return false;
    }

    public function alwaysPrivate(): bool
    {
        return true;
    }

    public function publicTitle(string $locale): string
    {
        $key = $this->template()->value;

        return __("agenda_templates.{$key}.public_title", locale: $locale);
    }

    /** @return list<string> */
    abstract public function replacesStandardFields(): array;

    /** @return list<AgendaItemType> */
    public function types(): array
    {
        return array_values(array_filter(AgendaItemType::cases(), fn (AgendaItemType $type): bool => $type !== AgendaItemType::Break));
    }

    /** The type a new item starts with; null leaves the choice to the editor. */
    public function defaultType(): ?AgendaItemType
    {
        return null;
    }

    /**
     * Item flags the template answers itself, so nobody is asked.
     *
     * @return array<string, bool>
     */
    public function fixedValues(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function rules(string $prefix = 'template_data'): array
    {
        $fields = $this->fields();
        $rules = [$prefix => ['nullable', 'array:'.implode(',', array_column($fields, 'key'))]];

        foreach ($fields as $field) {
            $rules["{$prefix}.{$field->key}"] = [
                $field->required ? 'required' : 'nullable',
                ...($field->options === null ? ['string'] : [Rule::enum($field->options)]),
                ...($field->maxLength === null ? [] : ['max:'.$field->maxLength]),
            ];
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function optionalRules(string $prefix = 'template_data'): array
    {
        $rules = $this->rules($prefix);
        $rules[$prefix][] = 'min:1';

        foreach ($this->fields() as $field) {
            array_unshift($rules["{$prefix}.{$field->key}"], 'exclude_without:'.$prefix);
        }

        return $rules;
    }

    /**
     * Rules for saving only the changed fields. Touching a required field asks for every one still missing.
     *
     * @param  array<array-key, mixed>  $sent
     * @param  array<array-key, mixed>  $stored
     * @return array<string, mixed>
     */
    public function partialRules(array $sent, array $stored, string $prefix = 'template_data'): array
    {
        $rules = $this->optionalRules($prefix);
        $required = array_column(array_filter($this->fields(), fn (TemplateField $field): bool => $field->required), 'key');
        $touchesRequired = array_intersect($required, array_keys($sent)) !== [];

        foreach ($required as $key) {
            if (! $touchesRequired || filled($stored[$key] ?? null)) {
                array_unshift($rules["{$prefix}.{$key}"], 'sometimes');
            }
        }

        return $rules;
    }

    /** @param array<string, string|null> $data */
    public function isFilled(array $data): bool
    {
        return array_all($this->fields(), fn (TemplateField $field): bool => ! $field->required || filled($data[$field->key] ?? null));
    }

    /**
     * @param  array<string, string|null>  $data
     * @return array{written: int, total: int}
     */
    public function groupProgress(string $group, array $data): array
    {
        $fields = array_filter($this->fields(), fn (TemplateField $field): bool => $field->group === $group);

        return [
            'written' => count(array_filter($fields, fn (TemplateField $field): bool => filled($data[$field->key] ?? null))),
            'total' => count($fields),
        ];
    }

    /** @return AgendaTemplateSchema */
    public function schema(): array
    {
        $key = $this->template()->value;
        $fields = [];

        foreach ($this->fields() as $field) {
            $translation = "agenda_templates.{$key}.fields.{$field->key}";
            $options = [];

            foreach ($field->options === null ? [] : $field->options::cases() as $option) {
                $value = (string) $option->value;
                $label = method_exists($option, 'label') ? $option->label() : $value;
                $lithuanianLabel = method_exists($option, 'label') ? $option->label('lt') : $value;
                $aliases = method_exists($option, 'aliases') ? $option->aliases() : [];
                $options[] = [
                    'value' => $value,
                    'label' => Str::ucfirst($label),
                    'aliases' => array_values(array_unique([$lithuanianLabel, ...$aliases])),
                ];
            }

            $fields[] = [
                'key' => $field->key,
                'kind' => $field->kind->value,
                'required' => $field->required,
                'group' => $field->group,
                'max_length' => $field->maxLength,
                'label' => __("{$translation}.label"),
                'help' => Lang::has("{$translation}.help") ? __("{$translation}.help") : null,
                'example' => Lang::has("{$translation}.example") ? __("{$translation}.example") : null,
                'shared' => in_array($field->key, $this->sharedPositionFields(), true),
                'options' => $options,
            ];
        }

        return [
            'key' => $key,
            'label' => $this->template()->label(),
            'always_private' => $this->alwaysPrivate(),
            'requires_confirmation' => $this->requiresConfirmation(),
            'title_hint' => __("agenda_templates.{$key}.title_hint"),
            'title_example' => __("agenda_templates.{$key}.title_example"),
            'fields' => $fields,
            'replaces' => $this->replacesStandardFields(),
            'types' => $this->types(),
            'default_type' => $this->defaultType(),
            'fixed' => $this->fixedValues(),
        ];
    }
}
