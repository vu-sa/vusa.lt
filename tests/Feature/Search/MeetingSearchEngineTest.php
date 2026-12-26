<?php

use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Typesense\Client;
use Typesense\Exceptions\ObjectNotFound;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    usesTypesense();
    $this->meeting = Meeting::factory()->create();
    $this->meeting->institutions()->attach(Institution::factory()->for(Tenant::query()->firstOrFail())->create());
});

test('indexes the committed state of a meeting\'s items and evicts the ones deleted meanwhile', function (): void {
    $items = AgendaItem::factory()->count(3)->for($this->meeting)->create()->each->fresh();
    $items->searchableSync();
    $documents = app(Client::class)->collections[$items->first()->searchableAs()]->documents;

    DB::table('agenda_items')->where('id', $items[0]->id)->update(['title' => json_encode(['lt' => 'Changed after loading'])]);
    DB::table('agenda_items')->where('id', $items[1]->id)->delete();

    $items->first()->searchableUsing()->update($items);

    expect($documents[(string) $items[0]->id]->retrieve()['title'])->toBe('Changed after loading')
        ->and($documents[(string) $items[2]->id]->retrieve()['id'])->toBe((string) $items[2]->id)
        ->and(fn () => $documents[(string) $items[1]->id]->retrieve())->toThrow(ObjectNotFound::class);
});

test('indexing more items of one meeting takes no more queries', function (): void {
    $items = AgendaItem::factory()->count(4)->for($this->meeting)->create();
    $queries = function ($models): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $models->first()->searchableUsing()->update($models);

        return count(DB::getQueryLog());
    };

    $queries($items);

    expect($queries($items))->toBe($queries($items->take(1)));
});
