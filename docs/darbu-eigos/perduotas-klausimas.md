---
title: Perduoti klausimą kitai institucijai
doc_status: reviewed
last_reviewed: 2026-12-28
walkthrough: tests/Browser/Walkthroughs/AgendaItemHandoffWalkthroughTest.php
story: resources/js/Pages/Admin/Representation/AgendaItemHandoff.stories.ts
tests:
  - tests/Browser/AgendaItemHandoffTest.php
---

# Perduoti klausimą kitai institucijai

Kai kuriuos klausimus po vienos institucijos svarsto kita. Šioje eigoje fakulteto atstovas perduoda priimtą
klausimą, centrinės institucijos atstovas įtraukia jį į savo posėdį, o rezultatas grįžta fakultetui.

## Ko reikia iš anksto {#pries-pradedant}

- Abi institucijas sieja [ryšys, kuris perduoda klausimus](/sistema/rysiai#perduodami-klausimai). Jį sukuria
  pagrindinis administratorius, ir tai daroma vieną kartą.
- Klausimas sukurtas [pagal šabloną](/visak/darbotvarkes-klausimai#sablonai): paprasti klausimai neperduodami.

## Žingsniai {#zingsniai}

### 1. Administratorius: nurodyk, ką perduoti {#relationship-set-up}

Klausimus gaunančios institucijos puslapyje atverk **Ryšiai** ir redaguok ryšį. Dalyje **Perduodami klausimai**
pažymėk šabloną ir, jei perduodami ne visi klausimai, pareigas.

Pažymėk ir **Abipusis ryšys**, jei perdavusi institucija turi matyti, kuo klausimas baigėsi. Be jo ji matys tik
tai, kad klausimas įtrauktas į posėdį.

<DocScreenshot name="agenda-item-handoff-relationship-set-up" alt="Ryšio forma: pažymėtas abipusis ryšys ir perduodamų klausimų šablonas" />

### 2. Fakulteto atstovas: patikrink klausimą {#accepted-at-the-faculty}

Pažymėk, kad klausimas priimtas, ir užpildyk studentų poziciją. Dalyje **Klausimo kelias** matyti, kuri institucija
svarstys toliau ir kas gaus pranešimą. Kai viskas teisinga, spausk **Perduoti** – taip patvirtini, kad duomenys teisingi.

<DocScreenshot name="agenda-item-handoff-accepted-at-the-faculty" alt="Užpildytas klausimas su mygtuku Perduoti" />

### 3. Fakulteto atstovas: įsitikink, kad perduota {#confirmed-at-the-faculty}

Dalyje **Klausimo kelias** prie kitos institucijos rašoma, kad klausimas laukia svarstymo ir kada jai pranešta.
Jei pastebėjai klaidą, spausk **Atšaukti patvirtinimą**, pataisyk ir patvirtink iš naujo.

<DocScreenshot name="agenda-item-handoff-confirmed-at-the-faculty" alt="Klausimo kelias: fakultete priimtas, centrinėje institucijoje laukia svarstymo" />

### 4. Centrinės institucijos atstovas: gauk pranešimą {#notification}

Pranešime parašyta, kiek klausimų perduota ir kurioje institucijoje jų **Laukia svarstymo**. Vardas pranešime nerodomas.

<DocScreenshot name="agenda-item-handoff-notification" phone alt="Pranešimas telefone apie perduotą klausimą" href="/mano/notifications" />

### 5. Rask laukiantį klausimą {#waiting}

Institucijos puslapio santraukoje yra dalis **Laukia svarstymo**. Atverk joje esantį klausimą.

<DocScreenshot name="agenda-item-handoff-waiting" phone alt="Institucijos santrauka telefone su laukiančiu klausimu" />

### 6. Perskaityk ir, jei reikia, paklausk {#conversation}

Klausimo puslapyje matyti ankstesnis sprendimas, studentų balsas ir jų pozicija. Jei ko nors trūksta, atverk
**Pokalbis** ir parašyk. Žinutes mato abi institucijos.

<DocScreenshot name="agenda-item-handoff-conversation" phone alt="Laukiančio klausimo puslapis telefone su pokalbiu" />

### 7. Įtrauk į posėdį {#suggested-in-a-new-meeting}

Spausk **Fiksuoti posėdį** ir nurodyk, kada jis vyksta. Darbotvarkėje klausimas jau įrašytas, spausk **Toliau** ir
baik fiksuoti. Jei posėdis jau suplanuotas, vietoj to spausk **Įtraukti į … posėdį**.

<DocScreenshot name="agenda-item-handoff-suggested-in-a-new-meeting" phone alt="Naujo posėdžio darbotvarkė telefone su perduotu klausimu" />

### 8. Užpildyk savo klausimą {#linked-item}

Atverk klausimą savo posėdyje. Jame yra tas pats **Klausimo kelias**, bet balsavimą ir studentų poziciją pildai iš naujo.

<DocScreenshot name="agenda-item-handoff-linked-item" phone alt="Centrinės institucijos klausimas telefone su ankstesniu svarstymu" />

### 9. Fakulteto atstovas: pažiūrėk, kuo baigėsi {#outcome-comes-back}

Pažymėjus rezultatą, jis atsiranda ir pirmojo klausimo kelyje, pavyzdžiui, **Priimtas**. Tam reikia abipusio ryšio
iš pirmo žingsnio.

<DocScreenshot name="agenda-item-handoff-outcome-comes-back" alt="Pirmojo klausimo kelias su centrinės institucijos sprendimu" />

## Rezultatas {#rezultatas}

Klausimas yra abiejų institucijų darbotvarkėse ir jas sieja bendras kelias. Kiekviena institucija turi savo
balsavimą, poziciją ir komentarus.

## Jei nepavyko {#jei-nepavyko}

- **Mygtukas vadinasi Patvirtinti duomenis, o ne Perduoti** – ryšys šio klausimo neperduoda. Kreipkis į pagrindinį administratorių.
- **Niekas kitas pranešimo negaus** – kitoje institucijoje nėra nei sekretoriaus, nei studentų atstovų. Pranešk jai pats.
- **Klausimas dingo iš laukiančiųjų** – jis [tikslinamas](/visak/darbotvarkes-klausimai#laukiancio-puslapis) ir grįš, kai bus patvirtintas iš naujo.
