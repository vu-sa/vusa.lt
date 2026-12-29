<?php

namespace App\Http\Requests;

use App\Enums\AnimationPace;
use App\Enums\AppBackground;
use App\Enums\AppPrecipitation;
use App\Enums\HeroHeight;
use App\Rules\SafeUrl;
use App\Services\Appearance\HeroPhotos;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateUIPreferencesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'seasonal_decorations' => ['sometimes', 'boolean'],
            'background' => ['sometimes', Rule::enum(AppBackground::class)],
            'precipitation' => ['sometimes', Rule::enum(AppPrecipitation::class)],
            'animations' => ['sometimes', Rule::enum(AnimationPace::class)],
            'hero_weather' => ['sometimes', 'boolean'],
            'hero_height' => ['sometimes', Rule::enum(HeroHeight::class)],
            'hero_photo' => ['sometimes', 'bail', 'string', 'max:64', function (string $attribute, string $value, Closure $fail): void {
                if ($value !== HeroPhotos::AUTO && app(HeroPhotos::class)->find($value) === null) {
                    $fail('validation.exists')->translate(['attribute' => $attribute]);
                }
            }],
            'season_tree_alias' => ['sometimes', 'boolean'],
            'pinned_pages' => ['nullable', 'array'],
            'pinned_pages.*.route' => ['required_with:pinned_pages', 'string'],
            'pinned_pages.*.params' => ['nullable', 'array'],
            'pinned_pages.*.title' => ['nullable', 'string', 'max:255'],
            'pinned_pages.*.url' => ['nullable', 'string', 'max:2048', new SafeUrl],
        ];
    }

    /** @return array{background?: string, precipitation?: string, animations?: string, hero_weather?: bool, hero_height?: string, hero_photo?: string} */
    public function appearance(): array
    {
        $appearance = $this->safe()->only(['background', 'precipitation', 'animations', 'hero_weather', 'hero_height', 'hero_photo']);

        if (isset($appearance['hero_weather'])) {
            $appearance['hero_weather'] = $this->safe()->boolean('hero_weather');
        }

        return $appearance;
    }
}
