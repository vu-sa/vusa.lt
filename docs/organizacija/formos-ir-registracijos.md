---
doc_status: reviewed
title: Formos ir registracijos
last_reviewed: 2026-12-26
tests:
  - tests/Feature/Admin/Forms/FormControllerTest.php
  - tests/Feature/Admin/Forms/FormAccessTest.php
  - tests/Feature/Actions/GetFormUsagesTest.php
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
  - resources/js/Components/RichContent/RCForm/__tests__/FormBlockDisplay.component.test.ts
  - resources/js/Pages/Admin/Forms/Components/__tests__/RegistrationTable.component.test.ts
---

# Formos ir registracijos

**Formos ir registracijos** – tai anketų kūrimo ir atsakymų valdymo sistema. Skiltis skirta registracijoms
į renginius, vidinėms apklausoms, grįžtamojo ryšio rinkimui bei dviem specialioms organizacijos anketoms:
**narių registracijai** ir **studentų atstovų registracijai**. Studentų nuomonei rinkti skirtos
[apklausos](/organizacija/apklausos#kuri-iranki-rinktis).

Formų sąrašas pasiekiamas adresu `/mano/forms`, o kiekviena forma atveriama adresu `/mano/forms/{id}`.

## Rekomendacijos {#rekomendacijos}

::: tip
- Jei dalysiesi atskira formos nuoroda, parink trumpą, suprantamą adreso pabaigą, pvz., `mokymai-2026`.
- **Reikalingi duomenys:** apgalvok, kokių atsakymų reikia registracijai ar apklausai. Neklausk asmens duomenų vien dėl to, kad jie gali praversti ateityje.
- **Atsakymų prieiga:** eksportuotus failus laikyk ten, kur juos gali pasiekti tik su registracijomis dirbantys žmonės.
- **Klausimų patikra:** prieš dalydamasis nuoroda peržiūrėk klausimus, atsakymų parinktis ir privalomus laukus. Gavus atsakymų, [laukų pridėjimas ir šalinimas ribojami](#vientisumas).
:::

## Kaip tai veikia

Sukūrus registracijos formą, atveriamas jos puslapis su laukais ir registracijomis.

### Formos struktūra ir viešinimas {#struktura}

<ChangelogNote date="2026-12-27" title="Atsakymų priėmimo nustatymai">

Formai galima nustatyti atsakymų priėmimo pabaigą ir įjungti anoniminius atsakymus.

</ChangelogNote>

- **Pavadinimas** ir **Aprašymas** pildomi lietuvių ir anglų kalbomis. Aprašymas rodomas virš klausimų.
- **Padalinys** nurodo, kam priklauso forma.
- **Formos paskelbimo laikas** nustato, nuo kada forma rodoma lankytojams. Palikus lauką tuščią, forma paskelbiama iš karto.
- Atskiras viešas adresas neprivalomas. Jei adreso laukus palieki tuščius, formą lankytojai gali užpildyti ten, kur ji [įterpta svetainės turinyje](/svetaine/puslapiai#formos-blokas).
- **Priimti atsakymus iki** nustato, kada forma nustoja priimti atsakymus. Nurodžius laiką galima įrašyti **Pranešimą uždarius formą**. Pasibaigus laikui, vietoj klausimų lankytojai mato šį pranešimą. Jei jo neįrašai, rodomas įprastas pranešimas, kad forma uždaryta.
- Pažymėjus **Anoniminiai atsakymai**, informacija apie tai, kas atsakė, nesaugoma net tada, kai žmogus prisijungęs. Jei žmogus pats įrašo savo vardą ar kitus duomenis, jie lieka atsakyme.

### Formos laukai {#laukai}

Klausimas kuriamas ir redaguojamas šoniniame skydelyje. Palaikomi laukų tipai:

| Laukas            | Paskirtis                                         | Galimi potipiai                                      |
| ----------------- | ------------------------------------------------- | ---------------------------------------------------- |
| **Tekstinis**     | Trumpas tekstinis atsakymas arba speciali įvestis | Tekstas, el. paštas, telefonas, vardas ir pavardė    |
| **Ilgas tekstas** | Išsamus atsakymas ar komentaras                   | Teksto sritis                                        |
| **Pasirinkimas**  | Pasirinkimas iš fiksuotų parinkčių                | Išskleidžiamasis sąrašas, vieno pasirinkimo mygtukai |
| **Loginis**       | Taip / Ne arba sutikimo varnelė                   | Varnelė                                              |
| **Skaičius**      | Skaitinė reikšmė                                  | Sveikasis skaičius                                   |
| **Data**          | Datos pasirinkimas                                | Kalendoriaus data                                    |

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

Kol formoje yra bent vienas atsakymas:

- Anonimiškumo keisti, laukų pridėti ar pašalinti negalima.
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

- **Paieška** pagal formos pavadinimą arba viešą adresą.
- **Rikiavimas**: formos iš pradžių rikiuojamos pagal paskutinio atnaujinimo datą (naujausios viršuje).
- **Rodikliai**: prie kiekvienos formos rodomas bendras gautų registracijų skaičius.
- Prie įterptos formos sąraše rodoma **Naudojama**. Visas įterpimo vietas rasi formos puslapio skirtuke **Naudojama**. Iš ten gali atverti paskelbtą turinį arba pereiti prie redagavimo, jei turi tam teisę.
- **Šiukšliadėžė** leidžia peržiūrėti ir atkurti ištrintas formas.

### Naujos formos kūrimas {#kurimas}

Formų sąrašo viršuje spausk **Nauja forma** (`/mano/forms/create`).

1. **Pavadinimas** – įrašyk formos pavadinimą lietuvių ir anglų kalbomis.
2. **Aprašymas** – pateik anketos tikslą, instrukcijas pildantiems ir terminus.
3. Skiltyje **Formos elementai** spausk **Pridėti**, parink lauko tipą, įrašyk klausimą ir pažymėk, ar laukas privalomas.
4. Skiltyje **Paskelbimas ir nuoroda** pasirink padalinį. Jei atskiros nuorodos nereikia, išvalyk pagal pavadinimą pasiūlytus **LT** ir **EN** adresus.
5. Skiltyje **Atsakymų priėmimas** pasirink, ar atsakymai bus anoniminiai. Jei anketa turi terminą, nurodyk, iki kada priimti atsakymus ir ką parodyti terminui pasibaigus.
6. Spausk **Išsaugoti**.

### Formos ir laukų redagavimas {#redagavimas}

Atidarius formos redagavimą per **Redaguoti formą** (`/mano/forms/{id}/edit`):

- **Laukų tvarkos keitimas**: spausk **Keisti tvarką** ir vilk laukus į norimą poziciją arba naudok rodykles.
- **Laukų atnaujinimas**: atverk lauką ir patikslink jo pavadinimą ar paaiškinimą.
- Formos duomenys ir laukai išsaugomi kartu. Jei pakeitimų išsaugoti nepavyksta, anksčiau išsaugota forma, jos laukai ir atsakymai išlieka.
- Jei forma jau turi registracijų, formos viršuje rodomas informacinis pranešimas, kad laukų pridėti ar šalinti nebegalima. Kas dar ribojama – [Atsakymų vientisumo apsauga](#vientisumas).

### Registracijų ir atsakymų peržiūra {#registracijos}

Paspaudus formos pavadinimą atveriamas formos puslapis (`/mano/forms/{id}`).

<DocScreenshot name="form-record" alt="Formos puslapis: registracijų skaičius, paskutinė registracija, padalinys, nuoroda į viešą formą ir atsakymų lentelė" caption="Kiekvienas formos klausimas tampa lentelės stulpeliu." />

- Jei forma turi atskirą viešą adresą, nuoroda **Vieša forma** atveria anketą naujame naršyklės skirtuke.
- Skirtuke **Registracijos** rasi atsakymų lentelę.
- Pasirinkimo laukams viršuje rodomi greitieji filtrai, leidžiantys filtruoti atsakymus pagal pasirinktas reikšmes.
- Atverk **Registracijos informaciją** pasirinktoje eilutėje ir peržiūrėk atsakymus bei jų pateikimo laiką.
- Skirtuke **Formos laukai** galima peržiūrėti visus klausimus ir jų nustatymus.
- Skiltyje **Komentarai** galima rašyti vidinius komentarus tarp administratorių.

- Jei gali redaguoti formą, lange **Registracijos informacija** spausk **Ištrinti** ir patvirtink. Atsakymas
  ištrinamas visam laikui.

### Atsakymų eksportavimas į Excel {#eksportas}

Formos puslapio viršuje esantis mygtukas **Eksportuoti** sugeneruoja ir atsiunčia Excel (`.xlsx`) failą:

- Faile pateikiamos tik naudotojui matomos registracijos su atsakymais į kiekvieną klausimą. Bendrose narių ir studentų atstovų anketose taikomos tos pačios padalinių ir institucijų ribos kaip peržiūroje.
- Padalinių ir institucijų pasirinkimo laukai eksportuojami jų pavadinimais, o ne vidiniais numeriais.
- Failo pavadinime automatiškai nurodomas formos pavadinimas ir eksporto laiko žyma.
- Eksporto teisę turi tik administratoriai, galintys redaguoti formą (paprastas koordinatorius, peržiūrintis atstovų registracijas tik per atsakomybę, eksportuoti negali).

### Šiukšliadėžė ir trynimas {#trynimas}

- Pasirinkus **⋯ → Ištrinti formą**, forma perkeliama į šiukšliadėžę. Atsakymai išsaugomi.
- Ištrintą formą galima bet kada **atkurti** iš šiukšliadėžės sąrašo.
- **Trynimas visam laikui yra blokuojamas**, jei formoje yra bent viena registracija. Taip apsaugoma nuo netyčinio studentų pateiktų anketų ir asmens duomenų praradimo.

## Kas ką gali {#teises}

| Veiksmas                                      | Vykdyti narių priėmimą padalinyje | Padalinio administratoriai                  | Stebėtojai        | vusa.lt administratoriai |
| --------------------------------------------- | --------------------------------- | ------------------------------------------- | ----------------- | ------------------------ |
| Matyti formų sąrašą                           | tik narių registracijos formą     | ✓, savo padalinio                           | ✓, visų padalinių | ✓                        |
| Sukurti naują formą                           | –                                 | ✓, savo padalinyje                          | –                 | ✓                        |
| Redaguoti formas ir laukus                    | –                                 | ✓, savo padalinio                           | –                 | ✓                        |
| Eksportuoti atsakymus į Excel                 | –                                 | ✓, savo padalinio formų                     | –                 | ✓                        |
| Matyti studentų atstovų registracijas         | –                                 | ✓, savo padalinio (ir koordinuojamų organų) | ✓, visų padalinių | ✓                        |
| Matyti narių registracijas                    | ✓, savo padalinio                 | ✓, savo padalinio                           | ✓, visų padalinių | ✓                        |
| Ištrinti formą į šiukšliadėžę / atkurti       | –                                 | ✓, savo padalinio                           | –                 | ✓                        |
| Ištrinti formą visam laikui (tik be atsakymų) | –                                 | –                                           | –                 | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“, „Redaguoti savo iniciatyvų informaciją ir resursus“.
- **Stebėtojai**: „Matyti visas VU SA atstovavimo veiklas“, „Revizuoti VU SA veiklą“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

::: tip Prieiga be formų administravimo teisės
Atsakomybė **Vykdyti narių priėmimą padalinyje** neturi bendrų formų administravimo teisių, tačiau
leidžia matyti savo padalinio narių registracijas per **Narių registracijos** paskirtį. Pareigybė,
turinti **Studentų atstovų koordinavimo** paskirtį be formų teisių, taip pat mato savo
koordinuojamų organų atstovų registracijas.
:::

## Pranešimai ir automatizavimas {#pranesimai}

| Kada                                                 | Kas nutinka                                                           | Kas gauna                      |
| ---------------------------------------------------- | --------------------------------------------------------------------- | ------------------------------ |
| Studentas pateikia **narių registraciją**            | Išsiunčiamas patvirtinimo laiškas registracijos pateikėjui            | Registracijos pateikėjas       |
| Studentas pateikia **narių registraciją**            | Padalinio registracijų gavėjas gauna sistemos pranešimą ir el. laišką | Padalinio registracijų gavėjas |
| Studentas pateikia **studentų atstovų registraciją** | Išsiunčiamas patvirtinimo laiškas registracijos pateikėjui            | Registracijos pateikėjas       |
| Studentas pateikia **studentų atstovų registraciją** | Institucijos koordinatoriai gauna pranešimą apie naują registraciją   | Atstovų koordinatoriai         |
| Pateikiama įprasta renginio ar apklausos forma       | Registracija išsaugoma; automatiniai laiškai nesiunčiami              | Niekas                         |

Nario registracijos laiškas siunčiamas gavėjo pareigybės instituciniu el. paštu (`@vusa.lt`),
net jei pareigybė neužimta. Jei yra dabartinis pareigybės narys, jis papildomai gauna pranešimą
platformoje. Gavėjo pareigybę parenka registracijų nustatymuose nurodyta atsakomybė.
Jei tokios pareigybės padalinio pagrindinėje institucijoje nėra, nesiunčiamas ir studento
patvirtinimo laiškas – kreipkis į administratorių patikrinti gavėjo nustatymo.
