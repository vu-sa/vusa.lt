<?php

namespace App\Console\Commands;

use App\Models\Institution;
use App\Models\StudyProgram;
use App\Settings\AtstovavimasSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Transitional(program-committees): remove with its test once production has run it with --apply.
 * Nothing else uses it.
 */
#[Description('Link study programmes to their committees by name; previews unless --apply is given')]
#[Signature('study-programs:link-committees
                            {--apply : Save the proposed links}')]
class LinkStudyProgramCommittees extends Command
{
    private const string ENDINGS = '/(iosios|osios|ioji|oji|ųjų|iai|ius|ių|io|ai|as|is|ys|us|os|ės|ų|a|e|ė|i|o|s|y)$/u';

    public function handle(AtstovavimasSettings $settings): int
    {
        $committees = Institution::query()->where('is_active', true)
            ->whereHas('types', fn ($types) => $types->whereKey($settings->studyProgramCommitteeTypeIds()))
            ->with('tenant:id,shortname')->orderBy('tenant_id')->orderBy('name')->get();
        // A programme somebody has already linked is left as they set it.
        $programs = StudyProgram::query()->offered()->with('tenant:id,shortname')->orderBy('tenant_id')->orderBy('name')->get();
        $linkedIds = DB::table('institution_study_program')->distinct()->pluck('study_program_id')->all();
        $linkedCommitteeIds = DB::table('institution_study_program')->distinct()->pluck('institution_id')->all();

        $claims = [];
        $unmatched = [];
        $this->withProgressBar($committees, function (Institution $committee) use ($programs, $linkedCommitteeIds, &$claims, &$unmatched): void {
            $matches = $this->matches($committee, $programs->where('tenant_id', $committee->tenant_id));
            foreach ($matches as [$program, $exact]) {
                $claims[$program->id][] = ['committee' => $committee, 'exact' => $exact];
            }
            if ($matches === [] && ! in_array($committee->id, $linkedCommitteeIds, true)) {
                $unmatched[] = $committee;
            }
        });
        $this->newLine(2);

        $links = [];
        $ambiguous = [];
        foreach ($programs->whereIn('id', array_keys($claims))->whereNotIn('id', $linkedIds) as $program) {
            // A committee naming the degree wins over one that only shares the name.
            $exact = array_filter($claims[$program->id], fn (array $claim): bool => $claim['exact']);
            $claimants = array_values($exact === [] ? $claims[$program->id] : $exact);
            if (count($claimants) === 1) {
                $links[] = ['program' => $program, 'committee' => $claimants[0]['committee']];
            } else {
                $ambiguous[] = ['program' => $program, 'committees' => array_column($claimants, 'committee')];
            }
        }

        $this->components->info('Proposed links: '.count($links));
        $this->table(['Unit', 'Programme', 'Committee'], array_map(fn (array $link): array => [
            $link['program']->tenant->shortname, $this->label($link['program']), $link['committee']->name,
        ], $links));

        $this->components->info('Several committees fit, choose by hand: '.count($ambiguous));
        $this->table(['Unit', 'Programme', 'Committees'], array_map(fn (array $row): array => [
            $row['program']->tenant->shortname, $this->label($row['program']), implode(' | ', array_map(fn (Institution $committee): string => (string) $committee->name, $row['committees'])),
        ], $ambiguous));

        $this->components->info('Committees without a match: '.count($unmatched));
        $this->table(['Unit', 'Committee'], array_map(fn (Institution $committee): array => [$committee->tenant?->shortname, $committee->name], $unmatched));

        $left = $programs->whereNotIn('id', [...array_keys($claims), ...$linkedIds]);
        $this->components->info('Programmes without a match: '.$left->count());
        $this->table(['Unit', 'Programme'], $left->map(fn (StudyProgram $program): array => [$program->tenant->shortname, $this->label($program)])->values()->all());

        if (! $this->option('apply')) {
            $this->components->warn('Preview only. Run again with --apply to save the proposed links.');

            return self::SUCCESS;
        }

        $saved = DB::table('institution_study_program')->insertOrIgnore(array_map(fn (array $link): array => [
            'institution_id' => $link['committee']->id, 'study_program_id' => $link['program']->id,
        ], $links));
        $this->components->info("Saved {$saved} links.");

        return self::SUCCESS;
    }

    /**
     * The whole name first, then a joint committee's name taken apart: after a degree in brackets, and as a
     * last resort at every "ir", which counts only when each part is a programme.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @return list<array{0: StudyProgram, 1: bool}> The programme and whether the committee names its degree.
     */
    private function matches(Institution $committee, Collection $programs): array
    {
        $name = (string) preg_replace('/\bVU( (TSPMI|[A-ZŠŽ]\p{L}*F))?(?=\s)/u', ' ', $committee->getTranslation('name', 'lt'));
        $name = (string) preg_replace('/\(LT ir EN\)|\(su specializacijomis\)|\bstudijų program(os|ų) komitetas\b|\bjungtin(is|ės)\b( komitetas\b)?|\bSPK\b|\(\s*\)/iu', ' ', $name);

        $joint = preg_split('/(?<=\))\s*(?:,|\bir\b)\s*|\s+bei\s+/u', $name) ?: [];
        $every = preg_split('/\s+ir\s+|,/u', (string) preg_replace('/\([^)]*\)/u', ' ', $name)) ?: [];

        foreach ([[$name], $joint] as $parts) {
            $found = array_merge(...array_map(fn (string $part): array => $this->programsNamed($part, $programs), $parts));
            if ($found !== []) {
                return $found;
            }
        }

        $found = array_map(fn (string $part): array => $this->programsNamed($part, $programs), $every);

        return in_array([], $found, true) || $this->parse($name)[1] !== [] ? [] : array_merge(...$found);
    }

    /**
     * @param  Collection<int, StudyProgram>  $programs
     * @return list<array{0: StudyProgram, 1: bool}>
     */
    private function programsNamed(string $name, Collection $programs): array
    {
        [$key, $degrees] = $this->parse($name);

        return $programs
            ->filter(fn (StudyProgram $program): bool => $key !== '' && $key === $this->parse($program->getTranslation('name', 'lt'))[0]
                && ($degrees === [] || in_array($program->degree, $degrees, true)))
            ->map(fn (StudyProgram $program): array => [$program, $degrees !== []])->values()->all();
    }

    /** @return array{0: string, 1: list<string>} Word stems, since committee names decline ("Istorijos" for "Istorija"). */
    private function parse(string $name): array
    {
        $degreePattern = '/\((?:BA|MA)(?:\s+ir\s+(?:BA|MA))?\)|(?<!\p{L})(?:BA|MA)(?!\p{L})/u';
        preg_match_all($degreePattern, $name, $brackets);
        preg_match_all('/BA|MA/', implode(' ', $brackets[0]), $degrees);
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) preg_replace($degreePattern, ' ', $name)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return [
            implode(' ', array_map(fn (string $word): string => mb_strlen($word) > 3 ? (string) preg_replace(self::ENDINGS, '', $word) : $word, $words)),
            array_values(array_unique($degrees[0])),
        ];
    }

    private function label(StudyProgram $program): string
    {
        return "{$program->name} ({$program->degree})";
    }
}
