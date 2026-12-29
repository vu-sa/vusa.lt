---
title: Pridėti narį ir suteikti prieigą
doc_status: reviewed
last_reviewed: 2026-12-28
walkthrough: tests/Browser/Walkthroughs/AddMemberWalkthroughTest.php
tests:
  - tests/Feature/Admin/People/DutyResponsibilityControllerTest.php
---

# Pridėti narį ir suteikti prieigą

Šioje eigoje padalinio administratorius sukuria naujo naujienų redaktoriaus paskyrą ir suteikia jam prieigą prie
svetainės. Prieiga suteikiama ne žmogui, o jo pareigybei: pasikeitus nariui, ji atitenka naujam.

## Ko reikia iš anksto {#pries-pradedant}

- Pareigybė jau sukurta. Jei ne, pirmiausia [sukurk ją](/organizacija/pareigybes#kurimas).
- Narys dar neturi paskyros. Jei turi, jo pareigybę [pridėk esamam nariui](/organizacija/pareigybes#priskirti-nari) ir pereik prie 4 žingsnio.
- Kas gali kurti narius, žr. [Kas ką gali](/organizacija/nariai#teises).

## Žingsniai {#zingsniai}

### 1. Įrašyk, kas tai {#identify}

Skiltyje **Nariai** spausk **Naujas narys (-ė)**. Įrašyk **Vardas ir pavardė** ir studento el. paštą, kuriuo žmogus
prisijungs. Jei rodomas įspėjimas apie panašų narį, pirmiausia patikrink, ar tai ne tas pats žmogus.

<DocScreenshot name="add-member-identify" alt="Naujo nario forma su vardu ir el. paštu" href="/mano/users/create" />

### 2. Pasirink pareigybę {#choose-duty}

Lauke **Pareigybės** pažymėk, kokias pareigas narys eis, spausk **Pasirinkti**, o formoje – **Išsaugoti**.

<DocScreenshot name="add-member-choose-duty" alt="Pareigybių pasirinkimo langas su pažymėta pareigybe" />

### 3. Patikrink nario puslapį {#profile}

Atsidaro nario puslapis. Pareigybė turi būti dalyje **Laikotarpių istorija**. Atverk ją paspausdamas pavadinimą.

<DocScreenshot name="add-member-profile" alt="Naujo nario puslapis su dabartinėmis pareigomis" />

### 4. Patikrink pareigybės atsakomybes {#open-responsibilities}

Pareigybės puslapyje atverk skirtuką **Atsakomybės**. Jei reikiama atsakomybė jau yra, viskas padaryta. Jei ne,
spausk **Pridėti atsakomybę**.

<DocScreenshot name="add-member-open-responsibilities" alt="Pareigybės skirtukas Atsakomybės be atsakomybių" />

### 5. Suteik atsakomybę {#grant}

Lauke **Atsakomybė** pasirink, ką pareigybė turi galėti daryti, ir spausk **Pridėti**. Sąraše yra tik tos
atsakomybės, kurias turi pats.

<DocScreenshot name="add-member-grant" alt="Naujos atsakomybės forma: Redaguoti vusa.lt padalinio puslapio informaciją" />

## Rezultatas {#rezultatas}

- Naujas narys iškart gali daryti tai, ką leidžia jo pareigybės atsakomybės.
- Kvietimas nesiunčiamas. Parašyk nariui pats: adresas – `/mano`, prisijungiama [VU SA „Microsoft“ paskyra arba el. paštu](/mano/paskyra-ir-prieiga#prisijungimas).

## Jei nepavyko {#jei-nepavyko}

- **El. paštas užimtas** – narys jau turi paskyrą. Ieškok jo narių sąraše, paspaudęs **Buvę**.
- **Reikiamos atsakomybės nėra sąraše** – ją gali suteikti tas, kas ją turi, arba superadministratorius.
- **Narys prisijungė, bet nemato skilties** – patikrink pareigų pradžios datą ir pareigybės atsakomybes.
