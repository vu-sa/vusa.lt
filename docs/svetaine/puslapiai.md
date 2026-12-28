---
doc_status: reviewed
last_reviewed: 2026-12-27
tests:
  - resources/js/Pages/Admin/__tests__/ContentCollectionPublishing.component.test.ts
  - resources/js/Components/Collection/__tests__/CollectionStatusIcon.component.test.ts
  - tests/Feature/Public/PublicSeoContractTest.php
  - tests/Browser/PublicSeoRenderTest.php
  - resources/js/Pages/Public/__tests__/PublicSeoMarkup.component.test.ts
  - resources/js/Composables/__tests__/useContentEditor.component.test.ts
  - tests/Feature/Search/SearchExperienceTest.php
  - tests/Feature/Api/Admin/ContentEditorTest.php
  - tests/Browser/RichContentFullscreenEditorTest.php
  - tests/Browser/ContentEditorImageSaveTest.php
  - tests/Feature/Admin/Content/PageControllerTest.php
  - tests/Feature/Admin/Content/FormBlockTest.php
  - tests/Feature/Services/ContentResolution/FormBlockResolverTest.php
  - resources/js/Components/RichContent/RCForm/__tests__/FormBlockFields.component.test.ts
  - resources/js/Components/RichContent/__tests__/bandLayout.test.ts
  - resources/js/Pages/Public/__tests__/ContentPage.component.test.ts
  - resources/js/Components/TipTap/__tests__/slashMenu.test.ts
  - resources/js/Components/TipTap/__tests__/typographyRules.test.ts
title: Puslapiai
---

# Puslapiai

Puslapiai – pagrindiniai ilgalaikio svetainės turinio vienetai su tekstine, vaizdine ir interaktyvia informacija (aprašymai, kontaktai, gairės, programos, DUK). Juos kuria ir atnaujina padalinių komunikacijos koordinatoriai ir kiti puslapių redagavimo teisę turintys nariai.

Skiltis pasiekiama adresu `/mano/pages`.

## Rekomendacijos {#rekomendacijos}

::: tip
- **Puslapis ar naujiena:** ilgalaikei informacijai, pvz., stipendijų ar atstovavimo tvarkai, kuriamas puslapis. Laikiniems pranešimams ir ataskaitoms labiau tinka [naujienos](/svetaine/naujienos).
- **Antraštės:** pagrindinius teksto skyrius rekomenduojama žymėti antrojo lygio antraštėmis (H2), poskyrius – trečiojo (H3). Pirmasis lygis (H1) skirtas puslapio pavadinimui.
- **Skaitomas tekstas:** rekomenduojama rašyti trumpomis pastraipomis, o veiksmus ar lygiaverčius punktus pateikti sąrašu. Verta patikrinti, kaip tekstas atrodo telefone.
- **Iliustracijos:** patariama naudoti turinį papildančius vaizdus, o svarbią informaciją pateikti ir tekstu.
:::

## Kaip tai veikia

Sukūrus puslapį, atveriama jo redagavimo forma. Įrašius pakeitimus jau atvertame redaktoriuje, liekama jame.

Paieška randa išsaugotą pavadinimą, aprašymą, žymas ir turinio tekstą. Ištrauka po rezultato pavadinimu padeda suprasti atitikimą. Viešoje paieškoje išlieka tik viešai skelbiami įrašai. [Paieška ir filtrų skaičiai](/pagrindai/platforma#paieska-ir-pasirinkimas).

### Struktūra ir hierarchija

Puslapiai organizuojami medžio principu:

- **Puslapiai ir polapiai:** puslapį gali priskirti kitam puslapiui ir taip sukurti turinio hierarchiją, pvz., puslapiui „Atstovavimas“ priskirti polapius „Studijų programų komitetai“ ir „Ginčų komisija“.
- **Nuorodų istorija:** puslapis turi viešą adresą. Pakeitus šį adresą, ankstesnė nuoroda nukreipia lankytoją į naująjį puslapio adresą, nebent nuimi varnelę **Sena nuoroda ir toliau nukreips į šį puslapį**. Svetainės skilčių adresų (pvz., `kontaktai`, `naujienos`) puslapiui suteikti negalima; kuriant puslapį tokiu pavadinimu, prie adreso pridedamas skaičius.

### Puslapio aprašymas paieškoje {#paieskos-aprasymas}

Paieškos sistemoms pirmiausia pateikiamas formoje įrašytas puslapio aprašymas, tada – pradinis
turinio tekstas (sutrumpinamas iki 160 simbolių).

### Būsenos

| Būsena         | Reikšmė                            | Matomumas                                 |
| -------------- | ---------------------------------- | ----------------------------------------- |
| **Juodraštis** | Puslapis kuriamas ar atnaujinamas. | Matomas tik prisijungusiems redaktoriams. |
| **Paskelbta**  | Puslapis paruoštas skaitytojams.   | Matomas viešoje svetainėje ir paieškoje.  |

### Temos {#kategorijos}

Puslapius su susijusiomis naujienomis ir renginiais gali susieti žymomis. Žyma, turinti
temos puslapį, vienoje vietoje pateikia su ja susietą viešą turinį.
Žymų kūrimas ir temos puslapio parinktis aprašyti [Žymų skiltyje](/svetaine/zymos#temos-puslapis).

## Turinio redagavimas {#turinio-redagavimas}

<ChangelogNote date="2026-09-05" title="Turinį redaguok puslapio vaizde">

Vizualus redaktorius leidžia keisti turinio blokus jų peržiūroje. Viso ekrano režimas skirtas turiniui; pavadinimas, viršelis ir kiti įrašo duomenys tvarkomi formoje.

</ChangelogNote>

Turint redagavimo teisę galima atverti turinio redaktorių ir keisti tekstą tiesiogiai turinio
blokuose. Viso ekrano režimu redaguojami tik turinio blokai; pavadinimas, viršelis ir nustatymai
lieka formoje, tačiau **Išsaugoti** išsaugo visą formą. **Turinio struktūra** leidžia greitai
pereiti prie konkretaus bloko ar antraštės.

Formoje turinio blokai surašyti sąrašu: matyti kiekvieno rūšis, teksto pradžia ir antraštės. Mygtukas
**Redaguoti** prie bloko atveria redaktorių ties juo, o **Redaguoti turinį** – nuo pradžios.

Pridedant bloką, kairėje pasirenkama jo rūšis, o dešinėje matyti, kaip jis atrodys. Sąrašą galima
siaurinti paieška arba pagal grupę, o klaviatūra – judėti rodyklėmis ir pridėti su **Enter**.

Nuotraukų tinklelyje ir galerijoje paveikslėlį pakeiti paspaudęs jo peržiūrą; meniu leidžia pakeisti
tvarką, fokusavimo tašką ar pašalinti nuotrauką. Tvarkaraščio eilutes galima įrašyti ranka arba
importuoti iš posėdžio (importas nukopijuoja dabartinę darbotvarkę; vėlesni posėdžio pakeitimai
tvarkaraščio nekeičia).

### Formos blokas {#formos-blokas}

<ChangelogNote date="2026-12-27" title="Forma tiesiai svetainės turinyje">

Lankytojai gali užpildyti formą puslapyje, naujienoje arba padalinio pagrindiniame puslapyje.

</ChangelogNote>

Turinio redaktoriuje spausk **Įterpti** ir pasirink **Forma**. Blokas siūlomas, jei gali peržiūrėti formas.

- **Pasirinkti formą** – pasirink vieną iš formų, kurias gali peržiūrėti. Narių ir studentų atstovų registracijos formų įterpti negalima.
- **Greitas klausimas** – jei gali kurti formas šio turinio padalinyje, užpildyk lauką **Klausimas**, pasirink **Ilgas atsakymas** arba **Trumpas atsakymas** ir spausk **Pridėti formą**. **Anoniminiai atsakymai** pažymėti iš anksto. Forma iškart atsiranda formų sąraše, net jei turinio neišsaugosi.

Formos pavadinimas lankytojams nerodomas. Jei jo reikia, bloko nustatymuose įjunk **Rodyti formos pavadinimą**.

Tą pačią formą gali įterpti į kelis puslapius, pavyzdžiui, į lietuvišką ir anglišką versiją. Viename puslapyje ją galima įterpti vieną kartą. Visų versijų atsakymai pateks į tos pačios formos atsakymų sąrašą.

Kiekvienas, kas gali redaguoti turinį, gali perkelti esamą bloką, pakeisti jo plotį, pašalinti jį ir išsaugoti turinį. Pašalinus bloką forma ir atsakymai lieka. Įterpus formą, prieiga prie jos nustatymų ir atsakymų nesikeičia.

Jei turi prieigą prie formos, jos atsakymus rasi atvėręs ją sąraše **Formos**. Formos nustatymai, naudojimo vietos ir atsakymų tvarkymas aprašyti [Formų ir registracijų gide](/organizacija/formos-ir-registracijos).

### Teksto rašymas {#teksto-rasymas}

<ChangelogNote date="2026-12-25" title="Blokai įterpiami įrašius „/“">

Naujoje eilutėje įrašius **/**, atsiveria antraščių, sąrašų, paveikslėlių, lentelių ir kitų blokų meniu.

</ChangelogNote>

Naujoje eilutėje įrašius **/**, atsiveria meniu su tais pačiais blokais kaip ir mygtuke **Įterpti**.
Rašant toliau sąrašas trumpėja (pvz., **/sar** palieka sąrašus), o **Enter** įterpia pažymėtą bloką.

Nuorodą galima parodyti kaip mygtuką: nuorodos lange pažymima **Rodyti kaip mygtuką**. Tai tinka
vienam svarbiausiam veiksmui, pvz., registracijai.

Kabutės ir brūkšniai pataisomi rašant: `"tekstas"` virsta „tekstas“, o `--` – ilguoju brūkšniu.
**Ctrl + Z** grąžina tai, kas buvo įrašyta. Angliškame tekste dedamos angliškos kabutės.

### Svarbiausi punktai {#svarbiausi-punktai}

Skiltyje **Svarbiausi punktai** galima įrašyti iki trijų trumpų minčių, kurios puslapyje ar naujienoje rodomos atskirai nuo teksto. **Enter** perkelia į kitą punktą. Pažymėjus tekstą, jį galima paryškinti, pasvirinti, pabraukti arba paversti nuoroda. Viename punkte telpa iki 500 matomų simbolių.

### Išdėstymas {#isdestymas}

Visų puslapių tekstas vienodo pločio. **Rodyti turinio lentelę** puslapio nustatymuose šone parodo skyrių sąrašą; tada tekstas lygiuojamas kairėje. Puslapiams iš nuotraukų ir kortelių sąrašo dažniausiai nereikia.

Platesnis gali būti atskiras blokas – jo plotis parenkamas prie paties bloko:

- **Teksto plotis** – kaip puslapio tekstas.
- **Turinio plotis** – kiek platesnis už tekstą.
- **Platus** – iki puslapio antraštės kraštų.
- **Per visą plotį** – nuo vieno lango krašto iki kito. Tik tokie skyriai gauna foną ir linijas viršuje bei apačioje; fonas kaitaliojasi savaime. Išskleidžiamo sąrašo punktai ir čia lieka teksto pločio.

Ne kiekvienas blokas gali būti bet kokio pločio, todėl siūlomi tik jam tinkantys.

Turinio lentelė seka svetainėje rodomų antraščių lygius. Jei tekste praleistas lygis, svetainė jį pakoreguoja, išlaikydama antraštės išvaizdą ir nuorodą.

## Neišsaugoti pakeitimai {#atkurimas}

<ChangelogNote date="2026-12-25" title="Neišsaugoti pakeitimai grįžta patys">

Grįžus į formą, neišsaugoti pakeitimai jau būna joje. Rinktis reikia tik tada, kai versijos skiriasi.

</ChangelogNote>

Pakeitimai paskelbiami arba išsaugomi kaip juodraštis paspaudus **Išsaugoti**. Kol redaguojama, privati atkūrimo kopija saugoma šiame įrenginyje ir serveryje. Jos nemato nei lankytojai, nei kiti redaktoriai; automatinis kopijos saugojimas nekeičia išsaugoto puslapio.

Sėkmingą išsaugojimą patvirtina pranešimas **Išsaugota**.

Grįžus į redagavimą, forma atsidaro su neišsaugotais pakeitimais. Virš laukų rodoma **Tęsi neišsaugotus pakeitimus**: kada jie padaryti ir kas pakeista. **Atmesti** paprašo patvirtinimo ir grąžina išsaugotą puslapį. Neatnaujintos kopijos saugomos iki 30 dienų.

Jei šiame ir kitame įrenginyje padaryti pakeitimai skiriasi arba puslapis nuo tada išsaugotas iš naujo, reikia pasirinkti, kurią versiją redaguoti. Kol nepasirinkta, išsaugoti negalima.

<DocScreenshot name="page-recovery" alt="Puslapio formoje virš laukų rodoma „Tęsi neišsaugotus pakeitimus“ su laiku, pakeistais laukais ir mygtuku Atmesti" caption="Grįžus į redagavimą: neišsaugoti pakeitimai jau formoje, juos galima atmesti." />

Jei neveikia ryšys, darbą galima tęsti šiame įrenginyje. Prisijungus serverio saugojimas bandomas vėl. Jei naršyklė negali saugoti kopijų, formoje rodomas paaiškinimas – ją verta palikti atvertą, kol pavyks išsaugoti. Nepavykus išsaugoti pakeitimai lieka formoje.

Jei kitas redaktorius išsaugojo naujesnę puslapio versiją, atlikti pakeitimai jos neperrašo. Galima paspausti **Peržiūrėti dabartinę versiją**, pasirinkti, kurią kopiją tęsti, ir išsaugoti dar kartą.

## Kalbų versijos {#kalbu-versijos}

<ChangelogNote date="2026-10-02" title="Abi kalbas redaguok kartu">

Kalbų versijas gali palyginti ir redaguoti viename lange. Kiekviena išsaugoma ir skelbiama atskirai; kitos kalbos versija nesukuriama ar nepaskelbiama savaime.

</ChangelogNote>

<DocScreenshot name="page-form" alt="Kalbų versijos: lietuviškas ir angliškas puslapis greta, kiekvienas su savo pavadinimu, paskelbimo žyma ir mygtuku Išsaugoti" caption="Palyginimo lange kiekviena kalba išsaugoma atskirai." />

Skiltyje **Kalba** pasirenkamas tos pačios informacijos įrašas kita kalba. Paieška iš pradžių rodo dabartinio padalinio priešingos kalbos įrašus. Pasirinktą versiją galima atverti atskirai arba spausti **Palyginti ir redaguoti**. Kompiuteryje abi versijos rodomos greta; telefone galima persijungti tarp **LT** ir **EN**. Kiekviena versija išsaugoma ir paskelbiama atskirai.

Jei kitos versijos nėra ir turima teisė kurti puslapius, galima spausti **Sukurti versiją kita kalba**. Nauja versija atsidaro tuščia ir iš pradžių yra juodraštis; padalinį, žymas, viršelį ir rodymo nustatymus ji perima iš originalo. Jei patogiau versti ant esamo teksto, paspaudus **Nukopijuoti LT turinį** (arba EN) įkeliamas dabartinis pavadinimas, tekstas ir blokai, įskaitant dar neišsaugotus pakeitimus. Jei originalas dar nesukurtas, pirmiausia reikia išsaugoti jį, o tada kitą versiją.

Susiejimas išsaugomas kartu su forma. Jei pasirinkta versija jau susieta su kitu įrašu, prieš pakeičiant ryšį rodomi paveikiami įrašai ir reikia patvirtinti pakeitimą. Privaloma turėti teisę redaguoti visus paveikiamus įrašus. Ryšys pašalinamas pasirinkimo lange spaudžiant **Atsieti kalbų versijas** – jis panaikinamas išsaugojus.

### Automatiškai pildomi blokai {#automatiniai-blokai}

Naujienų, renginių, nuorodų ir institucijų sąrašų blokai pasipildo patys. Paskelbta naujiena, renginys ar pakeistas puslapis juose matomi iš karto. Praėjęs renginys iš artėjančių sąrašo dingsta per 10 minučių.

## Veiksmai

### Puslapių sąrašas ir paieška

Turint redagavimo teisę, būseną galima keisti tiesiogiai lentelėje.

Sąraše (`/mano/pages`) gali ieškoti puslapių pagal pavadinimą:

- **Greitieji filtrai:** gali vienu paspaudimu atsirinkti paskelbtus puslapius arba juodraščius.
- **Rūšiavimas:** pagal atnaujinimo datą, sukūrimo laiką ar pavadinimą.

Meniu **Pagrindinis puslapis** pateikia nuorodas į padalinius, kuriuose turi dabartinių arba būsimų pareigų.

### Naujo puslapio kūrimas

Puslapio viršuje spausk **Naujas puslapis** (arba eik adresu `/mano/pages/create`):

1. **Padalinys** – pasirink atstovaujamą padalinį.
2. **Pavadinimas** – įrašyk aiškų puslapio pavadinimą.
3. **Tėvinis puslapis** – jei kuriamas puslapis yra kito puslapio polapis, nurodyk tėvinį įrašą.
4. **Viršelis** – parink reprezentacinę nuotrauką.
5. **Turinys** – atverk redaktorių ir suformuok turinio blokus.
6. **Būsena** – dešinėje nustatyk „Paskelbta“ arba palik „Juodraštis“.
7. Spausk **Išsaugoti**.

### Veiksmai su keliais įrašais

Sąraše pažymėjęs kelis puslapius varnelėmis, viršutinėje veiksmų juostoje gali atlikti grupinius veiksmus:

- **Keisti būseną:** pakeisti visų pažymėtų puslapių būseną į „Paskelbta“ arba „Juodraštis“.
- **Ištrinti:** perkelti pažymėtus puslapius į šiukšliadėžę.

### Šalinimas ir atkūrimas

- **Perkėlimas į šiukšliadėžę:** puslapio meniu pasirink **Ištrinti**.
- **Šiukšliadėžės peržiūra ir atkūrimas:** šiukšliadėžės rodinyje spausk **Atkurti**. Puslapis vėl atsiranda aktyvių puslapių sąraše.
- **Ištrinti visam laikui:** galutinai pašalina įrašą ir jo turinio blokus (veiksmas prieinamas su atsakomybe **Pilnai administruoti ir matyti vusa.lt** ir superadministratoriui).

## Kas ką gali {#teises}

| Veiksmas                          | Narys be atsakomybės | Padalinio administratoriai | vusa.lt administratoriai |
| --------------------------------- | -------------------- | -------------------------- | ------------------------ |
| Matyti sąrašą                     | –                    | ✓ (savo padalinio)         | ✓ (visus)                |
| Redaguoti esamus puslapius        | –                    | ✓ (savo padalinio)         | ✓ (visus)                |
| Kurti naujus puslapius            | –                    | ✓ (savo padaliniui)        | ✓ (visiems)              |
| Trinti puslapius į šiukšliadėžę   | –                    | ✓ (savo padalinio)         | ✓ (visus)                |
| Keisti tėvinį puslapį / struktūrą | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Atkurti iš šiukšliadėžės          | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Ištrinti visam laikui             | –                    | –                          | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

**Revizuoti VU SA veiklą** leidžia peržiūrėti visų padalinių puslapių sąrašą (be redagavimo).

## Pranešimai ir automatizavimas {#pranesimai}

- **Automatinis juodraščių saugojimas:** redaguojant tekstą, privačios kopijos saugomos naršyklėje ir serveryje. Jos padeda atkurti nebaigtą darbą. Jei kopijos išsaugoti nepavyksta, formoje rodomas perspėjimas.
- **Kanoniniai nukreipimai (301):** pakeitus puslapio adresą, ankstesni adresai lieka nukreipti į naująjį adresą, todėl išorinės nuorodos ar paieškos sistemų indeksai nesugenda.
- **Dinaminiai blokai:** automatiškai atsinaujina naujienų ir renginių sąrašai, įtraukti į puslapį.
