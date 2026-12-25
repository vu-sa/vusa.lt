---
doc_status: reviewed
title: Kategorijos
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Reservations/ResourceCategoryControllerTest.php
  - tests/Feature/Api/Admin/ResourceCategoryApiControllerTest.php
  - tests/Browser/ReservationPagesTest.php
---

# Kategorijos

Kategorijos grupuoja išteklius pagal paskirtį, pavyzdžiui, „Garso technika“ ar „Atributika“. Jos
tvarkomos adresu `/mano/resourceCategories`. Kategorija priskiriama kuriant arba redaguojant
išteklių. Išteklių sąraše pagal ją galima filtruoti.

<DocScreenshot name="resource-categories" alt="Išteklių kategorijų sąrašas su pavadinimais, aprašymais ir veiksmais" caption="Kategorijos kuriamos ir redaguojamos tiesiai sąraše." />

## Kaip tai veikia

- Kategorijos yra **bendros visai organizacijai**: jos neturi padalinio, todėl MIF sukurta
  kategorija matoma ir FSF.
- Kategorijai galima parinkti **ikonėlę**. Ji rodoma šalia išteklių visų išteklių sąraše.

## Veiksmai

Kategorija neturi atskiro puslapio: ji kuriama ir redaguojama tiesiai sąraše, šoniniame lange.
Sąrašo eilutėje ir lentelėje galima atverti redagavimą arba ištrynimo patvirtinimą, jei turi
atitinkamą teisę.

## Kas ką gali {#teises}

Kategorijas mato ir tvarko atsakomybės **Administruoti padalinio rezervacijas ir resursus**,
**Vadovauti padaliniui**, **Redaguoti savo iniciatyvų informaciją ir resursus**, **Valdyti VU SA
rezervacijos sistemą** ir **Pilnai administruoti ir matyti vusa.lt** (taip pat superadministratorius;
plačiau – [Išteklių administravimas](/rezervacijos/#istekliu-administratorius)). Kadangi
kategorijos bendros, bet kurio padalinio administratorius gali sukurti ar pervadinti kategoriją,
kurią naudoja ir kiti. Prieš trindamas kategoriją, pasitark su kitais padaliniais.
