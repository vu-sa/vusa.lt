<?php

namespace App\Http\Requests\Api\Admin;

use App\Models\Navigation;
use App\Models\QuickLink;
use Illuminate\Foundation\Http\FormRequest;

class DescribeNavigationUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user->can('viewAny', Navigation::class) || $user->can('viewAny', QuickLink::class);
    }

    /** @return array{url: string} */
    public function rules(): array
    {
        return ['url' => 'required|string|max:500'];
    }
}
