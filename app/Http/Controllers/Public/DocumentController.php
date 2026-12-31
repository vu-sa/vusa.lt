<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\PublicController;
use App\Models\Document;
use App\Settings\DocumentSettings;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class DocumentController extends PublicController
{
    public function index(DocumentSettings $documentSettings)
    {
        $this->getBanners();
        $this->getTenantLinks();
        $this->shareOtherLangURL(
            $this->tenant->isMain() ? 'documents' : 'tenant.documents',
            $this->tenant->isMain() ? null : $this->subdomain,
        );

        // Global content - use null for current tenant
        $this->applyPageHead(
            contentTenant: null,
            title: __('search.document_page_title'),
            description: __('search.document_page_description')
        );

        // Since the frontend now handles search via Typesense directly,
        // we only need to provide static data for page initialization
        $staticData = Cache::tags(['documents'])
            ->flexible('documents_static_data', [7200, 86400],
                fn () => [
                    'contentTypes' => Document::query()
                        ->published()
                        ->select('content_type')
                        ->whereNotNull('content_type')
                        ->distinct()
                        ->pluck('content_type')
                        ->sort()
                        ->values(),
                ], lock: ['seconds' => 30]);

        return Inertia::render('Public/ShowDocuments', [
            'tenantSwitchTarget' => 'same-page',
            'allContentTypes' => $staticData['contentTypes'],
            'importantContentTypes' => $documentSettings->getImportantContentTypes()->toArray(),
            'hasDocumentRecommendations' => collect($documentSettings->recommendations)->contains(fn ($rule) => $rule['enabled']),
        ]);
    }
}
