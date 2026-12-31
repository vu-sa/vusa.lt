---
doc_status: reviewed
title: Mano
last_reviewed: 2026-12-19
tests:
  - tests/Feature/Season/SeasonTreeOrnamentTest.php
  - tests/Feature/Season/AdventCalendarTest.php
  - tests/Feature/Season/SeasonTreeChannelTest.php
  - tests/Feature/Season/SeasonSharedPropTest.php
  - tests/Feature/Admin/Management/UserActivityRequestsTest.php
  - resources/js/Pages/Admin/__tests__/ShowAdminHome.component.test.ts
  - resources/js/Components/Home/__tests__/SiteContentLists.component.test.ts
  - resources/js/Components/Home/__tests__/AttentionQueue.component.test.ts
  - tests/Browser/AdminPublicLinksTest.php
  - tests/Browser/AdminHomeLayoutTest.php
  - tests/Feature/Admin/Core/DashboardControllerTest.php
  - resources/js/Components/Layouts/Shell/__tests__/ShellAccountMenu.component.test.ts
---

# Mano

Darbo sritis **Mano** – pirmas puslapis po prisijungimo (`/mano`). Ji atsako į klausimą _kas laukia
manęs?_: tau priskirtos užduotys, artimiausi tavo posėdžiai, tavo rezervacijos ir nauji pranešimai.
Sritis rodoma **visiems** naudotojams.

| Skiltis                                           | Adresas               | Kas mato                        |
| ------------------------------------------------- | --------------------- | ------------------------------- |
| Apžvalga                                          | `/mano`               | Visi                            |
| Užduotys                                          | `/mano/tasks`         | Visi – tik savo užduotis        |
| Pranešimai (varpelis)                             | `/mano/notifications` | Visi – tik savo pranešimus      |
| [Pagalbos užklausos](/sistema/pagalbos-uzklausos) | `/mano/tickets`       | Visi – savo pateiktas užklausas |

<DocScreenshot name="admin-home" alt="Mano VU SA pradžia: tavo užduotys, greiti veiksmai ir artimiausi posėdžiai" caption="Mano VU SA pradžia: tavo užduotys, greiti veiksmai ir artimiausi posėdžiai." href="/mano" />

<DocScreenshot name="admin-home-phone" phone alt="Pradžia telefone: užduotys, institucijos ir apatinė juosta su Mano, Užduotys, Veiksmai, Pranešimai ir Meniu" caption="Telefone skiltys ir Veiksmai pasiekiami apatinėje juostoje." />

Pradžios puslapio turinys priklauso nuo tavo pareigybių: studentų atstovas mato savo institucijų
posėdžius ir jų užduotis, išteklių valdytojas – tvirtinimo laukiančias rezervacijas. Puslapio apačioje visi mato **Renginius** ir **Naujienas**: prie renginių matai datą ir laiką, o naujausia naujiena rodoma su nuotrauka. Paspaudus įrašą atsidaro vieša svetainė.

## Pradėti ir grįžti prie darbo {#pradzia}

<ChangelogNote date="2026-12-19" title="Kompaktiškesnė Pradžia">

Renginiai ir naujienos turi atskirus sąrašus. Jei nebaigei rezervacijos, skiltyje **Greiti veiksmai** pirmiausia paryškiname **Užbaik rezervaciją**.

</ChangelogNote>

Pradžioje rodomos iki trijų neužbaigtų užduočių, pirmiausia – skubiausios. Automatinės užduotys, kurių
terminas vėlesnis nei po 14 dienų, [čia dar nerodomos](/mano/uzduotys#velesnes).

<ChangelogNote date="2026-10-02" title="Pradžia rodo tai, ką turi padaryti">

Užduotys ir artimiausi posėdžiai padeda grįžti prie darbo. Nebaigtą rezervaciją galima tęsti iš jos
nuorodos; senasis pirmųjų žingsnių kontrolinis sąrašas ir pareigų pokyčių juosta pašalinti.

</ChangelogNote>

**Artimiausi posėdžiai** rodo, kas vyks netrukus, o **Visi posėdžiai** atveria visą posėdžių sąrašą.
**Eiti į** rodo tau prieinamas sritis ir skiltis, **Veiksmai** atveria leidžiamus veiksmus, o
**Greiti veiksmai** leidžia iškart pranešti apie posėdį, jo nebuvimą, studentų problemą, rezervuoti
įrangą arba kreiptis dėl vusa.lt pagalbos. Jei rezervacija nebaigta, pirmas ten yra **Užbaik rezervaciją**. Nebaigtą rezervacijos krepšelį gali tęsti tiesiai iš
Pradžios (daiktų jis dar neužima – žr. [Rezervacijos](/rezervacijos/rezervacijos)).

Pirmą kartą Pradžios turas parodo svarbiausias vietas; jį vėl galima paleisti per paskyros meniu
**Pagalba → Parodyk, kaip veikia**. Pareigos ir prieigos istorija pateikiama puslapyje
[Paskyra ir prieiga](/mano/paskyra-ir-prieiga), o gauti pranešimai – [Pranešimuose](/mano/pranesimai).

### Institucijos {#veiklos-uzklausos}

Po užduotimis vienoje skiltyje rodomos tau svarbios institucijos, kiekviena po vieną kartą:

- institucijos, dėl kurių laukiama tavo atsakymo – **Atsakyti** atveria atsakymo puslapį;
- tavo institucijos, apie kurių posėdžius reikia pranešti – **Ar vyko posėdis?**;
- sekamos institucijos, pažymėtos **Seki**.

**Visos sekamos** ir **Visos veiklos užklausos** atveria pilnus sąrašus. Atsakytos, užbaigtos ir
pasibaigusios užklausos Pradžioje neberodomos, bet išlieka
[istorijoje](/mano/paskyra-ir-prieiga#veiklos-uzklausos).

## Žiemos šventės {#ziemos-sventes}

Nuo gruodžio 1 d. iki sausio 6 d. Mano VU SA pasipuošia žiemos šventėms (datas ir įjungimą tvarko
administratoriai – žr. [Žiemos sezonas](/sistema/nustatymai#ziemos-sezonas)).

<ChangelogNote date="2026-12-01" title="Žiemos šventės Mano VU SA">

Papuošimai, žiemos fonas, bendra eglutė, advento kalendorius ir atrakinamos puošmenos.

</ChangelogNote>

### Papuošimai {#papuosimai}

**Šventines dekoracijas** galima įjungti arba išjungti eglutės mygtuku šalia varpelio, paskyros meniu
per **Išvaizda → Sezono nustatymai** arba profilio puslapyje. Formose ir darbo lentose žaisliukai nerodomi. Žiemos fonas ir
sniegas pasirenkami atskirai, [Išvaizdos puslapyje](/mano/paskyra-ir-prieiga#isvaizda).

### Bendra eglutė {#eglute}

Eglutėje (`/mano/eglute`) kiekvienas prisijungęs narys iki gruodžio 25 d. gali pakabinti vieną
žaisliuką su sveikinimu, jį perkabinti ir palikti širdeles kitiems (savo žaisliukui – negalima).
Pažymėjus **Apsimesti vėžliuku**, kiti mato vėžliuką vietoj tavo vardo, kol neši žaisliuką;
pakabintas žaisliukas visada rodo tavo vardą. Superadministratoriai gali paslėpti netinkamą
sveikinimą (jį mato tik autorius ir superadministratoriai). Po gruodžio 25 d. eglutė uždaroma
peržiūrai. Kompiuteryje eglutė šiek tiek pasisuka link pelės žymeklio; nuėmus varnelę
**Sukti eglutę paskui pelę** (šalia uždarymo laiko), pelė judina tik žaisliukus, prie kurių
prisiliečia. Liečiant, tempiant ar nešant žaisliuką eglutė nesisuka.

### Advento kalendorius ir puošmenos {#advento-kalendorius}

Nuo gruodžio 1 d. eglutės puslapio advento kalendoriuje kasdien galima atverti dureles ir atrakinti
naujų žaisliukų (praleistas dureles galima atverti iki sezono pabaigos). Papildomos puošmenos
atrakinamos visam sezonui, kai:

- visų tavo aktyvių atskaitomų institucijų veikla atnaujinta;
- atnaujinta bent 80 % bet kurio tavo padalinio aktyvių atskaitomų institucijų veikla.

Prie užrakintų puošmenų rodoma, kiek institucijų dar trūksta, ir nuoroda **Rodyti mano užduotis** į
[užduočių sąrašą](/mano/uzduotys#filtrai).
