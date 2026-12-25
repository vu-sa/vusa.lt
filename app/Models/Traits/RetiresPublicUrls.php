<?php

namespace App\Models\Traits;

/** A changed address goes on record and keeps redirecting (PublicUrlService::recordLegacyUrl()). */
trait RetiresPublicUrls
{
    /** Set to false before saving when the editor chose to let the old address stop working. */
    public bool $keepsRetiredUrls = true;
}
