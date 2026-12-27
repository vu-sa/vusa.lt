<?php

namespace App\Console\Commands;

use App\Enums\KnowledgeItemKind;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeItemStructureNode;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Transitional(structure-texts): remove with database/data/structure-texts.json when a --dry-run on production creates nothing. */
#[Description('Turn the texts the structure graphs used to hold into hidden Wiki articles placed on their nodes')]
#[Signature('wiki:import-structure-texts {--dry-run : Only list what would be created}')]
class ImportStructureTextsCommand extends Command
{
    /** The longest summary the article form accepts. */
    private const int SUMMARY_LIMIT = 200;

    public function handle(): int
    {
        /** @var list<array{places: list<array{graph: string, node: string}>, title: array<string, string>, text: array<string, string>}> $texts */
        $texts = File::json(database_path('data/structure-texts.json'));
        $taken = KnowledgeItemStructureNode::query()->whereNotNull('node')->get(['graph', 'node'])
            ->map(fn (KnowledgeItemStructureNode $place): string => "{$place->graph}:{$place->node}")->all();
        // A draft an editor deleted or moved must not come back.
        $imported = KnowledgeItem::query()->whereNotNull('key')->pluck('key')->all();

        $created = 0;
        $bar = $this->output->createProgressBar(count($texts));
        foreach ($texts as $text) {
            $bar->advance();
            $key = "structure:{$text['places'][0]['graph']}:{$text['places'][0]['node']}";
            $places = array_values(array_filter($text['places'], fn (array $place): bool => ! in_array("{$place['graph']}:{$place['node']}", $taken, true)));
            if ($places === [] || in_array($key, $imported, true)) {
                continue;
            }
            $created++;
            $this->line(" {$text['title']['lt']}", verbosity: $this->option('dry-run') ? null : 'v');
            if (! $this->option('dry-run')) {
                DB::transaction(fn () => $this->createDraft($key, $text, $places));
            }
        }
        $bar->finish();
        $this->newLine();
        $this->info(($this->option('dry-run') ? 'Would create ' : 'Created ').$created.' hidden articles; '.(count($texts) - $created).' texts already have one.');

        return self::SUCCESS;
    }

    /**
     * @param  array{title: array<string, string>, text: array<string, string>}  $text
     * @param  list<array{graph: string, node: string}>  $places
     */
    private function createDraft(string $key, array $text, array $places): void
    {
        $summary = [];
        $description = [];
        foreach ($text['text'] as $locale => $body) {
            [$summary[$locale], $isWhole] = $this->summary($text['title'][$locale], $body);
            $description[$locale] = $isWhole ? '' : '<p>'.e($body).'</p>';
        }
        $item = KnowledgeItem::create([
            'key' => $key, 'kind' => KnowledgeItemKind::Term, 'title' => $text['title'], 'summary' => $summary,
            'description' => array_filter($description), 'is_active' => false,
        ]);
        foreach ($places as $order => $place) {
            $item->structureNodes()->create([...$place, 'order' => $order]);
        }
    }

    /**
     * One sentence opening with the bold title, as every Wiki summary does.
     *
     * @return array{0: string, 1: bool} the summary, and whether it holds the whole text
     */
    private function summary(string $title, string $text): array
    {
        $startsWithTitle = Str::startsWith($text, $title);
        $rest = $startsWithTitle ? Str::substr($text, Str::length($title)) : " – {$text}";
        $room = self::SUMMARY_LIMIT - Str::length($title);
        $isWhole = Str::length($rest) <= $room;
        if (! $isWhole) {
            $sentence = Str::match('/^.+?[.!?](?=\s)/u', $rest);
            $rest = $sentence !== '' && Str::length($sentence) <= $room ? $sentence : Str::limit($rest, $room - 1, '…', preserveWords: true);
        }

        return ['<strong>'.e($title).'</strong>'.e($rest), $isWhole];
    }
}
