<?php

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Services\LimeSurvey\LimeSurveyLssBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->builder = new LimeSurveyLssBuilder;
});

/**
 * Build a survey with one question of each supported type and return the parsed document.
 */
function buildDocument(?Survey $survey = null): SimpleXMLElement
{
    $survey ??= Survey::factory()->create([
        'name' => ['lt' => 'Studijų kokybė', 'en' => 'Study quality'],
        'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
        'welcome_text' => ['lt' => 'Sveiki', 'en' => 'Welcome'],
    ]);

    $order = 0;

    foreach (SurveyQuestionType::cases() as $type) {
        SurveyQuestion::factory()->ofType($type)->create([
            'survey_id' => $survey->id,
            'title' => 'K'.($order + 1),
            'order' => $order++,
        ]);
    }

    $xml = (new LimeSurveyLssBuilder)->build($survey->fresh('sections.questions'));

    return new SimpleXMLElement($xml);
}

describe('document shape', function (): void {
    test('produces a Survey document with the sections the LimeSurvey importer reads', function (): void {
        $doc = buildDocument();

        expect((string) $doc->LimeSurveyDocType)->toBe('Survey');
        expect((int) $doc->DBVersion)->toBeGreaterThan(156);

        foreach (['surveys', 'surveys_languagesettings', 'groups', 'group_l10ns', 'questions', 'question_l10ns', 'answers', 'answer_l10ns'] as $section) {
            expect(isset($doc->{$section}))->toBeTrue("missing section: {$section}");
        }
    });

    test('declares both locales with lt as the base language', function (): void {
        $doc = buildDocument();

        $languages = [];
        foreach ($doc->languages->language as $language) {
            $languages[] = (string) $language;
        }

        expect($languages)->toBe(['lt', 'en']);
        expect((string) $doc->surveys->rows->row[0]->language)->toBe('lt');
        expect((string) $doc->surveys->rows->row[0]->additional_languages)->toBe('en');
    });

    test('every section lists its fieldnames and every row matches them', function (): void {
        $doc = buildDocument();

        foreach (['surveys', 'groups', 'questions', 'answers'] as $section) {
            $fields = [];
            foreach ($doc->{$section}->fields->fieldname as $fieldname) {
                $fields[] = (string) $fieldname;
            }

            expect($fields)->not->toBeEmpty();

            foreach ($doc->{$section}->rows->row as $row) {
                $keys = array_keys((array) $row);
                expect($keys)->toEqualCanonicalizing($fields, "row keys diverge in {$section}");
            }
        }
    });
});

describe('questions', function (): void {
    test('emits one question row per question with the LimeSurvey type code', function (): void {
        $doc = buildDocument();

        $types = [];
        foreach ($doc->questions->rows->row as $row) {
            $types[] = (string) $row->type;
        }

        expect($types)->toBe(['S', 'T', 'L', '!', 'M', 'Y', '5', 'L', 'F', 'N', 'D']);
    });

    test('puts question text in question_l10ns, once per language', function (): void {
        $doc = buildDocument();

        $byLanguage = [];
        foreach ($doc->question_l10ns->rows->row as $row) {
            $byLanguage[(string) $row->language][] = (string) $row->qid;
        }

        expect(array_keys($byLanguage))->toEqualCanonicalizing(['lt', 'en']);
        expect($byLanguage['lt'])->toHaveCount(15);
        expect($byLanguage['en'])->toHaveCount(15);
    });

    test('writes multiple choice options and matrix statements as subquestions, everything else as answers', function (): void {
        $doc = buildDocument();

        $themes = [];
        foreach ($doc->questions->rows->row as $row) {
            $themes[(string) $row->qid] = (string) $row->question_theme_name;
        }

        $subquestions = [];
        foreach ($doc->subquestions->rows->row as $row) {
            $subquestions[$themes[(string) $row->parent_qid]][] = (string) $row->title;
        }

        $answers = [];
        foreach ($doc->answers->rows->row as $row) {
            $answers[$themes[(string) $row->qid]][] = (string) $row->code;
        }

        expect($subquestions)->toBe(['multiplechoice' => ['A1', 'A2'], 'arrays/array' => ['R1', 'R2']])
            ->and($answers)->toBe([
                'listradio' => ['A1', 'A2', '1', '2', '3', '4', '5'],
                'list_dropdown' => ['A1', 'A2'],
                'arrays/array' => ['1', '2', '3', '4', '5'],
            ]);
    });

    test('carries number limits, the date format and the Other choice', function (): void {
        $survey = Survey::factory()->create();
        SurveyQuestion::factory()->ofType(SurveyQuestionType::Number)->for($survey)->create(['title' => 'K1', 'number_min' => 0, 'number_max' => 2.5, 'is_integer' => true]);
        SurveyQuestion::factory()->ofType(SurveyQuestionType::Date)->for($survey)->create(['title' => 'K2', 'order' => 1]);
        SurveyQuestion::factory()->ofType(SurveyQuestionType::Dropdown)->for($survey)->create(['title' => 'K3', 'order' => 2, 'has_other' => true]);

        $doc = new SimpleXMLElement((new LimeSurveyLssBuilder)->build($survey->fresh()));
        $attributes = [];
        foreach ($doc->question_attributes->rows->row as $row) {
            $attributes[(string) $row->attribute] = (string) $row->value;
        }

        expect($attributes)->toBe(['min_num_value_n' => '0', 'max_num_value_n' => '2.5', 'num_value_int_only' => '1', 'date_format' => 'yyyy-mm-dd'])
            ->and((string) $doc->questions->rows->row[2]->other)->toBe('Y')
            ->and((string) $doc->questions->rows->row[0]->other)->toBe('N');
    });

    test('links every answer_l10n to an answer that exists', function (): void {
        $doc = buildDocument();

        $aids = [];
        foreach ($doc->answers->rows->row as $row) {
            $aids[] = (string) $row->aid;
        }

        foreach ($doc->answer_l10ns->rows->row as $row) {
            expect($aids)->toContain((string) $row->aid);
        }
    });

    test('marks required questions mandatory', function (): void {
        $survey = Survey::factory()->create();
        SurveyQuestion::factory()->create(['survey_id' => $survey->id, 'is_required' => true, 'title' => 'K1', 'order' => 0]);
        SurveyQuestion::factory()->create(['survey_id' => $survey->id, 'is_required' => false, 'title' => 'K2', 'order' => 1]);

        $doc = new SimpleXMLElement((new LimeSurveyLssBuilder)->build($survey->fresh('sections.questions')));

        $mandatory = [];
        foreach ($doc->questions->rows->row as $row) {
            $mandatory[(string) $row->title] = (string) $row->mandatory;
        }

        expect($mandatory)->toBe(['K1' => 'Y', 'K2' => 'N']);
    });
});

describe('grouping', function (): void {
    test('emits each section and its relevance, including repeated titles and escaped intros', function (): void {
        $survey = Survey::factory()->create();
        $first = $survey->sections()->sole();
        $second = SurveySection::factory()->for($survey)->create([
            'title' => $first->getTranslations('title'),
            'intro' => ['lt' => '<b>{1}</b>'],
        ]);
        $third = SurveySection::factory()->for($survey)->create();
        $decider = SurveyQuestion::factory()->ofType(SurveyQuestionType::SingleChoice)->for($survey)->create([
            'title' => 'K1', 'is_required' => true,
        ]);
        $first->update([
            'decides_by_question_id' => $decider->id,
            'branches' => [['code' => 'A1', 'section_id' => $third->id, 'ends' => false]],
        ]);
        SurveyQuestion::factory()->for($survey)->create(['survey_section_id' => $second->id, 'title' => 'K2']);
        SurveyQuestion::factory()->for($survey)->create([
            'survey_section_id' => $third->id,
            'title' => 'K3',
            'visible_if' => ['match' => 'all', 'rules' => [['question_id' => $decider->id, 'operator' => 'is', 'value' => 'A1']]],
        ]);

        $doc = new SimpleXMLElement((new LimeSurveyLssBuilder)->build($survey->fresh('sections.questions')));

        expect($doc->groups->rows->row->count())->toBe(3)
            ->and((string) $doc->surveys->rows->row[0]->showgroupinfo)->toBe('B')
            ->and((string) $doc->groups->rows->row[1]->grelevance)->toBe('(!(K1.NAOK == "A1"))')
            ->and((string) $doc->groups->rows->row[2]->grelevance)->toBe('1')
            ->and((string) $doc->questions->rows->row[2]->relevance)->toBe('(K1.NAOK == "A1")')
            ->and((string) $doc->group_l10ns->rows->row[2]->description)->toBe('&lt;b&gt;&#123;1&#125;&lt;/b&gt;');

        $gids = [];
        foreach ($doc->questions->rows->row as $row) {
            $gids[(string) $row->title] = (string) $row->gid;
        }

        expect($gids)->toBe(['K1' => '1', 'K2' => '2', 'K3' => '3']);
    });
});

describe('escaping', function (): void {
    test('a CDATA terminator in author text cannot break the document', function (): void {
        $survey = Survey::factory()->create();

        SurveyQuestion::factory()->create([
            'survey_id' => $survey->id,
            'title' => 'K1',
            'question' => ['lt' => 'Ar patinka ]]> tai?', 'en' => 'Do you like ]]> this?'],
            'order' => 0,
        ]);

        $xml = (new LimeSurveyLssBuilder)->build($survey->fresh('sections.questions'));

        // Parses at all — the real assertion, since a broken CDATA makes this throw.
        $doc = new SimpleXMLElement($xml);

        $text = (string) $doc->question_l10ns->rows->row[0]->question;
        expect($text)->toBe('Ar patinka ]]&gt; tai?');
    });

    test('escapes HTML and expressions in author text', function (): void {
        $survey = Survey::factory()->create();

        SurveyQuestion::factory()->create([
            'survey_id' => $survey->id,
            'title' => 'K1',
            'question' => ['lt' => "<b>Kaip</b> & {1+1}\nkodėl?", 'en' => '<strong>How</strong> & why?'],
            'order' => 0,
        ]);

        $doc = new SimpleXMLElement((new LimeSurveyLssBuilder)->build($survey->fresh('sections.questions')));

        expect((string) $doc->question_l10ns->rows->row[0]->question)->toBe("&lt;b&gt;Kaip&lt;/b&gt; &amp; &#123;1+1&#125;<br>\nkodėl?");
    });
});

describe('survey settings', function (): void {
    test('writes times in UTC, which LimeSurvey compares against', function (): void {
        $survey = Survey::factory()->create(['starts_at' => '2026-12-01 10:00:00']);
        SurveyQuestion::factory()->create(['survey_id' => $survey->id, 'title' => 'K1']);

        $doc = new SimpleXMLElement($this->builder->build($survey->fresh('sections.questions')));

        expect((string) $doc->surveys->rows->row[0]->startdate)->toBe('2026-12-01 08:00:00');
    });

    test('carries anonymity and the response window into the surveys row', function (): void {
        $survey = Survey::factory()->create([
            'is_anonymous' => true,
            'starts_at' => '2026-09-01 08:00:00',
            'ends_at' => '2026-09-30 20:00:00',
        ]);
        SurveyQuestion::factory()->create(['survey_id' => $survey->id, 'title' => 'K1', 'order' => 0]);

        $doc = new SimpleXMLElement((new LimeSurveyLssBuilder)->build($survey->fresh('sections.questions')));
        $row = $doc->surveys->rows->row[0];

        expect((string) $row->anonymized)->toBe('Y');
        expect((string) $row->active)->toBe('N');
        expect((string) $row->startdate)->toBe('2026-09-01 05:00:00');
        expect((string) $row->expires)->toBe('2026-09-30 17:00:00');
    });

    test('a non-anonymous survey is datestamped', function (): void {
        $survey = Survey::factory()->create(['is_anonymous' => false]);
        SurveyQuestion::factory()->create(['survey_id' => $survey->id, 'title' => 'K1', 'order' => 0]);

        $doc = new SimpleXMLElement((new LimeSurveyLssBuilder)->build($survey->fresh('sections.questions')));

        expect((string) $doc->surveys->rows->row[0]->anonymized)->toBe('N');
        expect((string) $doc->surveys->rows->row[0]->datestamp)->toBe('Y');
    });

    test('is on the public list only when the author asked for it', function (bool $listed, string $expected): void {
        $survey = Survey::factory()->create(['is_listed' => $listed]);
        SurveyQuestion::factory()->create(['survey_id' => $survey->id, 'title' => 'K1']);

        $doc = new SimpleXMLElement($this->builder->build($survey->fresh('sections.questions')));

        expect((string) $doc->surveys->rows->row[0]->listpublic)->toBe($expected);
    })->with([[true, 'Y'], [false, 'N']]);

    test('Lithuanian respondents write decimals with a comma', function (): void {
        $formats = [];
        foreach (buildDocument()->surveys_languagesettings->rows->row as $row) {
            $formats[(string) $row->surveyls_language] = (string) $row->surveyls_numberformat;
        }

        expect($formats)->toBe(['lt' => '1', 'en' => '0']);
    });

    test('titles the survey per language', function (): void {
        $doc = buildDocument();

        $titles = [];
        foreach ($doc->surveys_languagesettings->rows->row as $row) {
            $titles[(string) $row->surveyls_language] = (string) $row->surveyls_title;
        }

        expect($titles)->toBe(['lt' => 'Studijų kokybė', 'en' => 'Study quality']);
    });
});
