<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Concerns\ValidatesContentParts;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Models\News;
use App\Models\Page;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ContentEditorDraftRequest extends FormRequest
{
    use ValidatesContentParts;
    use ValidatesTenantScope;

    private ?int $draftContentId = null;

    public function authorize(): bool
    {
        $kind = $this->route('kind');
        abort_unless(in_array($kind, ['pages', 'news'], true), 404);
        $identity = (string) $this->route('identity');
        abort_unless(preg_match('/^(record-[1-9][0-9]*|new-[0-9a-f-]{36})$/', $identity), 404);
        $model = $kind === 'pages' ? Page::class : News::class;

        if (str_starts_with($identity, 'record-')) {
            $record = $model::findOrFail(substr($identity, 7));
            $this->draftContentId = $record->content_id;

            return $this->user()->can('update', $record);
        }

        return $this->user()->can('create', $model);
    }

    protected function formBlockPartsPath(): string
    {
        return 'snapshot.content.parts';
    }

    protected function formBlockContentId(): ?int
    {
        return $this->draftContentId;
    }

    public function rules(): array
    {
        if ($this->isMethod('GET')) {
            return [];
        }

        $rules = ['revision' => ['required', 'integer', 'min:0']];

        if ($this->isMethod('PUT')) {
            $rules += [
                'snapshot' => ['required', 'array:id,title,permalink,lang,tenant_id,parent_id,is_active,layout,show_table_of_contents,show_title,show_breadcrumbs,highlights,featured_image_media,meta_description,draft,publish_time,short,image_media,tags,other_lang_id,pairing_confirmation,content_version,content'],
                'snapshot.content' => ['nullable', 'array'],
                'snapshot.content.parts' => ['bail', 'nullable', 'array', 'max:100', function (string $attribute, array $parts, Closure $fail): void {
                    if (array_any($parts, fn (mixed $part) => is_array($part) && ($part['type'] ?? null) === 'text-box')) {
                        $fail('forms.validation.content.retired_block')->translate();
                    }
                }],
                ...$this->contentPartUrlRules('snapshot.content.parts'),
                'snapshot.content_version' => ['nullable', 'string', 'max:64'],
                'snapshot.highlights' => ['nullable', 'array', 'max:3'],
                'snapshot.highlights.*' => ['nullable', 'string', 'max:10000'],
            ];
            if (str_starts_with((string) $this->route('identity'), 'new-')) {
                $rules['snapshot.tenant_id'] = ['nullable', 'integer', $this->tenantIdInAuthorizedScope($this->route('kind').'.create.padalinys')];
            }
        }

        return $rules;
    }
}
