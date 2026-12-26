<?php

namespace App\Http\Requests\Concerns;

/** A recovery copy can still hold a page layout; both retired ones had no contents list. */
trait DropsRetiredPageLayout
{
    protected function prepareForValidation(): void
    {
        if (in_array($this->input('layout'), ['focused', 'wide'], true)) {
            $this->merge(['show_table_of_contents' => false]);
        }
    }
}
