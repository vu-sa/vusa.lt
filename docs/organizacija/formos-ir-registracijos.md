---
doc_status: reviewed
title: Formos ir registracijos
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Forms/FormControllerTest.php
  - tests/Feature/Admin/Forms/FormAccessTest.php
  - tests/Feature/Forms/StudentRepRegistrationTest.php
  - tests/Feature/Public/PublicEditLinkTest.php
  - tests/Feature/Forms/RegistrationSecurityTest.php
  - tests/Feature/Forms/RegistrationValidationTest.php
  - tests/Browser/PublicRegistrationTest.php
  - tests/Browser/RegistrationFieldEditorTest.php
  - tests/Browser/ImageInsertionTest.php
  - tests/Feature/Forms/SendMemberRegistrationNotificationTest.php
  - tests/Feature/Forms/ConfirmMemberRegistrationTest.php
  - tests/Feature/Forms/MemberRegistrationNotificationMailTest.php
  - tests/Feature/Api/Admin/FormApiControllerTest.php
  - resources/js/Components/AdminForms/__tests__/FormForm.component.test.ts
  - resources/js/Components/AdminForms/__tests__/FormFieldForm.component.test.ts
  - resources/js/Components/ui/checkbox/__tests__/Checkbox.component.test.ts
  - resources/js/Components/Public/Registrations/__tests__/RegistrationForm.component.test.ts
---

# Formos ir registracijos

**Formos ir registracijos** – tai anketų kūrimo ir atsakymų valdymo sistema. Skiltis skirta registracijoms
į renginius, vidinėms apklausoms, grįžtamojo ryšio rinkimui bei dviem specialioms organizacijos anketoms:
**narių registracijai** ir **studentų atstovų registracijai**.

Formų sąrašas pasiekiamas adresu `/mano/forms`, o kiekviena forma atveriama adresu `/mano/forms/{id}`.

## Rekomendacijos {#rekomendacijos}

::: tip
- **Aiškus adresas:** formos nuorodai parink trumpą, suprantamą kelią, pvz., `mokymai-2026`.
- **Reikalingi duomenys:** apgalvok, kokių atsakymų reikia registracijai ar apklausai. Neklausk asmens duomenų vien dėl to, kad jie gali praversti ateityje.
- **Atsakymų prieiga:** eksportuotus failus laikyk ten, kur juos gali pasiekti tik su registracijomis dirbantys žmonės.
- **Klausimų patikra:** prieš dalydamasis nuoroda peržiūrėk klausimus, atsakymų parinktis ir privalomus laukus. Gavus atsakymų, [laukų pridėjimas ir šalinimas ribojami](#vientisumas).
:::

## Kaip tai veikia

Sukūrus registracijos formą, atveriamas jos puslapis su laukais ir registracijomis.

### Formos struktūra ir viešinimas {#struktura}

Kiekviena forma susideda iš:

- **Pavadinimo ir aprašymo** (lietuvių ir anglų kalbomis). Aprašymas rodomas virš anketos laukų.
- **Viešo kelio** (pvz., `mokymai-2026`). Nustačius kelią, vieša anketa pasiekiama adresu `vusa.lt/registracija/{kelias}` arba `vusa.lt/en/registration/{kelias}`.
- **Padalinio**, kuriam forma priklauso.
- **Paskelbimo laiko** (neprivaloma) – nuo kada forma laikoma paskelbta.

### Formos laukai {#laukai}

Klausimas kuriamas ir redaguojamas šoniniame skydelyje. Palaikomi laukų tipai:

| Laukas | Paskirtis | Galimi potipiai |
|---|---|---|
| **Tekstinis** | Trumpas tekstinis atsakymas arba speciali įvestis | Tekstas, el. paštas, telefonas, vardas ir pavardė |
| **Ilgas tekstas** | Išsamus atsakymas ar komentaras | Teksto sritis |
| **Pasirinkimas** | Pasirinkimas iš fiksuotų parinkčių | Išskleidžiamasis sąrašas, vieno pasirinkimo mygtukai |
| **Loginis** | Taip / Ne arba sutikimo varnelė | Varnelė |
| **Skaičius** | Skaitinė reikšmė | Sveikasis skaičius |
| **Data** | Datos pasirinkimas | Kalendoriaus data |

Laukams galima nustatyti **privalomumą**, paaiškinamąjį aprašymą ir numatytąją reikšmę.

#### Modelio parinktys {#modelio-parinktys}

Pasirinkimo laukams galima įjungti **modelio parinktis**, kad sąrašas automatiškai užsipildytų
**VU SA padaliniais** arba **institucijomis**.

Viešoje anketoje redaguoti galintys nariai mato nuorodą **Redaguoti**, atveriančią formos
redaktorių.

### Atsakymų pildymas ir tikrinimas {#atsakymu-tikrinimas}

Viešoje anketoje atsakymai tikrinami pildant laukus ir pateikiant anketą; jei yra klaidų, įrašyti
atsakymai išlieka, kad būtų galima juos pataisyti. Skaitiniame lauke `0` yra galiojantis
atsakymas. Anketos ar klausimo aprašyme įterpiant paveikslėlį pridėk alternatyvųjį tekstą (iki 125
ženklų) arba pažymėk jį dekoratyviniu.

### Atsakymų vientisumo apsauga {#vientisumas}

Kai forma jau turi bent vieną pateiktą atsakymą:

- **Užrakinamas laukų pridėjimas ir šalinimas**, kad nebūtų pažeistas jau pateiktų atsakymų vientisumas.
- **Nekeičiamas lauko tipas, duomenų šaltinis ir esamos pasirinkimų reikšmės**, o neprivalomas laukas negali tapti privalomas.
- **Redaguoti galima** formos pavadinimą ir aprašymą, laukų bei pasirinkimų pavadinimus, paaiškinimus ir rodymo tvarką. Pasirinkimo laukui galima pridėti naujų pasirinkimų.

### Specialiosios registracijos {#specialiosios-registracijos}

Dvi formos sistemoje susietos su automatiniais procesais:

1. **Narių registracija**:
   - Bendra anketa norintiems tapti VU SA nariais (studentas pasirenka padalinį arba iniciatyvą).
   - Atsakymus mato atsakomybę **Vykdyti narių priėmimą padalinyje** turintys nariai ir padalinio
     formas matančių atsakomybių turėtojai.
2. **Studentų atstovų registracija**:
   - Bendra anketa norintiems tapti studentų atstovais VU organuose. Formą ir institucijų tipus parink [Formų nustatymuose](/sistema/nustatymai#formos).
   - Registracijas mato asmenys, turintys [studentų atstovų koordinavimo atsakomybę](/pagrindai/atsakomybes) tose institucijose arba padalinyje.

Turint teisę peržiūrėti šias anketas, jos rodomos **Organizacijos** srityje kaip atskiros skiltys
**Narių registracija** ir **Studentų atstovų registracija**.

## Veiksmai

### Formų sąrašas ir paieška {#sarasas}

Formų sąraše (`/mano/forms`) pateikiamos visos pasiekiamos formos:

- **Paieška**: galima ieškoti pagal formos pavadinimą arba viešą kelią.
- **Rikiavimas**: formos iš pradžių rikiuojamos pagal paskutinio atnaujinimo datą (naujausios viršuje).
- **Rodikliai**: prie kiekvienos formos rodomas bendras gautų registracijų skaičius.
- **Šiukšliadėžė**: leidžia peržiūrėti ir atkurti pašalintas formas.

### Naujos formos kūrimas {#kurimas}

Nauja forma kuriama mygtuku **Nauja registracijos forma** sąrašo viršuje (`/mano/forms/create`):

1. **Pavadinimas** – įrašyk formos pavadinimą lietuvių ir anglų kalbomis.
2. **Aprašymas** – pateik anketos tikslą, instrukcijas pildantiems ir terminus.
3. **Formos laukai** – spausk **Pridėti lauką**, parink lauko tipą, įrašyk klausimą ir pažymėk, ar laukas privalomas.
4. **Viešas kelias** – nurodyk unikalų URL fragmentą (pvz., `mentoriai-2026`).
5. **Padalinys** – pasirink padalinį, kuriam forma priklauso.
6. Spausk **Išsaugoti**.

### Formos ir laukų redagavimas {#redagavimas}

Atidarius formos redagavimą per **Redaguoti formą** (`/mano/forms/{id}/edit`):

- **Laukų tvarkos keitimas**: spausk **Keisti tvarką** ir vilk laukus į norimą poziciją.
- **Laukų atnaujinimas**: paspaudus lauko galima patikslinti jo pavadinimą ar paaiškinimą.
- Formos duomenys ir laukai išsaugomi kartu. Jei pakeitimų išsaugoti nepavyksta, anksčiau išsaugota forma, jos laukai ir atsakymai išlieka.
- Jei forma jau turi registracijų, formos viršuje rodomas informacinis pranešimas, kad laukų pridėti ar šalinti nebegalima. Kas dar ribojama – [Atsakymų vientisumo apsauga](#vientisumas).

### Registracijų ir atsakymų peržiūra {#registracijos}

Paspaudus formos pavadinimo atveriamas formos puslapis (`/mano/forms/{id}`):

<DocScreenshot name="form-record" alt="Formos puslapis: registracijų skaičius, paskutinė registracija, padalinys, nuoroda į viešą formą ir atsakymų lentelė" caption="Kiekvienas formos klausimas tampa lentelės stulpeliu." />

- Nuoroda **Vieša forma** atveria viešą anketą naujame naršyklės skirtuke, todėl formos puslapis lieka atviras.
- Skirtuke **Registracijos** rodoma atsakymų lentelė. Stulpeliai dinamiškai sugeneruojami pagal formos klausimus.
- Pasirinkimo laukams viršuje rodomi greitieji filtrai, leidžiantys filtruoti atsakymus pagal pasirinktas reikšmes.
- Paspaudus bet kurios registracijos eilutės atsidaro **Registracijos peržiūros langas**, kuriame tvarkingai pateikiami visi studento atsakymai ir pateikimo laikas.
- Skirtuke **Laukai** galima peržiūrėti visų klausimų struktūrą ir nustatymus.
- Skiltyje **Komentarai** galima rašyti vidinius komentarus tarp administratorių.

### Atsakymų eksportavimas į Excel {#eksportas}

Formos puslapio viršuje esantis mygtukas **Eksportuoti** sugeneruoja ir atsiunčia Excel (`.xlsx`) failą:

- Faile pateikiamos tik naudotojui matomos registracijos su atsakymais į kiekvieną klausimą. Bendrose narių ir studentų atstovų anketose taikomos tos pačios padalinių ir institucijų ribos kaip peržiūroje.
- Padalinių ir institucijų pasirinkimo laukai eksportuojami jų pavadinimais, o ne vidiniais numeriais.
- Failo pavadinime automatiškai nurodomas formos pavadinimas ir eksporto laiko žyma.
- Eksporto teisę turi tik administratoriai, galintys redaguoti formą (paprastas koordinatorius, peržiūrintis atstovų registracijas tik per atsakomybę, eksportuoti negali).

### Šiukšliadėžė ir trynimas {#trynimas}

- Formą galima pašalinti per **⋯ → Ištrinti formą** (perkeliama į šiukšliadėžę).
- Ištrintą formą galima bet kada **atkurti** iš šiukšliadėžės sąrašo.
- **Trynimas visam laikui yra blokuojamas**, jei formoje yra bent viena registracija. Taip apsaugoma nuo netyčinio studentų pateiktų anketų ir asmens duomenų praradimo.

## Kas ką gali {#teises}

| Veiksmas | Vykdyti narių priėmimą padalinyje | Vadovauti padaliniui, Redaguoti vusa.lt padalinio puslapio informaciją, Koordinuoti studentų (-čių) atstovus (-es) padalinyje, Redaguoti savo iniciatyvų informaciją ir resursus | Matyti visas VU SA atstovavimo veiklas, Revizuoti VU SA veiklą | Pilnai administruoti ir matyti vusa.lt, Superadministratorius |
|---|---|---|---|---|
| Matyti formų sąrašą | tik narių registracijos formą | ✓, savo padalinio | ✓, visų padalinių | ✓ |
| Sukurti naują formą | – | ✓, savo padalinyje | – | ✓ |
| Redaguoti formas ir laukus | – | ✓, savo padalinio | – | ✓ |
| Eksportuoti atsakymus į Excel | – | ✓, savo padalinio formų | – | ✓ |
| Matyti studentų atstovų registracijas | – | ✓, savo padalinio (ir koordinuojamų organų) | ✓, visų padalinių | ✓ |
| Matyti narių registracijas | ✓, savo padalinio | ✓, savo padalinio | ✓, visų padalinių | ✓ |
| Ištrinti formą į šiukšliadėžę / atkurti | – | ✓, savo padalinio | – | ✓ |
| Ištrinti formą visam laikui (tik be atsakymų) | – | – | – | ✓ |

::: tip Prieiga be formų administravimo teisės
Atsakomybė **Vykdyti narių priėmimą padalinyje** neturi bendrų formų administravimo teisių, tačiau
leidžia matyti savo padalinio narių registracijas per **Narių registracijos** paskirtį. Pareigybė,
turinti **Studentų atstovų koordinavimo** paskirtį be formų teisių, taip pat mato savo
koordinuojamų organų atstovų registracijas.
:::

## Pranešimai ir automatizavimas {#pranesimai}

| Kada | Kas nutinka | Kas gauna |
|---|---|---|
| Studentas pateikia **narių registraciją** | Išsiunčiamas patvirtinimo laiškas registracijos pateikėjui | Registracijos pateikėjas |
| Studentas pateikia **narių registraciją** | Padalinio registracijų gavėjas gauna sistemos pranešimą ir el. laišką | Padalinio registracijų gavėjas |
| Studentas pateikia **studentų atstovų registraciją** | Išsiunčiamas patvirtinimo laiškas registracijos pateikėjui | Registracijos pateikėjas |
| Studentas pateikia **studentų atstovų registraciją** | Institucijos koordinatoriai gauna pranešimą apie naują registraciją | Atstovų koordinatoriai |
| Pateikiama įprasta renginio ar apklausos forma | Registracija išsaugoma; automatiniai laiškai nesiunčiami | Niekas |

Nario registracijos laiškas siunčiamas gavėjo pareigybės instituciniu el. paštu (`@vusa.lt`),
net jei pareigybė neužimta. Jei yra dabartinis pareigybės narys, jis papildomai gauna pranešimą
platformoje. Gavėjo pareigybę parenka registracijų nustatymuose nurodyta atsakomybė.
Jei tokios pareigybės padalinio pagrindinėje institucijoje nėra, nesiunčiamas ir studento
patvirtinimo laiškas – kreipkis į administratorių patikrinti gavėjo nustatymo.
