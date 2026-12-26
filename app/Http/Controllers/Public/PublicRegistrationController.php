<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\PublicController;
use App\Http\Requests\ShowRegistrationFormRequest;
use App\Models\Form;
use App\Services\FormOptionResolver;
use App\Services\Forms\FormPresenter;
use App\Support\LocalizedRouteSlugs;
use Inertia\Inertia;

class PublicRegistrationController extends PublicController
{
    public function show(ShowRegistrationFormRequest $request, string $lang, string $registrationString, string $registrationForm, FormOptionResolver $optionResolver)
    {
        $pathColumn = match ($lang) {
            'lt' => 'path->lt',
            'en' => 'path->en',
            default => abort(404),
        };
        $form = Form::query()->whereNotNull($pathColumn)->where($pathColumn, $registrationForm)->firstOrFail();

        if (! $form->isPublished()) {
            abort(404);
        }

        $this->getBanners();
        $this->getTenantLinks();
        $this->sharePublicEditLink($form);

        $otherLocale = app()->getLocale() === 'lt' ? 'en' : 'lt';

        $otherPath = $form->getTranslation('path', $otherLocale, false);
        Inertia::share('otherLangURL', filled($otherPath)
            ? LocalizedRouteSlugs::route('registrationPage', ['registrationForm' => $otherPath], $otherLocale)
            : null);

        $this->applyPageHead(
            contentTenant: null,
            title: $form->name,
            description: [$form->description, __('seo.registration_description', ['form' => $form->name, 'tenant' => $this->tenant->shortname])],
        );

        $preselectedInstitutionId = $request->validated('institution');

        return Inertia::render('Public/RegistrationPage', [
            'form' => FormPresenter::publicDefinition($form, $optionResolver, $preselectedInstitutionId),
        ]);
    }
}
