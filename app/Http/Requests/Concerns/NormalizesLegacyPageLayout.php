<?php

namespace App\Http\Requests\Concerns;

use App\Enums\PageLayoutEnum;

trait NormalizesLegacyPageLayout
{
    protected function prepareForValidation(): void
    {
        if ($this->input('layout') === 'focused') {
            $this->merge([
                'layout' => PageLayoutEnum::DEFAULT->value,
                'show_table_of_contents' => false,
            ]);
        }
    }
}
