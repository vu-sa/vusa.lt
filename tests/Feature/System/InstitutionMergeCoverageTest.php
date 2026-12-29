<?php

use App\Actions\Institutions\MergeInstitutions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

pest()->use(RefreshDatabase::class);

test('institution merge accounts for every institution column', function (): void {
    $handled = collect(MergeInstitutions::REPOINT)->map(fn (array $pair): string => implode('.', $pair))
        ->concat(collect(array_keys(MergeInstitutions::PIVOTS))->map(fn (string $table): string => "{$table}.institution_id"))
        ->concat(['cadence_starts.institution_id', 'duties.cadence_institution_id', 'institutions.cadence_institution_id', 'institution_institution_type.institution_id', 'agenda_item_handoffs.institution_id',
            'institution_links.source_institution_id', 'institution_links.target_institution_id',
            'institution_successions.predecessor_id', 'institution_successions.successor_id']);
    $references = collect(Schema::getTableListing(schemaQualified: false))->flatMap(function (string $table): array {
        $columns = collect(Schema::getForeignKeys($table))
            ->where('foreign_table', 'institutions')->pluck('columns')->flatten()
            ->concat(array_filter(Schema::getColumnListing($table), fn (string $column): bool => str_ends_with($column, 'institution_id')));

        return $columns->unique()->map(fn (string $column): string => "{$table}.{$column}")->all();
    });

    expect($references->diff($handled)->values()->all())->toBeEmpty()
        ->and($handled->diff($references)->values()->all())->toBeEmpty();
});
