<?php

namespace App\Exports;

use App\Enums\FormOptionSource;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Registration;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FormRegistrationVisibilityService;
use App\Support\Spreadsheet\SpreadsheetWriter;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormRegistrationsExport
{
    public function __construct(public Form $form, public User $user) {}

    public function download(string $filename): StreamedResponse
    {
        return SpreadsheetWriter::downloadXlsx($this->rows(), $filename);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function rows(): array
    {
        $this->form->load(['formFields' => fn ($query) => $query->orderBy('order')]);

        $registrations = app(FormRegistrationVisibilityService::class)
            ->query($this->form, $this->user)
            ->with('fieldResponses')
            ->orderBy('id')
            ->get();

        $tenants = $this->resolveTenants();
        $institutions = $this->resolveInstitutions($registrations);

        $finalArray = [];

        $formFieldLabelArray = $this->form->formFields
            ->map(fn (FormField $formField): string => (string) $formField->getTranslation('label', app()->getLocale()))
            ->toArray();

        $finalArray[] = array_merge(['Registracijos ID'], $formFieldLabelArray);

        $registrations->each(function (Registration $registration) use (&$finalArray, $tenants, $institutions): void {
            $registrationArray = [$registration->id];

            $this->form->formFields->each(function (FormField $formField) use (&$registrationArray, $registration, $tenants, $institutions): void {
                $fieldResponse = $registration->fieldResponses->firstWhere('form_field_id', $formField->id);

                $registrationArray[] = $this->formatValue($formField, $fieldResponse?->getValue(), $tenants, $institutions);
            });

            $finalArray[] = $registrationArray;
        });

        return $finalArray;
    }

    /**
     * @return Collection<int, Tenant>
     */
    private function resolveTenants(): Collection
    {
        $hasTenantField = $this->form->formFields->contains(
            fn (FormField $field): bool => $field->resolvedOptionSource() === FormOptionSource::Tenant
        );

        if (! $hasTenantField) {
            return collect();
        }

        return Tenant::allCached()->keyBy('id');
    }

    /**
     * @param  Collection<int, Registration>  $registrations
     * @return Collection<string, Institution>
     */
    private function resolveInstitutions(Collection $registrations): Collection
    {
        $institutionFieldIds = $this->form->formFields
            ->filter(fn (FormField $field): bool => $field->resolvedOptionSource() === FormOptionSource::Institution)
            ->pluck('id');

        if ($institutionFieldIds->isEmpty()) {
            return collect();
        }

        $institutionIds = $registrations
            ->flatMap(fn (Registration $registration) => $registration->fieldResponses)
            ->filter(fn ($response): bool => $institutionFieldIds->contains($response->form_field_id))
            ->map(fn ($response) => $response->getValue())
            ->filter(fn (mixed $value): bool => is_string($value) && $value !== '')
            ->unique()
            ->values();

        if ($institutionIds->isEmpty()) {
            return collect();
        }

        return Institution::withTrashed()
            ->whereKey($institutionIds)
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, Institution>  $institutions
     */
    private function formatValue(FormField $formField, mixed $value, Collection $tenants, Collection $institutions): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return match ($formField->resolvedOptionSource()) {
            FormOptionSource::Tenant => $this->resolveTenantName($value, $tenants),
            FormOptionSource::Institution => $this->resolveInstitutionName($value, $institutions),
            default => $value,
        };
    }

    /**
     * @param  Collection<int, Tenant>  $tenants
     */
    private function resolveTenantName(mixed $value, Collection $tenants): mixed
    {
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            return $value;
        }

        return $tenants->get((int) $value)?->fullname ?? $value;
    }

    /**
     * @param  Collection<string, Institution>  $institutions
     */
    private function resolveInstitutionName(mixed $value, Collection $institutions): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $institution = $institutions->get($value);

        return $institution?->getTranslation('name', app()->getLocale()) ?? $value;
    }
}
