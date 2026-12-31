---
paths:
  - 'app/Services/LimeSurvey/**'
  - 'app/Actions/Surveys/**'
  - 'app/Jobs/*Survey*'
  - 'app/Services/Surveys/**'
  - 'app/Support/Surveys/**'
  - 'docker/limesurvey/**'
---

# LimeSurvey

Checked against LimeSurvey 7.12 in Docker (`docker/limesurvey/seed.sh`). Recheck them there when the version changes; Pest only sees `FakeLimeSurvey`.

## Failures look like successes
- An error is an HTTP 200 whose `result` is `{status, error_code}`. `set_survey_properties` answers one boolean per field, so a refused `anonymized` hides in a successful answer (`LimeSurveyClient::setSurveyProperties()` checks each).
- The importer rewrites or drops what it dislikes and still returns an id: `Q_1` becomes `Q1`, an answer code over 5 characters is lost. `PublishSurvey` compares questions, options and answers before activating.
- `import_survey` gives a taken id a random replacement, so the returned id must be compared.

## Publishing repeats safely
The id is reserved and saved before the import, so `limesurvey_survey_id` does not mean "published" (`Survey::isPublished()` does). The `admin` field carries `LimeSurveyLssBuilder::marker()`, so a retry never adopts another survey. Nothing is deleted in LimeSurvey; an import that does not match stops for a person. Activation is irreversible and locks the questions.

## Document format
- Multiple choice options and matrix statements are `subquestions`; other options are `answers`.
- Inside conditions `Q1` is LimeSurvey's own column name and is renumbered on import, silently pointing at another question. Codes are `K1`; `ValidatesSurveyQuestions` refuses `Q` + digit and reserved names.
- `>=`/`<=` need `is_numeric()`, or "NA" counts as above every number (`RelevanceCompiler::compare()`).
- Without `surveyls_numberformat` 1 a Lithuanian cannot type `2,5`.
- Text is HTML and `{…}` runs as an expression: plain text goes through `LimeSurveyLssBuilder::text()`.
- Times are UTC without a zone (`LimeSurveyTime`). An expired survey stays `active = Y`; `full_responses` counts unfinished rows too.

## Conditions exist three times
`RelevanceCompiler` (LimeSurvey), `RuleEvaluator` (statistics) and `surveyFlow.ts` (editor) must agree. `SurveyFlowTest` runs the first two against each other over all answers; add a case for every new operator or type.

## Template versions never change
A published `SurveyTemplateVersion` is what surveys were copied from and are compared with, so its model refuses updates and deletes; new content is a new version. The server decides links (`SurveyTemplateLinks`), never the client. `SurveyComparison` compares with the linked version, never the latest.

Draft and published template origins are indexed separately. Keep the index in the same transaction as the JSON write. Usage and permanent deletion query the index, including published references after a draft removes them.

## Answers pass through memory only
Results come from `export_responses` per request: never cache, queue, log, store or put them in Inertia props (history state). `SurveyResultApiControllerTest` guards it. In the export "not shown" is `null`, but so is an unanswered number or date, so `SurveyResults` replays our rules.

## Never reach the real server from a dev machine
`LIMESURVEY_ENABLED` is off by default; the client refuses staging, and any host but the Docker one when `APP_ENV=local`. The Docker service has its own fixed login, never `LIMESURVEY_RPC_*`.

## Theme
`docker/limesurvey/theme/vusa` extends LimeSurvey's `vanilla` and repeats the site's colour tokens by value; change both together. Production copies it to `upload/themes/survey/vusa` and installs it under Themes.
