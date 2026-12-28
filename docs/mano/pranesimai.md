---
doc_status: reviewed
title: Pranešimai
last_reviewed: 2026-12-26
tests:
  - tests/Feature/Admin/Core/UserNotificationsControllerTest.php
  - tests/Feature/Commands/NotificationScheduleTest.php
  - tests/Feature/Notifications/NotificationCountTest.php
  - tests/Feature/Notifications/DigestSystemTest.php
  - tests/Feature/Notifications/NotificationSettingsTest.php
  - resources/js/Pages/Admin/__tests__/ShowNotifications.component.test.ts
  - resources/js/Features/Admin/Notifications/__tests__/NotificationCard.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/NotificationsIndicator.component.test.ts
  - resources/js/Components/Notifications/__tests__/NotificationLink.component.test.ts
  - resources/js/Components/Notifications/__tests__/NotificationToast.component.test.ts
  - tests/Browser/AdminPublicLinksTest.php
---

# Pranešimai

Skiltyje **Pranešimai** rodomi tau skirti pranešimai. Ją galima pasiekti adresu `/mano/notifications`
arba paspaudus varpelį viršutinėje juostoje (telefone – apatinėje).

Čia pateikiami pranešimai apie naujas ir vėluojančias užduotis, artėjančius posėdžius,
patvirtinimo laukiančias rezervacijas, komentarus ir paminėjimus. Kaip pranešimai siunčiami el. paštu ir
į telefoną, aprašyta [Pranešimų pagrinduose](/pagrindai/pranesimai).

<DocScreenshot name="mano-notifications" alt="Pranešimų puslapis: Neskaityti ir Visi filtrai, pranešimų sąrašas ir veiksmai" caption="Pranešimų puslapis: pagal nutylėjimą rodomi neskaityti pranešimai." href="/mano/notifications" />

## Rekomendacijos {#rekomendacijos}

::: tip
Pažymėti pranešimą kaip skaitytą ir atlikti jame nurodytą darbą – atskiri veiksmai.
:::

## Kaip tai veikia

Pranešimų puslapyje rodomi tau skirti pranešimai, naujausi – pirmiausia:

- **Pranešimo kortelė**: rodo pranešimo pavadinimą, paaiškinantį tekstą, gavimo laiką ir susijusią
  informaciją (pvz., instituciją, rezervuotą daiktą ar terminą).
- **Tiesioginis veiksmas**: dauguma pranešimų turi veiksmo mygtuką (pvz., _Peržiūrėti posėdį_,
  _Peržiūrėti užduotis_, _Peržiūrėti rezervaciją_), vedantį tiesiai prie darbo.
- **Atsakymas į „Ar vyko posėdis?“**: nuoroda atveria atsakymo puslapį – vien jį atverti nepakanka,
  atsakymą reikia patvirtinti.
- **Greitieji filtrai viršuje**:
  - **Neskaityti** (su skaitliuku) – rodo tik naujus, dar neperžiūrėtus pranešimus. Tai numatytasis rodinys.
  - **Visi** – rodo ir skaitytus, ir neskaitytus pranešimus.

Kasnakt pašalinami skaityti pranešimai, gauti daugiau nei prieš 90 dienų, ir visi pranešimai,
gauti daugiau nei prieš 180 dienų. Laikas skaičiuojamas nuo pranešimo gavimo.

## Veiksmai

### Pranešimo atidarymas ir atlikimas

1. Paspausk pranešimo pavadinimą arba jo veiksmo mygtuką.
2. Sistema atvers susijusį įrašą, veiksmų langą arba atskirą atsakymo puslapį.
3. Atidarytas pranešimas pažymimas kaip skaitytas.

### Skaitymo būsenos valdymas

- **Pažymėti kaip skaitytą**: kortelėje paspausk žymėjimo piktogramą.
- **Pažymėti visus kaip skaitytus**: sąrašo viršuje paspausk **⋯ Veiksmai → Pažymėti visus kaip skaitytus**.
  Visi tavo neskaityti pranešimai bus pažymėti kaip skaityti.

### Pranešimų šalinimas

- **Ištrinti pavienį pranešimą**: kortelėje paspausk trynimo piktogramą.
- **Ištrinti perskaitytus**: per **⋯ Veiksmai** pasirink **Ištrinti perskaitytus**. Visi jau peržiūrėti
  pranešimai bus pašalinti, paliekant tik naujus.
- **Ištrinti visus**: per **⋯ Veiksmai** pasirink **Ištrinti visus** – visa pranešimų istorija bus
  išvalyta.

### Nustatymų keitimas

Viršuje esantis mygtukas **Pranešimų nustatymai** nukreipia į tavo profilio pranešimų nustatymus
(`/mano/profile/notifications`), kur galima pasirinkti el. pašto laiškų dažnumą ir įjungti pranešimus į įrenginį.

## Kas ką gali {#teises}

| Veiksmas                     | Bet kuris narys | Administratorius |
| ---------------------------- | --------------- | ---------------- |
| Matyti pranešimus            | ✓ Tik savo      | ✓ Tik savo       |
| Žymėti skaitytais ir trinti  | ✓ Tik savo      | ✓ Tik savo       |
| Matyti kito nario pranešimus | –               | –                |

Šioje skiltyje kiekvienas narys mato ir valdo **tik savo pranešimus**. Čia ir superadministratorius
mato savo, o ne kitų narių pranešimų dėžutę.

Bandant pakeisti ar ištrinti nepasiekiamą pranešimą, parodoma prieigos klaida ir pranešimas nekeičiamas.
Jau perskaitytą savo pranešimą galima dar kartą pažymėti skaitytu – ankstesnė skaitymo data išlieka.

## Pranešimai ir automatizavimas {#automatizavimas}

Pažymėjus pranešimą kaip skaitytą platformoje, jis pašalinamas iš dar neišsiųstos el. pašto
suvestinės eilės. Vien pamatyti pranešimą naršyklėje nepakanka – reikia jį pažymėti kaip skaitytą.
Tai nekeičia jau išsiųstų laiškų.
