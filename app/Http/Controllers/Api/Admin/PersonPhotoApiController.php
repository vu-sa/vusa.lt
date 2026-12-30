<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Media\DeletePersonPhoto;
use App\Actions\Media\SyncPersonPhoto;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\StorePersonPhotoRequest;
use App\Models\User;
use App\Services\Media\PersonPhotos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class PersonPhotoApiController extends ApiController
{
    #[Authorize('viewPhotos', 'user')]
    public function index(User $user, Request $request, PersonPhotos $photos): JsonResponse
    {
        return $this->jsonSuccess($photos->payload($user, $request->user()));
    }

    #[Authorize('managePhotos', 'user')]
    public function store(User $user, StorePersonPhotoRequest $request, SyncPersonPhoto $sync, PersonPhotos $photos): JsonResponse
    {
        $media = $sync->upload($user, $request->validated('photo_media'), $request->user());

        return $this->jsonSuccess($photos->describe($media, [], full: true, uploader: $request->user()->name), status: 201);
    }

    #[Authorize('managePhotos', 'user')]
    public function destroy(User $user, int $media, Request $request, DeletePersonPhoto $delete): JsonResponse
    {
        $delete->execute($user, $media, $request->user());

        return $this->jsonSuccess();
    }
}
