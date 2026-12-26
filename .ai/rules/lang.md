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

## New text gets a short key in the narrowest area
Add it to the matching file in `lang/{admin,public,shared}/{lt,en}/` and use `$t('meetings.item.student_position')`. `admin` and `public` load only on their own side; `shared` loads on both, so use it only when both sides, or a PHP text a visitor can see, need the key. `translationScopes.test.ts` fails when a public component uses an admin key.

- A generic word or action (Atšaukti, Ištrinti, Rodyti daugiau) comes from `common.*`. Reuse a key only when the meaning matches: `common.cancel` leaves a flow, `common.undo` reverses an edit, and Discard drops unsaved changes. Texts that differ by gender, case or number stay separate.
- A field name comes from `entities.<entity>.<field>`.
- Sentence keys (the Lithuanian text as the key, in `lang/{admin,public,shared}/{lt,en}.json`) are legacy: correcting the Lithuanian silently loses the English. Give the text a short key when you edit it. `TranslationIntegrityTest` holds a ceiling per area; lower it as they go.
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
- A new entity gets `model` as `naujiena|naujienos|naujienų` (one, few, many; the last form also serves "Ieškoti ko?"), `accusative` (`naujieną`, Lithuanian only) and `gender`. Never write count ranges such as `[2,9]`: 21 and 22 come out wrong.
- A separate text has to add a fact. ✅ `note: $t('forms.delete_notes.form')`, that a form's answers go too. ❌ "Žyma bus visiškai pašalinta", which only names the model again.
- `deleteDialog()` promises a trash unless told `irreversible: true`. Pass it when the model has no trash people can open.
- The server announces success. A page adds its own message only when it carries an action, as the tag list's undo does, and then the controller stays silent.
- Specs see `entity_actions.edit:duty` instead of the text (`tests/setup.ts`); stories render the real one.

## Flash messages go through entityMessage(); Lithuanian gender lives in entities.php
Controllers never hold user-facing sentences. CRUD flashes come from `$this->entityMessage('created', 'news')` (trait `App\Http\Traits\TranslatesEntityMessages`, on AdminController and ApiController); anything else is a key in `lang/admin/{lt,en}/`.

- Lithuanian participles agree with gender, so `messages.{created,updated,deleted,restored}` have `f`/`m` variants and every entity in `entities.php` declares `gender`. The old trick of passing 0/1 as trans_choice's count is gone — never reintroduce a magic number.
- entities.php keys are camelCase (`studyProgram`, `resourceCategory`) and must match the `entityName` constant of the matching admin index page.
- Bilingual `locale === 'lt' ? '…' : '…'` ternaries in Vue are the phase-out target: move both texts to a short key.
- TranslationIntegrityTest and AdminEntityTranslationsTest enforce lt/en key parity, that every referenced key resolves, and that genders resolve.

## Admin voice and glossary
- Address the user as *tu* ("Pataisyk klaidas") in the interface; the guide uses a calmer, mixed register (docs.md). Buttons are verbs naming the result ("Fiksuoti posėdį", "Išsaugoti").
- Glossary (retired words in brackets): posėdis [susitikimas]; darbotvarkės klausimas, or klausimas [punktas]; renginys [įvykis]; narys for a person record [vartotojas, except in Sistema/auth contexts where an account is meant]; išteklius [resursas]; sekretorius = `InstitutionSecretary`, the per-term nominee who records; koordinatorius = `Institution::managers()`, who reps ask for help.
- ViSAK names the representation workspace, never the product. The product is **Mano VU SA**, in English **My VU SR**.
- Email-type meetings read "sprendimas el. paštu", not posėdis.
- A meeting's own title ends with the `MeetingKind` from its institution type or the meeting's own override (posėdis, susirinkimas, susitikimas, konferencija; `App\Support\MeetingTitle`). Generic UI copy ("Posėdžiai", "Fiksuoti posėdį", "Ar vyko posėdis?") keeps posėdis as the umbrella term; susitikimas stays retired as its synonym and appears only as that kind.
- Atsakomybė (responsibility) is what the UI calls a Spatie role; "rolė" is retired in the interface. A responsibility's `name` is its stable key, referenced by string in seeders and tests; people see its translatable `title`, which can be renamed freely (`Role::displayTitle()`).

- **Šiukšliadėžė** [šiukšlinė], in English "trash", is where deleted records wait, and the name of the filter that shows them. **Visam laikui** [negrįžtamai] is deleting for good.
- *Ištrinti* deletes the record; *pašalinti* takes it out of something and the record stays.

## English glossary
One English word per term, matching the database names. `TranslationIntegrityTest` rejects the retired words in brackets where it can.

| Lithuanian | English |
|---|---|
| kadencija | cadence [term] |
| pareigybės laikotarpis, a person's own kadencija | duty period [duty term] |
| padalinys | tenant in the admin, its emails and errors [unit, division]; **unit** on the public site, and always "unit coordinator" |
| kuratorius | mentor [curator] |
| Mano VU SA, VU SA | My VU SR, VU SR |
| prisijungti, atsijungti | sign in, sign out [log in, login, logout] |
| el. paštas | email [e-mail] |
| būsena | status [state] |
| priimtas, nepriimtas | adopted, not adopted [approved] |
| neužpildyta | incomplete [not filled in] |
| sąvoka | term, the only meaning left for the word |

Spelling is British: colour, programme, centre, organisation. Buttons and labels are sentence case.
