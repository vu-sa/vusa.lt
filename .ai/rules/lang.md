---
paths:
  - 'lang/**'
  - 'resources/js/**'
  - 'app/Http/Controllers/**'
---

# Lang

## New text gets a short key in the narrowest area
Add it to the matching file in `lang/{admin,public,shared}/{lt,en}/` and use `$t('meetings.item.student_position')`. `admin` and `public` load only on their own side; `shared` loads on both, so use it only when both sides, or a PHP text a visitor can see, need the key. `translationScopes.test.ts` fails when a public component uses an admin key.

- A generic word or action (Atšaukti, Ištrinti, Rodyti daugiau) comes from `common.*`. Reuse a key only when the meaning matches: `common.cancel` leaves a flow, `common.undo` reverses an edit, and Discard drops unsaved changes. Texts that differ by gender, case or number stay separate.
- A field name comes from `entities.<entity>.<field>`.
- Sentence keys (the Lithuanian text as the key, in `lang/{admin,public,shared}/{lt,en}.json`) are legacy: correcting the Lithuanian silently loses the English. Give the text a short key when you edit it. `TranslationIntegrityTest` holds a ceiling per area; lower it as they go.
- `UnusedTranslationTest` fails on a key nothing uses. A key built at runtime is listed there beside the file that builds it.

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
