---
title: Mokymai
doc_status: reviewed
last_reviewed: 2026-12-27
tests:
  - tests/Feature/Admin/Learning/TrainingTest.php
  - resources/js/Features/Admin/Trainings/__tests__/trainingYears.test.ts
---

# Mokymai

Skiltyje **Mokymai** vienoje vietoje laikoma kiekvienų mokymų medžiaga: skaidrės, įrašai, užduočių
lentos. Mokymai išdėstyti pagal metus, naujausi – viršuje.

<DocScreenshot name="wiki-trainings" alt="Mokymų sąrašas pagal metus su failų ir nuorodų skaičiumi" caption="Mokymai pagal metus; dešinėje – kiek yra failų ir nuorodų." href="/mano/knowledge/trainings" />

<ChangelogNote date="2026-12-27" title="Mokymai">

Mokymų medžiagai nebereikia atskirų Wiki įrašų: kiekvieni mokymai turi savo puslapį su failais ir
nuorodomis.

</ChangelogNote>

## Susitarimai

- **Vieni mokymai – vienas puslapis.** Visa jų medžiaga dedama kartu, o ne po atskirą įrašą kiekvienam
  failui.
- **Kas svarbu ilgiau nei vieniems mokymams – Wiki įraše.** Sąvokas ir taisykles aprašyk
  [įraše](/wiki/straipsniai), o mokymų aprašyme nurodyk į jį (`[[`).

## Kaip tai veikia

Mokymų puslapyje rodoma data, aprašymas, **Failai** ir **Nuorodos**. Failai saugomi
SharePoint.

## Veiksmai

### Rasti mokymų medžiagą

1. Atverk [Mokymus](app:/mano/knowledge/trainings) darbo srityje **Wiki**.
2. Pasirink mokymus pagal datą; kai jų daugiau, ieškok pagal pavadinimą ar metus.
3. Atverk failą arba nuorodą.

### Pridėti mokymus {#prideti}

1. Skiltyje **Mokymai** spausk **Nauji mokymai**.
2. Įrašyk pavadinimą ir datą. Aprašymas ir nuorodos (pvz., į vaizdo įrašą) neprivalomi.
3. Išsaugok ir atsivėrusiame puslapyje nutempk failus į skiltį **Failai**.

Mokymus, kurie turi failų, galima ištrinti tik ištrynus failus.

## Kas ką gali {#teises}

| Kas                   | Ką gali                                           |
| --------------------- | ------------------------------------------------- |
| Kiekvienas narys      | Matyti visus mokymus, atverti failus ir nuorodas  |
| Superadministratorius | Kurti, redaguoti ir trinti mokymus, įkelti failus |

Mokymus tvarko tie patys žmonės, kurie gali rašyti [Wiki įrašus](/wiki/straipsniai#teises).

## Pranešimai ir automatizavimas

Ši skiltis pranešimų nesiunčia.
