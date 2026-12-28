<?php

namespace App\Services\Forms;

use App\Enums\FormOptionSource;
use App\Http\Requests\ShowFormRequest;
use App\Models\FieldResponse;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One page of the registrations a viewer may see, searched and sorted by the answers. */
final class FormRegistrationsPresenter
{
    /**
     * @param  Builder<Registration>  $visible
     * @return array{
     *     total: int, latest_at: string|null,
     *     rows: list<array{id: int, created_at: string, answers: array<int, mixed>}>,
     *     matching: int, page: int, per_page: int, search: string, sort: array{id: string, desc: bool},
     *     filters: array<int|string, list<string>>,
     *     institutions: list<array{id: string, name: string}>
     * }
     */
    public static function panel(Form $form, Builder $visible, ShowFormRequest $request): array
    {
        $search = trim((string) $request->validated('search'));
        $filters = array_intersect_key($request->answerFilters(), $form->formFields->keyBy('id')->all());
        $sort = $request->order();
        $perPage = $request->getPerPage();

        $matches = self::matching(clone $visible, $search, $filters);
        $matching = (clone $matches)->count();
        $page = min(max(1, (int) $request->validated('page')), max(1, (int) ceil($matching / $perPage)));

        $rows = [];
        foreach (self::sorted($matches, $form, $sort)->with('fieldResponses')->forPage($page, $perPage)->get() as $registration) {
            $rows[] = [
                'id' => $registration->id,
                'created_at' => (string) $registration->created_at->toISOString(),
                'answers' => $registration->fieldResponses
                    ->mapWithKeys(fn (FieldResponse $response): array => [$response->form_field_id => $response->getValue()])->all(),
            ];
        }

        return [
            'total' => (clone $visible)->count(),
            'latest_at' => (clone $visible)->latest()->first(['id', 'created_at'])?->created_at->toISOString(),
            'rows' => $rows,
            'matching' => $matching,
            'page' => $page,
            'per_page' => $perPage,
            'search' => $search,
            'sort' => $sort,
            'filters' => $filters,
            'institutions' => self::institutions($form, $visible),
        ];
    }

    /**
     * @param  Builder<Registration>  $query
     * @param  array<int|string, list<string>>  $filters
     * @return Builder<Registration>
     */
    private static function matching(Builder $query, string $search, array $filters): Builder
    {
        foreach ($filters as $fieldId => $values) {
            $query->whereHas('fieldResponses', fn (Builder $responses) => $responses
                ->where('form_field_id', $fieldId)
                ->whereIn('response->value', $values));
        }

        if ($search !== '') {
            $term = '%'.str_replace(['|', '%', '_'], ['||', '|%', '|_'], mb_strtolower($search)).'%';
            $query->where(fn (Builder $found) => $found
                ->whereHas('fieldResponses', fn (Builder $responses) => $responses
                    ->whereRaw(self::answerSql($responses)." LIKE ? ESCAPE '|'", [$term]))
                ->orWhere('registrations.id', $search));
        }

        return $query;
    }

    /**
     * @param  Builder<Registration>  $query
     * @param  array{id: string, desc: bool}  $sort
     * @return Builder<Registration>
     */
    private static function sorted(Builder $query, Form $form, array $sort): Builder
    {
        $direction = $sort['desc'] ? 'desc' : 'asc';
        $field = $form->formFields->first(fn (FormField $field): bool => (string) $field->id === $sort['id']);

        if ($field !== null) {
            $answer = FieldResponse::query()
                ->whereColumn('registration_id', 'registrations.id')
                ->where('form_field_id', $field->id)
                ->limit(1);
            $sql = self::answerSql($answer);
            $query->orderBy($answer->selectRaw($field->type === 'number' ? "CAST({$sql} AS DECIMAL(20, 4))" : $sql), $direction);
        } elseif ($sort['id'] === 'created_at') {
            $query->orderBy('registrations.created_at', $direction);
        }

        return $query->orderBy('registrations.id', $direction);
    }

    /**
     * The JSON column is `utf8mb4_bin`, so without lowercasing search and order would be case-sensitive.
     *
     * @param  Builder<FieldResponse>|Builder<Model>  $query
     */
    private static function answerSql(Builder $query): string
    {
        return 'LOWER('.$query->getQuery()->getGrammar()->wrap('response->value').')';
    }

    /**
     * Every institution chosen in the visible registrations, not only on this page: they are the filter's options.
     *
     * @param  Builder<Registration>  $visible
     * @return list<array{id: string, name: string}>
     */
    private static function institutions(Form $form, Builder $visible): array
    {
        $fieldIds = $form->formFields
            ->filter(fn (FormField $field): bool => $field->resolvedOptionSource() === FormOptionSource::Institution)
            ->modelKeys();

        if ($fieldIds === []) {
            return [];
        }

        $chosen = FieldResponse::query()
            ->whereIn('form_field_id', $fieldIds)
            ->whereIn('registration_id', (clone $visible)->select('registrations.id'))
            ->select('response->value as institution_id')
            ->distinct()
            ->pluck('institution_id')
            ->filter();

        $institutions = [];
        foreach (Institution::query()->whereKey($chosen)->get(['id', 'name']) as $institution) {
            $institutions[] = ['id' => (string) $institution->id, 'name' => (string) $institution->name];
        }

        return $institutions;
    }
}
