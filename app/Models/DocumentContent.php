<?php

namespace App\Models;

use App\Enums\DocumentContentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Extracted plain text for a SharePoint document, kept out of the activity log and HTTP payloads.
 *
 * @property int $id
 * @property int $document_id
 * @property string|null $text
 * @property DocumentContentStatus $status
 * @property string|null $source_ctag
 * @property Carbon|null $extracted_at
 * @property string|null $error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Document $document
 *
 * @method static \Database\Factories\DocumentContentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentContent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentContent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DocumentContent query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['document_id', 'text', 'status', 'source_ctag', 'extracted_at', 'error'])]
#[Hidden(['text'])]
class DocumentContent extends Model
{
    use HasFactory;

    #[\Override]
    protected function casts(): array
    {
        return [
            'status' => DocumentContentStatus::class,
            'extracted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
