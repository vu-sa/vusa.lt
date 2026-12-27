<?php

namespace App\Services\Trainings;

use App\Models\FileableFile;
use App\Models\Training;
use App\Services\FileableFilePresenter;
use App\Services\Sharepoint\SharepointFileService;

class TrainingPresenter
{
    /** @return list<array{id: string, title: string, date: string, tenant: string|null, filesCount: int, linksCount: int}> newest first */
    public static function index(string $locale): array
    {
        return Training::query()->with('tenant')->withCount('availableFiles')->orderByDesc('date')->orderByDesc('id')->get()
            ->map(fn (Training $training): array => [
                'id' => $training->id,
                'title' => (string) $training->getTranslation('title', $locale),
                'date' => $training->date->toDateString(),
                'tenant' => $training->tenant?->shortname,
                'filesCount' => (int) $training->getAttribute('available_files_count'),
                'linksCount' => count($training->links ?? []),
            ])->values()->all();
    }

    /** @return array{id: string, title: string, description: string, date: string, tenant: string|null, links: list<array{label: string, url: string}>, files: list<array<string, mixed>>} */
    public static function page(Training $training, string $locale): array
    {
        return [
            'id' => $training->id,
            'title' => (string) $training->getTranslation('title', $locale),
            'description' => (string) $training->getTranslation('description', $locale),
            'date' => $training->date->toDateString(),
            'tenant' => $training->tenant?->shortname,
            'links' => $training->links ?? [],
            'files' => $training->availableFiles()->orderBy('name')->get()
                ->map(fn (FileableFile $file): array => FileableFilePresenter::file($file))->values()->all(),
        ];
    }

    /** @return array{id: string, title: array<string, string>, description: array<string, string>, date: string, links: list<array{label: string, url: string}>, tenant_id: int|null, folderUrl: string|null} */
    public static function edit(Training $training): array
    {
        return [
            'id' => $training->id,
            'title' => $training->getTranslations('title'),
            'description' => $training->getTranslations('description'),
            'date' => $training->date->toDateString(),
            'links' => $training->links ?? [],
            'tenant_id' => $training->tenant_id,
            'folderUrl' => SharepointFileService::folderUrlOrNull($training),
        ];
    }
}
