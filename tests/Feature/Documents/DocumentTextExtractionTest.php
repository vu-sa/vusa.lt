<?php

use App\Enums\DocumentContentStatus;
use App\Enums\DocumentStatus;
use App\Enums\SharepointConfigEnum;
use App\Enums\SharepointDownloadResult;
use App\Exceptions\PdfTextExtractorUnavailableException;
use App\Exceptions\SharepointThrottledException;
use App\Jobs\ExtractDocumentTextJob;
use App\Jobs\RefreshDocumentThumbnailJob;
use App\Jobs\SyncDocumentFromSharePointJob;
use App\Models\Document;
use App\Models\DocumentContent;
use App\Models\Institution;
use App\Models\KnowledgeItem;
use App\Models\Tenant;
use App\Services\Documents\DocumentPreviewService;
use App\Services\Documents\DocumentTextService;
use App\Services\Documents\ThumbnailStore;
use App\Services\Media\PdfTextExtractor;
use App\Services\Sharepoint\DocumentSharepointSyncService;
use App\Services\Sharepoint\SharepointGraphService;
use App\Services\Typesense\SearchProfiles;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\StreamDecoratorTrait;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Bus\PendingBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;
use Microsoft\Graph\Core\GraphClientFactory;
use Microsoft\Graph\Generated\Models\DriveItem;
use Microsoft\Graph\Generated\Models\Thumbnail;
use Microsoft\Graph\Generated\Models\ThumbnailSet;
use Microsoft\Graph\GraphServiceClient;
use Microsoft\Kiota\Abstractions\Authentication\AnonymousAuthenticationProvider;
use Microsoft\Kiota\Http\GuzzleRequestAdapter;
use Psr\Http\Message\StreamInterface;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->institution = Institution::factory()->for(Tenant::query()->first())->create();
});

afterEach(function (): void {
    Mockery::close();
});

/**
 * Build a structurally valid minimal PDF 1.4 document as a string (no binary fixtures needed).
 * Pass empty string for an image-only / blank page with no text layer.
 */
function makeMinimalPdf(string $text = ''): string
{
    $objects = [];

    if ($text === '') {
        $stream = "q 1 0 0 1 0 0 cm Q\n";
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>';
        $objects[4] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
    } else {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 6 Tf 72 720 Td ({$escaped}) Tj ET\n";
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
    }

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    foreach ($objects as $number => $body) {
        $offsets[$number] = strlen($pdf);
        $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $count = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

    return $pdf;
}

function makeTextDriveItem(
    string $id,
    string $name = 'protokolas.pdf',
    ?string $cTag = 'c:{11111111-1111-1111-1111-111111111111},1',
    ?int $size = 4096,
): DriveItem {
    $item = new DriveItem;
    $item->setId($id);
    $item->setName($name);
    $item->setCTag($cTag);
    $item->setSize($size);

    return $item;
}

function mockDocumentTextService(SharepointGraphService $graph, ?PdfTextExtractor $extractor = null): DocumentTextService
{
    $service = Mockery::mock(DocumentTextService::class, [$extractor ?? new PdfTextExtractor])
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $service->shouldReceive('makeGraphService')->andReturn($graph);

    return $service;
}

/**
 * Build a real SharepointGraphService wired to the vendored Graph SDK & Guzzle middleware
 * stack with a MockHandler so ContentRequestBuilder, query parameters and 429 handling are
 * exercised without mocks hiding SDK signatures.
 *
 * @param  list<Response|Throwable>  $responses
 * @param  array<int, array<string, mixed>>  $history
 */
function makeGraphServiceWithMockResponses(array $responses, array &$history): SharepointGraphService
{
    $mockHandler = new MockHandler($responses);
    $stack = GraphClientFactory::getDefaultHandlerStack($mockHandler);
    $stack->push(Middleware::history($history));

    $guzzle = GraphClientFactory::createWithMiddleware($stack);
    $adapter = new GuzzleRequestAdapter(new AnonymousAuthenticationProvider, guzzleClient: $guzzle);
    $client = GraphServiceClient::createWithRequestAdapter($adapter);

    return new class($client) extends SharepointGraphService
    {
        public function __construct(GraphServiceClient $client)
        {
            $this->graph = $client;
            $this->graphApiBaseUrl = SharepointConfigEnum::API_BASE_URL->label();
            $this->siteId = 'test-site';
            $this->driveId = 'test-drive';
            $this->listId = 'test-list';
        }
    };
}

function installRecordingTypesenseEngine(): object
{
    $engine = new class extends NullEngine
    {
        /** @var list<array{string, string, string}> */
        public array $writes = [];

        public function update($models): void
        {
            foreach ($models as $model) {
                $this->writes[] = ['update', $model->searchableAs(), (string) $model->getScoutKey()];
            }
        }

        public function delete($models): void
        {
            foreach ($models as $model) {
                $this->writes[] = ['delete', $model->searchableAs(), (string) $model->getScoutKey()];
            }
        }
    };

    $manager = app(EngineManager::class);
    $manager->extend('typesense', fn () => $engine);
    $manager->forgetEngines();

    return $engine;
}

function sampleLongText(): string
{
    return 'Vilnius University Students Representation senate resolution adopted during the autumn session on academic quality.';
}

describe('PdfTextExtractor', function (): void {
    test('extracts squished text from a minimal PDF string and removes temp files', function (): void {
        $path = tempnam(sys_get_temp_dir(), 'test-pdf-');
        file_put_contents($path, makeMinimalPdf(sampleLongText()));
        $before = glob(sys_get_temp_dir().'/pdf-text-*') ?: [];

        try {
            $extracted = (new PdfTextExtractor)->extract($path);
        } finally {
            @unlink($path);
        }

        $after = glob(sys_get_temp_dir().'/pdf-text-*') ?: [];

        expect($extracted)->toBe(sampleLongText())
            ->and(array_diff($after, $before))->toBeEmpty();
    });

    test('returns an empty string for an image-only PDF with no text layer', function (): void {
        $path = tempnam(sys_get_temp_dir(), 'test-pdf-empty-');
        file_put_contents($path, makeMinimalPdf());

        try {
            $extracted = (new PdfTextExtractor)->extract($path);
        } finally {
            @unlink($path);
        }

        expect($extracted)->toBeEmpty();
    });

    test('throws PdfTextExtractorUnavailableException when pdftotext is missing', function (): void {
        $extractor = new class extends PdfTextExtractor
        {
            protected function executable(): ?string
            {
                return null;
            }
        };

        $path = tempnam(sys_get_temp_dir(), 'test-pdf-missing-');
        file_put_contents($path, makeMinimalPdf(sampleLongText()));

        try {
            expect(fn () => $extractor->extract($path))
                ->toThrow(PdfTextExtractorUnavailableException::class);
        } finally {
            @unlink($path);
        }
    });

    test('squishes whitespace, strips control bytes and cuts at 100 000 multibyte UTF-8 characters', function (): void {
        $extractor = new class extends PdfTextExtractor
        {
            protected function executable(): ?string
            {
                return '/usr/bin/pdftotext';
            }
        };

        Process::fake([
            '*' => function (PendingProcess $process) {
                $outputPath = $process->command[5];
                // 100 050 Lithuanian characters plus form feeds and invalid UTF-8 bytes.
                file_put_contents($outputPath, "\x0C  ".str_repeat('ą', 100_050)."\xFF\xFE\n");

                return Process::result();
            },
        ]);

        $path = tempnam(sys_get_temp_dir(), 'test-pdf-long-');
        file_put_contents($path, makeMinimalPdf('placeholder'));

        try {
            $extracted = $extractor->extract($path);
        } finally {
            @unlink($path);
        }

        expect(mb_check_encoding($extracted, 'UTF-8'))->toBeTrue()
            ->and(mb_strlen($extracted, 'UTF-8'))->toBe(PdfTextExtractor::MAX_CHARACTERS)
            ->and($extracted)->toBe(str_repeat('ą', PdfTextExtractor::MAX_CHARACTERS));
    });
});

describe('SharepointGraphService::downloadDriveItemToFile', function (): void {
    test('streams bytes to disk and passes format=pdf when requested', function (): void {
        $pdf = makeMinimalPdf(sampleLongText());
        $history = [];
        $graph = makeGraphServiceWithMockResponses([
            new Response(200, ['Content-Type' => 'application/pdf'], $pdf),
        ], $history);

        $dest = tempnam(sys_get_temp_dir(), 'sp-dl-');

        try {
            $result = $graph->downloadDriveItemToFile('item-1', $dest, 1024 * 1024, asPdf: true);

            expect($result)->toBe(SharepointDownloadResult::Downloaded)
                ->and(file_get_contents($dest))->toBe($pdf)
                ->and($history)->toHaveCount(1)
                ->and((string) $history[0]['request']->getUri())
                ->toContain('/drives/test-drive/items/item-1/content?')
                ->toContain('format=pdf');
        } finally {
            @unlink($dest);
        }
    });

    test('refuses a stream exceeding maxBytes without truncating and deletes the partial file', function (): void {
        $unknownSizeStream = new class(Utils::streamFor(str_repeat('X', 200))) implements StreamInterface
        {
            use StreamDecoratorTrait;

            public function getSize(): ?int
            {
                return null;
            }
        };

        $history = [];
        $graph = makeGraphServiceWithMockResponses([
            new Response(200, ['Content-Type' => 'application/pdf'], $unknownSizeStream),
        ], $history);

        $dest = tempnam(sys_get_temp_dir(), 'sp-oversize-');

        $result = $graph->downloadDriveItemToFile('item-big', $dest, maxBytes: 100);

        expect($result)->toBe(SharepointDownloadResult::TooLarge)
            ->and(file_exists($dest))->toBeFalse();
    });

    test('throws SharepointThrottledException honouring Retry-After on HTTP 429', function (): void {
        $history = [];
        $graph = makeGraphServiceWithMockResponses([
            new Response(429, ['Retry-After' => '45', 'Content-Type' => 'application/json'], '{"error":{"code":"activityLimitReached","message":"Throttled"}}'),
        ], $history);

        $dest = tempnam(sys_get_temp_dir(), 'sp-429-');

        try {
            $thrown = null;

            try {
                $graph->downloadDriveItemToFile('item-429', $dest, 1024);
            } catch (SharepointThrottledException $e) {
                $thrown = $e;
            }

            expect($thrown)->toBeInstanceOf(SharepointThrottledException::class)
                ->and($thrown->retryAfterSeconds)->toBe(45)
                ->and($history)->toHaveCount(1);
        } finally {
            @unlink($dest);
        }
    });

    test('propagates network errors so the queue can retry', function (): void {
        $history = [];
        $graph = makeGraphServiceWithMockResponses([
            new ConnectException('Connection timed out', new Request('GET', 'https://graph.microsoft.com/v1.0/drives/test-drive/items/item-net/content')),
        ], $history);

        $dest = tempnam(sys_get_temp_dir(), 'sp-net-');

        try {
            expect(fn () => $graph->downloadDriveItemToFile('item-net', $dest, 1024))
                ->toThrow(ConnectException::class);
        } finally {
            @unlink($dest);
        }
    });
});

describe('DocumentTextService and search payload', function (): void {
    test('extracts PDF text, stores DocumentContent and indexes body and locale search_text', function (): void {
        $text = sampleLongText();
        $document = Document::factory()->for($this->institution)->create([
            'name' => 'nutarimas.pdf',
            'language' => 'Lietuvių',
            'sharepoint_drive_item_id' => 'drive-1',
        ]);

        // Without extracted content yet, body must still be present as an empty string.
        expect($document->toSearchableArray()['body'])->toBe('');

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemById')->once()->with('drive-1')
            ->andReturn(makeTextDriveItem('drive-1', 'nutarimas.pdf', 'c:{ctag-1},1', 1200));
        $graph->shouldReceive('downloadDriveItemToFile')->once()
            ->with('drive-1', Mockery::type('string'), DocumentTextService::MAX_BYTES, false)
            ->andReturnUsing(function (string $id, string $path) use ($text): SharepointDownloadResult {
                file_put_contents($path, makeMinimalPdf($text));

                return SharepointDownloadResult::Downloaded;
            });

        $result = mockDocumentTextService($graph)->extract($document);

        expect($result->textChanged)->toBeTrue()
            ->and($result->skipped)->toBeFalse()
            ->and($result->content->status)->toBe(DocumentContentStatus::Extracted)
            ->and($result->content->text)->toBe($text)
            ->and($result->content->source_ctag)->toBe('c:{ctag-1},1')
            ->and($result->content->extracted_at)->not->toBeNull()
            ->and($result->content->error)->toBeNull();

        $searchable = $document->fresh()->toSearchableArray();

        expect($searchable['body'])->toBe($text)
            ->and($searchable['search_text_lt'])->toContain($text)
            ->and($searchable['search_text_en'])->toBe('');

        // English document puts text in search_text_en; unknown language falls back to search_text_lt.
        $englishDoc = Document::factory()->for($this->institution)->create(['language' => 'English']);
        DocumentContent::factory()->for($englishDoc)->create(['text' => $text]);
        expect($englishDoc->fresh()->toSearchableArray())
            ->toHaveKey('body', $text)
            ->and($englishDoc->fresh()->toSearchableArray()['search_text_en'])->toContain($text)
            ->and($englishDoc->fresh()->toSearchableArray()['search_text_lt'])->toBe('');

        $unknownLangDoc = Document::factory()->for($this->institution)->create(['language' => null]);
        DocumentContent::factory()->for($unknownLangDoc)->create(['text' => $text]);
        expect($unknownLangDoc->fresh()->toSearchableArray()['search_text_lt'])->toContain($text)
            ->and($unknownLangDoc->fresh()->toSearchableArray()['search_text_en'])->toBe('');
    });

    test('skips download when source_ctag matches a final status, but retries failed and obeys force', function (): void {
        $document = Document::factory()->for($this->institution)->create([
            'name' => 'protokolas.pdf',
            'sharepoint_drive_item_id' => 'drive-skip',
        ]);
        DocumentContent::factory()->for($document)->create([
            'status' => DocumentContentStatus::Extracted,
            'source_ctag' => 'c:{same},1',
            'text' => sampleLongText(),
        ]);

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemById')->once()->with('drive-skip')
            ->andReturn(makeTextDriveItem('drive-skip', 'protokolas.pdf', 'c:{same},1', 1000));
        $graph->shouldNotReceive('downloadDriveItemToFile');

        $skipped = mockDocumentTextService($graph)->extract($document);

        expect($skipped->skipped)->toBeTrue()
            ->and($skipped->textChanged)->toBeFalse();

        // A failed row with the same cTag must be retried.
        $document->content()->update(['status' => DocumentContentStatus::Failed->value, 'text' => null, 'error' => 'Temporary glitch']);

        $retryGraph = Mockery::mock(SharepointGraphService::class);
        $retryGraph->shouldReceive('getDriveItemById')->once()->with('drive-skip')
            ->andReturn(makeTextDriveItem('drive-skip', 'protokolas.pdf', 'c:{same},1', 1000));
        $retryGraph->shouldReceive('downloadDriveItemToFile')->once()
            ->andReturnUsing(function (string $id, string $path): SharepointDownloadResult {
                file_put_contents($path, makeMinimalPdf(sampleLongText()));

                return SharepointDownloadResult::Downloaded;
            });

        $retried = mockDocumentTextService($retryGraph)->extract($document);

        expect($retried->skipped)->toBeFalse()
            ->and($retried->content->status)->toBe(DocumentContentStatus::Extracted)
            ->and($retried->content->error)->toBeNull();
    });

    test('marks image-only PDF as no_text and clears old text when a changed file loses its text layer', function (): void {
        $document = Document::factory()->for($this->institution)->create([
            'name' => 'skenuotas.pdf',
            'sharepoint_drive_item_id' => 'drive-scan',
        ]);
        DocumentContent::factory()->for($document)->create([
            'status' => DocumentContentStatus::Extracted,
            'source_ctag' => 'c:{old},1',
            'text' => sampleLongText(),
        ]);

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemById')->once()->with('drive-scan')
            ->andReturn(makeTextDriveItem('drive-scan', 'skenuotas.pdf', 'c:{new},2', 5000));
        $graph->shouldReceive('downloadDriveItemToFile')->once()
            ->andReturnUsing(function (string $id, string $path): SharepointDownloadResult {
                file_put_contents($path, makeMinimalPdf());

                return SharepointDownloadResult::Downloaded;
            });

        $result = mockDocumentTextService($graph)->extract($document);

        expect($result->content->status)->toBe(DocumentContentStatus::NoText)
            ->and($result->content->text)->toBeNull()
            ->and($result->content->source_ctag)->toBe('c:{new},2')
            ->and($result->textChanged)->toBeTrue()
            ->and($document->fresh()->toSearchableArray()['body'])->toBe('');
    });

    test('rejects oversized files before downloading or extracting', function (): void {
        $document = Document::factory()->for($this->institution)->create([
            'name' => 'didelis.pdf',
            'sharepoint_drive_item_id' => 'drive-huge',
        ]);

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemById')->once()->with('drive-huge')
            ->andReturn(makeTextDriveItem('drive-huge', 'didelis.pdf', 'c:{huge},1', DocumentTextService::MAX_BYTES + 1));
        $graph->shouldNotReceive('downloadDriveItemToFile');

        $extractor = Mockery::mock(PdfTextExtractor::class);
        $extractor->shouldNotReceive('extract');

        $result = mockDocumentTextService($graph, $extractor)->extract($document);

        expect($result->content->status)->toBe(DocumentContentStatus::TooLarge)
            ->and($result->content->text)->toBeNull();
    });

    test('converts Office documents via Graph PDF conversion and marks unsupported files without downloading', function (): void {
        $docx = Document::factory()->for($this->institution)->create([
            'name' => 'tvarka.docx',
            'sharepoint_drive_item_id' => 'drive-docx',
        ]);

        $docxGraph = Mockery::mock(SharepointGraphService::class);
        $docxGraph->shouldReceive('getDriveItemById')->once()->with('drive-docx')
            ->andReturn(makeTextDriveItem('drive-docx', 'tvarka.docx', 'c:{docx},1', 2048));
        $docxGraph->shouldReceive('downloadDriveItemToFile')->once()
            ->with('drive-docx', Mockery::type('string'), DocumentTextService::MAX_BYTES, true)
            ->andReturnUsing(function (string $id, string $path): SharepointDownloadResult {
                file_put_contents($path, makeMinimalPdf(sampleLongText()));

                return SharepointDownloadResult::Downloaded;
            });

        $docxResult = mockDocumentTextService($docxGraph)->extract($docx);

        expect($docxResult->content->status)->toBe(DocumentContentStatus::Extracted)
            ->and($docxResult->content->text)->toBe(sampleLongText());

        $shortcut = Document::factory()->for($this->institution)->create([
            'name' => 'nuoroda.url',
            'sharepoint_drive_item_id' => 'drive-url',
        ]);

        $urlGraph = Mockery::mock(SharepointGraphService::class);
        $urlGraph->shouldReceive('getDriveItemById')->once()->with('drive-url')
            ->andReturn(makeTextDriveItem('drive-url', 'nuoroda.url', 'c:{url},1', 120));
        $urlGraph->shouldNotReceive('downloadDriveItemToFile');

        $urlResult = mockDocumentTextService($urlGraph)->extract($shortcut);

        expect($urlResult->content->status)->toBe(DocumentContentStatus::Unsupported)
            ->and($urlResult->content->text)->toBeNull();
    });

    test('missing pdftotext binary throws and is recorded as failed, never no_text, with no leftover temp file', function (): void {
        $document = Document::factory()->for($this->institution)->create([
            'name' => 'protokolas.pdf',
            'sharepoint_drive_item_id' => 'drive-no-bin',
        ]);

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemById')->once()->with('drive-no-bin')
            ->andReturn(makeTextDriveItem('drive-no-bin', 'protokolas.pdf', 'c:{nobin},1', 512));

        $createdTempPath = null;
        $graph->shouldReceive('downloadDriveItemToFile')->once()
            ->andReturnUsing(function (string $id, string $path) use (&$createdTempPath): SharepointDownloadResult {
                $createdTempPath = $path;
                file_put_contents($path, makeMinimalPdf(sampleLongText()));

                return SharepointDownloadResult::Downloaded;
            });

        $missingExtractor = new class extends PdfTextExtractor
        {
            protected function executable(): ?string
            {
                return null;
            }
        };

        $service = mockDocumentTextService($graph, $missingExtractor);
        $thrown = null;

        try {
            $service->extract($document);
        } catch (PdfTextExtractorUnavailableException $e) {
            $thrown = $e;
        }

        expect($thrown)->toBeInstanceOf(PdfTextExtractorUnavailableException::class)
            ->and($createdTempPath)->not->toBeNull()
            ->and(file_exists($createdTempPath))->toBeFalse()
            ->and($document->content()->exists())->toBeFalse();

        new ExtractDocumentTextJob($document)->failed($thrown);

        $content = $document->content()->first();
        expect($content)->not->toBeNull()
            ->and($content->status)->toBe(DocumentContentStatus::Failed)
            ->and($content->error)->toContain('pdftotext');
    });
});

describe('ExtractDocumentTextJob', function (): void {
    test('indexes a published document when text changed and refuses to index one hidden mid-job', function (): void {
        $engine = installRecordingTypesenseEngine();

        $published = Document::factory()->for($this->institution)->create([
            'name' => 'aktas.pdf',
            'sharepoint_drive_item_id' => 'drive-pub',
        ]);
        $engine->writes = [];

        $pubGraph = Mockery::mock(SharepointGraphService::class);
        $pubGraph->shouldReceive('getDriveItemById')->once()->with('drive-pub')
            ->andReturn(makeTextDriveItem('drive-pub', 'aktas.pdf', 'c:{pub},1', 1000));
        $pubGraph->shouldReceive('downloadDriveItemToFile')->once()
            ->andReturnUsing(function (string $id, string $path): SharepointDownloadResult {
                file_put_contents($path, makeMinimalPdf(sampleLongText()));

                return SharepointDownloadResult::Downloaded;
            });

        new ExtractDocumentTextJob($published)->handle(mockDocumentTextService($pubGraph));

        expect($engine->writes)->toBe([['update', $published->searchableAs(), (string) $published->id]]);

        // Now hide a document while SharePoint download is running: must NOT be indexed.
        $hiddenMidRun = Document::factory()->for($this->institution)->create([
            'name' => 'slaptas.pdf',
            'sharepoint_drive_item_id' => 'drive-race',
        ]);
        $engine->writes = [];

        $raceGraph = Mockery::mock(SharepointGraphService::class);
        $raceGraph->shouldReceive('getDriveItemById')->once()->with('drive-race')
            ->andReturn(makeTextDriveItem('drive-race', 'slaptas.pdf', 'c:{race},1', 1000));
        $raceGraph->shouldReceive('downloadDriveItemToFile')->once()
            ->andReturnUsing(function (string $id, string $path) use ($hiddenMidRun): SharepointDownloadResult {
                Document::query()->whereKey($hiddenMidRun->id)->update([
                    'status' => DocumentStatus::Hidden->value,
                    'anonymous_url' => null,
                ]);
                file_put_contents($path, makeMinimalPdf(sampleLongText()));

                return SharepointDownloadResult::Downloaded;
            });

        new ExtractDocumentTextJob($hiddenMidRun)->handle(mockDocumentTextService($raceGraph));

        expect($engine->writes)->toBeEmpty();
    });
});

describe('SyncDocumentFromSharePointJob dispatch', function (): void {
    test('dispatches ExtractDocumentTextJob only when searchable and changed or missing content', function (): void {
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);

        // 1. Searchable + changed -> dispatch.
        $changed = Document::factory()->for($this->institution)->create();
        DocumentContent::factory()->for($changed)->create();
        $syncChanged = Mockery::mock(DocumentSharepointSyncService::class);
        $syncChanged->shouldReceive('sync')->once()->andReturn($changed);
        $this->app->instance(DocumentSharepointSyncService::class, $syncChanged);

        new SyncDocumentFromSharePointJob($changed)->handle();
        Queue::assertPushed(ExtractDocumentTextJob::class, fn (ExtractDocumentTextJob $job): bool => $job->document->is($changed));

        // 2. Searchable + unchanged + no content row yet -> dispatch.
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);
        $missingContent = Document::factory()->for($this->institution)->create();
        $syncUnchanged = Mockery::mock(DocumentSharepointSyncService::class);
        $syncUnchanged->shouldReceive('sync')->once()->andReturn(null);
        $this->app->instance(DocumentSharepointSyncService::class, $syncUnchanged);

        new SyncDocumentFromSharePointJob($missingContent)->handle();
        Queue::assertPushed(ExtractDocumentTextJob::class, fn (ExtractDocumentTextJob $job): bool => $job->document->is($missingContent));

        // 3. Searchable + unchanged + content row already exists -> do NOT dispatch.
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);
        $alreadyExtracted = Document::factory()->for($this->institution)->create();
        DocumentContent::factory()->for($alreadyExtracted)->create();
        $syncUpToDate = Mockery::mock(DocumentSharepointSyncService::class);
        $syncUpToDate->shouldReceive('sync')->once()->andReturn(null);
        $this->app->instance(DocumentSharepointSyncService::class, $syncUpToDate);

        new SyncDocumentFromSharePointJob($alreadyExtracted)->handle();
        Queue::assertNotPushed(ExtractDocumentTextJob::class);

        // 4. Hidden / not searchable + changed -> do NOT dispatch.
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);
        $hidden = Document::factory()->for($this->institution)->inactive()->create();
        $syncHidden = Mockery::mock(DocumentSharepointSyncService::class);
        $syncHidden->shouldReceive('sync')->once()->andReturn($hidden);
        $this->app->instance(DocumentSharepointSyncService::class, $syncHidden);

        new SyncDocumentFromSharePointJob($hidden)->handle();
        Queue::assertNotPushed(ExtractDocumentTextJob::class);
    });
});

describe('documents:extract-text command', function (): void {
    test('queues searchable documents without a final row, supports limit/resume and reports status', function (): void {
        $waitingA = Document::factory()->for($this->institution)->create();
        $waitingB = Document::factory()->for($this->institution)->create();
        $failedDoc = Document::factory()->for($this->institution)->create();
        DocumentContent::factory()->for($failedDoc)->failed()->create();

        $doneDoc = Document::factory()->for($this->institution)->create();
        DocumentContent::factory()->for($doneDoc)->create();

        // Hidden document must never be queued or counted as waiting.
        Document::factory()->for($this->institution)->inactive()->create();

        // --status shows per-status counts and 3 waiting (waitingA, waitingB, failedDoc).
        $this->artisan('documents:extract-text --status')
            ->expectsTable(['Status', 'Count'], [
                ['extracted', 1],
                ['no_text', 0],
                ['unsupported', 0],
                ['too_large', 0],
                ['failed', 1],
                ['waiting', 3],
                ['total_searchable', 4],
            ])
            ->assertSuccessful();

        // --limit=1 queues only the first pending document on long-running with allowFailures.
        Bus::fake();
        $this->artisan('documents:extract-text --limit=1 --detach')->assertSuccessful();

        Bus::assertBatched(fn (PendingBatch $batch): bool => $batch->connection() === 'long-running'
            && $batch->allowsFailures()
            && $batch->jobs->count() === 1
            && $batch->jobs->first() instanceof ExtractDocumentTextJob
            && $batch->jobs->first()->document->is($waitingA));

        // Once waitingA gets a final row, the next run resumes with waitingB and failedDoc.
        DocumentContent::factory()->for($waitingA)->create();

        Bus::fake();
        $this->artisan('documents:extract-text --detach')->assertSuccessful();

        Bus::assertBatched(function (PendingBatch $batch) use ($waitingB, $failedDoc): bool {
            $ids = $batch->jobs->map(fn (ExtractDocumentTextJob $job): int => $job->document->id)->all();

            return $batch->connection() === 'long-running'
                && $batch->allowsFailures()
                && $ids === [$waitingB->id, $failedDoc->id];
        });
    });

    test('stops waiting once only failed jobs are left', function (): void {
        Queue::fake();
        Sleep::fake();
        Document::factory()->for($this->institution)->create(['name' => 'broken.pdf', 'sharepoint_drive_item_id' => 'drive-broken']);

        $waits = 0;
        Sleep::whenFakingSleep(function () use (&$waits): void {
            throw_if(++$waits > 3, new RuntimeException('Still waiting for a failed job'));
            Bus::findBatch(DB::table('job_batches')->value('id'))->recordFailedJob('job-1', new RuntimeException('Unreadable'));
        });

        $this->artisan('documents:extract-text')->expectsOutputToContain('1 failed')->assertFailed();
        expect($waits)->toBe(1);
    });

    test('runs synchronously with --sync', function (): void {
        Sleep::fake();

        $document = Document::factory()->for($this->institution)->create([
            'name' => 'sync-test.pdf',
            'sharepoint_drive_item_id' => 'drive-sync',
        ]);

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemById')->once()->with('drive-sync')
            ->andReturn(makeTextDriveItem('drive-sync', 'sync-test.pdf', 'c:{sync},1', 1000));
        $graph->shouldReceive('downloadDriveItemToFile')->once()
            ->andReturnUsing(function (string $id, string $path): SharepointDownloadResult {
                file_put_contents($path, makeMinimalPdf(sampleLongText()));

                return SharepointDownloadResult::Downloaded;
            });

        $this->app->instance(DocumentTextService::class, mockDocumentTextService($graph));

        $this->artisan('documents:extract-text --sync')->assertSuccessful();

        $content = $document->content()->first();
        expect($content)->not->toBeNull()
            ->and($content->status)->toBe(DocumentContentStatus::Extracted)
            ->and($content->text)->toBe(sampleLongText());
    });
});

describe('SearchProfiles num_typos for documents.body', function (): void {
    test('sets num_typos to 0 for documents body while keeping other collections unchanged', function (): void {
        foreach (['documents', 'news', 'public_news', 'pages', 'public_pages'] as $collection) {
            Cache::forever(SearchProfiles::cacheKey($collection), SearchProfiles::VERSION);
        }

        $profiles = SearchProfiles::all();

        $numTyposFor = function (string $collection, string $field) use ($profiles): string {
            $params = $profiles[$collection]['parameters'];
            $fields = explode(',', $params['query_by']);
            $typos = explode(',', $params['num_typos']);
            $map = array_combine($fields, $typos);

            return $map[$field];
        };

        expect($numTyposFor('documents', 'body'))->toBe('0')
            ->and($numTyposFor('documents', 'title'))->toBe('2')
            ->and($profiles['documents']['parameters']['exclude_fields'])->toContain('body')
            ->and($numTyposFor('news', 'body'))->toBe('2')
            ->and($numTyposFor('public_news', 'body'))->toBe('2')
            ->and($numTyposFor('pages', 'body'))->toBe('2')
            ->and($numTyposFor('public_pages', 'body'))->toBe('2');
    });
});

function makeThumbnailDriveItem(?string $url): DriveItem
{
    $item = new DriveItem;

    if ($url !== null) {
        $thumb = new Thumbnail;
        $thumb->setUrl($url);

        $set = new ThumbnailSet;
        $set->setLarge($thumb);

        $item->setThumbnails([$set]);
    } else {
        $item->setThumbnails([]);
    }

    return $item;
}

function mockDocumentPreviewService(SharepointGraphService $graph): DocumentPreviewService
{
    $service = Mockery::mock(DocumentPreviewService::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $service->shouldReceive('graphFor')->andReturn($graph);

    return $service;
}

describe('DocumentPreviewService::refreshThumbnail search sync', function (): void {
    test('updates Typesense when a published document gains or loses a thumbnail, and skips hidden documents', function (): void {
        Storage::fake();
        $engine = installRecordingTypesenseEngine();

        $store = Mockery::mock(ThumbnailStore::class);
        $store->shouldReceive('put')->andReturnUsing(function (string $path, string $bytes): void {
            Storage::put($path, $bytes);
        });
        $this->app->instance(ThumbnailStore::class, $store);

        Http::fake(['https://graph.test/thumb.png' => Http::response('fake-image', 200, ['Content-Type' => 'image/png'])]);

        $published = Document::factory()->for($this->institution)->create(['eTag' => 'etag-1', 'thumbnail_path' => null]);
        $hidden = Document::factory()->for($this->institution)->inactive()->create(['eTag' => 'etag-h', 'thumbnail_path' => null]);
        $engine->writes = [];

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemByListItem')->once()
            ->with($published->sharepoint_site_id, $published->sharepoint_list_id, $published->sharepoint_id)
            ->andReturn(makeThumbnailDriveItem('https://graph.test/thumb.png'));
        $graph->shouldReceive('getDriveItemByListItem')->once()
            ->with($hidden->sharepoint_site_id, $hidden->sharepoint_list_id, $hidden->sharepoint_id)
            ->andReturn(makeThumbnailDriveItem('https://graph.test/thumb.png'));

        $service = mockDocumentPreviewService($graph);
        $service->refreshThumbnail($published);
        $service->refreshThumbnail($hidden);

        expect($published->fresh()->thumbnail_path)->toBe("document-thumbnails/{$published->id}.webp")
            ->and($published->fresh()->thumbnail_etag)->toBe('etag-1')
            ->and($published->fresh()->toSearchableArray()['has_thumbnail'])->toBeTrue()
            ->and($hidden->fresh()->thumbnail_path)->toBe("document-thumbnails/{$hidden->id}.webp")
            ->and($engine->writes)->toBe([['update', $published->searchableAs(), (string) $published->id]]);

        // Removing the thumbnail clears has_thumbnail and re-syncs the published document.
        $engine->writes = [];
        $removeGraph = Mockery::mock(SharepointGraphService::class);
        $removeGraph->shouldReceive('getDriveItemByListItem')->once()
            ->with($published->sharepoint_site_id, $published->sharepoint_list_id, $published->sharepoint_id)
            ->andReturn(makeThumbnailDriveItem(null));

        mockDocumentPreviewService($removeGraph)->refreshThumbnail($published->fresh());

        expect($published->fresh()->thumbnail_path)->toBeNull()
            ->and($published->fresh()->toSearchableArray()['has_thumbnail'])->toBeFalse()
            ->and($engine->writes)->toBe([['update', $published->searchableAs(), (string) $published->id]]);
    });
});

describe('SyncDocumentFromSharePointJob thumbnail refresh', function (): void {
    test('queues thumbnail refresh for published documents and wiki sources, never for unrelated hidden or pending ones', function (): void {
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);

        // 1. Published document with stale thumbnail -> queued.
        $published = Document::factory()->for($this->institution)->create(['eTag' => 'v1', 'thumbnail_etag' => null]);
        $sync = Mockery::mock(DocumentSharepointSyncService::class);
        $sync->shouldReceive('sync')->once()->andReturn($published);
        $this->app->instance(DocumentSharepointSyncService::class, $sync);

        new SyncDocumentFromSharePointJob($published)->handle();
        Queue::assertPushed(RefreshDocumentThumbnailJob::class, fn (RefreshDocumentThumbnailJob $job): bool => $job->document->is($published));

        // 2. Hidden wiki source -> queued.
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);
        $wikiDoc = Document::factory()->for($this->institution)->inactive()->create(['eTag' => 'v2', 'thumbnail_etag' => null]);
        KnowledgeItem::factory()->create()->sources()->create(['locale' => 'lt', 'document_id' => $wikiDoc->id]);
        $syncWiki = Mockery::mock(DocumentSharepointSyncService::class);
        $syncWiki->shouldReceive('sync')->once()->andReturn($wikiDoc);
        $this->app->instance(DocumentSharepointSyncService::class, $syncWiki);

        new SyncDocumentFromSharePointJob($wikiDoc)->handle();
        Queue::assertPushed(RefreshDocumentThumbnailJob::class, fn (RefreshDocumentThumbnailJob $job): bool => $job->document->is($wikiDoc));

        // 3. Hidden document that is NOT a wiki source -> NOT queued.
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);
        $hidden = Document::factory()->for($this->institution)->inactive()->create(['eTag' => 'v3', 'thumbnail_etag' => null]);
        $syncHidden = Mockery::mock(DocumentSharepointSyncService::class);
        $syncHidden->shouldReceive('sync')->once()->andReturn($hidden);
        $this->app->instance(DocumentSharepointSyncService::class, $syncHidden);

        new SyncDocumentFromSharePointJob($hidden)->handle();
        Queue::assertNotPushed(RefreshDocumentThumbnailJob::class);

        // 4. Up-to-date published document -> NOT queued.
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);
        $upToDate = Document::factory()->for($this->institution)->create(['eTag' => 'v4', 'thumbnail_etag' => 'v4']);
        $syncUpToDate = Mockery::mock(DocumentSharepointSyncService::class);
        $syncUpToDate->shouldReceive('sync')->once()->andReturn(null);
        $this->app->instance(DocumentSharepointSyncService::class, $syncUpToDate);

        new SyncDocumentFromSharePointJob($upToDate)->handle();
        Queue::assertNotPushed(RefreshDocumentThumbnailJob::class);

        // 5. Failed sync -> NOT queued.
        Queue::fake([ExtractDocumentTextJob::class, RefreshDocumentThumbnailJob::class]);
        $failed = Document::factory()->for($this->institution)->create([
            'eTag' => 'v5',
            'thumbnail_etag' => null,
            'sync_status' => Document::SYNC_STATUS_FAILED,
        ]);
        $syncFailed = Mockery::mock(DocumentSharepointSyncService::class);
        $syncFailed->shouldReceive('sync')->once()->andReturn(null);
        $this->app->instance(DocumentSharepointSyncService::class, $syncFailed);

        new SyncDocumentFromSharePointJob($failed)->handle();
        Queue::assertNotPushed(RefreshDocumentThumbnailJob::class);
    });
});

describe('RefreshDocumentThumbnailJob', function (): void {
    test('skips up-to-date documents unless forced and respects batch cancellation', function (): void {
        $document = Document::factory()->for($this->institution)->create(['eTag' => 'same', 'thumbnail_etag' => 'same']);

        $previews = Mockery::mock(DocumentPreviewService::class);
        $previews->shouldReceive('needsThumbnail')->once()->andReturn(false);
        $previews->shouldNotReceive('refreshThumbnail');
        new RefreshDocumentThumbnailJob($document, force: false)->handle($previews);

        $forcedPreviews = Mockery::mock(DocumentPreviewService::class);
        $forcedPreviews->shouldReceive('refreshThumbnail')->once()->withArgs(fn (Document $arg): bool => $arg->is($document));
        new RefreshDocumentThumbnailJob($document, force: true)->handle($forcedPreviews);
    });
});

describe('sharepoint:refresh-thumbnails command', function (): void {
    test('queues published and wiki-linked stale documents, routes missing eTag through SharePoint sync, and respects --force', function (): void {
        $publishedStale = Document::factory()->for($this->institution)->create(['eTag' => 'etag-1', 'thumbnail_etag' => null]);
        $publishedUpToDate = Document::factory()->for($this->institution)->create(['eTag' => 'etag-2', 'thumbnail_etag' => 'etag-2']);
        $publishedNoEtag = Document::factory()->for($this->institution)->create(['eTag' => null, 'thumbnail_etag' => null]);

        $hiddenWikiStale = Document::factory()->for($this->institution)->inactive()->create(['eTag' => 'etag-w', 'thumbnail_etag' => 'old']);
        KnowledgeItem::factory()->create()->sources()->create(['locale' => 'lt', 'document_id' => $hiddenWikiStale->id]);

        $hiddenWikiNoEtag = Document::factory()->for($this->institution)->inactive()->create(['eTag' => null, 'thumbnail_etag' => null]);
        KnowledgeItem::factory()->create()->sources()->create(['locale' => 'lt', 'document_id' => $hiddenWikiNoEtag->id]);

        // Must never be queued: unrelated hidden, pending, and removed documents.
        Document::factory()->for($this->institution)->inactive()->create(['eTag' => 'etag-hidden', 'thumbnail_etag' => null]);
        Document::factory()->for($this->institution)->pending()->create(['eTag' => 'etag-pending', 'thumbnail_etag' => null]);
        Document::factory()->for($this->institution)->removedFromSharepoint()->create(['eTag' => 'etag-removed', 'thumbnail_etag' => null]);

        Bus::fake();
        $this->artisan('sharepoint:refresh-thumbnails --detach')->assertSuccessful();

        Bus::assertBatched(function (PendingBatch $batch) use ($publishedStale, $publishedNoEtag, $hiddenWikiStale, $hiddenWikiNoEtag): bool {
            $jobs = $batch->jobs->values();

            $refreshIds = $jobs->filter(fn ($job): bool => $job instanceof RefreshDocumentThumbnailJob)
                ->map(fn (RefreshDocumentThumbnailJob $job): int => $job->document->id)->values()->all();
            $syncIds = $jobs->filter(fn ($job): bool => $job instanceof SyncDocumentFromSharePointJob)
                ->map(fn (SyncDocumentFromSharePointJob $job): int => $job->document->id)->values()->all();

            return $batch->connection() === 'long-running'
                && $batch->allowsFailures()
                && $jobs->count() === 4
                && $jobs[0]->delay === null
                && $jobs[1]->delay !== null
                && $refreshIds === [$publishedStale->id, $hiddenWikiStale->id]
                && $syncIds === [$publishedNoEtag->id, $hiddenWikiNoEtag->id];
        });

        // With --force, the up-to-date published document is queued too with force: true.
        Bus::fake();
        $this->artisan('sharepoint:refresh-thumbnails --force --detach')->assertSuccessful();

        Bus::assertBatched(function (PendingBatch $batch) use ($publishedStale, $publishedUpToDate, $publishedNoEtag, $hiddenWikiStale, $hiddenWikiNoEtag): bool {
            $refreshJobs = $batch->jobs->filter(fn ($job): bool => $job instanceof RefreshDocumentThumbnailJob)->values();
            $syncJobs = $batch->jobs->filter(fn ($job): bool => $job instanceof SyncDocumentFromSharePointJob)->values();

            return $refreshJobs->map(fn (RefreshDocumentThumbnailJob $job): int => $job->document->id)->all()
                === [$publishedStale->id, $publishedUpToDate->id, $hiddenWikiStale->id]
                && $refreshJobs->every(fn (RefreshDocumentThumbnailJob $job): bool => $job->force)
                && $syncJobs->map(fn (SyncDocumentFromSharePointJob $job): int => $job->document->id)->all()
                === [$publishedNoEtag->id, $hiddenWikiNoEtag->id];
        });
    });

    test('exits cleanly without dispatching a batch when every thumbnail is up to date', function (): void {
        Document::factory()->for($this->institution)->create(['eTag' => 'ok', 'thumbnail_etag' => 'ok']);

        Bus::fake();
        $this->artisan('sharepoint:refresh-thumbnails --detach')
            ->expectsOutputToContain('No documents need thumbnail refresh.')
            ->assertSuccessful();

        Bus::assertNothingBatched();
    });

    test('follows batch progress and fails the exit code when a thumbnail job fails', function (): void {
        Queue::fake();
        Sleep::fake();
        Document::factory()->for($this->institution)->create(['eTag' => 'etag-fail', 'thumbnail_etag' => null]);

        $waits = 0;
        Sleep::whenFakingSleep(function () use (&$waits): void {
            throw_if(++$waits > 3, new RuntimeException('Still waiting for a failed job'));
            Bus::findBatch(DB::table('job_batches')->value('id'))->recordFailedJob('job-1', new RuntimeException('Graph error'));
        });

        $this->artisan('sharepoint:refresh-thumbnails')->expectsOutputToContain('1 failed')->assertFailed();
        expect($waits)->toBe(1);
    });
});
