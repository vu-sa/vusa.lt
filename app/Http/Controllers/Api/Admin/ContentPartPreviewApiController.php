<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\PreviewContentPartsRequest;
use App\Models\ContentPart;
use App\Models\Tenant;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\ContentResolution\ResolutionContext;
use Illuminate\Http\JsonResponse;

class ContentPartPreviewApiController extends ApiController
{
    public function __invoke(PreviewContentPartsRequest $request, ContentPartResolver $resolver): JsonResponse
    {
        $tenant = Tenant::findOrFail($request->validated('tenant_id'));
        $context = new ResolutionContext(
            tenant: $tenant,
            locale: $request->validated('locale') ?? app()->getLocale(),
            subdomain: $tenant->subdomain(),
            isPreview: true,
            previewUser: $request->user(),
        );

        $parts = [];
        $keys = [];
        foreach ($request->validated('parts') as $data) {
            $part = new ContentPart([
                'type' => $data['type'],
                'json_content' => (array) $data['json_content'],
                'options' => $data['options'] ?? null,
            ]);
            $part->id = count($parts);
            $parts[] = $part;
            $keys[] = $data['key'];
        }

        $payloads = $resolver->resolveAll($parts, $context);
        $resolved = [];
        foreach ($keys as $index => $key) {
            $resolved[$key] = $payloads[$index] ?? null;
        }

        return $this->jsonSuccess(['resolved' => (object) $resolved]);
    }
}
