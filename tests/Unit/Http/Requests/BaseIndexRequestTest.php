<?php

use App\Http\Requests\IndexResourceCategoryRequest;
use App\Http\Requests\IndexTrashRequest;
use App\Http\Requests\IndexUserRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Resolve the form request through the container so it validates like a real request. */
function resolveIndexRequest(string $class, array $query): mixed
{
    app()->instance('request', Request::create('/', 'GET', $query));

    return app($class);
}

test('getFilters includes standalone search parameter', function (): void {
    $request = new IndexUserRequest([
        'search' => 'john',
        'filters' => json_encode(['tenant' => 'vusa']),
    ]);

    $filters = $request->getFilters();

    expect($filters)->toHaveKey('search', 'john')
        ->toHaveKey('tenant', 'vusa');
});

test('getFilters returns only search when no filters provided', function (): void {
    $request = new IndexUserRequest([
        'search' => 'doe',
    ]);

    $filters = $request->getFilters();

    expect($filters)->toHaveKey('search', 'doe');
});

test('getFilters returns empty array when nothing provided', function (): void {
    $request = new IndexUserRequest([]);

    $filters = $request->getFilters();

    expect($filters)->toBeEmpty();
});

test('getFilters ignores empty search string', function (): void {
    $request = new IndexUserRequest([
        'search' => '',
    ]);

    $filters = $request->getFilters();

    expect($filters)->not->toHaveKey('search');
});

test('getFilters ignores filters that are not a JSON object', function (string $filters): void {
    expect((new IndexUserRequest(['filters' => $filters]))->getFilters())->toBe([])
        ->and((new IndexUserRequest(['filters' => $filters, 'search' => 'jonas']))->getFilters())->toBe(['search' => 'jonas']);
})->with(['1', '"tenant"', 'true', 'not json']);

test('reads the API sorting JSON first', function (): void {
    $request = resolveIndexRequest(IndexResourceCategoryRequest::class, [
        'sorting' => json_encode([['id' => 'created_at', 'desc' => true]]),
        'sort' => 'name:asc',
    ]);

    expect($request->getSorting())->toBe([['id' => 'created_at', 'desc' => true]]);
});

test('falls back to the collection URL sort so a bookmarked order holds on first render', function (): void {
    $request = resolveIndexRequest(IndexResourceCategoryRequest::class, ['sort' => 'created_at:desc']);

    expect($request->getSorting())->toBe([['id' => 'created_at', 'desc' => true]]);
});

test('ignores a malformed URL sort', function (string $sort): void {
    $request = resolveIndexRequest(IndexResourceCategoryRequest::class, ['sort' => $sort]);

    expect($request->getSorting())->toBe([['id' => 'name', 'desc' => false]]);
})->with(['name', 'name:sideways', 'name) desc --:asc', 'relevance']);

test('applies a subclass sorting allowlist to the URL sort too', function (): void {
    resolveIndexRequest(IndexTrashRequest::class, ['sort' => 'agendaItems.title:asc']);
})->throws(ValidationException::class);
