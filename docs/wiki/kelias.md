---
title: Mokymosi kelias
doc_status: reviewed
last_reviewed: 2026-12-27
tests:
  - tests/Feature/Admin/Learning/ResolveLearningPathTest.php
  - resources/js/Pages/Admin/Learning/__tests__/ShowLearningStep.component.test.ts
  - tests/Feature/Admin/Learning/LearningRoutesTest.php
  - tests/Feature/Admin/Learning/LearningPoliciesTest.php
  - tests/Feature/Admin/Learning/LearningWritesTest.php
  - tests/Feature/Admin/Learning/LearningStepProgressControllerTest.php
  - tests/Feature/Admin/Learning/LearningLibraryTest.php
  - tests/Feature/Admin/Learning/LearningPathPresenterTest.php
  - tests/Feature/Admin/Learning/SystemStepDetectorsTest.php
  - tests/Feature/Seeders/LearningPathPilotSeederTest.php
  - resources/js/Pages/Admin/Learning/__tests__/IndexLearningStep.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/BrowserNotificationSetup.component.test.ts
  - tests/Feature/System/AdminNavigationCatalogTest.php
  - resources/js/Components/Layouts/Shell/__tests__/SectionTabs.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/MobileContextBar.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/MobileMenuPanel.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/MobileBottomBar.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/LearningPathView.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/LearningCompletionControl.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/LearningStepRow.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/LearningStepForm.component.test.ts
---

# Mokymosi kelias

**Mokymosi kelias** padeda pasiruošti pareigoms: ką padaryti, ką perskaityti ir kada. Kelias
sudaromas pagal tavo pareigas, todėl Studijų programos komiteto atstovas mato kitus žingsnius nei
Senato narys. Jį rasi darbo srityje **Wiki**.

<DocScreenshot name="mano-learning" alt="Mokymosi kelias: kadencijos etapai, priskirti žingsniai ir pažangos žymėjimas" caption="Viršuje – Mano VU SA paruošimas, po juo – atstovavimo žingsniai pagal etapus." href="/mano/learning" />

<ChangelogNote date="2026-12-27" title="Mokymosi kelias perkeltas į Wiki">

Mokymosi kelias dabar yra Wiki darbo srityje. Platformos paruošimas atskirtas nuo atstovavimo
žingsnių, o tau skirti Wiki įrašai rodomi tame pačiame puslapyje.

</ChangelogNote>

## Susitarimai

- **Skaitiniai – Wiki.** Sąvokos, dokumentai ir pristatymai aprašomi
  [Wiki įrašuose](/wiki/straipsniai), o kelyje lieka tai, ką reikia padaryti. Žingsnio aprašyme
  galima nurodyti į įrašą (`[[`).
- **Kiekvienas žingsnis paaiškina, kam jis reikalingas.** Aprašyme pirmiausia
  parašyk, kodėl verta – tai svarbiau už patį failą. Prireikus pridėk sąrašą, paveikslėlį ar YouTube vaizdo įrašą.
- **Būtinų žingsnių ir įrašų nedaug.** Vienai auditorijai užtenka kelių; visa kita – rekomenduojama
  arba papildoma.

## Kaip tai veikia

### Auditorijos

Žingsniui gali būti priskirtos kelios auditorijos: visi nariai, pareigybės ar institucijos tipas
(įskaitant potipius), atsakomybė, konkreti pareigybė arba institucija. Kiekviena auditorija turi
savo svarbą ir, jei tai kelio žingsnis pagal etapą, kadencijos etapą. Auditoriją galima apriboti padaliniu – tada ją turi atitikti tavo
pareigos būtent tame padalinyje.

Jei atitinki kelias auditorijas, rodoma didžiausia svarba ir tos auditorijos etapas. Vienodai
svarbioms auditorijoms pasirenkamas ankstesnis etapas. Būsimos pareigos įskaitomos iš karto.

### Trys puslapio dalys {#dokumentai-ir-skyriai}

1. **Pasiruošk Mano VU SA** – trumpas sąrašas platformai paruošti: įsidiegti programėlę, įjungti
   pranešimus, patikrinti kontaktus. Atlikus viską, sąrašas susitraukia į vieną eilutę.
2. **Kadencijos etapai** – tik atstovavimo žingsniai. Po jais rodomas pasiruošimo posėdžiui sąrašas,
   jei jis skirtas tavo institucijai.
3. **Ką perskaityti** – tau skirti [Wiki įrašai](/wiki/straipsniai).

### Ką perskaityti {#skaitiniai}

Įrašai išdėstyti pagal svarbą. Perskaitytą pažymėk langeliu; rekomenduojamą ar papildomą galima
praleisti. Įrašai, kuriuos pažymėjai savo iniciatyva, rodomi atskirai. Jei šaltinio dokumentas Archyve
atnaujinamas jau perskaičius, įrašas pažymimas „Atnaujinta — peržiūrėk“.

### Etapai ir svarba

Veiksmai išdėstyti pagal kadencijos etapus: **Prieš pradedant**, **Pirmieji mėnesiai** (pirmos 60
dienų), **Visą kadenciją** ir **Kadencijos pabaiga** (paskutinės 45 dienos). Dabartinis etapas
pažymėtas „dabar“. Pažangą galima žymėti eilutėje arba žingsnio puslapyje, kurį atveria žingsnio
pavadinimas. Mygtukas eilutėje leidžia žingsnį atlikti iš karto, pvz., **Fiksuoti posėdį** atveria
posėdžio kūrimą, o prie „Susipažink su koordinatoriumi“ rodomi koordinatoriaus kontaktai.

Svarba nusako turinį, ne terminą: **Būtina**, **Rekomenduojama**, **Papildoma**.
Būtino žingsnio praleisti negalima.

Žingsnio rūšys:

- **Veiksmas** – ką nors padaryti, pvz., susipažinti su koordinatoriumi ar perskaityti praeitų
  posėdžių protokolus. Dalis veiksmų pasižymi patys pagal veiklą platformoje (pvz., įjungti naršyklės
  pranešimai, užfiksuotas pirmas posėdis); kitus pažymi pats.
- **Pasiruošimas posėdžiui** – kartojamas sąrašas po etapais, pvz., perskaityti medžiagą, pasiklausti
  kursiokų. Jame pažangos žymų nėra.

Peržiūrėdamas kontaktinius duomenis taip pat patikrink savo nuotrauką – ją gali būti įkėlęs atstovų
koordinatorius. Atskiro nuotraukos įkėlimo žingsnio nėra, o nuotrauka neprivaloma.

Kadencijos pabaigoje
laukia žingsnis „Perduok patirtį kitam atstovui“: susitik su įpėdiniu arba jam parašyk ir pažymėk žingsnį pats.

### Skiltys {#skirtukai}

- **Wiki → Mokymosi kelias** (`/mano/learning`) – tavo žingsniai, skaitiniai ir pažanga.
- **Wiki → Turinio tvarkymas → Kelio žingsniai** – žingsnių biblioteka turintiems teisę juos tvarkyti (žr.
  [Kas ką gali](#teises)), su paieška ir filtrais pagal rūšį, auditoriją ir svarbą.

## Veiksmai

### Eiti savo keliu

1. Atverk [Mokymosi kelią](app:/mano/learning).
2. Perskaityk paaiškinimą po pavadinimu ir atlik veiksmą.
3. Pažymėk langelį kairėje. Rekomenduojamą ar papildomą žingsnį gali **Praleisti** per **⋯** meniu.
4. Savo žymą panaikink nuimdamas varnelę. Automatiškai pažymėto langelio keisti negalima.
5. Tau skirtus įrašus rasi puslapio apačioje, visus kitus – [Wiki](app:/mano/knowledge).

### Pridėti žingsnį

1. Darbo srityje **Wiki** pasirink **+ Sukurti** → **Naujas kelio žingsnis** (arba skyriuje **Kelio žingsniai** – **Naujas žingsnis**). Dokumentams
   ir pristatymams naudok [Wiki įrašus](/wiki/straipsniai#prideti-straipsni).
2. Įrašyk pavadinimą ir aprašymą. Aprašyme galima formatuoti tekstą, pridėti paveikslėlių ir YouTube vaizdo įrašų.
3. Pasirink, **kur žingsnis rodomas**: **Kelyje pagal etapą**, **Paruošiant Mano VU SA** arba **Prieš posėdį**.
4. Jei reikia, pridėk mygtuką: jo tekstą ir nuorodą į platformos puslapį (`/mano/…`) arba kitą svetainę, abiem kalbomis.
5. Skiltyje **Kam skirta** spausk **Pridėti auditoriją**. Pasirink, kam žingsnis skirtas, svarbą ir, jei
   reikia, padalinį. Etapas pasirenkamas tik žingsniams, kurie rodomi pagal etapą. Pasiruošimui
   posėdžiui rinkis instituciją arba jos tipą. Jei gali tvarkyti tik savo padalinio žingsnius,
   padalinys privalomas.
6. Išsaugok. Naujas žingsnis atsiduria gale.

### Keisti žingsnių tvarką

Skiltyje **Kelio žingsniai** spausk **Keisti tvarką**, perkelk žingsnius tempdamas arba rodyklėmis ir
spausk **Išsaugoti tvarką**. Mygtukas rodomas tam, kas gali redaguoti visus žingsnius.

## Kas ką gali {#teises}

| Kas                   | Ką gali                                                                                              |
| --------------------- | ---------------------------------------------------------------------------------------------------- |
| Kiekvienas narys      | Matyti savo kelią, žymėti pažangą. Kitų narių pažangos platforma nerodo                              |
| Superadministratorius | Atverti **Wiki → Turinio tvarkymas → Kelio žingsniai**, kurti ir redaguoti visų auditorijų žingsnius |

Nė viena įprasta atsakomybė šiuo metu neturi kelio žingsnių kūrimo ar redagavimo teisės – juos
tvarko tik superadministratorius (arba narys, kurio atsakomybei šios teisės suteiktos atskirai).

## Pranešimai ir automatizavimas

Ši skiltis pranešimų nesiunčia. Automatiškai pasižymintys žingsniai tikrinami kiekvieną kartą
atvėrus kelią. Pažymėti žingsniai išlieka pasikeitus kadencijai.
