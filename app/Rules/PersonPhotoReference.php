<?php

namespace App\Rules;

use App\Actions\Media\SyncImageMedia;
use App\Models\PendingUpload;
use App\Models\User;
use App\Services\Media\PersonPhotos;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PersonPhotoReference implements ValidationRule
{
    /** @param  User|Closure(string): ?User|null  $person */
    public function __construct(private readonly User|Closure|null $person, private readonly User $actor) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (SyncImageMedia::stagedMediaQuery($this->actor, (int) $value)
            ->where('collection_name', PendingUpload::COLLECTION)->exists()) {
            return;
        }

        $person = $this->person instanceof Closure ? ($this->person)($attribute) : $this->person;
        if ($person === null || ! app(PersonPhotos::class)->visible($person, $this->actor)->whereKey((int) $value)->exists()) {
            $fail('dutiables.photos.reference')->translate();
        }
    }
}
