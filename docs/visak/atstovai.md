---
doc_status: reviewed
title: Atstovo puslapis
last_reviewed: 2026-11-13
tests:
  - tests/Feature/Admin/Dashboard/AtstovaiDashboardTest.php
  - tests/Feature/System/AdminNavigationCatalogTest.php
  - resources/js/Features/Admin/Representatives/__tests__/Representatives.component.test.ts
  - tests/Browser/VisakOverviewPagesTest.php
---

# Atstovo puslapis

<span id="kurie-atstovai"></span>
<span id="visi-atstovai"></span>
<span id="aktyvumas"></span>
<span id="atstovavimo-rodikliai"></span>

Bendra atstovų aktyvumo ir rodiklių suvestinė pateikiama [Padaliniuose](/visak/padaliniai#aktyvumas).

### Atstovo puslapis {#atstovo-puslapis}

Atstovo įraše matyti, nuo kada jis eina pareigas, kada prisijungė, kiek posėdžių užfiksavo pats ir kiek turi atvirų užduočių.
Jei atstovui reikia dėmesio dėl prisijungimo ar institucijos veiklos, priežastis rodoma po faktais.
Žingsnių pažanga rodoma skirtuke **Mokymosi kelias**.

- **Apžvalga** – atstovo institucijos su jų būsena, paskutiniu ir kitu posėdžiu.
- **Mokymosi kelias** – atstovo kelias taip, kaip jį mato jis pats, tik be galimybės žymėti. Šis
  skirtukas rodomas tik atstovo koordinatoriui.

**Parašyti** atveria laišką atstovui, o **⋯** – nario puslapį, jei turi teisę jį matyti.

<DocScreenshot name="visak-atstovas" alt="Atstovo puslapis: faktai, dėmesio priežastis ir institucijos su būsenomis" />

## Kas ką gali {#teises}

Atstovo įrašą mato jo koordinatorius ir naudotojai, turintys teisę skaityti jo atstovaujamo padalinio rodiklius. Mokymosi pažanga įraše rodoma jo koordinatoriui.
