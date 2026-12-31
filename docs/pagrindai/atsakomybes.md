---
doc_status: reviewed
title: Kaip suteikiamos atsakomybės
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Responsibilities/ReservationHandlingTest.php
  - tests/Feature/Responsibilities/ResponsibilityResolverTest.php
  - tests/Feature/Responsibilities/ProjectDutyResponsibilitiesTest.php
  - tests/Feature/Admin/People/DutyResponsibilityControllerTest.php
  - tests/Feature/Admin/Management/InstitutionCheckInTest.php
  - tests/Feature/Admin/Permissions/ResponsibilityControllerTest.php
  - tests/Feature/Forms/MemberRegistrationNotificationMailTest.php
  - resources/js/Features/Admin/Responsibilities/__tests__/DutyResponsibilitiesSection.component.test.ts
  - resources/js/Features/Admin/Responsibilities/__tests__/ResponsibilityGrants.component.test.ts
---

# Kaip suteikiamos atsakomybės

**Pareigybė turi atsakomybes; atsakomybė lemia, ką darai, ką matai platformoje ir kas tave randa.**

Atsakomybė nusako pareigybės darbą (pvz., „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio
puslapio informaciją“) ir suteikia tam
reikalingas [teises](/pagrindai/teises). Pasikeitus žmogui, atsakomybė lieka pareigybei. Pačios
atsakomybės ir jų teisės tvarkomos skiltyje [Atsakomybių tvarkymas](/sistema/roles-ir-leidimai).

<DocScreenshot name="duty-responsibilities" alt="Pareigybės skirtukas „Atsakomybės“: tiesioginės ir per tipą gautos atsakomybės" caption="Pareigybės skirtuke „Atsakomybės“ matyti tiesiogiai ir per tipą ar instituciją gautos atsakomybės." />

Pareigybės skirtuke **Atsakomybės** matyti visos jos atsakomybės – ir gautos per tipą ar instituciją.

## Kaip tai veikia

### Iš kur pareigybė gauna atsakomybes

1. **Tiesiogiai** – suteikta pačiai pareigybei.
2. **Per pareigybės tipą** – gauna visos to tipo ir jo potipių pareigybės (pvz., tipas „Studentų
   atstovai“). Nuėmus tipą atsakomybė nuimama, nebent suteikta ir tiesiogiai. Tipą gali priskirti
   tik deleguotą teisę turintis koordinatorius arba superadministratorius.
3. **Per instituciją** – retai, kai ją turi gauti kiekviena institucijos pareigybė (pvz., Centrinis
   biuras).

### Savo padalinys {#savo-padalinys}

Kai paskirčiai reikia nurodyti padalinį, tipui suteiktą atsakomybę galima susieti su apimtimi
**Savo padalinys**: tada kiekviena pareigybė atsakinga tik už savo institucijos padalinį (pvz.,
kiekvieno padalinio žmogiškųjų išteklių koordinatorius gauna tik savo padalinio registracijas).
Institucijai suteikta atsakomybė visada apima tos institucijos padalinį.

<ChangelogNote date="2026-10-21" title="Apimtis „Savo padalinys“">

Tipui suteikiant atsakomybę su paskirtimi, galima rinktis apimtį „Savo padalinys“.

</ChangelogNote>

### Sistemos paskirtys {#paskirtys}

Kelios atsakomybės papildomai nurodo sistemai, kam siųsti užduotis, registracijas ar pranešimus:

| Paskirtis                      | Ką lemia                                                                                                         |
| ------------------------------ | ---------------------------------------------------------------------------------------------------------------- |
| Studentų atstovavimas          | Kas laikomas studentų atstovu: rodomas posėdžiuose, gauna užduotis (kai nėra sekretoriaus) ir veiklos užklausas. |
| Studentų atstovų koordinavimas | Į ką kreipiasi VU organų studentų atstovai, kas gauna jų registracijas ir posėdžių pranešimus.                   |
| Narių registracija             | Kas gauna ir mato naujų narių registracijas savo padalinyje.                                                     |
| Apklausų tvirtinimas           | Kas gauna padalinio [apklausas](/organizacija/apklausos) ir sprendžia, ar jas patvirtinti.                       |
| Rezervacijų administravimas    | Kas rodomas kaip dabartinis išteklių kontaktas ir gauna padalinio rezervacijų peržiūras bei priminimus.          |

Kuri atsakomybė atlieka kurią paskirtį, nustatoma
[Sistemos paskirtyse](/sistema/nustatymai#sistemos-paskirtys). Plati prieiga (pvz., „Vadovauti
padaliniui“ ar „Pilnai administruoti ir matyti vusa.lt“) pati savaime nepadaro nario koordinatoriumi
ar registracijų gavėju.

### Kaip nustatomas koordinatorius {#koordinatorius}

Koordinavimo atsakomybė suteikiama nurodant vieną **VU organą**, jo **tipą** arba visą **padalinį**.
Sistema ieško koordinatoriaus iš apačios į viršų: pirmiausia tikrina konkretų organą, tada jo tipą
ir aukštesnius tipus, galiausiai padalinį. Artimesnis lygmuo laimi; jei artimesnė pareigybė šiuo
metu tuščia, koordinatorius nerodomas.

Institucijos puslapyje nurodyta, iš kur parinktas matomas koordinatorius, o **Organizacijos
apžvalga** parodo padalinius be dabar einamo bendro koordinatoriaus.

### Teisių trūkumai

Paskirtis pati nesuteikia redagavimo teisių (tik narių registracijos ir koordinavimo paskirtys
leidžia skaityti priskirtas registracijas bei tvarkyti atstovų registracijų veiklos žymas). Jei
koordinavimo ar rezervacijų administravimo pareigybei trūksta tam darbui reikalingų teisių,
pareigybės ir atsakomybės puslapiuose rodomas įspėjimas.

## Veiksmai

Pareigybės puslapio skirtuke **Atsakomybės** spausk **Pridėti atsakomybę**, pasirink atsakomybę ir,
jei ji turi paskirtį, nurodyk, už ką pareigybė atsakinga. **Pašalinti** nuima tiesiogiai suteiktą
atsakomybę; per tipą ar instituciją gautą atsakomybę keisk atitinkamame tipe arba
[Atsakomybėse ir leidimuose](/sistema/roles-ir-leidimai#atsakomybes-suteikimas).

## Kas ką gali {#teises}

Pareigybę redaguojantis narys (pvz., turintis atsakomybę **Redaguoti vusa.lt padalinio puslapio
informaciją** arba **Vadovauti padaliniui**) gali suteikti tik
tas atsakomybes, kurias turi pats, ir tik savo tvarkomų padalinių pareigybėms. Atsakomybes valdantys
administratoriai ir superadministratorius gali suteikti bet kurią atsakomybę.
