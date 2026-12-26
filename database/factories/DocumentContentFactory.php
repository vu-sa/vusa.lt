<?php

namespace Database\Factories;

use App\Enums\DocumentContentStatus;
use App\Models\Document;
use App\Models\DocumentContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentContent>
 */
class DocumentContentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_id' => Document::factory(),
            'text' => $this->faker->paragraphs(3, true),
            'status' => DocumentContentStatus::Extracted,
            'source_ctag' => 'c:{'.$this->faker->uuid().'},1',
            'extracted_at' => now(),
            'error' => null,
        ];
    }

    public function noText(): static
    {
        return $this->state(fn (): array => [
            'text' => null,
            'status' => DocumentContentStatus::NoText,
            'extracted_at' => now(),
            'error' => null,
        ]);
    }

    public function unsupported(): static
    {
        return $this->state(fn (): array => [
            'text' => null,
            'status' => DocumentContentStatus::Unsupported,
            'extracted_at' => now(),
            'error' => null,
        ]);
    }

    public function tooLarge(): static
    {
        return $this->state(fn (): array => [
            'text' => null,
            'status' => DocumentContentStatus::TooLarge,
            'extracted_at' => now(),
            'error' => null,
        ]);
    }

    public function failed(string $error = 'Extraction failed'): static
    {
        return $this->state(fn (): array => [
            'text' => null,
            'status' => DocumentContentStatus::Failed,
            'extracted_at' => null,
            'error' => $error,
        ]);
    }
}
