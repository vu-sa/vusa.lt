---
paths:
  - 'docs/changelog/**'
  - 'docs/en/changelog/**'
---

# Changelog

## User-facing changes ship in LT and EN
Update `docs/changelog/v3.md` and `docs/en/changelog/v3.md`, with the same headings and grouping; EN has no screenshots. Skip internal dependencies and refactors without visible effects.
Use ⭐ for features, ✨ for improvements and 🔧 for fixes. A new major gets both `vN.md` files and sidebar entries in `docs/.vitepress/lt.ts` and `docs/.vitepress/en.ts`.

## Entries are dated, never numbered
Only the entry that launched a major carries `{#vN}`, and its sections may use `{#vN-topic}` anchors; nothing else gets an explicit anchor. Guide text says „Iki 2026-10-26“ or „Nuo v3“, never a minor number.

## Group unreleased changes into one entry
Everything on `dev` that `main` lacks is one `## YYYY-MM-DD — Title` entry, dated by its latest change. Compare with `git show origin/main:docs/changelog/v3.md` and extend that entry, moving its date and broadening the title. When merging branches, fold their entries into it.

## Release entries: scale the structure to the change
Each entry stays h2 (`changelogEntryPattern` in `docs/.vitepress/changelogEntries.ts` reads it) and contains, in order:
- no intro about the document itself; a major opens with the `[Atsisiųsti PDF](/vusa-lt-vN-atnaujinimai.pdf)` line and the one-sentence link legend (*Gide* vs *Mano VU SA* ↗);
- main features, most important first, numbered `### 1. …` only when there are several;
- optional role `###` sections, only for substantial changes specific to that role, in this order: Studentų atstovams, Studentų atstovų koordinatoriams, Komunikacijos koordinatoriams, Išteklių administratoriams. A change with a screenshot gets a `####` heading, smaller ones a bullet. Check that the role can actually do it (Kas ką gali, `ResponsibilitySeeder`);
- `### Kiti pakeitimai ir pataisymai` when needed: one concise bullet per change type or area, grouping related fixes.

A small release can be a short description and bullets; a fixes-only release needs only bullets. State each change once, and leave out empty sections and “nothing new” notices.

## Feature section shape: lead, screenshot, details, links
- First paragraph: one or two sentences naming what is new for the reader. The screenshot follows the paragraph it shows; details and the one notable exception come after it.
- Close with one links line, and end bullets the same way: `Gide: [Pranešimai](/pagrindai/pranesimai) · Mano VU SA: [Pranešimų nustatymai](app:/mano/profile/notifications)`. EN uses `Guide:` / `My VU SR:`. Never a markdown list, which merges with the bullets after it.
- Link text names the page or UI label, never „Plačiau“. `app:/mano/…` opens the platform; a plain `/mano/…` link is the guide's Mano section. Take app paths from `route:list`, without `{id}` routes.
- Bullet titles name the change in the reader's words, quoting UI labels in „…“.

## Screenshots: reuse guide frames, annotate with highlights
Reuse a guide frame when it already shows the change. When the reader needs to know where to look, capture `vN-<topic>` right after the clean frame in the same browser test: `docsScreenshot($page, 'vN-topic', highlights: ['[data-slot=…]', …])`. Explain the numbers only in that image's `caption`, in order. Highlights throw when a selector is off screen, so position the page first. Annotated `vN-*` frames stay changelog-only; a new clean frame also goes into its guide page.
`node docs/pdf/build-release.ts` builds the PDF from the launch entry only, so the PDF link and legend stay there.

## Freeze a major's release notes when the next one starts
CI regenerates screenshots on every deploy, so old notes would show the newer UI. When vN+1.md is created, commit vN's frames to `docs/public/releases/vN/` and its PDF, point vN.md at those files, and drop the `vN-*` docsScreenshot calls.

## Tone: plain and measured
Write for everyday users: what they can do, what they will see, or what now works. One or two short sentences per bullet. Technical details only when the reader needs them to act: “Nuotraukos svetainėje ryškesnės”, not “Nuotraukos saugomos WebP formatu iki 3840 px”.
- Describe, don't instruct: „galima“, „rodoma“, „nuo šiol“ over imperatives. Keep tu only where it reads naturally („tavo krepšelis“).
- No advertising or colloquial filler („po ranka“, „Nebereikia laukti“). Give a concrete example where a category is abstract. If only some actions moved, say „dalis“, not „visa“.
- Don't describe fixes to the unreleased version itself: the reader never saw the broken state.
