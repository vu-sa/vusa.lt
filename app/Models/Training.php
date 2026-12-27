<?php

namespace App\Models;

use App\Contracts\SharepointFileableContract;
use App\Events\FileableNameUpdated;
use App\Models\Traits\HasSharepointFiles;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A training that took place, with the files and links people come back for.
 *
 * @property string $id
 * @property array|string $title
 * @property array|string|null $description
 * @property Carbon $date
 * @property list<array{label: string, url: string}>|null $links
 * @property int|null $tenant_id
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, FileableFile> $fileableFiles
 * @property-read Tenant|null $tenant
 *
 * @method static \Database\Factories\TrainingFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['title', 'description', 'date', 'links', 'tenant_id', 'created_by'])]
class Training extends Model implements SharepointFileableContract
{
    use HasFactory, HasSharepointFiles, HasTranslations, HasUlids, LogsModelActivity;

    public $translatable = ['title', 'description'];

    protected static function booted(): void
    {
        static::updating(function (Training $training): void {
            if ($training->isDirty(['title', 'date'])) {
                FileableNameUpdated::dispatch($training);
            }
        });
    }

    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** The name of its SharePoint folder, without the characters SharePoint refuses. */
    public function folderName(): string
    {
        $title = preg_replace('/[\\\\\/:*?"<>|#%]+/u', ' ', (string) $this->getTranslation('title', 'lt'));

        return $this->date->toDateString().' '.rtrim(mb_substr((string) preg_replace('/\s+/u', ' ', trim((string) $title)), 0, 100), ' .');
    }

    protected function casts(): array
    {
        return ['date' => 'date', 'links' => 'array'];
    }
}
