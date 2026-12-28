---
paths:
  - 'docs/**'
---

# Docs

## Update the guide with each user-facing change
Update the affected guide page in the same change, its agreements, statuses and role guidance included. Fill in its stub if the section is new. Link to the guide from the LT changelog.

## Guide pages name roles, not permissions
Say which responsibility allows an action by its Lithuanian title („Vadovauti padaliniui“), never a permission string. Check each one against `database/seeders/ResponsibilitySeeder.php`, which mirrors production, and against policies or role tests; add a missing one there.
A permission table column that covers several responsibilities gets a short name (**Padalinio administratoriai**), and a list under the table names its responsibilities.

## Guide claims follow supported behaviour
Distinguish roles from actor relationships (e.g. teikėjas) and baseline access. Describe UI actions, not backend-only methods. Creating a record does not imply invitations or notifications. Separate enforced rules, suggested defaults and organisational agreements.

## Voice
Steps use direct tu with imperatives (Pasirink, Įrašyk). Explanations mostly describe in neutral Lithuanian („Užklausa pradedama…“, „rodoma“), keeping tu where it reads naturally. The app stays fully tu; the docs are a calmer register. Use the glossary in `.ai/rules/lang-glossary.md` and copy actual interface labels.
Distinguish pareigybė (position), pareigybės laikotarpis (one person's dated assignment), kadencija (institutional term), atsakomybė (what a duty does and the permissions it grants), koordinatorius and sekretorius.
Write for a layperson: never "paskyrimas/paskyrimai" (say pareigos, pareigybės laikotarpis or pareigų datos), never "kandidatas"/"pretendentas" (say studentas or registracijos pateikėjas; for a release, "nauja versija"), and no dev jargon such as `main`.

## Keep the guide focused on reader tasks
Keep what helps readers find, choose, complete, verify or recover from a task: steps, control names, roles, limits, input rules and consequences. Omit styling, layout, icons, pixel sizes (unless an upload limit), routine dialog interactions, screenshot narration, and internal class, column or permission names.
Give each shared concept one home and link to it:
- definitions: `docs/savokos.md`; pronouns, public visibility and the screen-reader statement: `docs/mano/paskyra-ir-prieiga.md`
- baseline access: `docs/pagrindai/teises.md`; duty attachment and system purposes: `docs/pagrindai/atsakomybes.md`; admin management: `docs/sistema/roles-ir-leidimai.md`

## Structure
The guide is Lithuanian only (`docs/en/` keeps just the changelog) and mirrors `AdminNavigationCatalog`: one directory per workspace plus `pagrindai/`, `darbu-eigos/`, `ivadas.md`, `darbai.md` and `savokos.md`. Experimental features (`wiki/`, `visak/tikslai.md`) sit in the trailing **Bandomosios funkcijos** chapter with their URLs unchanged, and **Sistema** carries an admin-only disclaimer. Sidebar and PDF order live only in `docs/.vitepress/structure.ts`.
- A section page follows `rezervacijos/rezervacijos.md`: *Susitarimai · Kaip tai veikia · Veiksmai · Kas ką gali · Pranešimai ir automatizavimas*, plus *Rekomendacijos* when it has them. Task procedures cover access, steps, result and recovery. Templates: docs/maintainers/authoring.md.
- A process page in `docs/darbu-eigos/` follows one job across pages and people, main path only, and links to section pages for rules. It owns its steps, `### 1. Pasirink pareigybę {#choose-duty}`: its walkthrough (`tests/Browser/Walkthroughs/`) and optional Storybook process use the same ids in the same order, and the label a walkthrough looks for is bold in that step (`DocProcessContractTest`).
- One authoritative explanation per behaviour; other pages link to it. Keep URLs and anchors stable.
- Every page should include a screenshot captured with `docsScreenshot()` in `tests/Browser/`, over `DocsSeeder` data (Hogwarts-inspired `@hogvartsas.test` people, never real or Faker names). An overview may pair `<name>-annotated` with cutouts (`selector:`).
- `<ChangelogNote date="2026-10-26" title="…">` (blank lines around its body) marks a new feature or substantial enhancement, never a fix. Its date is the changelog entry's. It disappears 60 days later (`dropExpiredNotes()`), so the text beside it states every rule and the note only says what is new, in 40 words at most (`tests/Feature/Docs/DocChangelogNotesTest.php`).

## Frontmatter
```yaml
---
title: Rezervacijų sistema
doc_status: reviewed                    # draft (outline) · partial (some usable sections) · reviewed
last_reviewed: 2026-08-26               # when the prose was last checked against the app, never a build date
tests:                                  # evidence for specific behaviour
  - tests/Feature/Admin/Resources/ReservationControllerTest.php
walkthrough: tests/Browser/Walkthroughs/YearlyHandoverWalkthroughTest.php    # process pages only
story: resources/js/Pages/Admin/Representation/AgendaItemHandoff.stories.ts  # optional
---
```
- `tests:` names Pest or Vitest *files*, never `it()` names (`tests/Feature/Docs/DocTestCitationsTest.php`). Never render it in the PDF.
- A draft carries a `::: warning Rašoma` callout and no `tests:`. A partial page says what it covers. No per-heading dates.

## Links and the PDF edition
- App addresses are code (`` `/mano/notifications` ``), which the PDF turns into links. A clickable one is `[Pranešimai](app:/mano/notifications)`; a plain `[…](/mano/…)` link goes to the guide's own Mano section.
- `npx vp run docs:pdf` runs on the host (it needs `typst` and Node ≥ 22.18), **before** `docs:build`. Write plain VitePress markdown; never add Typst to pages. A link to a missing page or anchor fails the compile.
- After structural changes build both editions and check links. Wide tables scroll locally with keyboard access; check phone and desktop in both themes.
