<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->json('title');
            $table->json('description')->nullable();
            $table->date('date');
            $table->json('links')->nullable();
            $table->unsignedInteger('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('date');
        });

        $this->copyDatedSections();

        Schema::table('knowledge_sections', function (Blueprint $table): void {
            $table->dropColumn('date');
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_sections', function (Blueprint $table): void {
            $table->date('date')->nullable()->after('description');
        });

        Schema::dropIfExists('trainings');
    }

    /** A dated section was a training; its articles stay where they are and are linked from the new page. */
    private function copyDatedSections(): void
    {
        foreach (DB::table('knowledge_sections')->whereNotNull('date')->orderBy('date')->get() as $section) {
            $articles = DB::table('knowledge_items')->where('knowledge_section_id', $section->id)->orderBy('order')->orderBy('id')->get(['id', 'title']);
            $lead = json_decode((string) $section->description, true) ?: [];
            $description = [];
            foreach (['lt', 'en'] as $locale) {
                $items = $articles->map(function (object $article) use ($locale): string {
                    $titles = json_decode((string) $article->title, true) ?: [];
                    $title = ($titles[$locale] ?? '') ?: ($titles['lt'] ?? '');

                    return '<li><p><a href="/mano/knowledge/items/'.$article->id.'" data-knowledge-id="'.$article->id.'">'.e($title).'</a></p></li>';
                })->implode('');
                $text = trim((string) ($lead[$locale] ?? ''));
                $html = ($text !== '' ? '<p>'.e($text).'</p>' : '').($items !== '' ? "<ul>{$items}</ul>" : '');
                if ($html !== '') {
                    $description[$locale] = $html;
                }
            }

            DB::table('trainings')->insert([
                'id' => (string) Str::ulid(),
                'title' => $section->title,
                'description' => $description === [] ? null : json_encode($description, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'date' => $section->date,
                'tenant_id' => $section->tenant_id,
                'created_by' => $section->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
