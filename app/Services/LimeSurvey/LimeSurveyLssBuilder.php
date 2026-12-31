<?php

namespace App\Services\LimeSurvey;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Support\Surveys\RelevanceCompiler;
use App\Support\Surveys\SurveyFlow;
use XMLWriter;

/**
 * Renders a Survey as a LimeSurvey .lss document: RemoteControl cannot add questions or answers,
 * so an XML import is the only way in. Traps: `.ai/rules/limesurvey.md`.
 */
class LimeSurveyLssBuilder
{
    /** Above the importer's legacy column mapping. */
    private const int DB_VERSION = 720;

    /** Fixed: the only required translation, whatever language the request runs in. */
    private const string BASE_LANGUAGE = 'lt';

    /** Document-local ids; LimeSurvey remaps them. Subquestions share the question id space. */
    private int $nextQid = 1;

    private int $nextAid = 1;

    /** Stored as the LimeSurvey administrator's name; tells our survey from another one under the same id. */
    public static function marker(Survey $survey): string
    {
        return 'vusa.lt '.$survey->id;
    }

    /**
     * @return string The .lss XML document.
     */
    public function build(Survey $survey): string
    {
        $this->nextQid = 1;
        $this->nextAid = 1;

        $flow = new SurveyFlow($survey->loadMissing('sections.questions')->sections);
        $relevance = (new RelevanceCompiler($flow))->compile();
        $languages = $this->languages($survey, $flow);
        $baseLanguage = $languages[0];

        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->setIndent(true);
        $writer->setIndentString('  ');
        $writer->startDocument('1.0', 'UTF-8');

        $writer->startElement('document');
        $writer->writeElement('LimeSurveyDocType', 'Survey');
        $writer->writeElement('DBVersion', (string) self::DB_VERSION);

        $writer->startElement('languages');
        foreach ($languages as $language) {
            $writer->writeElement('language', $language);
        }
        $writer->endElement();

        $this->writeSurveys($writer, $survey, $languages, $baseLanguage);
        $this->writeLanguageSettings($writer, $survey, $languages);
        $this->writeGroups($writer, $flow->sections, $languages, $baseLanguage, $relevance['sections']);
        $this->writeQuestions($writer, $flow->sections, $languages, $baseLanguage, $relevance['questions']);

        $writer->endElement(); // document
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * Locales the survey is emitted in: the app's base locale first, then any other locale
     * for which at least one question has been translated.
     *
     * @return list<string>
     */
    private function languages(Survey $survey, SurveyFlow $flow): array
    {
        $base = self::BASE_LANGUAGE;
        $languages = [$base];

        foreach (config('app.locales', ['lt', 'en']) as $locale) {
            if ($locale !== $base && $this->hasContentIn($survey, $flow, $locale)) {
                $languages[] = $locale;
            }
        }

        return $languages;
    }

    private function hasContentIn(Survey $survey, SurveyFlow $flow, string $locale): bool
    {
        return filled($survey->getTranslation('name', $locale, false))
            || array_any($flow->sections, fn (SurveySection $section): bool => filled($section->getTranslation('title', $locale, false))
                || filled($section->getTranslation('intro', $locale, false)))
            || array_any($flow->questions, fn (SurveyQuestion $question): bool => filled($question->getTranslation('question', $locale, false))
                || filled($question->getTranslation('help', $locale, false))
                || array_any([...$question->normalizedOptions(), ...$question->normalizedRows()], fn (array $item): bool => filled($item['label'][$locale] ?? null)));
    }

    /**
     * @param  list<string>  $languages
     */
    private function writeSurveys(XMLWriter $writer, Survey $survey, array $languages, string $baseLanguage): void
    {
        $additional = array_slice($languages, 1);

        $this->writeSection($writer, 'surveys', [[
            'sid' => 1,
            'admin' => self::marker($survey),
            'active' => 'N',
            'language' => $baseLanguage,
            'additional_languages' => implode(' ', $additional),
            // 'G' renders one question group per page.
            'format' => 'G',
            'anonymized' => $survey->is_anonymous ? 'Y' : 'N',
            // Anonymous surveys must not keep per-response timing/token linkage either.
            'savetimings' => 'N',
            'datestamp' => $survey->is_anonymous ? 'N' : 'Y',
            'ipaddr' => 'N',
            'refurl' => 'N',
            'startdate' => LimeSurveyTime::format($survey->starts_at),
            'expires' => LimeSurveyTime::format($survey->ends_at),
            'template' => config('services.limesurvey.theme'),
            'showwelcome' => 'Y',
            'showprogress' => 'Y',
            'allowprev' => 'Y',
            'showxquestions' => 'N',
            'showgroupinfo' => 'B',
            'shownoanswer' => 'N',
            // Saving for later asks for a name and an email, which an anonymous survey must not.
            'allowsave' => 'N',
            'allowregister' => 'N',
            'listpublic' => $survey->is_listed ? 'Y' : 'N',
        ]]);
    }

    /**
     * @param  list<string>  $languages
     */
    private function writeLanguageSettings(XMLWriter $writer, Survey $survey, array $languages): void
    {
        $rows = [];

        foreach ($languages as $language) {
            $rows[] = [
                'surveyls_survey_id' => 1,
                'surveyls_language' => $language,
                // Lithuanian writes 2,5; with the default LimeSurvey refuses it.
                'surveyls_numberformat' => $language === self::BASE_LANGUAGE ? 1 : 0,
                'surveyls_title' => $this->text($this->firstFilled($survey->getTranslation('name', $language, false), $survey->getTranslation('name', $languages[0], false))),
                'surveyls_description' => $this->text($survey->getTranslation('description', $language, false)),
                'surveyls_welcometext' => $this->text($survey->getTranslation('welcome_text', $language, false)),
            ];
        }

        $this->writeSection($writer, 'surveys_languagesettings', $rows);
    }

    /**
     * @param  array<string, SurveySection>  $sections
     * @param  list<string>  $languages
     * @param  array<string, string>  $relevance
     */
    private function writeGroups(XMLWriter $writer, array $sections, array $languages, string $baseLanguage, array $relevance): void
    {
        $groupRows = [];
        $l10nRows = [];
        $gid = 1;

        foreach ($sections as $section) {
            $groupRows[] = [
                'gid' => $gid,
                'sid' => 1,
                'group_order' => $gid,
                'randomization_group' => '',
                'grelevance' => $relevance[$section->id],
            ];

            foreach ($languages as $language) {
                $l10nRows[] = [
                    'id' => count($l10nRows) + 1,
                    'gid' => $gid,
                    'group_name' => $this->text($this->firstFilled($section->getTranslation('title', $language, false), $section->getTranslation('title', $baseLanguage, false))),
                    'description' => $this->text($section->getTranslation('intro', $language, false)),
                    'language' => $language,
                ];
            }

            $gid++;
        }

        $this->writeSection($writer, 'groups', $groupRows);
        $this->writeSection($writer, 'group_l10ns', $l10nRows);
    }

    /**
     * @param  array<string, SurveySection>  $sections
     * @param  list<string>  $languages
     * @param  array<string, string>  $relevance
     */
    private function writeQuestions(XMLWriter $writer, array $sections, array $languages, string $baseLanguage, array $relevance): void
    {
        $rows = [
            'questions' => [],
            'subquestions' => [],
            'question_l10ns' => [],
            'answers' => [],
            'answer_l10ns' => [],
            'attributes' => [],
        ];

        $gid = 1;

        foreach ($sections as $section) {
            $order = 1;

            foreach ($section->questions as $question) {
                $this->appendQuestion($rows, $question, $gid, $order, $relevance[$question->id], $languages, $baseLanguage);
                $order++;
            }

            $gid++;
        }

        $this->writeSection($writer, 'questions', $rows['questions']);
        $this->writeSection($writer, 'subquestions', $rows['subquestions']);
        $this->writeSection($writer, 'question_l10ns', $rows['question_l10ns']);

        if ($rows['answers'] !== []) {
            $this->writeSection($writer, 'answers', $rows['answers']);
            $this->writeSection($writer, 'answer_l10ns', $rows['answer_l10ns']);
        }

        if ($rows['attributes'] !== []) {
            $this->writeSection($writer, 'question_attributes', $rows['attributes']);
        }
    }

    /**
     * @param  array{questions: list<array<string, mixed>>, subquestions: list<array<string, mixed>>, question_l10ns: list<array<string, mixed>>, answers: list<array<string, mixed>>, answer_l10ns: list<array<string, mixed>>, attributes: list<array<string, mixed>>}  $rows
     * @param  list<string>  $languages
     */
    private function appendQuestion(array &$rows, SurveyQuestion $question, int $gid, int $order, string $relevance, array $languages, string $baseLanguage): void
    {
        $qid = $this->nextQid++;

        $rows['questions'][] = [
            'qid' => $qid,
            'parent_qid' => 0,
            'sid' => 1,
            'gid' => $gid,
            'type' => $question->type->limeSurveyType(),
            'title' => $question->title,
            'preg' => '',
            'other' => $question->has_other ? 'Y' : 'N',
            'mandatory' => $question->is_required ? 'Y' : 'N',
            'question_order' => $order,
            'scale_id' => 0,
            'same_default' => 0,
            'relevance' => $relevance,
            'question_theme_name' => $question->type->themeName(),
        ];

        foreach ($languages as $language) {
            $rows['question_l10ns'][] = [
                'id' => count($rows['question_l10ns']) + 1,
                'qid' => $qid,
                'question' => $this->text($this->firstFilled($question->getTranslation('question', $language, false), $question->getTranslation('question', $baseLanguage, false))),
                'help' => $this->text($question->getTranslation('help', $language, false)),
                'script' => '',
                'language' => $language,
            ];
        }

        foreach (self::attributes($question) as $attribute => $value) {
            $rows['attributes'][] = ['qid' => $qid, 'attribute' => $attribute, 'value' => $value];
        }

        $options = $question->normalizedOptions();

        // Multiple choice options and matrix statements are subquestions in LimeSurvey; the rest are answers.
        $subquestions = $question->type->hasRows() ? $question->normalizedRows() : [];
        if ($question->type === SurveyQuestionType::MultipleChoice) {
            [$subquestions, $options] = [$options, []];
        }

        $this->appendSubquestions($rows, $subquestions, $qid, $gid, $languages, $baseLanguage);
        $this->appendAnswers($rows, $options, $qid, $languages, $baseLanguage);
    }

    /**
     * @param  array{questions: list<array<string, mixed>>, subquestions: list<array<string, mixed>>, question_l10ns: list<array<string, mixed>>, answers: list<array<string, mixed>>, answer_l10ns: list<array<string, mixed>>, attributes: list<array<string, mixed>>}  $rows
     * @param  list<array{code: string, label: array{lt: string, en: string}}>  $subquestions
     * @param  list<string>  $languages
     */
    private function appendSubquestions(array &$rows, array $subquestions, int $qid, int $gid, array $languages, string $baseLanguage): void
    {
        foreach ($subquestions as $index => $option) {
            $subQid = $this->nextQid++;

            $rows['subquestions'][] = [
                'qid' => $subQid,
                'parent_qid' => $qid,
                'sid' => 1,
                'gid' => $gid,
                'type' => 'T',
                'title' => $option['code'],
                'mandatory' => 'N',
                'question_order' => $index + 1,
                'scale_id' => 0,
                'same_default' => 0,
                'relevance' => '1',
            ];

            foreach ($languages as $language) {
                $rows['question_l10ns'][] = [
                    'id' => count($rows['question_l10ns']) + 1,
                    'qid' => $subQid,
                    'question' => $this->text($this->optionLabel($option, $language, $baseLanguage)),
                    'help' => '',
                    'script' => '',
                    'language' => $language,
                ];
            }
        }
    }

    /**
     * @param  array{questions: list<array<string, mixed>>, subquestions: list<array<string, mixed>>, question_l10ns: list<array<string, mixed>>, answers: list<array<string, mixed>>, answer_l10ns: list<array<string, mixed>>, attributes: list<array<string, mixed>>}  $rows
     * @param  list<array{code: string, label: array{lt: string, en: string}}>  $options
     * @param  list<string>  $languages
     */
    private function appendAnswers(array &$rows, array $options, int $qid, array $languages, string $baseLanguage): void
    {
        foreach ($options as $index => $option) {
            $aid = $this->nextAid++;

            $rows['answers'][] = [
                'aid' => $aid,
                'qid' => $qid,
                'code' => $option['code'],
                'sortorder' => $index,
                'assessment_value' => 0,
                'scale_id' => 0,
            ];

            foreach ($languages as $language) {
                $rows['answer_l10ns'][] = [
                    'id' => count($rows['answer_l10ns']) + 1,
                    'aid' => $aid,
                    'answer' => $this->text($this->optionLabel($option, $language, $baseLanguage)),
                    'language' => $language,
                ];
            }
        }
    }

    /** @return array<string, string> */
    public static function attributes(SurveyQuestion $question): array
    {
        return array_filter(match ($question->type) {
            SurveyQuestionType::LongText => ['display_rows' => '5'],
            SurveyQuestionType::Date => ['date_format' => 'yyyy-mm-dd'],
            SurveyQuestionType::Number => [
                'min_num_value_n' => $question->number_min === null ? null : (string) $question->number_min,
                'max_num_value_n' => $question->number_max === null ? null : (string) $question->number_max,
                'num_value_int_only' => $question->is_integer ? '1' : null,
            ],
            default => [],
        }, fn (?string $value): bool => $value !== null);
    }

    /**
     * @param  array{code: string, label: array<string, string>}  $option
     */
    private function optionLabel(array $option, string $language, string $baseLanguage): string
    {
        return $this->firstFilled($option['label'][$language] ?? null, $option['label'][$baseLanguage] ?? null, $option['code']);
    }

    private function firstFilled(?string ...$values): string
    {
        return (string) collect($values)->first(fn (?string $value): bool => filled($value));
    }

    /** Our texts are plain; LimeSurvey renders HTML and evaluates `{…}` as an expression. */
    private function text(?string $value): string
    {
        $escaped = nl2br(htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8'), false);

        return str_replace(['{', '}'], ['&#123;', '&#125;'], $escaped);
    }

    /**
     * Write one <section><fields/><rows/></section> block.
     *
     * The <fields> list is taken from the first row, so every row in a section must carry
     * the same keys — LimeSurvey's importer maps them positionally by name.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function writeSection(XMLWriter $writer, string $section, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $writer->startElement($section);

        $writer->startElement('fields');
        foreach (array_keys($rows[0]) as $field) {
            $writer->writeElement('fieldname', $field);
        }
        $writer->endElement();

        $writer->startElement('rows');
        foreach ($rows as $row) {
            $writer->startElement('row');
            foreach ($row as $field => $value) {
                $writer->startElement($field);
                if ($value !== null && $value !== '') {
                    $writer->writeCdata($this->safeCdata((string) $value));
                }
                $writer->endElement();
            }
            $writer->endElement();
        }
        $writer->endElement();

        $writer->endElement();
    }

    /**
     * Neutralise the one sequence that can break out of a CDATA section.
     *
     * XMLWriter::writeCdata does not escape this for us, and question text is author input
     * — a stray "]]>" would otherwise produce a document LimeSurvey rejects, or worse,
     * silently misparses.
     */
    private function safeCdata(string $value): string
    {
        return str_replace(']]>', ']]]]><![CDATA[>', $value);
    }
}
