---
doc_status: reviewed
title: Problemos
last_reviewed: 2026-12-26
tests:
  - tests/Feature/Admin/Problems/ProblemControllerTest.php
  - tests/Feature/Admin/Problems/AgendaItemProblemControllerTest.php
  - tests/Feature/Admin/Problems/ProblemCategoryControllerTest.php
  - tests/Feature/Api/Admin/ProblemApiControllerTest.php
  - tests/Feature/Admin/Management/InstitutionControllerTest.php
  - tests/Feature/Permissions/StudentRepresentativeRoleTest.php
  - tests/Feature/Permissions/BaselineAccessTest.php
  - tests/Feature/Seeders/ResponsibilitySeederTest.php
  - tests/Feature/System/AdminNavigationCatalogTest.php
  - resources/js/Components/AdminForms/__tests__/ProblemForm.component.test.ts
  - resources/js/Pages/Admin/Problems/__tests__/IndexProblem.component.test.ts
  - resources/js/Components/Problems/__tests__/ProblemSummaryList.component.test.ts
  - resources/js/Components/Problems/__tests__/ProblemLinkSheet.component.test.ts
  - resources/js/Features/Admin/ProblemCategories/__tests__/ProblemCategorySheetForm.component.test.ts
  - tests/Browser/ProblemPagesTest.php
---

# Problemos

Problema – studentams aktualus trukdis, su kuriuo susidūrė studentai ar atstovai: studijų proceso,
komunikacijos, išteklių ar kitos srities. Užregistruota problema lieka bendroje žinių bazėje: kiti
padaliniai mato, kas jau spręsta ir kaip, o ta pati problema nesprendžiama du kartus.

Problemų sąrašas pasiekiamas adresu `/mano/problems`, o kiekviena problema turi savo puslapį
`/mano/problems/{id}`.

Vidinės pagalbos prašymai dėl vusa.lt platformos pateikiami skiltyje
**[vusa.lt pagalba](app:/mano/my-support-requests)**. Nuoroda į ją rodoma problemų sąrašo
įžangoje ir problemos formos pradžioje. Studentų atstovavimo problemos registruojamos čia.

<DocScreenshot name="problem-record" alt="Problemos puslapis: būsena, kategorijos, institucija, įvykio data, trukmė, atsakingas asmuo ir skirtukai Aprašymas, Atlikti žingsniai, Sprendimas, Svarstyta posėdžiuose" caption="Vykdoma problema, kurią atstovė kėlė fakulteto tarybos posėdyje." />

## Kaip tai veikia

Sukūrus problemą, atveriamas jos puslapis, kuriame galima tęsti jos sprendimo eigą.

### Ką sudaro problema

| Laukas                             | Privaloma              | Pastabos                                                   |
| ---------------------------------- | ---------------------- | ---------------------------------------------------------- |
| Pavadinimas                        | Taip, bent viena kalba | Iki 255 simbolių                                           |
| Aprašymas                          | Taip, bent viena kalba | Kas, kur ir kada įvyko, ką tai paveikė                     |
| Padalinys                          | Taip                   | Tik tas, kuriame gali kelti problemas                      |
| Būsena                             | Taip                   | Nauja problema – **Atvira**                                |
| Įvykio data                        | Taip                   | Numatytoji – šiandien                                      |
| Atlikti žingsniai, Sprendimas      | Ne                     | Galima papildyti vėliau                                    |
| Atsakingas asmuo, išsprendimo data | Ne                     | Žr. [Būsenos](#busenos) ir [Atsakingas asmuo](#atsakingas) |
| Kategorijos, institucijos          | Ne                     | Institucijos – tik problemos padalinio                     |

<DocScreenshot name="problem-form" alt="Naujos problemos forma: pavadinimas, aprašymas, atlikti žingsniai, padalinys, būsena, atsakingas asmuo, datos, kategorijos ir institucijos" caption="Problemos forma. Lietuviškas ir angliškas tekstas pildomi perjungus kalbą." />

### Būsenos {#busenos}

| Būsena        | Reiškia                                   |
| ------------- | ----------------------------------------- |
| **Atvira**    | Problema užregistruota, bet dar nespręsta |
| **Vykdoma**   | Problema šiuo metu sprendžiama            |
| **Išspręsta** | Problema išspręsta                        |

Išsprendimo data seka būseną: pažymėjus problemą **Išspręsta** be datos, įrašoma šiandienos data,
o grąžinus į **Atvira** ar **Vykdoma** – data išvaloma. Tai galioja ir formoje, ir problemos puslapyje.
Išsprendimo data negali būti ankstesnė už įvykio datą.

Problemos puslapyje šalia būsenos rodoma, kiek dienų problema atvira arba per kiek dienų ji išspręsta.

### Kategorijos {#kategorijos}

Kategorijos padeda rasti panašias problemas: pagal jas filtruojamas sąrašas. Jos **bendros visiems
padaliniams**, pvz., „Komunikacija“, „Procesai“, „Administracinės problemos“. Kategorijas tvarko
**Pilnai administruoti ir matyti vusa.lt** ir superadministratorius skiltyje **ViSAK → Problemos → Problemų kategorijos**
(`/mano/problemCategories`):

- Naujai kategorijai reikia lietuviško pavadinimo, aprašymas neprivalomas. Aprašymas rodomas
  problemos formoje, kai renkamasi kategorija.
- Kategoriją galima pervadinti, jos techninė žymė nesikeičia.
- Kategorijos, priskirtos bent vienai problemai (net ištrintai), **ištrinti negalima** – sąraše
  matyti, kiek problemų ją naudoja.

Problemų skaičius prie kategorijos atveria pagal ją atrinktą problemų sąrašą.

<DocScreenshot name="problem-categories" alt="Problemų kategorijų sąrašas su aprašymais, problemų skaičiumi ir veiksmais" caption="Kategorijos, kurias naudoja problemos, neturi trynimo mygtuko." />

### Institucijos ir posėdžiai {#posedziai}

Problemą galima susieti su institucijomis, su kuriomis ji susijusi, ir su **darbotvarkės
klausimais**, kuriuose atstovai ją kėlė. Taip matyti, kur problema svarstyta ir kas nuspręsta.

- Susieti galima tik **problemos padalinio** institucijas.
- Institucijos puslapyje atsiranda skirtukas **Problemos** (rodomas, kai jų yra): pirmiau
  neišspręstos, paskui išspręstos.
- Darbotvarkės klausimą su problema susieja tas, kas gali redaguoti klausimą (žr.
  [Veiksmai](#susieti)). Tada problemai priskiriamos ir posėdžio institucijos, jei jos yra
  problemos padalinyje.
- Problemos puslapyje skirtukas **Svarstyta posėdžiuose** rodo klausimus su posėdžio data ir
  institucija. Klausimai iš posėdžių, kurių tu atidaryti negali, nerodomi.

<ChangelogNote date="2026-10-02" title="Problemos susietos su posėdžiais">

Nuo v3 problemą galima susieti su darbotvarkės klausimu, o institucijos puslapyje matyti
jos problemos.

</ChangelogNote>

### Atsakingas asmuo {#atsakingas}

**Atsakingas asmuo** – narys, kuris rūpinasi problemos sprendimu. Jį galima pasirinkti formoje
(ieškoma pagal vardą, bent 2 simboliai; pasirinkimą išvalo **Pakeisti narį**). Sąrašo greitasis
filtras **Man priskirtos** rodo problemas, kurių atsakingas asmuo esi tu.

### Kas mato problemas

Problemas mato **kiekvienas narys, net be atsakomybės**: visų padalinių problemos yra bendra žinių bazė.
Sąraše visi padaliniai rodomi kartu, o savo padalinio problemas atsirenki greituoju filtru.

## Veiksmai

### Užregistruoti problemą

Problemą užregistruoti gali:

- per **Veiksmai → Nauja problema** arba sąrašo mygtuką **Nauja problema**;
- iš institucijos puslapio skirtuko **Problemos** – forma atsidaro jau su institucijos padaliniu ir
  pačia institucija.

Užregistravusio nario vardas lieka lauke **Sukūrė**.

### Keisti būseną {#busena}

Problemos puslapyje spausk būseną pirmoje kortelėje ir pasirink naują. Išsprendimo
data užpildoma ar išvaloma automatiškai (žr. [Būsenos](#busenos)).

### Susieti su darbotvarkės klausimu {#susieti}

Darbotvarkės klausimo puslapyje, skiltyje **Susijusios problemos**, spausk **Susieti problemą** ir
pasirink problemą. Sąraše rodomos tik atviros ir vykdomos problemos, jas galima ieškoti pagal
pavadinimą ar aprašymą. Susietą problemą atsieja mygtukas **Atsieti**.

### Filtruoti ir ieškoti {#filtrai}

<DocScreenshot name="problems-index" alt="Problemų sąrašas su greitaisiais filtrais, paieška ir pažymėtos problemos peržiūra" caption="Sąrašas: kairėje problemos, dešinėje pažymėtosios peržiūra." />

- Paieška ieško pavadinime ir aprašyme.
- Greitieji filtrai: **Atviros ir vykdomos**, **Mano padalinio**, **Man priskirtos**, **Mano
  sukurtos**. **Mano padalinio** apima padalinius, kuriuose turi dabartinių arba būsimų pareigų.
- Filtrai: būsena, kategorija, padalinys. Įvykimo ir išsprendimo datos įjungiamos meniu
  **Stulpeliai**; rikiuojama pagal įvykio datą.

### Ištrinti ir atkurti

**Ištrinta** problema patenka į [šiukšliadėžę](/pagrindai/platforma#siuksline), iš kurios ją galima
**atkurti**. Galutinai ištrinti problemą gali **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius.

## Kas ką gali {#teises}

Problemas kelia ir tvarko **studentų atstovai** ir **koordinatoriai**. Koordinatoriai atsakomybę
**Atnaujinti ir tvarkyti problemų sąrašą** gauna automatiškai pagal pareigybės tipą „Koordinatorius (-ė)“ (žr.
[Atsakomybės pagal pareigybės tipą](/pagrindai/teises#roles-pagal-pareigybes-tipa)).

| Veiksmas                        | Bet kuris narys | Atstovai ir iniciatyvos         | Problemų tvarkytojai | Pilnai administruoti ir matyti vusa.lt |
| ------------------------------- | --------------- | ------------------------------- | -------------------- | -------------------------------------- |
| Matyti visų padalinių problemas | ✓               | ✓                               | ✓                    | ✓                                      |
| Užregistruoti problemą          | –               | ✓, savo padalinyje              | ✓, savo padalinyje   | ✓                                      |
| Redaguoti ir keisti būseną      | –               | ✓, **bet kurią** savo padalinio | ✓, savo padalinio    | ✓                                      |
| Ištrinti ir atkurti             | –               | –                               | ✓, savo padalinio    | ✓                                      |
| Tvarkyti kategorijas            | –               | –                               | –                    | ✓                                      |
| Galutinai ištrinti              | –               | –                               | –                    | ✓                                      |

Šias atsakomybes turi:

- **Atstovai ir iniciatyvos**: „Atstovauti studentams (-ėms) savo darinyje“, „Redaguoti savo iniciatyvų informaciją ir resursus“.
- **Problemų tvarkytojai**: „Atnaujinti ir tvarkyti problemų sąrašą“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“, „Vadovauti padaliniui“.

Galutinai ištrinti ir tvarkyti kategorijas gali **Pilnai administruoti ir matyti vusa.lt** ir
superadministratorius. **Redaguoti vusa.lt padalinio puslapio informaciją** ir **Matyti visas VU SA
atstovavimo veiklas** problemų redagavimo teisių nesuteikia (komunikacijos koordinatoriaus
pareigybės tipas problemų teises paveldi per tėvinį tipą „Koordinatorius (-ė)“). Susieti problemą su
darbotvarkės klausimu gali tas, kas gali redaguoti tą klausimą (žr.
[Darbotvarkės klausimai](/visak/darbotvarkes-klausimai#teises)).

::: info Studentų atstovas redaguoja visas padalinio problemas
Kol kas studentų atstovas gali keisti ne tik savo iškeltas, bet ir kolegų to paties padalinio
problemas. Kitų padalinių problemų keisti negali.
:::

## Pranešimai ir automatizavimas {#pranesimai}

Problemos pačios pranešimų nesiunčia: paskyrus atsakingą asmenį ar pakeitus būseną, niekas
pranešimo negauna. Automatiškai tik užpildoma ar išvaloma išsprendimo data (žr.
[Būsenos](#busenos)). Aptarti problemą su kolegomis galima jos puslapio skiltyje **Komentarai** (žr.
[Komentarai](/visak/komentarai)).
