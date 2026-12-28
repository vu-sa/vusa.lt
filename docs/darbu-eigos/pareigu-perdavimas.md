---
title: Perduoti pareigas naujai kadencijai
doc_status: reviewed
last_reviewed: 2026-12-28
walkthrough: tests/Browser/Walkthroughs/YearlyHandoverWalkthroughTest.php
tests:
  - tests/Feature/Scenarios/YearlyHandoverTest.php
---

# Perduoti pareigas naujai kadencijai

Šioje eigoje koordinatorius paskiria naują atstovą, o šis perima darbą: randa pirmą užduotį ir užpildo
posėdžio darbotvarkę.

## Kada pradėti {#pries-pradedant}

Pradėk, kai žinai, kas ir nuo kurios dienos eis pareigas. Laukti kadencijos pradžios nereikia: būsimas
narys prieigą gauna iš karto, bet institucijos nariu laikomas ir laiškus gauna tik nuo pirmos pareigų dienos.

Vedliu gali naudotis nariai, kurie kuria pareigybes savo padalinyje: [Kas ką gali](/organizacija/pareigybiu-atnaujinimas#teises).
Jei perduodi savo pareigas, pirmiausia įsitikink, kad kas nors kitas galės tęsti darbą.

## Žingsniai {#zingsniai}

### 1. Pasirink pareigybę {#choose-duty}

Spausk **Veiksmai** → **Pareigybių atnaujinimas**. Pasirink instituciją, tada pareigybę. Vedlys vienu kartu
keičia vienos pareigybės narius, todėl kitai pareigybei jį paleisi iš naujo.

<DocScreenshot name="yearly-handover-choose-duty" alt="Pareigybių atnaujinimo vedlio pradžia su institucijų sąrašu" href="/mano/duties-update-users" />

### 2. Patikrink datas {#set-dates}

Viršuje rašoma, kada nauji nariai eis pareigas. Siūloma šiandiena, todėl spausk **Keisti datas** ir įrašyk pirmą
naujos kadencijos dieną. Pabaigą vedlys pasiūlo pagal [kadenciją](/sistema/nustatymai#kadencijos). Jei pareigos
baigiasi kitą dieną, pakeisk ir ją.

<DocScreenshot name="yearly-handover-set-dates" alt="Vedlio narių žingsnis: naujų narių datos ir mygtukas Keisti datas" />

### 3. Pasirink, kas perima {#hand-over}

Prie išeinančio nario spausk **Perduoti**. Lauke **Kas perima?** įrašyk naujo nario vardą. Jei jo nėra, spausk
**Sukurti naują narį** ir įrašyk el. paštą, kuriuo jis prisijungs.

Perrinktam nariui nieko perduoti nereikia: žr. [Perrinktas narys](/organizacija/pareigybiu-atnaujinimas#perrinktas-narys).

<DocScreenshot name="yearly-handover-hand-over" alt="Prie nario atverta paieška Kas perima? su rastu nauju nariu" />

### 4. Patvirtink {#confirm}

Spausk **Toliau** ir perskaityk, kas kam perduoda pareigas ir nuo kada. Jei viskas teisinga, spausk **Patvirtinti**.

<DocScreenshot name="yearly-handover-confirm" alt="Vedlio peržiūra: kas perduoda pareigas, kas perima ir naujas laikotarpis" />

### 5. Įsitikink, kad narys įrašytas {#upcoming-member}

Atsidaro pareigybės puslapis. Iki pirmos pareigų dienos naujas narys rodomas dalyje **Būsimi nariai**, o
išeinantis lieka tarp dabartinių.

Sistema naujam nariui prisijungimo nurodymų nesiunčia, todėl parašyk jam pats: adresas – `/mano`,
prisijungiama [VU SA „Microsoft“ paskyra arba el. paštu](/mano/paskyra-ir-prieiga#prisijungimas).

<DocScreenshot name="yearly-handover-upcoming-member" alt="Pareigybės puslapis su dabartiniais ir būsimais nariais" />

### 6. Naujas narys: rask pirmą užduotį {#first-task}

Prasidėjus pareigoms, prisijunk ir atverk pradžios puslapį. Dalyje **Tavo užduotys** matysi, ką reikia padaryti,
pavyzdžiui, užpildyti neseniai įvykusio posėdžio darbotvarkę.

<DocScreenshot name="yearly-handover-first-task" phone alt="Naujo nario pradžios puslapis telefone su viena užduotimi" href="/mano" />

### 7. Naujas narys: užpildyk darbotvarkę {#fill-agenda}

Atverk užduotį ir kiekvieną klausimą. Dalyje **Klausimo tipas** pažymėk, ar dėl klausimo balsuota, ar jis tik
aptartas. Jei balsuota, pažymėk ir rezultatą. Atsakymai išsaugomi patys, o užpildžius visus klausimus užduotis
užsidaro.

<DocScreenshot name="yearly-handover-fill-agenda" phone alt="Darbotvarkės klausimas telefone su klausimo tipo pasirinkimais" />

### 8. Buvęs narys: užbaik savo posėdžius {#former-member}

Savo kadencijos posėdžius matai ir pasibaigus pareigoms. Jei jų **Darbotvarkė** neužpildyta, ją dar gali užbaigti.
Vėlesnių posėdžių nebematysi.

<DocScreenshot name="yearly-handover-former-member" phone alt="Buvusio nario kadencijos posėdis telefone su neužpildyta darbotvarke" />

## Rezultatas {#rezultatas}

- Nuo pirmos dienos nariu laikomas ir laiškus gauna naujas atstovas.
- Buvęs atstovas mato tik savo laikotarpio posėdžius ir negauna naujų užduočių.
- Laikotarpis lieka pareigybės istorijoje.

## Jei nepavyko {#jei-nepavyko}

- **Nėra vedlio meniu Veiksmai** – neturi teisės kurti pareigybių. Kreipkis į savo padalinio administratorių.
- **Vieta užimta** – pilna padalinio kvota. Pasirink vėlesnę pradžią arba užbaik kito nario laikotarpį.
- **Įrašei ne tą datą ar narį** – pataisyk [pareigybės puslapyje](/organizacija/pareigybes#puslapis), spausdamas **Redaguoti** prie nario.
