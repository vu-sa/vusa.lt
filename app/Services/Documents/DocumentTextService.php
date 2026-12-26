<?php

namespace App\Services\Documents;

use App\Enums\DocumentContentStatus;
use App\Enums\SharepointDownloadResult;
use App\Models\Document;
use App\Models\DocumentContent;
use App\Services\Media\PdfTextExtractor;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Container\Attributes\Singleton;
use Microsoft\Graph\Generated\Models\DriveItem;
use Microsoft\Graph\Generated\Models\ODataErrors\ODataError;

/**
 * Downloads and extracts plain text from published SharePoint documents for full-text search.
 * One instance per worker: a new Graph client signs in again, which takes longer than most downloads.
 */
#[Singleton]
class DocumentTextService
{
    public const int MAX_BYTES = 50 * 1024 * 1024;

    public const int MIN_NON_SPACE_CHARACTERS = 50;

    /** @var list<string> */
    public const array PDF_EXTENSIONS = ['pdf'];

    /** @var list<string> */
    public const array OFFICE_EXTENSIONS = ['docx', 'pptx', 'xlsx', 'doc', 'ppt', 'xls'];

    /** @var array<string, SharepointGraphService> */
    private array $graphs = [];

    public function __construct(
        private readonly PdfTextExtractor $pdfExtractor,
    ) {}

    public function extract(Document $document, bool $force = false): DocumentTextExtractionResult
    {
        $existing = $document->content()->first();
        $graph = $this->graphs[$document->sharepoint_site_id.'|'.$document->sharepoint_list_id] ??= $this->makeGraphService($document);
        $driveItem = $this->resolveDriveItem($document, $graph);
        $cTag = $driveItem->getCTag();

        if ($existing !== null && $this->shouldSkip($existing, $cTag, $force)) {
            $document->setRelation('content', $existing);

            return new DocumentTextExtractionResult($existing, textChanged: false, skipped: true);
        }

        if ($driveItem->getFolder() !== null) {
            return $this->store($document, $existing, DocumentContentStatus::Unsupported, text: null, cTag: $cTag);
        }

        $extension = $this->extensionFor($driveItem, $document);
        $asPdf = $this->requiresPdfConversion($extension);

        if ($asPdf === null) {
            return $this->store($document, $existing, DocumentContentStatus::Unsupported, text: null, cTag: $cTag);
        }

        $size = $driveItem->getSize();

        if ($size !== null && $size > self::MAX_BYTES) {
            return $this->store($document, $existing, DocumentContentStatus::TooLarge, text: null, cTag: $cTag);
        }

        $driveItemId = $driveItem->getId();

        if ($driveItemId === null || $driveItemId === '') {
            throw new \RuntimeException('SharePoint drive item has no id');
        }

        return $this->downloadAndExtract($document, $existing, $graph, $driveItemId, $asPdf, $cTag);
    }

    public function recordFailure(Document $document, \Throwable $exception): DocumentContent
    {
        $message = $this->formatError($exception);

        $content = DocumentContent::query()->updateOrCreate(
            ['document_id' => $document->getKey()],
            [
                'status' => DocumentContentStatus::Failed,
                'error' => $message,
            ],
        );

        $document->setRelation('content', $content);

        return $content;
    }

    /**
     * Build the Graph service for a document. Extracted so tests can stub it.
     */
    protected function makeGraphService(Document $document): SharepointGraphService
    {
        return new SharepointGraphService(
            siteId: $document->sharepoint_site_id,
            driveId: config('filesystems.sharepoint.archive_drive_id'),
            listId: $document->sharepoint_list_id,
        );
    }

    private function resolveDriveItem(Document $document, SharepointGraphService $graph): DriveItem
    {
        if (filled($document->sharepoint_drive_item_id)) {
            $item = $graph->getDriveItemById($document->sharepoint_drive_item_id);

            if ($item !== null) {
                return $item;
            }
        }

        return $graph->getDriveItemByListItem(
            $document->sharepoint_site_id,
            $document->sharepoint_list_id,
            $document->sharepoint_id,
        );
    }

    private function shouldSkip(DocumentContent $existing, ?string $cTag, bool $force): bool
    {
        return ! $force
            && $existing->status->isFinal()
            && $cTag !== null
            && $cTag !== ''
            && $existing->source_ctag === $cTag;
    }

    private function extensionFor(DriveItem $driveItem, Document $document): string
    {
        $name = $driveItem->getName() ?: $document->name;

        return mb_strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
    }

    /**
     * `false` for native PDF, `true` for Office formats converted by Graph, `null` for unsupported files.
     */
    private function requiresPdfConversion(string $extension): ?bool
    {
        if (in_array($extension, self::PDF_EXTENSIONS, true)) {
            return false;
        }

        if (in_array($extension, self::OFFICE_EXTENSIONS, true)) {
            return true;
        }

        return null;
    }

    private function downloadAndExtract(
        Document $document,
        ?DocumentContent $existing,
        SharepointGraphService $graph,
        string $driveItemId,
        bool $asPdf,
        ?string $cTag,
    ): DocumentTextExtractionResult {
        $tempPath = tempnam(sys_get_temp_dir(), 'doc-text-');

        if ($tempPath === false) {
            throw new \RuntimeException('Could not create a temporary file for document download');
        }

        try {
            $download = $graph->downloadDriveItemToFile($driveItemId, $tempPath, self::MAX_BYTES, $asPdf);

            if ($download === SharepointDownloadResult::TooLarge) {
                return $this->store($document, $existing, DocumentContentStatus::TooLarge, text: null, cTag: $cTag);
            }

            if ($download === SharepointDownloadResult::Empty) {
                return $this->store($document, $existing, DocumentContentStatus::NoText, text: null, cTag: $cTag);
            }

            $text = $this->pdfExtractor->extract($tempPath);

            if ($this->nonSpaceLength($text) < self::MIN_NON_SPACE_CHARACTERS) {
                return $this->store($document, $existing, DocumentContentStatus::NoText, text: null, cTag: $cTag);
            }

            return $this->store($document, $existing, DocumentContentStatus::Extracted, text: $text, cTag: $cTag);
        } finally {
            @unlink($tempPath);
        }
    }

    private function nonSpaceLength(string $text): int
    {
        $withoutSpaces = preg_replace('/\s+/u', '', $text) ?? $text;

        return mb_strlen($withoutSpaces, 'UTF-8');
    }

    private function store(
        Document $document,
        ?DocumentContent $existing,
        DocumentContentStatus $status,
        ?string $text,
        ?string $cTag,
    ): DocumentTextExtractionResult {
        $previousText = $existing?->text;

        $content = DocumentContent::query()->updateOrCreate(
            ['document_id' => $document->getKey()],
            [
                'text' => $text,
                'status' => $status,
                'source_ctag' => $cTag,
                'extracted_at' => now(),
                'error' => null,
            ],
        );

        $document->setRelation('content', $content);

        return new DocumentTextExtractionResult(
            content: $content,
            textChanged: ($previousText ?? '') !== ($text ?? ''),
        );
    }

    private function formatError(\Throwable $exception): string
    {
        $message = $exception instanceof ODataError && $exception->getPrimaryErrorMessage() !== ''
            ? $exception->getPrimaryErrorMessage()
            : $exception->getMessage();

        if ($message === '') {
            $message = class_basename($exception);
        }

        // Strip any URLs that an HTTP exception message may carry.
        $sanitized = preg_replace('#https?://\S+#', '[url]', $message) ?? $message;

        return mb_substr(trim($sanitized), 0, 2000, 'UTF-8');
    }
}
