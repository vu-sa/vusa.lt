---
paths:
  - 'lang/**'
  - 'resources/js/**'
  - 'app/Http/Controllers/**'
  - 'app/Http/Requests/**'
  - 'app/Notifications/**'
  - 'app/Mail/**'
  - 'resources/views/**'
---

# Lang

Wording, voice and the glossary: `.ai/rules/lang-glossary.md`. Read it before writing new copy.

## New text gets a short key in the narrowest area
Add it to the matching file in `lang/{admin,public,shared}/{lt,en}/` and use `$t('meetings.item.student_position')`. `shared` loads on both sides, so use it only when both, or a PHP text a visitor can see, need the key. `translationScopes.test.ts` fails when a public component uses an admin key.

- A generic word or action (Atšaukti, Ištrinti, Rodyti daugiau) comes from `common.*`. Reuse a key only when the meaning matches: `common.cancel` leaves a flow, `common.undo` reverses an edit, and Discard drops unsaved changes. Texts that differ by gender, case or number stay separate.
- A field name comes from `entities.<entity>.<field>`.
- Sentence keys (`lang/{admin,public,shared}/{lt,en}.json`) and `locale === 'lt' ? '…' : '…'` ternaries are legacy. Give the text a short key when you edit it, and lower the ceiling in `TranslationIntegrityTest`.
- `UnusedTranslationTest` fails on a key nothing uses. A key built at runtime is listed there beside the file that builds it.

## One text per action, not one per model
Name the entity; the helper picks the case and gender from `entities.php`.

| Need | Use | Result |
|---|---|---|
| Heading, button, placeholder, empty list | `entityText('search', 'news')` | Ieškoti naujienų |
| Delete confirmation | `v-bind="deleteDialog(record.name, { … })"` on `ConfirmDialog` | Ištrinti „Stovykla“? |
| Edit, delete, restore in a list | `useCollectionRecordActions()` | row actions, dialog and errors |
| Flash message | `$this->entityMessage('created', 'news')` | Naujiena sėkmingai sukurta. |
| Reordered, merged, linked | `messages.order_updated`, `messages.merged`, `messages.linked` | Tvarka atnaujinta. |

- The actions are in `lang/admin/{lt,en}/entity_actions.php`. Add one there when several models need it, not when one does. All of this is admin only.
- A new entity (camelCase key, matching the index page's `entityName`) gets `model` as `naujiena|naujienos|naujienų` (one, few, many; the last form also serves "Ieškoti ko?"), `accusative` (Lithuanian only) and `gender`. Never write count ranges such as `[2,9]`: 21 and 22 come out wrong. `AdminEntityTranslationsTest` checks the forms.
- A separate text has to add a fact. ✅ `note: $t('forms.delete_notes.form')`, that a form's answers go too. ❌ "Žyma bus visiškai pašalinta", which only names the model again.
- `deleteDialog()` promises a trash. Pass `irreversible: true` when the model has no trash people can open.
- Controllers hold no user-facing sentences: `entityMessage()` or a key in `lang/admin/{lt,en}/`. The server announces success; a page adds its own message only when it carries an action (the tag list's undo), and then the controller stays silent.
- Specs see `entity_actions.edit:duty` instead of the text (`tests/setup.ts`); stories render the real one.
