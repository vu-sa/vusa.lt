---
title: Paskolinti ir susigrąžinti daiktą
doc_status: reviewed
last_reviewed: 2026-12-28
walkthrough: tests/Browser/Walkthroughs/BorrowItemWalkthroughTest.php
story: resources/js/Pages/Admin/Reservations/BorrowItem.stories.ts
tests:
  - tests/Feature/Approvals/ApprovalServiceTest.php
  - tests/Feature/Admin/Reservations/ReservationCartTest.php
---

# Paskolinti ir susigrąžinti daiktą

Šioje eigoje studentų atstovas rezervuoja daiktą renginiui, o jo administratorius rezervaciją patvirtina, daiktą
išduoda ir susigrąžina.

## Ko reikia iš anksto {#pries-pradedant}

- Rezervuoti gali kiekvienas prisijungęs narys. Prieš kiek dienų tai daryti, rašoma [susitarimuose](/rezervacijos/rezervacijos#susitarimai).
- Tvirtina ir išduoda daikto padalinio [išteklių administratorius](/rezervacijos/#istekliu-administratorius).

## Žingsniai {#zingsniai}

### 1. Teikėjas: pasirink daiktą {#reserve}

Skiltyje **Ištekliai** atverk daiktą, patikrink, kada jis laisvas, ir spausk **Rezervuoti**.

<DocScreenshot name="borrow-item-reserve" alt="Ištekliaus puslapis su užimtumu ir mygtuku Rezervuoti" href="/mano/resources" />

### 2. Teikėjas: pateik rezervaciją {#submit}

Įrašyk renginio pavadinimą, kam daiktas skirtas ir kas jį atsiims. Nurodyk laiką nuo atsiėmimo iki grąžinimo.
Kitus daiktus pridėk mygtuku **Pridėti daugiau išteklių**. Pažymėk sutikimą ir spausk **Pateikti**.

<DocScreenshot name="borrow-item-submit" alt="Užpildyta rezervacijos forma su daiktu, laiku ir sutikimu" href="/mano/reservations/create" />

### 3. Administratorius: patvirtink {#approve}

Gavęs pranešimą, atverk rezervaciją ir spausk **Tvirtinti**. Pastabose parašyk, kur ir iš ko atsiimti. Jei daikto
duoti negali, meniu **⋯** pasirink **Atmesti** ir nurodyk priežastį.

<DocScreenshot name="borrow-item-approve" alt="Rezervacija laukia patvirtinimo, prie daikto – mygtukas Tvirtinti" />

### 4. Administratorius: išduok {#hand-over}

Atiduodamas daiktą, spausk **Išduoti**. Jei neesi vietoje, teikėjas gali pats pažymėti, kad daiktą pasiėmė.

<DocScreenshot name="borrow-item-hand-over" alt="Patvirtinta rezervacija, prie daikto – mygtukas Išduoti" />

### 5. Administratorius: susigrąžink {#take-back}

Patikrink daiktą ir spausk **Grąžinta**. Grąžinimą pažymi tik administratorius.

<DocScreenshot name="borrow-item-take-back" alt="Paskolintas daiktas, prie jo – mygtukas Grąžinta" />

## Rezultatas {#rezultatas}

- Daiktas vėl laisvas, o jo istorijoje lieka, kas ir kada jį skolinosi.
- Teikėjo užduotys atsiimti ir grąžinti daiktą užsidaro pačios.

## Jei nepavyko {#jei-nepavyko}

- **Trūksta laisvo kiekio** – kitas žmogus daiktą jau rezervavo. Sumažink kiekį arba pakeisk laiką.
- **Prie daikto nėra mygtuko** – jis priklauso kitam padaliniui, todėl sprendžia to padalinio administratorius.
- **Paspaudei ne tą veiksmą** – administratorius meniu **⋯** pasirenka **Atšaukti paskutinį veiksmą**.
- **Daikto niekas neatsiėmė** – pasibaigus laikui, administratorius pažymi **Neatsiėmė**.
