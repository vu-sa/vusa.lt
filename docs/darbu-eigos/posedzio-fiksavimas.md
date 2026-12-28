---
title: Užfiksuoti ir užbaigti posėdį
doc_status: reviewed
last_reviewed: 2026-12-28
walkthrough: tests/Browser/Walkthroughs/RecordMeetingWalkthroughTest.php
tests:
  - tests/Browser/ActionWindowTest.php
  - tests/Feature/Permissions/MeetingPermissionsTest.php
---

# Užfiksuoti ir užbaigti posėdį

Šioje eigoje studentų atstovas telefonu užfiksuoja vakar vykusį posėdį ir iškart pažymi, kaip jis baigėsi.

## Kada pradėti {#pries-pradedant}

Posėdį galima fiksuoti ir prieš jam įvykstant: tada atlik 1–4 žingsnius, o rezultatą pažymėk po posėdžio.
Per kiek laiko apie posėdį pranešti, rašoma [susitarimuose](/visak/posedziai#susitarimai).

Fiksuoti gali, jei toje institucijoje eini atstovo pareigas. Koordinatorius gali rinktis ir kitas savo padalinio institucijas.

## Žingsniai {#zingsniai}

### 1. Pasirink instituciją {#choose-institution}

Spausk **Veiksmai** → **Fiksuoti posėdį**. Lange **Kuriai institucijai?** pasirink instituciją, tada – kaip posėdis vyko.

<DocScreenshot name="record-meeting-choose-institution" phone alt="Veiksmų langas telefone: institucijos, kuriose einamos pareigos" href="/mano/meetings" />

### 2. Nurodyk laiką {#choose-time}

Pasirink **Šiandien**, **Vakar** arba kitą datą, tada – valandą.

<DocScreenshot name="record-meeting-choose-time" phone alt="Posėdžio datos pasirinkimas telefone" />

### 3. Surašyk klausimus {#write-agenda}

Pasirink **Surašyti klausimus** ir įrašyk pirmąjį. Kitam spausk **Pridėti klausimą**. Jei turi visą darbotvarkę
tekstu, patogiau **Įkopijuoti visą darbotvarkę**.

<DocScreenshot name="record-meeting-write-agenda" phone alt="Darbotvarkės klausimo įrašymas telefone" />

### 4. Patvirtink {#confirm}

Peržiūrėk, ką įrašei. Klaidą pataisysi spausdamas **Keisti** prie eilutės. Kai viskas gerai, spausk **Fiksuoti posėdį**.

<DocScreenshot name="record-meeting-confirm" phone alt="Posėdžio santrauka prieš fiksuojant" />

### 5. Pažymėk klausimo tipą {#choose-type}

Atsidaro posėdžio puslapis, o pirmas nepažymėtas klausimas jau išskleistas. Jei dėl klausimo balsuota, pasirink
**Klausimas su balsavimu**, jei tik kalbėtasi – **Aptarimas**.

<DocScreenshot name="record-meeting-choose-type" phone alt="Posėdžio puslapis su dar nepažymėtu klausimu" />

### 6. Pažymėk, kuo baigėsi {#mark-outcome}

Prie **Sprendimas** pasirink, ar klausimas priimtas, o prie **Studentų balsas** – kaip balsavo studentai.
Atsakymai išsaugomi patys.

<DocScreenshot name="record-meeting-mark-outcome" phone alt="Klausimas su pažymėtu sprendimu ir studentų balsu" />

### 7. Įsitikink, kad viskas užpildyta {#finished}

Kai pažymėti visi klausimai, puslapio viršuje rašoma **Darbotvarkė užpildyta**.

<DocScreenshot name="record-meeting-finished" phone alt="Posėdžio puslapis su užpildyta darbotvarke" />

## Rezultatas {#rezultatas}

- Posėdį mato institucijos atstovai ir koordinatorius.
- Užduotis užpildyti darbotvarkę užsidaro pati.
- Gavus protokolą, jį galima įkelti skirtuke [Failai](/visak/posedziai#protokolas).

## Jei nepavyko {#jei-nepavyko}

- **Institucijos nėra sąraše** – joje neini pareigų. Patikrink [savo pareigas](/mano/paskyra-ir-prieiga#prieiga) ir kreipkis į koordinatorių.
- **Posėdis jau užfiksuotas** – naujo nekurk, pasirink **Veiksmai** → **Užbaigti posėdį**.
- **Vis dar rašoma, kad yra neužpildytų klausimų** – prie klausimo parašyta, ko trūksta. Žr. [Kada klausimas užpildytas](/visak/darbotvarkes-klausimai#uzpildyta).
