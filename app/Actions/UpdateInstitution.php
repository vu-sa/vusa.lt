<?php

namespace App\Actions;

use App\Actions\Media\SyncImageMedia;
use App\Actions\StudyPrograms\SyncProgramCommittees;
use App\Models\Institution;
use App\Models\User;
use App\Support\Archive\ArchiveLock;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateInstitution
{
    public function __construct(private readonly SyncImageMedia $syncImage) {}

    /** @param array<string, mixed> $data */
    public function execute(Institution $institution, array $data, User $actor): void
    {
        DB::transaction(function () use ($institution, $data, $actor): void {
            $institution->refreshForUpdate();
            ArchiveLock::authorize($institution);
            $institution->fill(Arr::except($data, ['tenant_id', 'types', 'study_program_ids', 'image_media', 'logo_media', 'keep_old_url', 'is_active', 'archived_at']));
            if ($actor->isSuperAdmin()) {
                $institution->fill(Arr::only($data, ['tenant_id']));
            }
            $institution->keepsRetiredUrls = (bool) ($data['keep_old_url'] ?? true);
            $institution->save();
            if (array_key_exists('types', $data)) {
                $institution->syncAudited('types', $data['types'] ?? []);
            }
            if (array_key_exists('study_program_ids', $data)) {
                SyncProgramCommittees::forInstitution($institution, $data['study_program_ids']);
            }
            $this->syncImage->fromValidated($institution, 'image', $data, 'image_media', $actor);
            $this->syncImage->fromValidated($institution, 'logo', $data, 'logo_media', $actor);

        }, 3);

        if (array_key_exists('types', $data)) {
            $institution->unsetRelation('types');
            $institution->searchable();
        }
    }
}
