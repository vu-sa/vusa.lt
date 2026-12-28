---
doc_status: reviewed
title: Atsakomybių tvarkymas
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Permissions/MeetingPermissionsTest.php
  - tests/Feature/Permissions/OwnScopeTest.php
  - tests/Feature/Console/SyncPermissionsTest.php
  - tests/Browser/PermissionMatrixTest.php
  - tests/Feature/Permissions/DutyTypeAssignmentTest.php
  - tests/Feature/Admin/Permissions/ResponsibilityControllerTest.php
  - tests/Feature/Admin/Permissions/PermissionControllerTest.php
  - tests/Feature/Admin/People/DutyResponsibilityControllerTest.php
  - tests/Feature/Responsibilities/ProjectDutyResponsibilitiesTest.php
  - tests/Feature/System/PermissionCatalogTest.php
  - tests/Feature/System/ModelPermissionSeederTest.php
  - tests/Feature/Permissions/BaselineAccessTest.php
  - resources/js/Features/Admin/PermissionMatrix/__tests__/PermissionMatrix.component.test.ts
  - resources/js/Features/Admin/PermissionMatrix/__tests__/usePermissionDraft.test.ts
---

# Atsakomybių tvarkymas

Darbo srities **Sistema** skiltys **Atsakomybės** (`/mano/responsibilities`) ir **Leidimai**
(`/mano/permissions`) skirtos atsakomybėms kurti ir jų teisėms nustatyti. Kaip veikia teisės ir
bazinė nario prieiga, aprašyta [Teisėse](/pagrindai/teises), o kaip atsakomybės ir sistemos
paskirtys priskiriamos pareigybėms – [Atsakomybėse](/pagrindai/atsakomybes).

<DocScreenshot name="sistema-responsibilities" alt="Atsakomybių sąrašas su sistemos paskirtimis, teisių ir pareigybių skaičiais" caption="Atsakomybių sąrašas: čia kuriamos atsakomybės ir nustatomi jų leidimai." href="/mano/responsibilities" />

<ChangelogNote date="2026-10-19" title="Rolės tapo atsakomybėmis">

Buvusios rolės dabar vadinamos **atsakomybėmis**: jos turi lietuvišką ir anglišką pavadinimą bei
aprašymą, o teisės nustatomos viename tinklelyje.

</ChangelogNote>

## Rekomendacijos {#rekomendacijos}

::: tip
Atsakomybę pavadink pagal darbą, o ne pagal žmogų: „Komunikacija“, „Organizacijos valdymas“, o ne
„Komunikacijos koordinatorius“. Suteik tik reikalingus veiksmus ir siauriausią tinkamą apimtį.
:::

## Kaip tai veikia

- **Leidimas** yra viena teisė, pvz., redaguoti padalinio naujienas. Leidimų sąrašą sudaro sistema.
- Atsakomybės be [sistemos paskirties](/pagrindai/atsakomybes#paskirtys) sąraše žymimos **Prieiga**.
- [Pareigybės tipui](/sistema/tipai#pareigybes-tipo-atsakomybes) suteikta atsakomybė negali turėti
  leidimų **Visur** ir **Ištrinti visam laikui**.

<span id="roles-tipu-leidimai"></span>

::: info Atsakomybės bendros, teisės – su apimtimis
Atsakomybės bendros visai platformai, o kiekvienai teisei nustatoma apimtis: **Savo**,
**Padalinyje** arba **Visur**.
:::

## Veiksmai

### Atsakomybių sąrašas (`/mano/responsibilities`)

Sąraše matyti kiekvienos atsakomybės aprašymas, sistemos paskirtis, teisių, pareigybių ir dabar ją
turinčių žmonių skaičius (pirmiau rodomos atsakomybės su paskirtimi). **Super Admin** galima
atverti ir peržiūrėti superadministratorius, bet ne keisti.

### Naujos atsakomybės kūrimas

1. Sąrašo viršuje paspausk **Nauja atsakomybė**.
2. Įrašyk pavadinimą lietuviškai (angliškas nebūtinas) ir trumpą aprašymą.
3. Išsaugok ir atsivėrusiame puslapyje nustatyk teises bei kam atsakomybė suteikiama.

### Teisių nustatymas (skirtukas „Teisės“)

Kiekvienam veiksmui (matyti, kurti, redaguoti, perkelti į šiukšliadėžę, ištrinti visam laikui) pasirink
apimtį. Ištekliams be šiukšliadėžės **Ištrinti visam laikui** pašalina įrašą iš karto. Užraktu
**Visi nariai** pažymėti veiksmai jau priklauso [bazinei prieigai](/pagrindai/teises#bazine-prieiga);
tikslų peržiūra pažymėta **Piloto dalyviai**.

Apimtis **Savo** siūloma tik ten, kur ji turi prasmę:

| Sritis     | Ką apima „Savo“                                                                                                                                                             |
| ---------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Posėdžiai  | **Savo institucijų, visų kadencijų** – leidžia redaguoti ir kitų laikotarpių savo institucijų posėdžius (be šios teisės redaguojami tik savo pareigų laikotarpio posėdžiai) |
| Dokumentai | **Savo institucijų** – tų pačių institucijų dokumentai                                                                                                                      |
| Pareigybės | **Savo pareigybių** – pačios atsakomybę suteikiančios pareigybės                                                                                                            |

**Pareigybių laikotarpių** kvotos padalinį galima pasirinkti turint laikotarpių redagavimo teisę
**Padalinyje** arba **Visur**.

Posėdžių kūrimas ir perkėlimas į šiukšliadėžę yra atskiros teisės: redagavimo apimtis jų nesuteikia.

Pakeitimai kaupiami ir įrašomi vienu **Išsaugoti** paspaudimu (**Atšaukti** grąžina išsaugotą būseną).

### Atsakomybės suteikimas (skirtukas „Kam suteikta“) {#atsakomybes-suteikimas}

Paspausk **Suteikti**, pasirink, kam (pareigybei, pareigybės tipui ar institucijai), ir nurodyk
įrašą. Atsakomybei su paskirtimi dar nurodoma apimtis (padalinys, institucijų tipas ar institucija).

Pareigybės tipui atsakomybės su leidimais **Visur** ar **Ištrinti visam laikui** suteikti negalima –
tokiai atsakomybei šių leidimų pridėti taip pat neleidžiama, jei ją jau gauna tipai.

Tiesiogiai žmogui atsakomybės nebesuteikiamos, nes galiotų visuose jo padaliniuose. Jei tokių
senų suteikimų liko, jie rodomi grupėje **Naudotojai** ir superadministratorius gali juos **Atimti**.

Jei kuriai nors pareigybei atsakomybė [išjungta](/organizacija/pareigybes#atsakomybes), ji rodoma grupėje **Išimtys**.
Ten matyti, per kokį tipą ar instituciją pareigybė atsakomybę gautų, o mygtukas **Taikyti vėl** išimtį pašalina.

### Žmonės ir delegavimas

- **Žmonės** rodo, kas dabar eina pareigybes su šia atsakomybe.
- **Delegavimas** nustato, kokius pareigybių tipus šios atsakomybės nariai gali priskirti ar
  pašalinti pareigybės formoje ir tipo puslapyje (papildomai reikia teisės redaguoti pačią
  pareigybę). Koordinatorius neprivalo pats turėti tipui suteikiamų atsakomybių.

Tipui suteikti ar pašalinti atsakomybę galima tik čia, skirtuke **Kam suteikta** (tipo puslapyje
suteikimai tik rodomi).

### Pakeitimų istorija

Istorijoje matyti, kas ir kada pakeitė pavadinimą, aprašymą, teises, suteikimus ar deleguojamus
pareigybių tipus.

### Atsakomybės trynimas

Veiksmų meniu pasirink **Šalinti**. Atsakomybė atimama iš visų pareigybių. Ištrinti negalima
atsakomybės, kuri atlieka sistemos paskirtį arba pagal kurią sudaroma
[konferencija](/organizacija/konferencijos).

### Leidimų sąrašas (`/mano/permissions`)

Informacinė skiltis: leidimai apibrėžti sistemoje ir rankiniu būdu nekuriami.

## Kas ką gali {#teises}

| Veiksmas                                         | Pareigybę redaguojantis narys               | Revizoriai ir vusa.lt administratoriai                        | Superadministratorius |
| ------------------------------------------------ | ------------------------------------------- | ------------------------------------------------------------- | --------------------- |
| Matyti atsakomybių sąrašą                        | –                                           | ✓                                                             | ✓                     |
| Matyti leidimų sąrašą                            | –                                           | **Pilnai administruoti ir matyti vusa.lt**                    | ✓                     |
| Kurti, redaguoti ir trinti atsakomybes           | –                                           | –                                                             | ✓                     |
| Suteikti atsakomybę pareigybei                   | Tik turimas pats, savo padalinio pareigybei | **Pilnai administruoti ir matyti vusa.lt** – tik turimas pats | ✓                     |
| Suteikti atsakomybę tipui ar institucijai        | –                                           | –                                                             | ✓                     |
| Nustatyti sistemos paskirtis                     | –                                           | –                                                             | ✓                     |
| Atimti tiesiogiai naudotojui suteiktą atsakomybę | –                                           | –                                                             | ✓                     |

Šias atsakomybes turi:

- **Revizoriai ir vusa.lt administratoriai**: „Revizuoti VU SA veiklą“, „Pilnai administruoti ir matyti vusa.lt“.

Narys, kurio atsakomybei atskirai suteiktos atsakomybių kūrimo, redagavimo ar trynimo teisės, gali
tvarkyti atsakomybes ir suteikti bet kurią jų pareigybei, tipui ar institucijai.

::: warning Superadministratoriaus apsauga
**Super Admin** keisti, trinti ar suteikti pareigybei negalima. Superadministratoriumi narį padaro
kitas superadministratorius – [nario puslapio](/organizacija/nariai) skiltyje **Prieiga**.
:::

## Pranešimai ir automatizavimas {#pranesimai}

- **Prieiga atnaujinama iš karto**: pakeitus atsakomybės teises, suteikimus ar pareigybės tipą,
  narių prieiga pasikeičia nuo kito puslapio atvėrimo.
- **Pagal tipą ir instituciją**: pareigybei gavus ar netekus tipo (ar potipio) arba pakeitus
  instituciją, atsakomybės pritaikomos automatiškai. Ištrinta pareigybė jų nebegauna.
