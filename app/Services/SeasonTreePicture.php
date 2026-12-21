<?php

namespace App\Services;

use App\Support\StagingProtection;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Pictures of the season's tree for emails, which cannot draw it. Every picture is kept: sent
 * emails link to theirs. Never on a media library disk, whose clean command deletes unknown folders.
 */
class SeasonTreePicture
{
    public const int WIDTH = 1200;

    public const int HEIGHT = 1440;

    private const string FOLDER = 'season-tree';

    private const string TIMESTAMP = 'Ymd-His';

    /** @return array{url: string, takenAt: CarbonImmutable} */
    public function store(UploadedFile $picture, int $year): array
    {
        $disk = $this->disk();
        StagingProtection::ensureDiskIsWritable($disk);

        $takenAt = now()->toImmutable();
        $path = $picture->storeAs(self::FOLDER, $year.'-'.$takenAt->format(self::TIMESTAMP).'.jpg', $disk);

        return ['url' => Storage::disk($disk)->url((string) $path), 'takenAt' => $takenAt];
    }

    /** @return array{url: string, takenAt: CarbonImmutable}|null */
    public function latest(int $year): ?array
    {
        $disk = Storage::disk($this->disk());
        $path = collect($disk->files(self::FOLDER))
            ->filter(fn (string $path): bool => preg_match("/^{$year}-\d{8}-\d{6}$/", pathinfo($path, PATHINFO_FILENAME)) === 1)
            ->sort()
            ->last();

        if ($path === null) {
            return null;
        }

        $timestamp = substr(pathinfo($path, PATHINFO_FILENAME), strlen($year.'-'));
        $takenAt = CarbonImmutable::createFromFormat('!'.self::TIMESTAMP, $timestamp, config('app.timezone'));

        return $takenAt === null ? null : ['url' => $disk->url($path), 'takenAt' => $takenAt];
    }

    /** Staging serves production's files under /uploads, so its own pictures need its own disk. */
    private function disk(): string
    {
        return config('app.env') === 'staging' ? StagingProtection::STAGING_MEDIA_DISK : 'public';
    }
}
