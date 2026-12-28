---
doc_status: reviewed
title: Ištekliai
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Reservations/ResourceControllerTest.php
  - tests/Feature/Api/Admin/ResourceAvailabilityApiControllerTest.php
  - tests/Feature/Reservations/ResourceCapacityCalculatorTest.php
  - tests/Feature/Api/Admin/ResourceApiControllerTest.php
  - tests/Feature/Api/Admin/ResourceApiControllerTest.php
  - tests/Unit/Models/ResourceTest.php
  - tests/Unit/Policies/ResourcePolicyTest.php
  - resources/js/Pages/Admin/Reservations/__tests__/ShowResource.component.test.ts
  - tests/Browser/ReservationPagesTest.php
---

# Ištekliai

Išteklius yra konkretus padaliniui priklausantis daiktas ar jų rinkinys, pavyzdžiui, „Garso
kolonėlė JBL“ ×2 ar „VU SA vėliava“ ×5. Ištekliai laikomi adresu `/mano/resources`. Juos rezervuoti
gali visi platformos naudotojai, o tvarko **išteklio padalinio** valdytojai.

Sąraše pirmiausia rodomi VU SA ištekliai, o po jų – kiti, abu pagal pavadinimą. Jei tvarkai padalinio
rezervacijas, greitasis filtras **Mano administruojami** palieka tik to padalinio išteklius.

<DocScreenshot name="resources-index" alt="Išteklių sąrašas kortelėmis: nuotrauka, padalinys, laisvas kiekis ir mygtukas Pridėti" caption="Ištekliai kortelėmis – laisvas kiekis rodomas pasirinktam rezervacijos laikotarpiui." href="/mano/resources" />

## Susitarimai {#susitarimai}

- Išteklių duomenis atnaujiname **du kartus per metus**: iki rugpjūčio 1 d. ir iki kovo 1 d.
- Įrašome tikslų pavadinimą, kuo išsamesnį aprašymą, nuotrauką (-as), tikslų kiekį ir pažymime, ar
  daiktą galima skolinti.
- Į sistemą keliame **visus** padalinio daiktus, nepriklausomai nuo to, ar jie skolinami.
- Pavadinimą ir aprašymą pateikiame lietuvių ir anglų kalbomis.

## Kaip tai veikia

Sukūrus išteklių, atveriamas jo puslapis su prieinamumu ir rezervacijomis.

<ChangelogNote date="2026-12-02" title="Išteklio informacija vienoje vietoje">

Kiekis, vieta ir administratorių kontaktai surinkti į vieną kortelę.

</ChangelogNote>

Kortelėje **Informacija** matyti laisvas kiekis šiuo metu, padalinys, kategorija, vieta, identifikatorius ir administratorių kontaktai.

### Išteklio duomenys

| Laukas                | Privalomas | Paaiškinimas                                                                         |
| --------------------- | ---------- | ------------------------------------------------------------------------------------ |
| Pavadinimas (LT / EN) | LT – taip  | Tikslus daikto pavadinimas.                                                          |
| Aprašymas (LT / EN)   | LT – taip  | Būklė, komplektacija, naudojimo pastabos.                                            |
| Vieta                 | Taip       | Kur daiktas laikomas ir kur jį atsiimti.                                             |
| Identifikatorius      | Ne         | Inventorinis numeris ar kitas vidinis žymuo.                                         |
| Padalinys             | Taip       | Savininkas. Rinktis galima tik iš padalinių, kuriuose esi išteklių administratorius. |
| Kiekis                | Taip, ≥ 1  | Kiek vienetų iš viso turi padalinys.                                                 |
| Galima rezervuoti     | Taip       | Jei išjungta, išteklius matomas sąraše, bet jo įdėti į krepšelį negalima.            |
| Kategorija            | Ne         | Žr. [Kategorijos](/rezervacijos/kategorijos).                                        |
| Nuotraukos            | Ne         | JPG, PNG arba WEBP, iki 10 MB kiekviena. Jas mato ir rezervuojantys.                 |

Išteklių sąrašo miniatiūra imama iš pirmos likusios nuotraukos. Išteklio puslapyje paspaudus nuotrauką prie pavadinimo arba skirtuke **Apie**, ji atveriama per visą ekraną. Pridėjus ar pašalinus nuotraukas, ji atnaujinama ir paieškoje; pašalinus visas nuotraukas miniatiūra neberodoma.

### Užimtumas {#uzimtumas}

Laisvas kiekis visada skaičiuojamas **konkrečiam laikotarpiui**. Iš bendro kiekio atimami visi tuo
laikotarpiu persidengiantys rezervuoti kiekiai, kurių būsena yra **pateikta**, **rezervuota** arba
**paskolinta**. Todėl dar nepatvirtinta užklausa jau mažina laisvą kiekį, o grąžinti, atmesti ar
atšaukti daiktai jo nebemažina.

Išteklio puslapyje matyti:

- kiek vienetų laisva **dabar**;
- kas daiktą turi šiuo metu (dabartinės paskolos);
- artimiausios (iki 10) rezervacijos;
- išteklio **dabartiniai administratoriai** su kontaktais;
- istorija: paskutinės 50 grąžintų, atmestų ar atšauktų rezervacijų.

::: info Privatumas
Kitų žmonių rezervacijose matai tik laikotarpį ir kiekį: užimtumas viešas visiems, bet už jo
esančios rezervacijos – ne. Tai galioja ir greitajai peržiūrai, ir užimtumui kuriant rezervaciją.
Pilną rezervaciją mato tik tie, kas turi teisę ją peržiūrėti (žr.
[Rezervacijos → Teisės](/rezervacijos/rezervacijos#teises)).
:::

Išteklio puslapį atversi paspaudęs jo pavadinimą. Pradėjus rezervaciją, krepšelio mygtukas
rodomas sąraše prie kiekvieno išteklio.

### Greitoji peržiūra sąraše {#greitoji-perziura}

Išteklių sąraše galima įjungti **Peržiūros** rodinį, kuriame šalia sąrašo matyti pasirinkto daikto
nuotraukos, laisvas kiekis pasirinktam laikotarpiui, artimiausios rezervacijos, dabartiniai
administratoriai ir mygtukas įdėti į krepšelį.

## Veiksmai

- **Sukurti išteklių** – skiltyje Ištekliai spausk „Sukurti“ ir užpildyk formą.
- **Redaguoti** – išteklio puslapyje „Redaguoti“. Sumažinus kiekį, jau pateiktos rezervacijos
  nepakeičiamos, todėl patikrink artimiausias rezervacijas.
- **Pridėti į krepšelį** – bet kuris naudotojas, jei išteklį galima rezervuoti.
- **Archyvuoti** – nurašytas ar nebenaudojamas išteklius [archyvuojamas](/pagrindai/platforma#archyvavimas): jo nebegalima
  rezervuoti, o ankstesnės rezervacijos lieka. Pirmiau reikia užbaigti ar atšaukti jo rezervacijas. Laikinai
  neskolinamą išteklių pakanka pažymėti nerezervuojamu.
- **Ištrinti / atkurti** – ištrinti galima tik niekada nerezervuotą išteklių; jis patenka į sąrašo šiukšliadėžę ir gali
  būti atkurtas.

## Kas ką gali {#teises}

| Veiksmas                                 | Bet kuris narys   | Išteklių administratoriai | Visų rezervacijų administratoriai |
| ---------------------------------------- | ----------------- | ------------------------- | --------------------------------- |
| Matyti išteklius ir jų užimtumą          | ✓, visų padalinių | ✓                         | ✓                                 |
| Įdėti į krepšelį ir rezervuoti           | ✓                 | ✓                         | ✓                                 |
| Sukurti išteklių                         | –                 | ✓, savo padaliniui        | ✓, visų padalinių                 |
| Redaguoti, archyvuoti, ištrinti, atkurti | –                 | ✓, savo padalinio         | ✓, visų padalinių                 |
| Ištrinti visam laikui                    | –                 | –                         | ✓                                 |

Šias atsakomybes turi:

- **Išteklių administratoriai**: „Administruoti padalinio rezervacijas ir resursus“, „Vadovauti padaliniui“, „Redaguoti savo iniciatyvų informaciją ir resursus“.
- **Visų rezervacijų administratoriai**: „Valdyti VU SA rezervacijos sistemą“, „Pilnai administruoti ir matyti vusa.lt“.

::: info Sprendimų teisės ir kontaktai
[Išteklių administravimo teisės](/rezervacijos/#istekliu-administratorius) leidžia priimti
sprendimus dėl padalinio daiktų. Kas rodomas kaip dabartinis kontaktas ir gauna peržiūros užduotis,
nustato **Rezervacijų administravimo** paskirtis. Vien redagavimo teisių tam neužtenka.
Kontaktai atsinaujina keičiantis pareigas einantiems žmonėms, o sprendimų autoriai lieka
[rezervacijos istorijoje](/rezervacijos/rezervacijos#kontaktai-ir-istorija).
:::
