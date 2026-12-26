<?php

namespace App\Actions;

use App\Actions\Media\RefreshImageMedia;
use App\Models\Content;
use App\Models\News;
use App\Models\User;
use App\Support\Media\ImageConversions;
use App\Support\StagingProtection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DuplicateNewsAction
{
    public static function execute(News $news, ?User $user = null): News
    {
        return DB::transaction(function () use ($news, $user) {
            // Eager load relationships to avoid N+1 queries
            $news->load(['content.parts', 'tags']);

            // Replicate the news item
            $newNews = $news->replicate();

            // Modify the replicated news item
            $newNews->title = ($newNews->title ?? '').' '.__('(kopija)');
            // Create url friendly 8 letter string
            $newNews->permalink = ($newNews->permalink ?? '').'-'.Str::random(8);
            $newNews->draft = 1;
            $newNews->publish_time = null;

            // The language-pair link is unique; a duplicate is a standalone article.
            $newNews->other_lang_id = null;

            // Create and save new content, disassociating it from the original news item
            $content = Content::create();
            $newNews->content_id = $content->id;
            $newNews->save();
            $newNews->refresh();

            // Copy content parts if they exist
            $contentParts = $news->content->parts->map(fn ($part) => [
                'type' => $part->type,
                'json_content' => $part->json_content,
                'options' => $part->options?->toArray(),
                'order' => $part->order,
            ])->toArray();

            if ($user !== null) {
                ValidateFormBlocks::ensureValid($contentParts, 'content.parts', null, $user);
            }

            if (! empty($contentParts)) {
                $newNews->content->parts()->createMany($contentParts);
            }

            $image = $news->getFirstMedia('image');

            if ($image !== null) {
                StagingProtection::ensureDiskIsWritable(config('media-library.disk_name'));
                $copy = $image->copyWithConversions($newNews, 'image');

                if (ImageConversions::areComplete($copy)) {
                    DB::afterCommit(fn () => RefreshImageMedia::execute($newNews, 'image'));
                }
            }

            // Copy tags relationship
            if ($news->tags->isNotEmpty()) {
                $tagIds = $news->tags->pluck('id')->toArray();
                $newNews->tags()->attach($tagIds);
            }

            return $newNews;
        });
    }
}
