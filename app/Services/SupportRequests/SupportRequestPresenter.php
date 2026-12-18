<?php

namespace App\Services\SupportRequests;

use App\Enums\SupportRequestStatus;
use App\Enums\SupportRequestVisibility;
use App\Models\Role;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Public and role-shared requests reach many members, so reporter contact and browser details go to support managers only. */
class SupportRequestPresenter
{
    /**
     * @return array{id: string, title: string, status: SupportRequestStatus, visibility: SupportRequestVisibility, reporter_name: string|null, created_at: string|null, assigned_to: string|null, creator: array{id: string, name: string, profile_photo_path: string|null}|null, assignedTo: array{id: string, name: string, profile_photo_path: string|null}|null, type: array{id: int, name: string}|null, area: array{id: int, name: string}|null, comments_count: int}
     */
    public static function row(SupportRequest $supportRequest): array
    {
        return [
            'id' => (string) $supportRequest->id,
            'title' => (string) $supportRequest->title,
            'status' => $supportRequest->status,
            'visibility' => $supportRequest->visibility,
            'reporter_name' => $supportRequest->reporter_name,
            'created_at' => $supportRequest->created_at?->toISOString(),
            'assigned_to' => $supportRequest->assigned_to,
            'creator' => self::person($supportRequest->creator),
            'assignedTo' => self::person($supportRequest->assignedTo),
            'type' => self::taxonomy($supportRequest->type),
            'area' => self::taxonomy($supportRequest->area),
            'comments_count' => (int) $supportRequest->getAttribute('comments_count'),
        ];
    }

    /**
     * @return array{id: string, title: string, description: string, status: SupportRequestStatus, visibility: SupportRequestVisibility, created_by: string|null, assigned_to: string|null, support_service_id: int, support_request_type_id: int, support_request_area_id: int, reporter_name: string|null, reporter_email: string|null, context_url: string|null, context: array<string, mixed>|null, selected_text: string|null, locale: string|null, resolved_at: string|null, created_at: string|null, updated_at: string|null, creator: array{id: string, name: string, profile_photo_path: string|null}|null, assignedTo: array{id: string, name: string, profile_photo_path: string|null}|null, type: array{id: int, name: string}|null, area: array{id: int, name: string}|null, service: array{id: int, name: string}|null, roles: list<array{id: string, name: string}>, involved_users: list<array{id: string, name: string, profile_photo_path: string|null}>, role_users: list<array{id: string, name: string, profile_photo_path: string|null}>, media: list<array{id: int, name: string, file_name: string, mime_type: string|null, size: int, original_url: string, thumb_url: string, preview_url: string}>}
     */
    public static function record(SupportRequest $supportRequest, User $viewer): array
    {
        $isManager = $viewer->can('assign', $supportRequest);

        $roles = [];
        foreach ($supportRequest->roles as $role) {
            /** @var Role $role */
            $roles[] = ['id' => (string) $role->id, 'name' => (string) $role->name];
        }

        $involvedUsers = [];
        foreach ($supportRequest->involvedUsers as $user) {
            $involvedUsers[] = self::person($user);
        }

        $roleUsers = [];
        foreach ($supportRequest->roleUsers() as $user) {
            $roleUsers[] = self::person($user);
        }

        $media = [];
        foreach ($supportRequest->getMedia('evidence') as $file) {
            /** @var Media $file */
            $media[] = [
                'id' => (int) $file->id,
                'name' => (string) $file->name,
                'file_name' => (string) $file->file_name,
                'mime_type' => $file->mime_type,
                'size' => (int) $file->size,
                'original_url' => route('supportRequests.evidence', [$supportRequest, $file->id]),
                'thumb_url' => route('supportRequests.evidence', [$supportRequest, $file->id, 'thumb']),
                'preview_url' => route('supportRequests.evidence', [$supportRequest, $file->id, 'large']),
            ];
        }

        return [
            'id' => (string) $supportRequest->id,
            'title' => (string) $supportRequest->title,
            'description' => (string) $supportRequest->description,
            'status' => $supportRequest->status,
            'visibility' => $supportRequest->visibility,
            'created_by' => $supportRequest->created_by,
            'assigned_to' => $supportRequest->assigned_to,
            'support_service_id' => (int) $supportRequest->support_service_id,
            'support_request_type_id' => (int) $supportRequest->support_request_type_id,
            'support_request_area_id' => (int) $supportRequest->support_request_area_id,
            'reporter_name' => $supportRequest->reporter_name,
            'reporter_email' => $isManager ? $supportRequest->reporter_email : null,
            'context_url' => $supportRequest->context_url,
            'context' => $isManager ? $supportRequest->context : null,
            'selected_text' => $supportRequest->selected_text,
            'locale' => $supportRequest->locale,
            'resolved_at' => $supportRequest->resolved_at?->toISOString(),
            'created_at' => $supportRequest->created_at?->toISOString(),
            'updated_at' => $supportRequest->updated_at?->toISOString(),
            'creator' => self::person($supportRequest->creator),
            'assignedTo' => self::person($supportRequest->assignedTo),
            'type' => self::taxonomy($supportRequest->type),
            'area' => self::taxonomy($supportRequest->area),
            'service' => self::taxonomy($supportRequest->service),
            'roles' => $roles,
            'involved_users' => array_values(array_filter($involvedUsers)),
            'role_users' => array_values(array_filter($roleUsers)),
            'media' => $media,
        ];
    }

    /** @return array{id: string, name: string, profile_photo_path: string|null}|null */
    private static function person(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'id' => (string) $user->id,
            'name' => (string) $user->name,
            'profile_photo_path' => $user->profile_photo_path,
        ];
    }

    /** @return array{id: int, name: string}|null */
    private static function taxonomy(?Model $model): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'id' => (int) $model->getKey(),
            'name' => (string) $model->getAttribute('name'),
        ];
    }
}
