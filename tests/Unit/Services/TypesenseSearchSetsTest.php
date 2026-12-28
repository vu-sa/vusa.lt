<?php

use App\Services\Typesense\DocumentRecommendations;
use App\Services\Typesense\TypesenseCollectionConfig;
use App\Services\Typesense\TypesenseCuration;
use App\Services\Typesense\TypesenseSynonyms;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Sleep;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Typesense\Client;

test('global search set names use the Scout environment prefix', function (): void {
    config(['scout.prefix' => 'staging_']);

    expect(TypesenseSynonyms::setName())->toBe('staging_vusa_synonyms')
        ->and(TypesenseCuration::setName())->toBe('staging_vusa_curation');

    config(['scout.prefix' => '']);

    expect(TypesenseSynonyms::setName())->toBe('vusa_synonyms')
        ->and(TypesenseCuration::setName())->toBe('vusa_curation');
});

describe('TypesenseSynonyms::buildSynonymSetItems', function (): void {
    test('includes every configured synonym as an item', function (): void {
        $items = TypesenseSynonyms::buildSynonymSetItems();

        $expected = count(TypesenseSynonyms::MULTI_WAY_SYNONYMS) + count(TypesenseSynonyms::ONE_WAY_SYNONYMS);
        expect($items)->toHaveCount($expected);
    });

    test('multi-way items carry id and synonyms without a root', function (): void {
        $items = collect(TypesenseSynonyms::buildSynonymSetItems());

        $vu = $items->firstWhere('id', 'vu-variants');
        expect($vu)->not->toBeNull()
            ->and($vu)->toHaveKeys(['id', 'synonyms'])
            ->and($vu)->not->toHaveKey('root')
            ->and($vu['synonyms'])->toContain('Vilniaus universitetas');
    });

    test('one-way items carry id, root and synonyms', function (): void {
        $items = collect(TypesenseSynonyms::buildSynonymSetItems());

        $decision = $items->firstWhere('id', 'decision-lt');
        expect($decision)->not->toBeNull()
            ->and($decision)->toHaveKeys(['id', 'root', 'synonyms'])
            ->and($decision['root'])->toBe('decision')
            ->and($decision['synonyms'])->toContain('nutarimas');
    });
});

describe('TypesenseCuration item builders', function (): void {
    test('pinItem builds a rule with an includes entry', function (): void {
        $item = TypesenseCuration::pinItem('pin-1', 'nuostatai', 'doc-42', 2);

        expect($item)->toMatchArray([
            'id' => 'pin-1',
            'rule' => ['query' => 'nuostatai', 'match' => 'exact'],
            'includes' => [['id' => 'doc-42', 'position' => 2]],
        ])->and($item)->not->toHaveKey('excludes');
    });

    test('excludeItem builds a rule with an excludes entry', function (): void {
        $item = TypesenseCuration::excludeItem('hide-1', 'test', 'doc-99');

        expect($item)->toMatchArray([
            'id' => 'hide-1',
            'rule' => ['query' => 'test', 'match' => 'exact'],
            'excludes' => [['id' => 'doc-99']],
        ])->and($item)->not->toHaveKey('includes');
    });
});

test('applying search sets retries rate limits by status and leaves server retries to the client', function (int $status, string $message, int $attempts, int $exitCode): void {
    Sleep::fake();
    $this->mock(DocumentRecommendations::class)->shouldReceive('synchronize')->once();

    $collection = TypesenseCollectionConfig::getAllCollectionNames()[0];
    $requests = 0;
    $client = Mockery::mock(ClientInterface::class);
    $client->shouldReceive('sendRequest')->andReturnUsing(function (RequestInterface $request) use ($collection, $status, $message, &$requests): Response {
        if ($request->getMethod() !== 'PATCH' || $request->getUri()->getPath() !== '/collections/'.$collection) {
            return new Response(200, [], '{}');
        }

        $requests++;

        return $status === 429 && $requests > 1
            ? new Response(200, [], '{}')
            : new Response($status, [], json_encode(['message' => $message], JSON_THROW_ON_ERROR));
    });

    app()->instance(Client::class, new Client([
        'api_key' => 'test',
        'nodes' => [['host' => 'localhost', 'port' => '8108', 'protocol' => 'http']],
        'num_retries' => 1,
        'retry_interval_seconds' => 0,
        'client' => $client,
    ]));

    $this->artisan('typesense:apply-search-config')->assertExitCode($exitCode);

    expect($requests)->toBe($attempts);
    Sleep::assertSleptTimes($status === 429 ? 1 : 0);
})->with([
    '429 with a generic message' => [429, 'Try again later', 2, 0],
    '503 with client retries' => [503, '503 Service Unavailable', 2, 1],
    '404 with 429 in its message' => [404, 'Collection named 429 was not found', 1, 1],
]);
