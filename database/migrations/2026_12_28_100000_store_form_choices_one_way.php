<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array SOURCES = [
        'App\Models\Tenant' => 'tenant',
        'App\Models\Institution' => 'institution',
    ];

    public function up(): void
    {
        foreach (self::SOURCES as $model => $source) {
            DB::table('form_fields')
                ->whereNull('option_source')
                ->where('options_model', $model)
                ->update(['option_source' => $source, 'updated_at' => DB::raw('updated_at')]);
        }

        foreach (DB::table('form_fields')->whereNotNull('options')->pluck('options', 'id') as $id => $json) {
            $options = json_decode((string) $json, true, flags: JSON_THROW_ON_ERROR);
            $converted = is_array($options) ? array_map($this->choice(...), array_values($options)) : null;

            if ($converted !== $options) {
                DB::table('form_fields')->where('id', $id)->update([
                    'options' => $converted === null ? null : json_encode($converted, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
                    'updated_at' => DB::raw('updated_at'),
                ]);
            }
        }

        Schema::table('form_fields', function (Blueprint $table): void {
            $table->dropColumn(['options_model', 'options_model_field']);
        });
    }

    /** The choices stay converted: the previous code reads both shapes. */
    public function down(): void
    {
        Schema::table('form_fields', function (Blueprint $table): void {
            $table->string('options_model')->nullable()->after('option_source');
            $table->string('options_model_field')->nullable()->after('options_model');
        });
    }

    /** @return array{value: string|int|float|null, label: array{lt: string|null, en: string|null}} */
    private function choice(mixed $option): array
    {
        $isText = fn (mixed $value): bool => is_string($value) || is_int($value) || is_float($value);
        $value = is_array($option) ? ($option['value'] ?? null) : $option;
        $value = $isText($value) ? $value : null;
        $label = is_array($option) ? ($option['label'] ?? null) : null;

        if (is_array($label)) {
            $label = array_map(fn (mixed $text): ?string => $isText($text) ? (string) $text : null, $label);

            return ['value' => $value, 'label' => ['lt' => $label['lt'] ?? null, 'en' => $label['en'] ?? null]];
        }

        // Visitors saw this one text in both languages.
        $text = $isText($label) ? (string) $label : ($value === null ? null : (string) $value);

        return ['value' => $value, 'label' => ['lt' => $text, 'en' => $text]];
    }
};
