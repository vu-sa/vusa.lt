---
doc_status: reviewed
title: Laiškų eilė
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/System/MailQueueControllerTest.php
  - tests/Browser/MailQueueLayoutTest.php
  - resources/js/Pages/Admin/__tests__/MailQueue.component.test.ts
---

# Laiškų eilė

## Kaip tai veikia

Čia matai dar neišsiųstų pranešimų santraukų gavėjus. Sąrašo eilutė rodo vieną gavėją;
atvėręs ją matai atskirus laukiančius pranešimus. To paties žmogaus pranešimai išsiunčiami
vienu santraukos laišku. Skiltis pasiekiama adresu
`/mano/mail-queue`.

<DocScreenshot name="mail-queue" alt="Laiškų eilė: gavėjas, jo adresas, seniausio pranešimo laikas ir laukiančių eilučių skaičius" caption="Vienas gavėjas su laukiančiu pranešimu." />

## Veiksmai

- Gavėjo eilutėje matai jo vardą, adresą, seniausio pranešimo laiką ir laukiančių eilučių skaičių.
  Pasirink **Peržiūrėti laiško eilutes**, kad pamatytum jų turinį.
- **Atnaujinti** iš naujo įkelia sąrašą.
- **Nesiųsti** prie vienos eilutės arba gavėjo, taip pat **Išvalyti eilę** viršuje, pašalina dar
  neišsiųstus pranešimus. Prieš kiekvieną pašalinimą reikia patvirtinti; atšaukti jo negalima.

## Kas ką gali {#teises}

Atsakomybių peržiūros teisę turintys nariai (**Revizuoti VU SA veiklą**, **Pilnai administruoti ir
matyti vusa.lt** ir superadministratorius) gali matyti eilę ir laiškų peržiūrą. Pašalinti laukiančius
pranešimus gali tik superadministratorius.

Pranešimo pavadinimas ir tekstas rodomi, jei gali matyti patį įrašą; kitu atveju matyti tik pranešimo rūšis.
Asmeninės atsakymo nuorodos nerodomos niekam.

## Pranešimai ir automatizavimas {#pranesimai}

Santraukos išsiuntimo laikas priklauso nuo gavėjo pranešimų nustatymų. Pašalintos eilutės į
santrauką nebepatenka.

## Laiškų peržiūra {#perziura}

**Sistema → Laiškų peržiūra** (`/mano/mail-previews`) rodo, kaip atrodo sistemos laiškai ir suvestinės. Laiškai
sudaromi iš pavyzdinių duomenų, todėl niekas neišsiunčiama ir neišsaugoma. Galima keisti kalbą, telefono ar
kompiuterio plotį ir HTML ar teksto versiją.

Šioje eilėje veiksmas **Peržiūrėti laišką** rodo, kaip atrodytų konkretaus gavėjo laukianti suvestinė. Peržiūra
eilės nekeičia.
