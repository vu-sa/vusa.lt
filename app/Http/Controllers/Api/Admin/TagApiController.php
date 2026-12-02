<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\IndexTagRequest;
use App\Http\Traits\HasTanstackTables;
use App\Models\Tag;
use App\Services\Tags\TagPresenter;
use App\Services\TanstackTableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class TagApiController extends ApiController
{
    use HasTanstackTables;

    public function __construct(private TanstackTableService $tableService) {}

    #[Authorize('viewAny', Tag::class)]
    public function index(IndexTagRequest $request): JsonResponse
    {
        $tags = $this->applyTanstackFilters(
            Tag::query(),
            $request,
            $this->tableService,
            ['name', 'description', 'alias'],
            ['applySortBeforePagination' => true],
        )->paginate($request->getPerPage());

        return $this->jsonSuccess([
            'items' => array_map(TagPresenter::row(...), $tags->items()),
            'total' => $tags->total(),
            'per_page' => $tags->perPage(),
            'current_page' => $tags->currentPage(),
            'last_page' => $tags->lastPage(),
        ]);
    }

    /** News, pages and events carrying the tag, for the tag sheet. */
    #[Authorize('update', 'tag')]
    public function usage(Tag $tag): JsonResponse
    {
        return $this->jsonSuccess(TagPresenter::usage($tag, request()->user()));
    }
}
