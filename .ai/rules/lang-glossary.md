---
paths:
  - 'lang/**'
  - 'app/Notifications/**'
  - 'app/Mail/**'
  - 'docs/**'
---

# Voice and glossary

## Admin voice and glossary
- Address the user as *tu* ("Pataisyk klaidas") in the interface; the guide uses a calmer, mixed register (docs.md). Buttons are verbs naming the result ("Fiksuoti posėdį", "Išsaugoti"). The one question is "Ar vyko posėdis?", which opens the choice between a meeting and none: "Fiksuoti veiklą" and "Pranešti apie veiklą" presumed there was one.
- Glossary (retired words in brackets): posėdis [susitikimas]; darbotvarkės klausimas, or klausimas [punktas]; renginys [įvykis]; narys for a person record [vartotojas, except in Sistema/auth contexts where an account is meant]; išteklius [resursas]; sekretorius = `InstitutionSecretary`, the per-term nominee who records; koordinatorius = `Institution::managers()`, who reps ask for help.
- ViSAK names the representation workspace, never the product. The product is **Mano VU SA**, in English **My VU SR**.
- Email-type meetings read "sprendimas el. paštu", not posėdis.
- A meeting's own title ends with the `MeetingKind` from its institution type or the meeting's own override (posėdis, susirinkimas, susitikimas, konferencija; `App\Support\MeetingTitle`). Generic UI copy ("Posėdžiai", "Fiksuoti posėdį", "Ar vyko posėdis?") keeps posėdis as the umbrella term; susitikimas stays retired as its synonym and appears only as that kind.
- Atsakomybė (responsibility) is what the UI calls a Spatie role; "rolė" is retired in the interface. A responsibility's `name` is its stable key, referenced by string in seeders and tests; people see its translatable `title`, which can be renamed freely (`Role::displayTitle()`).

- **Šiukšliadėžė** [šiukšlinė], in English "trash", is where deleted records wait, and the name of the filter that shows them. **Visam laikui** [negrįžtamai] is deleting for good.
- *Archyvuoti* / *grąžinti iš archyvo* [nebeveikianti, neaktyvi], in English "archive" / "unarchive", makes a record with history read-only. Prefer the verb: *archyvas* alone also means the SharePoint document archive.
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
