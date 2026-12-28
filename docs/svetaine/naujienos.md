---
doc_status: reviewed
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Public/NewsArticlePayloadTest.php
  - resources/js/Components/News/__tests__/NewsPreview.component.test.ts
  - resources/js/Pages/Admin/__tests__/ContentCollectionPublishing.component.test.ts
  - resources/js/Components/Collection/__tests__/CollectionStatusIcon.component.test.ts
  - resources/js/Pages/Public/__tests__/NewsArchive.component.test.ts
  - resources/js/Composables/__tests__/useContentEditor.component.test.ts
  - tests/Feature/Search/SearchExperienceTest.php
  - tests/Feature/Api/Admin/ContentEditorTest.php
  - tests/Feature/Admin/Content/NewsControllerTest.php
  - tests/Browser/RichContentFullscreenEditorTest.php
  - tests/Browser/ContentEditorImageSaveTest.php
  - tests/Feature/Admin/Content/NewsTagsTest.php
title: Naujienos
---

# Naujienos

Naujienos skirtos organizacijos ir padalinių veiklų ataskaitoms, pranešimams spaudai, studentams svarbioms žinioms ir svarbiems įvykiams viešinti. Kiekvienas padalinys skelbia savo naujienas savo svetainės dalyje, o bendras VU SA naujienas kuria centrinis biuras.

Skiltis pasiekiama adresu `/mano/news`.

## Rekomendacijos {#rekomendacijos}

::: tip
- **Glaustas įvadas:** rekomenduojama trumpai įvardyti svarbiausią žinią (kas, kur ir kada vyksta). Įvadas turi tilpti į [200 matomų simbolių ribą](#issaugojimas).
- **Įskaitomas viršelis:** rekomenduojama rinktis aiškią nuotrauką ir patikrinti jos apkarpymą. Plakatą su smulkiu tekstu geriau pateikti straipsnyje, o svarbiausią informaciją pakartoti tekstu.
- **Struktūra:** ilgą straipsnį verta skaidyti trumpomis pastraipomis ir prasmingomis paantraštėmis, paryškinant tik svarbiausias mintis.
:::

## Kaip tai veikia

Sukūrus naujieną, atveriama jos redagavimo forma. Įrašius pakeitimus jau atvertame redaktoriuje, liekama jame.

Paieška randa išsaugotą pavadinimą, aprašymą, žymas ir turinio tekstą. Ištrauka po rezultato pavadinimu padeda suprasti atitikimą. Viešoje paieškoje išlieka tik viešai skelbiami įrašai. [Paieška ir filtrų skaičiai](/pagrindai/platforma#paieska-ir-pasirinkimas).

Viešame naujienų archyve išvalius padalinio filtrą rodomos visų padalinių naujienos. Kiekvienos naujienos nuoroda veda į ją paskelbusio padalinio svetainės dalį.

### Naujienos duomenys ir skelbimo laikas

<ChangelogNote date="2026-11-30" title="Suplanuotos naujienos">

Naujiena ir jos nuorodos tampa viešos tik atėjus paskelbimo laikui.

</ChangelogNote>

Nuo įprastų [puslapių](/svetaine/puslapiai) naujienos skiriasi keliais esminiais bruožais:

- **Paskelbimo laikas:** skelbdamas naujieną nurodyk datą ir valandą. Jei laikas ateityje, būsena bus **Suplanuota** – iki to laiko naujiena matoma tik Mano VU SA.
- **Trumpas įvadas:** įvadiniame tekste leidžiama iki 200 matomų simbolių. Šis tekstas pateikiamas naujienų kortelėse, socialinių tinklų peržiūrose ir paieškos rezultatuose.
- **Viršelis:** reprezentacinis vaizdas, rodomas sąrašuose ir straipsnio viršuje.
- **Žymos:** teminės etiketės, leidžiančios naujienai atsidurti atitinkamuose [Temos puslapiuose](/svetaine/zymos#temos-puslapis).

<DocScreenshot name="news-form" alt="Naujienos forma: pavadinimas, nuoroda, įvadinis tekstas ir turinys kairėje, paskelbimo būsena, laikas, žymos ir kalba dešinėje" caption="Paskelbtos naujienos redagavimas." />

### Būsenos

| Būsena         | Reikšmė                                 | Matomumas                                          |
| -------------- | --------------------------------------- | -------------------------------------------------- |
| **Juodraštis** | Straipsnis ruošiamas arba koreguojamas. | Matomas tik administravimo aplinkoje redaktoriams. |
| **Suplanuota** | Naujiena paruošta paskelbti ateityje.   | Vieša nuo nurodytos datos ir laiko.                |
| **Paskelbta**  | Paskelbimo laikas jau atėjo.            | Pasiekiama visiems lankytojams.                    |

## Turinio redagavimas {#turinio-redagavimas}

Naujienos turinio blokai redaguojami taip pat kaip [puslapiuose](/svetaine/puslapiai#turinio-redagavimas): telefone prieš įterpdamas bloką matai jo peržiūrą, o nuotraukų ir tvarkaraščio papildomi nustatymai atsidaro tame pačiame redaktoriuje. Taip pat pildomi ir [svarbiausi punktai](/svetaine/puslapiai#svarbiausi-punktai).

## Išsaugojimas ir paskelbimas {#issaugojimas}

Sėkmingą išsaugojimą patvirtina pranešimas **Išsaugota**.

**Juodraštis** matomas tik sistemoje: jo viešoji ir ankstesnės nuorodos grąžina 404, net jei naujiena anksčiau buvo paskelbta. Pasirinkus **Paskelbta** ir išsaugojus, naujiena tampa vieša nuo nustatyto laiko. Iki tol dabartinė ir ankstesnės nuorodos grąžina 404. Svetainės paieškoje naujiena atsiranda po artimiausio indeksavimo, kuris vyksta kas penkias minutes.

Įvadiniame tekste gali būti iki 200 matomų simbolių. Formatavimo žymos į šį skaičių neįtraukiamos. Senesnį ilgesnį įvadą gali palikti nepakeistą; pakeistas įvadas turi tilpti į ribą. Viso ekrano **Išsaugoti** išsaugo ir likusius naujienos laukus.

## Neišsaugoti pakeitimai ir kalbos {#atkurimas}

Redaguojant saugomos privačios įrenginio bei serverio atkūrimo kopijos. Jos nepaskelbia naujienos. Grįžus į formą, neišsaugoti pakeitimai jau būna joje; pasirinkti versiją reikia tik tada, kai jos skiriasi. [Neišsaugoti pakeitimai](/svetaine/puslapiai#atkurimas) puslapiuose ir naujienose veikia vienodai.

**Palyginti ir redaguoti** atveria abi kalbas greta, o telefone leidžia persijungti. Kiekviena versija turi savo įvadą, svarbiausius punktus, paskelbimo laiką ir išsaugojimą. **Sukurti versiją kita kalba** atveria tuščią juodraštį, į kurį galima nukopijuoti dabartinį turinį; išsaugojus versijos susiejamos. [Kalbų versijų eiga](/svetaine/puslapiai#kalbu-versijos).

## Veiksmai

### Naujienų sąrašas ir paieška

Turint redagavimo teisę, būseną galima keisti tiesiogiai lentelėje. Naujienos, kurių paskelbimo
laikas ateityje, žymimos būsena **Suplanuota**.

Naujienų sąraše (`/mano/news`) gali ieškoti pagal pavadinimą:

- **Greitieji filtrai:** leidžia vienu paspaudimu atsirinkti paskelbtas naujienas arba juodraščius.
- **Rūšiavimas:** pagal paskelbimo datą, atnaujinimo laiką ar pavadinimą.

### Naujos naujienos kūrimas

Naujienų sąraše (`/mano/news`) spausk **Nauja naujiena** (arba eik adresu `/mano/news/create`).

Formoje:

- Pasirink padalinį.
- Įrašyk pavadinimą ir trumpą įvadą (iki 200 simbolių).
- Nurodyk publikavimo datą ir laiką.
- Įkelk viršelio nuotrauką.
- Priskirk aktualias žymas.
- Atverk turinio redaktorių ir parašyk tekstą.
- Nustatyk būseną („Paskelbta“ arba „Juodraštis“) ir spausk **Išsaugoti**.

### Naujienos dubliavimas

Norėdamas sukurti panašią naujieną (pvz., kitos savaitės ataskaitą):

- Naujienų sąrašo veiksmų meniu pasirink **Dubliuoti**.
- Sukuriama naujienos kopija su prierašu „(kopija)“.
- Pakeisk informaciją, datą ir išsaugok.

### Veiksmai su keliais įrašais

Pažymėjęs kelias naujienas varnelėmis, viršutinėje juostoje gali atlikti grupinius veiksmus:

- **Keisti būseną:** pakeisti pažymėtų naujienų būseną į „Paskelbta“ arba „Juodraštis“. Prieš skelbdamas nustatyk kiekvienos naujienos paskelbimo laiką. Ateities datos išsaugomos.
- **Ištrinti:** perkelti pažymėtas naujienas į šiukšliadėžę.

### Šalinimas ir atkūrimas

- **Perkėlimas į šiukšliadėžę:** veiksmų meniu pasirink **Ištrinti**. Naujiena paslepiama iš viešos svetainės.
- **Atkūrimas:** šiukšliadėžės rodinyje pasirink **Atkurti**.
- **Ištrinti visam laikui:** pašalina įrašą ir jo turinio blokus visam laikui (veiksmas prieinamas su atsakomybe **Pilnai administruoti ir matyti vusa.lt** ir superadministratoriui).

## Kas ką gali {#teises}

| Veiksmas                        | Narys be atsakomybės | Padalinio administratoriai        | vusa.lt administratoriai |
| ------------------------------- | -------------------- | --------------------------------- | ------------------------ |
| Matyti naujienų sąrašą          | –                    | ✓ (savo padalinio)                | ✓ (visus padalinius)     |
| Kurti naujienas                 | –                    | ✓ (savo padaliniui)               | ✓ (visiems)              |
| Redaguoti, dubliuoti, skelbti   | –                    | ✓ (savo padalinio)                | ✓ (visų)                 |
| Susieti kalbų versijas          | –                    | ✓ (jei gali redaguoti abu įrašus) | ✓                        |
| Trinti į šiukšliadėžę / atkurti | –                    | ✓ (savo padalinio)                | ✓ (visų)                 |
| Ištrinti visam laikui           | –                    | –                                 | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

**Revizuoti VU SA veiklą** mato visų padalinių naujienas, o kuria, redaguoja ir trina savo padalinio naujienas.

::: info Kalbų versijų redagavimas
Susieti galima tik to paties padalinio įrašus skirtingomis kalbomis. Susiedamas kalbų versijas turi turėti teisę redaguoti abu susiejamus įrašus ir kitus įrašus, kurių ryšys būtų pakeistas.
:::

## Pranešimai ir automatizavimas {#pranesimai}

- **Suplanuotas paskelbimas:** suplanavus naujieną ateities datai, sistema automatiškai pradeda ją rodyti naujienų srautuose nuo nurodytos minutės be jokio papildomo rankinio veiksmo.
- **Kanoniniai nukreipimai:** pakeitus naujienos adresą, ankstesnė nuoroda lieka galioti ir automatiškai nukreipia į naująjį, nebent nuimi varnelę **Sena nuoroda ir toliau nukreips į šią naujieną**. Pakeitus tik pavadinimą, adresas nesikeičia.
- **Automatinis juodraščio saugojimas:** privačios kopijos serveryje ir naršyklėje padeda tęsti nebaigtą darbą. Jei kopijos išsaugoti nepavyksta, formoje rodomas perspėjimas.
