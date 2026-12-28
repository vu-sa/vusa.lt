---
doc_status: reviewed
title: Baneriai
last_reviewed: 2026-12-25
tests:
  - resources/js/Pages/Admin/__tests__/ContentCollectionPublishing.component.test.ts
  - resources/js/Components/Collection/__tests__/CollectionStatusIcon.component.test.ts
  - tests/Feature/Admin/Content/BannerControllerTest.php
  - tests/Feature/Api/Admin/BannerApiControllerTest.php
  - tests/Browser/BannerIndexTest.php
  - resources/js/Components/AdminForms/__tests__/BannerForm.component.test.ts
  - resources/js/Components/Public/FullWidth/__tests__/PartnersBanner.component.test.ts
---

# Baneriai

Baneriai – grafiniai skydeliai su nuorodomis, rodomi viešos svetainės apačioje. Jie skirti partneriams, rėmėjams, VU SA programoms, klubams ir projektams (PKP) bei specialioms akcijoms viešinti.

Skiltis pasiekiama adresu `/mano/banners`.

<DocScreenshot name="svetaine-banners" alt="Banerių sąrašas su miniatiūromis, nuorodomis ir aktyvumo būsena" caption="Banerių sąrašas: miniatiūros, nuorodos ir aktyvumo būsena." href="/mano/banners" />

## Rekomendacijos {#rekomendacijos}

::: tip
- **Aiškus vaizdas:** rekomenduojama parinkti paveikslėlį, kuriame logotipas ar pagrindinė žinutė būtų įskaitomi ir telefone. Apkerpant vaizdą verta patikrinti, ar nenukerpamos svarbios jo dalys.
- **Veikianti nuoroda:** prieš skelbiant verta atverti banerio nuorodą ir patikrinti, ar ji veda į numatytą puslapį. Jei svetainė palaiko HTTPS, rekomenduojama naudoti adresą su `https://`.
- **Aktualumas:** pasibaigus akcijai arba kai banerio informacija nebeaktuali, baneris pažymimas kaip neaktyvus arba pašalinamas.
:::

## Kaip tai veikia

Sukūrus banerį, atveriama jo redagavimo forma.

### Rodymas svetainėje ir prioritetas

Viešos svetainės puslapiuose baneriai pateikiami apačioje, virš poraštės. Visi aktyvūs baneriai matomi iš karto, išdėstyti tinkleliu:

- **Padalinio baneriai rodomi pirmiausia.** Jei tavo padalinys (pvz., VU SA MIF) turi aktyvių banerių, lankytojui MIF polapyje pirmiausia bus rodomi šie baneriai.
- **Bendri VU SA baneriai rodomi visada.** Po padalinio banerių rodomi bendri centrinio biuro paskelbti baneriai. Jei padalinys savų banerių neturi, rodomi tik bendri baneriai.
- Paspaudus banerio, lankytojas naujame naršyklės skirtuke nukreipiamas į nurodytą partnerio ar projekto svetainę.

### Būsenos

Kiekvienas baneris turi vieną iš dviejų būsenų:

| Būsena        | Reikšmė                                                  | Matomumas                          |
| ------------- | -------------------------------------------------------- | ---------------------------------- |
| **Aktyvus**   | Baneris rodomas svetainės apačioje.                      | Matomas viešoje svetainėje.        |
| **Neaktyvus** | Baneris išsaugotas sistemoje, bet nerodomas lankytojams. | Matomas tik administravimo sąraše. |

## Veiksmai

### Banerių sąrašas {#sarasas}

Banerių sąraše (`/mano/banners`) pateikiami visi pasiekiami baneriai, pirmiausia aktyvūs. Būseną
galima keisti tiesiai lentelėje arba banerio formoje, o sąrašą filtruoti pagal būseną ar ieškoti
pagal pavadinimą. Eilutėje pateikta nuoroda leidžia patikrinti, ar adresas veikia.

### Naujo banerio kūrimas {#naujo-banerio-kurimas}

Puslapio viršuje spausk **Naujas baneris** (arba eik adresu `/mano/banners/create`):

1. **Pavadinimas** – įrašyk partnerio arba akcijos pavadinimą (privalomas laukas). Jis padeda atpažinti banerį sąraše ir naudojamas kaip alternatyvusis paveikslėlio tekstas.
2. **Nuoroda** – įklijuok visą adresą (su `https://`), į kurį lankytojas pateks paspaudęs banerį. Šalia esantis mygtukas leidžia atidaryti ir patikrinti įvestą adresą naujame lange.
3. **Padalinys** – matomas tik turint teises keliuose padaliniuose. Iš pradžių parinktas pagrindinis VU SA padalinys, kurio baneriai rodomi visų padalinių svetainėse.
4. **Paveikslėlis** – įkelk skydelio failą. Formoje logotipas rodomas tokio dydžio, kokį matys lankytojai. Jei aplink logotipą yra daug tuščios vietos, apkirpk ją, kad jis nebūtų rodomas per mažas.
5. **Būsena** – dešiniajame skydelyje nustatyk, ar baneris iškart taps aktyvus, ar bus neaktyvus.
6. Spausk **Išsaugoti**.

Turint teises tik viename padalinyje, baneris priskiriamas jam automatiškai.

### Redagavimas

Norėdamas pakeisti banerio nuorodą, pavadinimą ar paveikslėlį, sąraše paspausk banerio pavadinimo arba pasirink veiksmų meniu **Redaguoti**. Ten pat galima pakeisti padalinį – baneris tada atsiduria jo banerių gale. Atlikęs pakeitimus spausk **Išsaugoti**.

### Šalinimas ir atkūrimas

- **Perkėlimas į šiukšliadėžę:** veiksmų meniu **⋯** pasirink **Ištrinti**. Baneris perkeliamas į šiukšliadėžę ir nustoja būti rodomas svetainėje.
- **Šiukšliadėžės peržiūra:** sąrašo viršuje spausk mygtuką **Šiukšliadėžė**. Čia pateikiami pašalinti baneriai.
- **Atkūrimas:** šiukšliadėžėje prie pašalinto banerio pasirink **Atkurti**. Baneris grąžinamas į sąrašą.
- **Galutinis ištrynimas:** šiukšliadėžėje pasirink **Ištrinti visam laikui**. Šis veiksmas negrįžtamas (veiksmas prieinamas su atsakomybe **Pilnai administruoti ir matyti vusa.lt** ir superadministratoriui).

## Kas ką gali {#teises}

| Veiksmas                            | Narys be atsakomybės | Padalinio administratoriai | vusa.lt administratoriai               |
| ----------------------------------- | -------------------- | -------------------------- | -------------------------------------- |
| Matyti sąrašą                       | –                    | ✓ (savo padalinio)         | ✓ (visus padalinius)                   |
| Sukurti banerį                      | –                    | ✓ (savo padaliniui)        | ✓ (visai organizacijai ir padaliniams) |
| Keisti būseną (aktyvus / neaktyvus) | –                    | ✓ (savo padalinio)         | ✓ (visų)                               |
| Redaguoti banerį                    | –                    | ✓ (savo padalinio)         | ✓ (visų)                               |
| Ištrinti į šiukšliadėžę / atkurti   | –                    | ✓ (savo padalinio)         | ✓ (visų)                               |
| Ištrinti visam laikui               | –                    | –                          | ✓                                      |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

::: info Padalinio ir centrinio biuro atskyrimas
Atsakomybės **Vadovauti padaliniui** ir **Redaguoti vusa.lt padalinio puslapio informaciją** leidžia matyti ir tvarkyti tik savo padalinio banerius. **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius mato visų padalinių skydelius ir kuria bendrus, visoje svetainėje matomus banerius.
:::

## Pranešimai ir automatizavimas {#pranesimai}

- Sukūrus, pakeitus ar ištrynus banerį pranešimai ar el. laiškai naudotojams nesiunčiami.
- **Automatinis atnaujinimas:** išsaugojus banerį arba pakeitus jo aktyvumo būseną, pakeitimas viešoje svetainėje pasirodo iš karto.
