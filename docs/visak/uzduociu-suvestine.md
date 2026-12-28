---
doc_status: reviewed
title: Užduočių suvestinė
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Tasks/TaskSummaryTest.php
  - tests/Feature/Admin/Dashboard/UserTasksTest.php
  - resources/js/Pages/Admin/Tasks/__tests__/IndexTask.component.test.ts
  - resources/js/Pages/Admin/Dashboard/__tests__/ShowAtstovavimasPadaliniai.component.test.ts
  - tests/Browser/VisakOverviewPagesTest.php
---

# Užduočių suvestinė

**ViSAK → Stebėsena → Padalinių užduotys** (`/mano/tasks/summary`) yra tas pats užduočių sąrašas kaip
[Mano → Užduotys](/mano/uzduotys), tik rodomos ne tavo, o **visų padalinio atstovų** užduotys. Čia
koordinatorius mato, kas vėluoja ir kam kokia užduotis priskirta.

Kaip veikia užduotys, jų tipai, filtrai, veiksmai ir priminimai, aprašyta puslapyje
[Užduotys](/mano/uzduotys). Čia aprašoma tik tai, kuo suvestinė skiriasi.

<DocScreenshot name="tasks-summary" alt="Užduočių suvestinė: greitieji filtrai, padalinio užduotys ir pasirinktos užduoties informacija" caption="Suvestinėje matyti visų padalinio atstovų užduotys ir kam jos priskirtos." href="/mano/tasks/summary" />

## Kaip tai veikia

Užduotis pati neturi padalinio. Ji priklauso **atsakingųjų padaliniams**: jei užduotis priskirta
MIF institucijos atstovui, ji rodoma MIF suvestinėje. Todėl suvestinėje nerodomos:

- užduotys, kurioms niekas nepriskirtas;
- užduotys, susijusios su žmogumi, o ne su posėdžiu, rezervacija ar institucija.

Be to, užduotis rodoma tik tada, jei leidžiama atidaryti ir jos **objektą**: posėdžio užduotis matoma
tik turint teisę matyti to padalinio posėdžius. Taip užduotis neatskleidžia informacijos, kurios
pats naudotojas negalėtų matyti. Užduotys, kurių objektas ištrintas, lieka matomos, kad jas būtų
galima sutvarkyti.

## Veiksmai

Be bendrų [užduočių filtrų](/mano/uzduotys#filtrai) suvestinėje yra:

- **Priskirtos man** – greitasis filtras su skaičiumi: tik tos padalinio užduotys, kurios priskirtos ir tau.
- **Padalinys** – rodomas, jei galima matyti daugiau nei vieno padalinio užduotis. Galima rinktis tik
  tuos padalinius, kurių užduotys yra prieinamos.

Suvestinę galima atidaryti ir iš [Padalinių apžvalgos](/visak/padaliniai) skaičiaus **Atviros
užduotys**.

## Kas ką gali {#teises}

| Atsakomybė                                                    | Ką mato suvestinėje                                                                                                                                             |
| ------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Vadovauti padaliniui**                                      | Savo padalinio posėdžių, institucijų ir rezervacijų užduotis                                                                                                    |
| **Koordinuoti studentų (-čių) atstovus (-es) padalinyje**     | Savo padalinio posėdžių ir institucijų užduotis. Rezervacijų užduočių nemato – jas tvarko [išteklių administratoriai](/rezervacijos/#istekliu-administratorius) |
| **Matyti visas VU SA atstovavimo veiklas**                    | Visų padalinių posėdžių ir institucijų užduotis (tik peržiūra). Rezervacijų užduočių nemato                                                                     |
| **Revizuoti VU SA veiklą**                                    | Visų padalinių posėdžių, institucijų ir rezervacijų užduotis (tik peržiūra)                                                                                     |
| **Pilnai administruoti ir matyti vusa.lt**                    | Visų padalinių posėdžių, institucijų ir rezervacijų užduotis                                                                                                    |
| **Atstovauti studentams (-ėms) savo darinyje** ir kiti nariai | Suvestinė neprieinama, skiltis nerodoma. Savo užduotis mato [Mano → Užduotys](/mano/uzduotys)                                                                   |

Matyti užduotį suvestinėje dar nereiškia, kad galima ją pažymėti atlikta: žymimasis langelis rodomas tik
prie užduočių, kurias leidžiama keisti (naudotojas yra atsakingas arba jo atsakomybė leidžia keisti
padalinio ar visų padalinių užduotis). Plačiau – [Užduotys: Kas ką gali](/mano/uzduotys#teises).
