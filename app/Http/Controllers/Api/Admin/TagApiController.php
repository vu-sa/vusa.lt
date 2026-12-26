<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\Tag;
use App\Services\Tags\TagPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class TagApiController extends ApiController
{
    /** News, pages and events carrying the tag, for the tag sheet. */
    #[Authorize('update', 'tag')]
    public function usage(Tag $tag): JsonResponse
    {
        return $this->jsonSuccess(TagPresenter::usage($tag, request()->user()));
    }
}
