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
`ResolveLearningPath` matches active steps and knowledge items to the user's `current_or_upcoming_duties` through `learning_audiences` rows: everyone, duty or institution type (with ancestors), responsibility, duty, institution, or `purpose` (for system steps, which are seeded before purpose roles exist).
- An audience's `tenant_id` requires the matching duty to sit in that unit. Importance and stage live on the audience; when several match, the highest importance wins and supplies the stage. Only actions carry a stage.
- No layers and no "path" or "curriculum" table. Keep `forUsers()` batched: the coordinator view resolves dozens of users at once.
- With only `learningSteps.*.padalinys`, a manager may save a step only when every audience is limited to one of their units.

## Wiki articles are one model
`LearningStep` holds only actions and meeting prep; everything a rep should know is a `KnowledgeItem` ("įrašas").
- `kind` is a **term** (a concept, institution or document worth understanding) or **material** (slides, an example, one unit's regulations). A section holds both, in section order. Only terms appear in Rodyklė A–Ž.
- One concept is one term. Per-unit variants are material about it (a `knowledge_item` subject), never 15 terms.
- Order is a position in the section, changed only on the section page (`knowledgeSections.items.reorder`).
- The summary is one sentence starting with the bold title, inline marks only (`sanitizeInlineMarks`), 200 characters of text; payloads send `summary` plus `summaryHtml`.
- An article without an audience stays in the Wiki and search but on nobody's path. `tenant_id` decides who edits it and how material is ordered, never who may read it.
- Articles never sit on the timeline. Meeting prep sits at the bottom of the path, grouped by `ResolvedLearningItem::audienceKey`, never by the audience row id, which differs per step.

## Articles relate in two ways, and only these
- `[[` links in the summary or body (`<a data-knowledge-id>`), indexed into `knowledge_links` by `SyncKnowledgeLinks` on save. Related = outgoing ∪ incoming, never hand-kept.
- "About" subjects (`knowledge_item_subjects`, allowlist `KnowledgeItemSubject::SUBJECT_TYPES`) record what an article covers and, for a term, list material under "Medžiaga apie tai", the viewer's units first.

A subject says what an article is about, an audience who must read it: never derive one from the other. Previews come with the page payload (`linkedPages`), without per-hover requests; a link to a missing or hidden article renders as text (`WikiProse`). Card and list payloads strip summary links (`HtmlSanitizerService::withoutLinks`), because the card is itself a link.

## Where things are
- Wiki and path locations in the menus: `.ai/rules/shell.md`.
- Step rows show only the title and one action button whose variant follows importance; descriptions, widgets and terms live on the record pages. Every step gets a working action.
- Mokymosi kelias is the member's only personal page: setup checklist, term timeline, meeting preparation, assigned reading. The Wiki home only links to that reading (`KnowledgeBasePresenter::readingTotals()`); never list it twice.
- Quick filters carry only the main splits (actions: Veiksmai, Pasiruošimas posėdžiui; wiki: Sąvokos and importance).

## Platform steps never enter the term timeline
`learning_steps.area` (`LearningStepArea`) separates setting up Mano VU SA from representing students. `is_system` says who maintains a step, not what it is about, so never split by it.

## Importance describes content, stages describe time
`importance` (essential / recommended / optional) is set per audience, and only non-essential steps can be skipped. The stage comes from the rep's dates (60 days in → first months, last 45 days → term end). No deadlines or urgency colours. Meeting preparation is its own kind (`meeting_prep`), listed without ticks.

## System steps are code, completion is read-time
- System steps (`is_system`, keys in `SystemStepRegistry`) are inserted by a migration; only stage and `is_active` are editable, and their order in „Keisti tvarką“. A step is a system step only when it needs a widget or a detector; one that opens a page is a regular step with `action_label`/`action_url`.
- A detector answers `doneFor(userIds)` in one query when the path is read, so revoking the fact reopens the step. A step marked `persist` (`record_first_meeting`) is written to `learning_progress` by `PersistDetectedLearningProgress::persistForStep()` and stays done.
- Manual completion persists across terms. Source document updates reopen completed articles in the Wiki and the path alike.

## Changes to an article's or step's relations are logged on the record
Wrap changes to audiences, sources, subjects and structure places in `RelationLog::around($owner, …)`, so the history reads "Kam skirta: + SPK · Esminis". Don't put `LogsModelActivity` on the child models. `order` and `reviewed_at` are never logged.

## Who may edit
Everyone reads the whole Wiki. Content is edited with `knowledgeItems.*` (padalinys = the article's `tenant_id`; a VU SA-wide article needs `*`), so wiki editors need no path rights. Audiences need `learningSteps.*`, and path builders may also edit the articles whose audiences they manage. The form sends `audiences` only when the user may manage them, and the request rejects them otherwise. The management lists are gated by `manage`; record pages stay open to everyone for Įžvalgos.

## Sources live in the Archive
- An item points at an archive `Document` or a URL per locale; one locale is enough (`sourceFor` falls back). An article has no upload path (a training does): files go to the SharePoint "Dokumentų sistema" first.
- Hidden documents may be chosen. Readers open them through `knowledgeItems.openSource`, a short-lived Graph preview link, never an anonymous sharing link.
- Every outbound request goes through `SafeUrlFetcher`, and PDFs render only through `PdfFirstPageRenderer` (`pdftoppm`), never Ghostscript or Imagick. 401/403 count as a working link.
- Thumbnails (`DocumentPreviewService`, keyed by eTag) are fetched for documents an item links to and for published ones. An item serves them through its own `view` policy; `documents.thumbnail` uses `DocumentPolicy::viewThumbnail`. A document without an eTag is synced first, and that sync queues the thumbnail.

## Progress
- **Progress is shown only to the person themselves.** Never expose another member's through tenant permissions.
- Any active article the user can view can be ticked; skipping is only for skippable articles on their path. Off-path ticks appear as `selfLearned` and never count towards the reading list.
- The palette searches the Wiki through `knowledgeItems.linkOptions`; do not add a Typesense collection for it.

## Structure graphs are data in code, placed by key
`resources/js/Components/StructureGraph/graphs/*.json` (listed in `index.json`) is read by the frontend and by `App\Support\StructureGraphs`, which validates an item's places (`knowledge_item_structure_nodes`).
- An article sits once per graph and one node belongs to at most one article; a place without a node shows the whole graph. Nodes link to articles only through these rows, never by matching titles.
- A graph file holds names and structure only. The description is the short description of the article on the node, so never add one to the JSON.
- Node ids are the link between code and articles, so never rename one without moving its articles.
- A node's colour comes only from its `kind` (`nodeKinds.ts`), and anything containing other nodes is a `group`.

## Trainings are pages with files, not articles
A `Training` (Wiki → Mokymai) holds a date, a short description, links and record files (`FileableFilesPanel`); never one article per slide deck. `TrainingPolicy` lets everyone read and gives editing to holders of `knowledgeItems.*`. One with files cannot be deleted, because its SharePoint files would be left with nothing pointing at them.

## Forms ask only what most authors answer
- An article's abbreviation, source and schemes wait behind `FormFillActions` until opened, filled or invalid.
- A step form asks where the step shows and derives `kind` and `area` from it; `LearningStepRequest` sets the stage of setup steps.
- Order is never a number field: new records go last, and lists are reordered with `SortableRowList`.
- Audience options come from `LearningAudienceOptions` for both forms.
