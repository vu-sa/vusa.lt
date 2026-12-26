<?php

namespace App\Services\ContentResolution\Resolvers;

use App\Enums\ContentPartEnum;
use App\Models\ContentPart;
use App\Models\Form;
use App\Services\ContentResolution\ResolutionContext;
use App\Services\ContentResolution\ResolvesContentPart;
use App\Services\FormOptionResolver;
use App\Services\Forms\FormPresenter;
use App\Settings\FormSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class FormBlockResolver implements ResolvesContentPart
{
    public function __construct(
        private readonly FormOptionResolver $options,
        private readonly FormSettings $settings,
    ) {}

    public function resolve(Collection $parts, ResolutionContext $context): array
    {
        $forms = Form::query()->whereKey(self::formIds($parts))
            ->with($context->isPreview ? ['formFields', 'tenant'] : ['formFields'])
            ->get()->keyBy('id');
        $definitions = $forms->map(fn (Form $form) => $this->resolveForm($form, $context));

        return $parts->map(fn (ContentPart $part) => $definitions->get(self::formId($part) ?? '') ?? self::unavailable())->all();
    }

    /** @param Collection<int, ContentPart> $parts */
    public static function cacheSeconds(Collection $parts, int $maximum, Carbon $observedAt): int
    {
        $ids = self::formIds($parts);
        if ($ids === []) {
            return $maximum;
        }

        $forms = Form::query()->whereKey($ids)->get(['publish_time', 'close_time']);
        $next = $forms->flatMap(fn (Form $form) => [$form->publish_time, $form->close_time])
            ->filter(fn (?Carbon $time) => $time?->gt($observedAt))
            ->min();

        return $next === null ? $maximum : min($maximum, max(0, $next->timestamp - now()->timestamp - 1));
    }

    /** @return array{type: 'form', status: 'unavailable', form: null} */
    private static function unavailable(): array
    {
        return ['type' => ContentPartEnum::FORM->value, 'status' => 'unavailable', 'form' => null];
    }

    /** @return array{type: 'form', status: 'open'|'closed'|'unavailable', form: array<string, mixed>|null} */
    private function resolveForm(Form $form, ResolutionContext $context): array
    {
        if (! $form->isPublished() || $this->settings->isSpecialRegistrationForm($form->id)) {
            return self::unavailable();
        }

        if ($form->isClosed()) {
            if ($context->isPreview && ! $context->previewUser?->can('view', $form)) {
                return self::unavailable();
            }

            return [
                'type' => ContentPartEnum::FORM->value,
                'status' => 'closed',
                'form' => [
                    'name' => (string) $form->getTranslation('name', $context->locale),
                    'closed_message' => FormPresenter::closedMessage($form, $context->locale),
                ],
            ];
        }

        return [
            'type' => ContentPartEnum::FORM->value,
            'status' => 'open',
            'form' => FormPresenter::publicDefinition($form->setLocale($context->locale), $this->options),
        ];
    }

    /**
     * @param  Collection<int, ContentPart>  $parts
     * @return list<string>
     */
    private static function formIds(Collection $parts): array
    {
        return $parts->map(self::formId(...))->filter()->unique()->values()->all();
    }

    private static function formId(ContentPart $part): ?string
    {
        $id = $part->options['formId'] ?? null;

        return Str::isUlid($id) ? strtolower($id) : null;
    }
}
