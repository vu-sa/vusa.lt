<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Models\Comment;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommentImageController extends AdminController
{
    #[Authorize('view', 'comment')]
    public function show(Comment $comment, int $media, string $conversion = 'original'): StreamedResponse
    {
        $item = $comment->media()->where('collection_name', Comment::IMAGES)->findOrFail($media);
        $disk = Storage::disk($item->disk);
        $path = $item->getPathRelativeToRoot();

        if ($conversion !== 'original' && $item->hasGeneratedConversion($conversion)) {
            $converted = $item->getPathRelativeToRoot($conversion);

            if (Storage::disk($item->conversions_disk)->exists($converted)) {
                [$disk, $path] = [Storage::disk($item->conversions_disk), $converted];
            }
        }

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $item->file_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
