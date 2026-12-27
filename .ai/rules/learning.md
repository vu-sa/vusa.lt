---
paths:
  - 'app/Models/Training.php'
  - 'app/Policies/TrainingPolicy.php'
  - 'app/Services/Trainings/**'
  - 'resources/js/Features/Admin/Trainings/**'
  - 'resources/js/Pages/Admin/Trainings/**'
  - 'app/Actions/ResolveLearningPath.php'
  - 'app/Services/Learning/**'
  - 'app/Services/Learning*Presenter.php'
  - 'app/Services/KnowledgeBasePresenter.php'
  - 'app/Models/Learning*.php'
  - 'app/Models/Knowledge*.php'
  - 'app/Policies/Learning*.php'
  - 'app/Policies/Knowledge*.php'
  - 'app/Http/Controllers/Admin/Learning*.php'
  - 'app/Http/Controllers/Admin/Knowledge*.php'
  - 'app/Actions/SyncKnowledgeLinks.php'
  - 'resources/js/Features/Admin/Knowledge/**'
  - 'resources/js/Search/admin/{wikiSearch,useWikiLinkTargets}.ts'
  - 'resources/js/Features/Admin/Learning/**'
  - 'resources/js/Pages/Admin/Learning/**'
  - 'resources/js/Pages/Admin/Knowledge/**'
  - 'database/seeders/LearningPathPilotSeeder.php'
  - 'app/Services/Documents/DocumentPreviewService.php'
  - 'app/Support/StructureGraphs.php'
  - 'resources/js/Components/StructureGraph/**'
  - 'app/Http/Requests/{KnowledgeItem,LearningStep}Request.php'
---

# Mokymosi kelias (learning path) and the Wiki (knowledge base)

## A path is computed from audiences, never assembled by hand
`ResolveLearningPath` builds each user's path from active steps and knowledge items with an audience row (polymorphic `learning_audiences`) that matches one of their `current_or_upcoming_duties`: everyone, duty type or institution type (with ancestors via `getParentsAndSelf()`), responsibility (role id), duty, institution, or `purpose` (a `ResponsibilityPurpose`, used by system steps because they are seeded before purpose roles exist). An audience's `tenant_id` requires the matching duty to sit in that unit. Importance and stage live on the audience; only actions carry a stage (knowledge items and meeting prep keep it null, enforced in the requests); when several match, the highest importance wins and supplies the stage. Do not reintroduce layers or a "path"/"curriculum" table. Keep `forUsers()` batched — the coordinator view resolves dozens of users at once. A step manager with only `learningSteps.*.padalinys` may save a step only when every audience is limited to one of their units.

## Wiki articles are one model; links are derived
`LearningStep` holds only actions and meeting prep; everything a rep should know is a `KnowledgeItem` ("įrašas" in the UI). Its `kind` is a **term** (a concept, institution or document worth understanding — the glossary) or **material** (slides, an example, one unit's own regulations — something to read). A section can hold both terms and material in section order and can carry a `date`. Rodyklė A–Ž lists terms only. One concept is one term: per-unit variants are material about it (a `knowledge_item` subject), never 15 terms. Order is a position in the section, changed only on the section page (`knowledgeSections.items.reorder`), never typed into the article form. The summary is one sentence that starts with the bold title, Wikipedia-style; it is sanitized to inline marks (`sanitizeInlineMarks`), its 200-character limit counts text only, and payloads send it as plain `summary` plus `summaryHtml`. Audiences are optional; an article without one stays in the Wiki and search but on nobody's path. Articles share audiences and polymorphic `learning_progress` with steps but never sit on the timeline. Meeting prep sits at the bottom of the path, grouped by `ResolvedLearningItem::audienceKey` (type:source:tenant), never by the audience row id, which differs per step.

Articles relate in two ways, and only these: `[[` links in the summary or body (`<a data-knowledge-id>`, kept by `HtmlSanitizerService` — the summary's inline sanitizer unwraps any other link to text — indexed into `knowledge_links` by `SyncKnowledgeLinks` on save — related = outgoing ∪ incoming, never hand-kept), and "about" subjects (`knowledge_item_subjects`, allowlist `KnowledgeItemSubject::SUBJECT_TYPES`), which record what the article covers and, for a `knowledge_item` subject (always an active term), list material under the term's "Medžiaga apie tai", the viewer's units first. A subject says what an article is about; an audience says who must read it — do not derive one from the other. Readers get `linkedPages` previews with the page payload (no per-hover requests); a link to a missing or hidden article renders as text (`WikiProse`). Card and list payloads (`summary()`) strip summary links (`HtmlSanitizerService::withoutLinks`), since the card is itself a link; only the article payload keeps them. Item `tenant_id` decides who edits an article and orders material by the reader's units — never who may read it; audiences do that. Step descriptions may carry the same links but are not indexed.

The Wiki is its own workspace in `AdminNavigationCatalog` (Wiki · Mokymosi kelias · Rodyklė A–Ž | Turinio tvarkymas); article records appear as a crumb in the Rodyklė tab, whose chevron links back to Rodyklė A–Ž. Article creation and editing belong to Biblioteka. Mokymosi kelias is the member's only personal page there and includes the rep-facing step record: the setup checklist, the term timeline, meeting preparation, then the assigned reading. The Wiki home only links to that reading (`KnowledgeBasePresenter::readingTotals()`); never list it a second time. Step management lives in Wiki → Turinio tvarkymas → Kelio žingsniai. Notifications have no Pradžia tab — the bell and the phone bottom bar open them. Step rows show only the title (linking to the step page) and one action button whose variant follows importance (every step gets a working one: the meeting step opens Veiksmai, install and browser push lead to their widget); descriptions, widgets and terms live on the record pages.

## Platform steps never enter the term timeline
`learning_steps.area` (`LearningStepArea`) separates setting up Mano VU SA from representing students; platform steps form the setup checklist, which folds to one line once finished. `is_system` says who maintains a step, not what it is about, so never split by it.

## Importance describes content, stages describe time
`importance` (essential / recommended / optional) is set per audience by step managers (`learningSteps.create|update`) and only non-essential steps can be skipped. The rep's current stage comes from their dates (60 days in → first months, last 45 days → term end). Do not add deadlines or urgency colours; meeting preparation is its own kind (`meeting_prep`), listed without ticks.

## System steps are code, completion is read-time
System steps (`is_system`, keys in `SystemStepRegistry`) are inserted by a migration and only their stage and `is_active` are editable, and their order in „Keisti tvarką“. Keep a step system only when it needs a widget or a detector — a step that just opens a page is a regular step with `action_label`/`action_url`. A detector answers `doneFor(userIds)` in one query; detected completion is computed when the path is read, so revoking the underlying fact (turning off browser push) reopens the step. When `ResolveLearningPath` detects a step marked `persist` (`record_first_meeting`), it writes completion to `learning_progress` through `PersistDetectedLearningProgress::persistForStep()`. The step stays done. The meeting detector reads the retained activity log. Manual completion persists across terms. Source document updates reopen completed articles consistently across the Wiki and path.

## Changes to an article's or step's relations are logged on the record
Audiences, sources, subjects and structure places are child rows full of codes, so wrap a change to them in `RelationLog::around($owner, …)`: the history then reads "Kam skirta: + SPK · Esminis" instead of raw ids. Don't put `LogsModelActivity` on the child models. `order` and `reviewed_at` are never logged.

## The libraries are for step managers
Everyone reads the whole Wiki. `knowledgeBase.mine` and the Wiki home's old `?view=` links redirect to Mokymosi kelias. Article content is edited with `knowledgeItems.*` (padalinys = the article's `tenant_id`; a VU SA-wide article needs `*`), so wiki editors need no path rights; audiences need `learningSteps.*`, and path builders may also edit the articles whose audiences they manage. The form only sends `audiences` when the user may manage them, and the request rejects them otherwise. Kelio žingsniai and Biblioteka are gated by their model's `manage`; record pages stay open to everyone for Įžvalgos. Quick filters carry only the main splits (actions: Veiksmai, Pasiruošimas posėdžiui; wiki: Sąvokos and importance) — everything else stays in the filter panel.

## Sources live in the Archive
A knowledge item may point at an archive `Document` or a URL per locale; either locale may be the only one (`sourceFor` falls back), and the form opens an empty locale in the other locale's mode. The summary is one sentence (≤200), the rest belongs in the body. An article has no upload path (training files do, see below) — its files go to the SharePoint "Dokumentų sistema" first. Hidden documents may be chosen: the item's readers open them through `knowledgeItems.openSource` (a short-lived Graph preview link, never an anonymous sharing link), so they stay off public pages. URL sources are checked nightly and get a preview too; every outbound request goes through `SafeUrlFetcher` (http(s) on 80/443, no internal or reserved addresses on any redirect hop, pinned address, size and time caps), PDFs render only through `PdfFirstPageRenderer` (`pdftoppm`), never Ghostscript or Imagick, and 401/403 count as a working link. First-page thumbnails are fetched only for documents a knowledge item links to (`DocumentPreviewService`, keyed by eTag) and served through the item's `view` policy, never the document's. Saving an article queues its linked documents through `DocumentPreviewService::queueThumbnail()`: a document without an eTag (hidden ones are never synced on a schedule) is synced first, and that sync queues the thumbnail; discovery syncs a changed source file whatever its status.

## Progress visibility
Any active article the user can view can be ticked for self-learning; skipping is allowed only for skippable articles on their path.
Off-path ticks appear as `selfLearned` at the end of the reading list and never count towards it.
The command palette searches the same active-article index as the Wiki hub (`knowledgeItems.linkOptions`, open to every reader); do not add a Typesense collection for it.

Learning progress is shown only to the person themselves on their own Mokymosi kelias; never expose another member's progress through tenant permissions. Handover notes were retired before release; passing on experience is the regular `write_handover` step that reps tick themselves.

## Structure graphs are data in code, placed by key
The graphs (`resources/js/Components/StructureGraph/graphs/*.json`, listed in `index.json`) are read by the frontend registry and by `App\Support\StructureGraphs`, which validates a knowledge item's places (`knowledge_item_structure_nodes`: graph + optional node). An article sits once per graph and one node belongs to at most one article (unique indexes); a graph without a node shows the whole graph. Nodes link to articles only through these rows, never by matching titles. A node's colour comes only from its `kind` (`nodeKinds.ts`, the VU SA structure palette), never from the data; anything containing other nodes is a `group`. A graph file holds names (both languages) and structure only; what a body is comes from the short description of the article on its node, so never add descriptions to the JSON. Node ids are the link between code and articles, so never rename one without moving the articles that use it.

## Trainings are pages with files, not articles
A `Training` (Wiki → Mokymai) holds a date, a short description, links and record files uploaded through `FileableFilesPanel`; never one article per slide deck. It has no permissions of its own: `TrainingPolicy` lets everyone read and gives its editing to holders of `knowledgeItems.*`. A section has no date. A training with files cannot be deleted, because its SharePoint files would be left with nothing pointing at them.

## Forms ask only what most authors answer
An article's abbreviation, source and schemes wait behind `FormFillActions` until opened, filled or invalid. A step form asks one question, where the step shows (`stages`, `setup`, `meeting_prep`), and derives `kind` and `area` from it; setup steps get their stage from `LearningStepRequest`. Order is never a number field: new records go last, and lists are reordered with `SortableRowList` (`LearningStepOrderSheet`, sections, a section's articles). Audience options come from `LearningAudienceOptions` for both forms.
