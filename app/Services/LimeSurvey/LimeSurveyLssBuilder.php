<?php

namespace App\Services\LimeSurvey;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestion;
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

        $languages = $this->languages($survey);
        $baseLanguage = $languages[0];
        $groups = $this->groupQuestions($survey);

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
        $this->writeGroups($writer, $groups, $languages, $baseLanguage);
        $this->writeQuestions($writer, $groups, $languages, $baseLanguage);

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
    private function languages(Survey $survey): array
    {
        $base = self::BASE_LANGUAGE;
        $languages = [$base];

        foreach (config('app.locales', ['lt', 'en']) as $locale) {
            if ($locale !== $base && $this->hasContentIn($survey, $locale)) {
                $languages[] = $locale;
            }
        }

        return $languages;
    }

    private function hasContentIn(Survey $survey, string $locale): bool
    {
        if (filled($survey->getTranslation('name', $locale, false))) {
            return true;
        }

        return $survey->questions->contains(
            fn (SurveyQuestion $question): bool => filled($question->getTranslation('question', $locale, false))
        );
    }

    /**
     * A group is a run of neighbouring questions with the same name, so the saved order is kept.
     *
     * @return list<list<SurveyQuestion>>
     */
    private function groupQuestions(Survey $survey): array
    {
        $groups = [];
        $previous = null;

        foreach ($survey->questions->sortBy('order') as $question) {
            $name = (string) $question->getTranslation('group_name', self::BASE_LANGUAGE, false);

            if ($name !== $previous) {
                $groups[] = [];
                $previous = $name;
            }

            $groups[array_key_last($groups)][] = $question;
        }

        return $groups;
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
            'showgroupinfo' => 'N',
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
                'surveyls_title' => $this->text($this->firstFilled($survey->getTranslation('name', $language, false), $survey->getTranslation('name', $languages[0], false))),
                'surveyls_description' => $this->text($survey->getTranslation('description', $language, false)),
                'surveyls_welcometext' => $this->text($survey->getTranslation('welcome_text', $language, false)),
            ];
        }

        $this->writeSection($writer, 'surveys_languagesettings', $rows);
    }

    /**
     * @param  list<list<SurveyQuestion>>  $groups
     * @param  list<string>  $languages
     */
    private function writeGroups(XMLWriter $writer, array $groups, array $languages, string $baseLanguage): void
    {
        $groupRows = [];
        $l10nRows = [];
        $gid = 1;

        foreach ($groups as $questions) {
            $groupRows[] = [
                'gid' => $gid,
                'sid' => 1,
                'group_order' => $gid,
                'randomization_group' => '',
                'grelevance' => '1',
            ];

            foreach ($languages as $language) {
                $l10nRows[] = [
                    'id' => count($l10nRows) + 1,
                    'gid' => $gid,
                    'group_name' => $this->text($this->translatedGroupName($questions, $language)),
                    'description' => '',
                    'language' => $language,
                ];
            }

            $gid++;
        }

        $this->writeSection($writer, 'groups', $groupRows);
        $this->writeSection($writer, 'group_l10ns', $l10nRows);
    }

    /**
     * @param  list<SurveyQuestion>  $questions
     */
    private function translatedGroupName(array $questions, string $language): string
    {
        foreach ($questions as $question) {
            $translated = $question->getTranslation('group_name', $language, false);

            if (filled($translated)) {
                return (string) $translated;
            }
        }

        return (string) ($questions[0]->getTranslation('group_name', self::BASE_LANGUAGE, false) ?: __('surveys.default_group'));
    }

    /**
     * @param  list<list<SurveyQuestion>>  $groups
     * @param  list<string>  $languages
     */
    private function writeQuestions(XMLWriter $writer, array $groups, array $languages, string $baseLanguage): void
    {
        $questionRows = [];
        $subquestionRows = [];
        $questionL10ns = [];
        $answerRows = [];
        $answerL10ns = [];
        $attributeRows = [];

        $gid = 1;

        foreach ($groups as $questions) {
            $order = 1;

            foreach ($questions as $question) {
                $qid = $this->nextQid++;

                $questionRows[] = [
                    'qid' => $qid,
                    'parent_qid' => 0,
                    'sid' => 1,
                    'gid' => $gid,
                    'type' => $question->type->value,
                    'title' => $question->title,
                    'preg' => '',
                    'other' => 'N',
                    'mandatory' => $question->is_required ? 'Y' : 'N',
                    'question_order' => $order,
                    'scale_id' => 0,
                    'same_default' => 0,
                    'relevance' => '1',
                    'question_theme_name' => $question->type->themeName(),
                ];

                foreach ($languages as $language) {
                    $questionL10ns[] = [
                        'id' => count($questionL10ns) + 1,
                        'qid' => $qid,
                        'question' => $this->text($this->firstFilled($question->getTranslation('question', $language, false), $question->getTranslation('question', $baseLanguage, false))),
                        'help' => $this->text($question->getTranslation('help', $language, false)),
                        'script' => '',
                        'language' => $language,
                    ];
                }

                // Long free text gets a usable box instead of LimeSurvey's default height.
                if ($question->type === SurveyQuestionType::LongText) {
                    $attributeRows[] = [
                        'qid' => $qid,
                        'attribute' => 'display_rows',
                        'value' => '5',
                    ];
                }

                $options = $question->normalizedOptions();

                // Multiple choice options are subquestions in LimeSurvey; only list answers are answers.
                if ($question->type === SurveyQuestionType::MultipleChoice) {
                    foreach ($options as $index => $option) {
                        $subQid = $this->nextQid++;

                        $subquestionRows[] = [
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
                            $questionL10ns[] = [
                                'id' => count($questionL10ns) + 1,
                                'qid' => $subQid,
                                'question' => $this->text($this->optionLabel($option, $language, $baseLanguage)),
                                'help' => '',
                                'script' => '',
                                'language' => $language,
                            ];
                        }
                    }

                    $options = [];
                }

                foreach ($options as $index => $option) {
                    $aid = $this->nextAid++;

                    $answerRows[] = [
                        'aid' => $aid,
                        'qid' => $qid,
                        'code' => $option['code'],
                        'sortorder' => $index,
                        'assessment_value' => 0,
                        'scale_id' => 0,
                    ];

                    foreach ($languages as $language) {
                        $answerL10ns[] = [
                            'id' => count($answerL10ns) + 1,
                            'aid' => $aid,
                            'answer' => $this->text($this->optionLabel($option, $language, $baseLanguage)),
                            'language' => $language,
                        ];
                    }
                }

                $order++;
            }

            $gid++;
        }

        $this->writeSection($writer, 'questions', $questionRows);
        $this->writeSection($writer, 'subquestions', $subquestionRows);
        $this->writeSection($writer, 'question_l10ns', $questionL10ns);

        if ($answerRows !== []) {
            $this->writeSection($writer, 'answers', $answerRows);
            $this->writeSection($writer, 'answer_l10ns', $answerL10ns);
        }

        if ($attributeRows !== []) {
            $this->writeSection($writer, 'question_attributes', $attributeRows);
        }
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
