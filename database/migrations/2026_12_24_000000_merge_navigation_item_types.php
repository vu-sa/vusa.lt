<?php

use App\Services\NavigationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Six overlapping item types become link, card, heading and divider; every item keeps the look it had. */
return new class extends Migration
{
    public function up(): void
    {
        $this->retype(function (array $attributes, object $row): array {
            $type = $attributes['type'] ?? null;
            // Any image not asked to be a thumbnail was already drawn as a card, whatever the type said.
            $isCard = (int) $row->parent_id !== 0 && ! empty($attributes['image'])
                && ($attributes['image_render'] ?? 'card') !== 'thumbnail'
                && ! in_array($type, ['divider', 'heading'], true);

            $newType = match (true) {
                $isCard => 'card',
                $type === 'category-link' => 'heading',
                in_array($type, ['block-link', 'full-height-background-link'], true) => 'link',
                default => $type,
            };

            return $newType === null ? $attributes : ['type' => $newType] + $attributes;
        });
    }

    public function down(): void
    {
        $this->retype(function (array $attributes, object $row): array {
            $isCategory = ($attributes['location'] ?? null) === 'footer' || ! empty($attributes['icon']) || ! in_array($row->url, ['', '#'], true);

            return match (true) {
                ($attributes['type'] ?? null) === 'card' => ['type' => 'full-height-background-link'] + $attributes,
                ($attributes['type'] ?? null) === 'heading' && $isCategory => ['type' => 'category-link'] + $attributes,
                default => $attributes,
            };
        });
    }

    /** @param  Closure(array<string, mixed>, object): array<string, mixed>  $change */
    private function retype(Closure $change): void
    {
        DB::table('navigation')->whereNotNull('extra_attributes')->orderBy('id')->each(function (object $row) use ($change): void {
            $attributes = json_decode((string) $row->extra_attributes, true);

            if (! is_array($attributes) || ($changed = $change($attributes, $row)) === $attributes) {
                return;
            }

            DB::table('navigation')->where('id', $row->id)->update([
                'extra_attributes' => json_encode($changed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => DB::raw('updated_at'),
            ]);
        });

        NavigationService::clearCache();
    }
};
