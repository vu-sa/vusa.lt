<?php

namespace App\Console\Commands;

use App\Enums\DocumentStatus;
use App\Exceptions\SharepointThrottledException;
use App\Models\Document;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Microsoft\Graph\Generated\Models\Permission;

#[Description('List archive files whose folder permissions were stripped when their public link was created (reads only)')]
#[Signature('sharepoint:audit-document-permissions
                            {--status= : Only documents of this status (pending, published, hidden)}
                            {--limit= : Check at most this many documents, newest first}
                            {--csv= : Write the affected files to this new CSV file}')]
class AuditDocumentPermissionsCommand extends Command
{
    private const int CHUNK = 20;

    public function handle(): int
    {
        $status = $this->option('status');
        $limit = $this->option('limit');
        $csv = $this->option('csv');

        if ($status !== null && DocumentStatus::tryFrom($status) === null) {
            $this->error('Unknown status. Use pending, published or hidden.');

            return self::INVALID;
        }

        if ($limit !== null && (! ctype_digit($limit) || (int) $limit === 0)) {
            $this->error('--limit must be a positive number.');

            return self::INVALID;
        }

        if (blank($csv) && $this->input->hasParameterOption('--csv')) {
            $this->error('--csv needs a file name, for example --csv=permissions.csv.');

            return self::INVALID;
        }

        if ($csv !== null && file_exists($csv)) {
            $this->error("{$csv} already exists.");

            return self::INVALID;
        }

        $documents = Document::query()
            ->whereNull('removed_from_sharepoint_at')
            ->whereNotNull('sharepoint_drive_item_id')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($limit !== null, fn ($query) => $query->limit((int) $limit))
            ->latest('id')
            ->get(['id', 'title', 'name', 'status', 'sharepoint_drive_item_id', 'sharepoint_path', 'sharepoint_web_url'])
            ->toBase();

        if ($documents->isEmpty()) {
            $this->info('No documents to check.');

            return self::SUCCESS;
        }

        [$permissions, $throttled] = $this->readPermissions($documents);

        $read = $documents->filter(fn (Document $document): bool => isset($permissions[$document->sharepoint_drive_item_id]));
        $stripped = $read->filter(fn (Document $document): bool => $permissions[$document->sharepoint_drive_item_id]);

        $this->report($documents, $read, $stripped);

        if ($csv !== null && ! $this->writeCsv($csv, $stripped)) {
            $this->error("Could not write {$csv}.");

            return self::FAILURE;
        }

        if ($throttled !== null) {
            $this->warn("SharePoint asked to wait {$throttled} s, so the audit stopped early and is incomplete.");

            return self::FAILURE;
        }

        if ($read->count() < $documents->count()) {
            $this->warn('Some files could not be read, so the audit is incomplete.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Whether each file that could be read is stripped, and the pause SharePoint asked for if it cut the run short.
     *
     * @param  Collection<int, Document>  $documents
     * @return array{array<string, bool>, int|null}
     */
    private function readPermissions(Collection $documents): array
    {
        $graph = app(SharepointGraphService::class, ['driveId' => config('filesystems.sharepoint.archive_drive_id')]);
        $stripped = [];
        $throttled = null;

        $bar = $this->output->createProgressBar($documents->count());
        $bar->start();

        foreach ($documents->chunk(self::CHUNK) as $chunk) {
            try {
                $items = $graph->getPermissionsForDriveItems($chunk->pluck('sharepoint_drive_item_id')->values()->all())['items'];
            } catch (SharepointThrottledException $e) {
                $throttled = $e->retryAfterSeconds;

                break;
            }

            foreach ($items as $driveItemId => $permissions) {
                $stripped[$driveItemId] = $this->isStripped($permissions);
            }

            // Graph's response objects reference each other; uncollected, they exhaust memory within a few hundred files.
            unset($items, $permissions);
            gc_collect_cycles();

            $bar->advance($chunk->count());
        }

        $bar->finish();
        $this->newLine(2);

        return [$stripped, $throttled];
    }

    /**
     * Stripping leaves only owners and the file's own link. A folder shared with owners alone looks the same.
     *
     * @param  list<Permission>  $permissions
     */
    private function isStripped(array $permissions): bool
    {
        return ! array_any($permissions, fn (Permission $permission): bool => $permission->getInheritedFrom() !== null
            || $permission->getGrantedToV2()?->getSiteGroup() !== null
            || ($permission->getLink() === null && ! in_array('owner', $permission->getRoles() ?? [], true)));
    }

    /**
     * @param  Collection<int, Document>  $documents
     * @param  Collection<int, Document>  $read
     * @param  Collection<int, Document>  $stripped
     */
    private function report(Collection $documents, Collection $read, Collection $stripped): void
    {
        $this->table(['Status', 'Documents', 'Likely stripped', 'Not read'], array_map(function (DocumentStatus $status) use ($documents, $read, $stripped): array {
            $count = fn (Collection $set): int => $set->filter(fn (Document $document): bool => $document->status === $status)->count();

            return [$status->value, $count($documents), $count($stripped), $count($documents) - $count($read)];
        }, DocumentStatus::cases()));

        if ($stripped->isNotEmpty()) {
            $this->table(['Folder', 'Likely stripped'], $stripped
                ->countBy(fn (Document $document): string => $document->sharepoint_path ?? '(unknown)')
                ->sortDesc()
                ->map(fn (int $count, string $folder): array => [$folder, $count])
                ->values()
                ->all());
        }
    }

    /**
     * @param  Collection<int, Document>  $stripped
     */
    private function writeCsv(string $path, Collection $stripped): bool
    {
        $handle = @fopen($path, 'x');

        if ($handle === false) {
            return false;
        }

        fputcsv($handle, ['id', 'status', 'title', 'name', 'folder', 'web_url'], escape: '');

        foreach ($stripped as $document) {
            fputcsv($handle, [$document->id, $document->status->value, $document->title, $document->name, $document->sharepoint_path, $document->sharepoint_web_url], escape: '');
        }

        return fclose($handle);
    }
}
