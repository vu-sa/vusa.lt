<?php

namespace App\Http\Requests\Api\Admin;

use App\Models\PendingUpload;
use App\Rules\ImagePixelLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Anyone signed in may stage an image: it stays theirs and invisible until a form they are
 * authorized to save attaches it.
 */
class StorePendingUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image' => ['bail', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240', new ImagePixelLimit],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $recent = PendingUpload::query()
                    ->whereBelongsTo($this->user())
                    ->where('created_at', '>=', now()->subHour())
                    ->count();

                if ($recent >= PendingUpload::MAX_PER_HOUR) {
                    $validator->errors()->add('image', __('files.pending_upload_limit'));
                }
            },
        ];
    }
}
