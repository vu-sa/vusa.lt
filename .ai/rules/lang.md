---
paths:
  - 'lang/**'
  - 'resources/js/**'
  - 'app/Http/Controllers/**'
---

# Lang

## Scope PHP translations to their bundle
Use `lang/{admin,public,shared}/{lt,en}/` for feature strings. Extend the matching PHP file or add a pair and use dot-notation keys such as `search.document_search_title`.
Keep shared short strings as flat keys in `lang/lt.json` and `lang/en.json`. In Vue use `{{ $t('key') }}` or a binding such as `:title="$t('key')"`.

## Flash messages go through entityMessage(); Lithuanian gender lives in entities.php
Controllers never hold user-facing sentences. CRUD flashes come from `$this->entityMessage('created', 'news')` (trait `App\Http\Traits\TranslatesEntityMessages`, on AdminController and ApiController); anything else is a key in `lang/admin/{lt,en}/`.

- Lithuanian participles agree with gender, so `messages.{created,updated,deleted,restored}` have `f`/`m` variants and every entity in `entities.php` declares `gender`. The old trick of passing 0/1 as trans_choice's count is gone — never reintroduce a magic number. The same split applies to `forms.new_model` / `forms.edit_model`.
- entities.php keys are camelCase (`studyProgram`, `resourceCategory`) and must match the `entityName` constant of the matching admin index page.
- Bilingual `locale === 'lt' ? '…' : '…'` ternaries in Vue are the phase-out target: extract the Lithuanian text as the `$t()` key and add the English value to `lang/en.json` (that file is Lithuanian-keyed).
- TranslationIntegrityTest and AdminEntityTranslationsTest enforce lt/en key parity, that every referenced key resolves, and that genders resolve.

## Admin voice and glossary
- Address the user as *tu* ("Pataisyk klaidas") in the interface; the guide uses a calmer, mixed register (docs.md). Buttons are verbs naming the result ("Fiksuoti posėdį", "Išsaugoti"). Source keys are Lithuanian.
- Glossary (retired words in brackets): posėdis [susitikimas]; darbotvarkės klausimas, or klausimas [punktas]; renginys [įvykis]; narys for a person record [vartotojas, except in Sistema/auth contexts where an account is meant]; išteklius [resursas]; sekretorius = `InstitutionSecretary`, the per-term nominee who records; koordinatorius = `Institution::managers()`, who reps ask for help.
- ViSAK names the representation workspace, never the product. The product is **Mano VU SA**.
- Email-type meetings read "sprendimas el. paštu", not posėdis.
- A meeting's own title ends with the `MeetingKind` from its institution type or the meeting's own override (posėdis, susirinkimas, susitikimas, konferencija; `App\Support\MeetingTitle`). Generic UI copy ("Posėdžiai", "Fiksuoti posėdį", "Ar vyko posėdis?") keeps posėdis as the umbrella term; susitikimas stays retired as its synonym and appears only as that kind.
- Atsakomybė (responsibility) is what the UI calls a Spatie role; "rolė" is retired in the interface. A responsibility's `name` is its stable key, referenced by string in seeders and tests; people see its translatable `title`, which can be renamed freely (`Role::displayTitle()`).
