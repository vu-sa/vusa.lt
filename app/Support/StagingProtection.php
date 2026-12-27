<?php

namespace App\Support;

use App\Exceptions\StagingResourceReadOnlyException;

final class StagingProtection
{
    public const string STAGING_MEDIA_DISK = 'stagingMedia';

    /** @var list<string> Outside public/, so staging has its own copy. */
    public const array PRIVATE_MEDIA_DISKS = ['supportEvidence', 'commentImages'];

    public static function filesAreReadOnly(): bool
    {
        return config('app.env') === 'staging' && (bool) config('app.files_read_only');
    }

    /**
     * Staging may write only to its own public and private media disks.
     */
    public static function diskIsWritable(?string $disk): bool
    {
        return ! self::filesAreReadOnly() || in_array($disk, [self::STAGING_MEDIA_DISK, ...self::PRIVATE_MEDIA_DISKS], true);
    }

    /**
     * Outside production, production's drives are never written — local and staging may only read
     * the live document archive. In staging, a write is also allowed only to an allowlisted test site;
     * omitting the site ID there means the target is unknown, so it is treated as read-only.
     */
    public static function sharepointIsReadOnly(?string $siteId = null, ?string $driveId = null): bool
    {
        if (config('app.env') === 'production') {
            return false;
        }

        if (in_array($driveId, config('filesystems.sharepoint.production.drive_ids', []), true)) {
            return true;
        }

        if (config('app.env') !== 'staging') {
            return false;
        }

        if ((bool) config('app.sharepoint_read_only')) {
            return true;
        }

        return ! in_array($siteId, config('filesystems.sharepoint.writable_site_ids', []), true)
            || in_array($driveId, config('filesystems.sharepoint.production.drive_ids', []), true);
    }

    /** Staging shares production's IP, which the Mailman proxy admits, so it never writes there. */
    public static function mailmanIsReadOnly(): bool
    {
        return config('app.env') === 'staging';
    }

    public static function ensureFilesAreWritable(): void
    {
        if (self::filesAreReadOnly()) {
            throw StagingResourceReadOnlyException::files();
        }
    }

    public static function ensureDiskIsWritable(?string $disk): void
    {
        if (! self::diskIsWritable($disk)) {
            throw StagingResourceReadOnlyException::files();
        }
    }

    public static function ensureSharepointIsWritable(?string $siteId = null, ?string $driveId = null): void
    {
        if (self::sharepointIsReadOnly($siteId, $driveId)) {
            throw StagingResourceReadOnlyException::sharepoint();
        }
    }

    public static function ensureMailmanIsWritable(): void
    {
        if (self::mailmanIsReadOnly()) {
            throw StagingResourceReadOnlyException::mailman();
        }
    }
}
