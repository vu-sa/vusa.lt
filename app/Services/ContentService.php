<?php

namespace App\Services;

use App\Actions\ValidateFormBlocks;
use App\Enums\ContentPartEnum;
use App\Models\Content;
use App\Models\ContentPart;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ContentService
{
    /**
     * Update content parts efficiently
     *
     * Processes an array of content part data to create, update, or delete
     * content parts associated with a content model.
     *
     * @param  Content  $content  The content model to update parts for
     * @param  array  $contentParts  Array of content part data with keys:
     *                               - id: ?int The ID of an existing content part (null for new parts)
     *                               - type: string Content type identifier (must exist in ContentPartEnum)
     *                               - json_content: array|object The structured content data
     *                               - options: ?array Optional configuration settings
     * @return Content The updated content model with fresh parts relation
     */
    public function updateContentParts(Content $content, array $contentParts, ?User $user = null, string $prefix = 'content.parts'): Content
    {
        if ($user !== null) {
            ValidateFormBlocks::ensureValid($contentParts, $prefix, $content->id, $user);
        }

        /** @var Collection<int, ContentPart> $existingPartsById */
        $existingPartsById = $content->parts()->get()->keyBy('id');

        // Snapshot original orders before in-place mutations to detect reorders later.
        $originalOrderById = $existingPartsById->map(fn (ContentPart $part) => $part->order)->all();

        // Track processed IDs and final positions to detect sibling shifts from insertions.
        $handledIds = [];
        $newOrderById = [];
        $isEdited = false;

        foreach ($contentParts as $index => $partData) {
            if (is_null($partData)) {
                continue;
            }

            $id = $partData['id'] ?? null;
            abort_if($id && ! $existingPartsById->has($id), 403, 'Content part does not belong to this record.');

            // Validate type for direct callers (seeders, commands) bypassing Form Requests.
            if (! in_array($partData['type'], ContentPartEnum::toArray())) {
                Log::warning("Invalid content part type: {$partData['type']}");

                // Mark rejected updates as handled to protect existing parts from deletion pass.
                if ($id && $existingPartsById->has($id)) {
                    $handledIds[] = $id;
                    $newOrderById[$id] = $originalOrderById[$id];
                }

                continue;
            }

            // Check if we're updating an existing part or creating a new one
            if ($id && $existingPartsById->has($id)) {
                // Update existing part
                /** @var ContentPart $part */
                $part = $existingPartsById[$id];
                $part->type = $partData['type'];
                $part->json_content = $partData['json_content'];
                $part->options = $partData['options'] ?? null;
                $part->order = $index;
                $part->save();
                $isEdited = $isEdited || $part->wasChanged();

                $handledIds[] = $id;
                $newOrderById[$id] = $index;
            } else {
                // Create new part
                $content->parts()->create([
                    'type' => $partData['type'],
                    'json_content' => $partData['json_content'],
                    'options' => $partData['options'] ?? null,
                    'order' => $index,
                ]);
                $isEdited = true;
            }
        }

        // Delete parts that weren't in the updated data
        $idsToDelete = $existingPartsById->keys()
            ->diff($handledIds)
            ->toArray();

        if (! empty($idsToDelete)) {
            // Deleting through the relation's query builder is a mass delete
            // and fires no model events, so removed blocks would never reach
            // the activity log. Volume here is a handful of rows per save.
            $content->parts()->whereIn('id', $idsToDelete)->get()->each->delete();
            $isEdited = true;
        }

        if ($isEdited) {
            $this->touchEdited($content);
        }

        $this->logReorderIfChanged($content, $originalOrderById, $newOrderById);

        return $content->fresh('parts');
    }

    /** Not Content::owner(): a homepage edit is no edit of the tenant. */
    private function touchEdited(Content $content): void
    {
        $content->touch();
        ($content->news ?? $content->page ?? $content->tenantHomepageContent)?->touch();
    }

    /**
     * Per-block `order`-only changes are suppressed (see
     * ContentPart::getActivitylogOptions()) to avoid one near-identical
     * activity per sibling on every insert, delete, or drag-reorder. This
     * restores a single trace of it: one activity on the owning
     * News/Page/Tenant when any surviving block's `order` actually changed
     * value -- which also covers inserting a block at the front, since that
     * renumbers every sibling after it even though their relative sequence
     * among themselves is untouched. Created/deleted blocks already have
     * their own `created`/`deleted` activity, so only ids present both
     * before and after this save are compared.
     *
     * @param  array<int, int>  $originalOrderById  Surviving part id => the
     *                                              `order` it had before this save.
     * @param  array<int, int>  $newOrderById  Surviving part id => the `order`
     *                                         it has after this save.
     */
    protected function logReorderIfChanged(Content $content, array $originalOrderById, array $newOrderById): void
    {
        if (count($newOrderById) < 2) {
            return;
        }
        $changed = array_any($newOrderById, fn ($newOrder, $id) => (int) $originalOrderById[$id] !== (int) $newOrder);

        if (! $changed) {
            return;
        }

        $owner = $content->owner();

        if ($owner === null) {
            return;
        }

        activity()
            ->performedOn($owner)
            ->event('content_reordered')
            ->withProperties(['count' => count($newOrderById)])
            ->log('content_reordered');
    }

    /**
     * Generate searchable content from a Content object
     */
    public function generateSearchableContent(Content $content): string
    {
        $searchableContent = '';

        // Iterate through all content parts and extract text
        foreach ($content->parts as $part) {
            $searchableContent .= $part->getSearchableContent().' ';
        }

        return trim($searchableContent);
    }
}
