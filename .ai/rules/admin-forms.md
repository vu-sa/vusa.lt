---
paths:
  - 'resources/js/Components/AdminForms/**'
  - 'resources/js/Components/Layouts/FormPage.vue'
  - 'resources/js/Components/Patterns/SheetForm.vue'
  - 'resources/js/Components/Patterns/FormPanel.vue'
  - 'resources/js/Pages/Admin/**'
  - 'resources/js/Features/Admin/**'
---

# Admin Forms

## Admin forms edit attributes; relations live on the record
- A form edits the record's own attributes. Composition (parts authored with the parent: form fields, navigation items, vote options) is edited in the parent's editor. Associations (person ↔ duty, duty ↔ institution, institution ↔ secretaries, user ↔ roles) are managed on the record page, never in a form. No `TransferList` in forms; people are added with the Priskirti sheet (`AssignDutyUserSheet`).
- Create asks only what the record needs to exist. Avoid artificial filler sections like "Kas tai?" for primary attributes; a `FormSection` titles only a part that works on its own (a list of courses, a password change), never a run of ordinary fields. Rare fields go under "Papildomi nustatymai". Single column; two fields side by side only for real pairs.
- Where text goes: label 1–4 words; hint under the field (1 line, only when there is genuine guidance, constraint, or non-obvious consequence — never a tautology restating the label); background goes in a "Plačiau" disclosure; a consequence that applies now goes in a callout at the field. Never a placeholder as the only label or hint. Omit `lead` on `FormPage` if the page title is already self-explanatory.
- Controls fit the choice: 2–5 options → visible radio/segmented; institution type governance scope and meeting kind use NativeSelect; a switch applies immediately (`FormToggleRow`); a checkbox saves with the form (`FormCheckboxRow` inside `FormPanel flush`, or `Checkbox` inline).
- Server-only rules go through Precognition (`useForm().withPrecognition()`, validate on change/blur); the Form Request is the one source of validation.
- Save bar holds status + Išsaugoti; delete lives in ⋯ or a final "Pavojinga zona"; no autosave switch. Form-level LT | EN switch (do not append "(LT)" or "(EN)" suffixes to field labels when the form has a form-level switch). Fields shown publicly say "Matoma vusa.lt" in their own `hint`; a group where every field is public says it once, in the `FormPanel` description, and never in a heading or badge.
- `FormPanel` heading defaults to `text-brand` (no manual `title-class="text-brand"`). `FormPanel` is primarily for the `#aside` column, but is also allowed in the main canvas for framed, titled panel groups (e.g. notification categories).
- Exception to relations-on-the-record: `UserForm` on create asks for at least one initial duty, because a user cannot exist without one.
- Order is a mode: "Keisti tvarką" with ↑/↓ buttons (plus drag), then Išsaugoti tvarką / Atšaukti. DynamicListInput course cards in StudySetForm re-order within the form draft.

## Rarely changed aside settings are collapsible panels
`FormPanel` with `collapsible` starts closed behind a chevron. Give it a `summary` when a hidden default has consequences (the event organizer) and `invalid` so a failing field opens it. A panel holding the record's status or visibility (`ActivityStatusField`, `is_visible`) never collapses; the other titled panels of the People forms do, starting open (`:open="true"`). Publishing, who can see the record (the event audience) and fields the form fills in for the author (event type) stay in an open panel. Reference: `CalendarForm.vue`. Long lists of panels in the main canvas may collapse too, with the first one open and a `summary` on each (`ShowNotificationSettings.vue`); `#action` shows only while a panel is open.

## Use field hints and one required-field note
Put concise field guidance in FormFieldWrapper’s `hint` prop; do not add hints that merely repeat the label, turn field hints into standalone lead paragraphs, or repeat context in section headings, badges and descriptions. Mark required fields with an asterisk and show one translated note near the start via `FormPage`'s `requiredNote` prop (key `forms.required_note`: “Žvaigždute (*) pažymėti laukai yra privalomi; kitus gali praleisti.”). Only show the note on forms having both required and optional fields. Never append “(neprivaloma)” or "(optional)" to optional field labels or placeholders.

## Rare optional form sections start as dashed fill-in buttons
A rarely used, optional field group (e.g. DutyForm's former names, "Padaliniai, galintys skirti atstovus") is not rendered while empty. Instead it is offered as a tier-3 fill-in at the end of the main column: `FormFillActions` (Patterns) renders `FillActionButton`s, the same dashed `border-muted-foreground/50`, muted, `+`/icon button as `RecordNextActions`' fill tier on records (ShowAgendaItem). Clicking reveals the section and focuses its first control; once revealed it stays until save even if emptied, and an existing value always shows the section. Read-only viewers get no buttons. Never gate such a group with an "enable" checkbox. Reference: `DutyForm.vue`.

## One language switch per form, beside the field when only one translates
A form with two or more translatable fields switches them all with one `FormLocaleSwitch` (`FormPage` / `SheetForm` `v-model:locale`), never one toggle per field. A form with exactly one translatable field puts `FormLocaleSwitch compact` in that field's `#label-end`, so the switch sits by what it changes. Reference: `MeetingForm.vue`.

## Fields share one fill and one label
Every field is labelled by `FormFieldWrapper`, never a raw `Label` (checkbox and switch rows aside). `Input`, `Textarea`, `SelectTrigger` and the pickers fill with `bg-field` by default (`--field`, translucent with a built-in blur for patterned grounds, solid in high contrast), wherever they stand; never pass a fill or height to them from a form. Boxes and quiet areas in a form use the named surfaces in `css.md`. A picker's trigger is `Button variant="field"`. Settings saved with the form are `FormCheckboxRow`; `FormToggleRow` applies at once.

## The form bar states what is saved
The bar title and `#title-status` read the saved record (props, or `editor.savedRecord`), never `form.*`; the page heading and preview follow the edit. Saves return `back()`, which refreshes props but keeps the component, so read props in a template or `computed`, not in a copy made at setup.

## Unsaved content comes back on its own
`useContentEditor` puts a recovery copy straight into the news and page forms, and `ContentRecoveryPanel` says so in one line with a way out. It asks only when two copies really differ or the saved record changed since; saving is blocked only during that choice. Compare versions with its `sameContent`, never raw JSON: key order, block keys and null against '' are not changes.

## Placeholders are examples; the form must make sense without them
A placeholder disappears on typing, and some screen readers and translators skip it (WCAG 3.3.2). Every field has a connected label, and required formats, limits and consequences go in the `hint`.
- **Text fields**: a realistic example, `pvz. Stipendijos` / `e.g. Scholarships` — never an instruction ("Įvesk pavadinimą") or the label again. No trailing ellipsis.
- **Self-evident formats** (URL, email, phone, code, slug) go without "pvz.": `https://…`, `+370 612 34 567`.
- **An empty field that falls back to a default** shows that default.
- **Selects, pickers and search** name the action: "Pasirink padalinį", "Ieškoti narių".
- **Inline canvas text** (`RCInlineText`, editors inside a block display) names the element, because nothing else does: "Pavadinimas".
- **None** for passwords, typed confirmations and rich text, or when the only honest text is guidance.
- Bilingual fields use `FIELD_EXAMPLES.x[activeLocale]` (`Constants/I18n/Placeholders.ts`), so the example matches the language being edited; other fields use `$t()`.
- Placeholder text keeps `text-muted-foreground` at full opacity (editors: the text colour at 70%, as they also sit on photos); it needs 4.5:1 like any text (WCAG 1.4.3).

`PlaceholderConventionTest` rejects instructions and unresolved keys. `Input` and `Textarea` without an `id` take their name from the surrounding `FormFieldWrapper` or `Field`; a bare `Label` needs `for`.
