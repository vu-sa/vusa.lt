---
doc_status: reviewed
title: Ryšiai
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Meetings/PendingAgendaItemsTest.php
  - tests/Feature/Services/InstitutionRelationServiceTest.php
  - tests/Feature/Admin/Management/InstitutionLinkControllerTest.php
---

# Ryšiai

Ryšys nurodo, kad vienos institucijos nariai gali matyti kitos institucijos posėdžius ir darbotvarkes.
Ryšiai lemia [institucijų prieigą](/visak/padaliniai), posėdžių sąrašą atstovavimo laiko juostoje
ir yra vaizduojami [Institucijų grafe](/visak/instituciju-grafas).

<DocScreenshot name="visak-institution-graph" alt="Institucijų ir tipų ryšių grafas" caption="Sukurti institucijų ir tipų ryšiai matomi Institucijų grafe." href="/mano/institutionGraph" />

Jei viena institucija tęsia kitos veiklą, ryšio nereikia: nurodyk ankstesnę instituciją jos istorijoje, žr.
[Institucijos pertvarkymas](/visak/institucijos#pertvarkymas).

Ryšiai kuriami ir keičiami institucijų ir institucijų tipų kortelėse, skirtuke **Ryšiai**.

## Rekomendacijos {#rekomendacijos}

::: tip
- Ryšį verta kurti tik tada, kai vienos institucijos atstovams iš tiesų reikia matyti kitos posėdžius.
- Kai tas pats santykis tinka visoms tam tikro tipo institucijoms, geriau kurti vieną tipų ryšį nei daug tiesioginių.
- Pašalinus ryšį, nariai iš karto nustoja matyti susijusių posėdžių darbotvarkes.
:::

## Kaip tai veikia

Ryšiai būna dviejų rūšių:

- **Tiesioginis ryšys** – tarp dviejų konkrečių institucijų.
- **Tipų ryšys** – tarp dviejų institucijų tipų. Jis galioja visoms tų tipų institucijoms.

### Kryptis ir abipusiškumas {#kryptis}

Kiekvienas ryšys turi šaltinį ir tikslą:

- šaltinio nariai mato tikslo posėdžius ir darbotvarkes;
- tikslo nariai šaltinį mato susijusių institucijų sąraše, o jo posėdžius – be darbotvarkių;
- pažymėjus **Abipusis ryšys**, abiejų pusių nariai mato vieni kitų posėdžius ir darbotvarkes.

Jei dvi institucijos susietos keliais būdais, galioja plačiausia prieiga.

### Tipų ryšio apimtis {#apimtis}

Kuriant tipų ryšį, pasirenkama jo aprėptis:

- **Padalinio viduje** (numatyta) – ryšys galioja tame pačiame padalinyje. Pavyzdžiui, MIF studijų
  kolegija susiejama tik su MIF studijų programų komitetais.
- **Centrinis biuras ir padaliniai** – šaltinio tipo institucijos Centriniame biure susiejamos su tikslo tipo
  institucijomis visuose padaliniuose.
- **Tarp visų padalinių** – susiejamos visų padalinių ir Centrinio biuro abiejų tipų institucijos,
  nepriklausomai nuo padalinio.

Tipas gali būti susietas ir su savimi („To paties tipo institucijos“):

- abipusis ryšys **Padalinio viduje** susieja, pavyzdžiui, Senato komitetus tarpusavyje;
- ryšys **Centrinis biuras ir padaliniai** be abipusiškumo leidžia Centrinio biuro komisijai matyti padalinių
  komisijas, o padaliniai jos posėdžius mato be darbotvarkių;
- abipusis ryšys **Tarp visų padalinių** susieja, pavyzdžiui, visų fakultetų dekanatus. Tada kiekvieno
  dekanato nariai mato visų kitų dekanatų posėdžius ir darbotvarkes.

<ChangelogNote date="2026-10-18" title="Tipų ryšys tarp visų padalinių">

Aprėptis **Tarp visų padalinių** susieja tų pačių tipų institucijas skirtinguose padaliniuose,
pvz., visų fakultetų dekanatus.

</ChangelogNote>

### Ryšio pobūdis {#pobudis}

Pobūdis paaiškina, ką ryšys reiškia, ir rodomas sąrašuose bei grafe. Matomumui jis įtakos neturi.
Galimi pobūdžiai: _Patariamasis_, _Tvirtina sudėtį_, _Klausimai keliauja toliau_, _Kuruoja_,
_Bendradarbiauja_ ir _Susijusi_.

### Perduodami klausimai {#perduodami-klausimai}

Ryšys gali ne tik atverti posėdžius, bet ir perduoti priimtus klausimus. Klausimai keliauja iš
institucijos, kurios posėdžiai matomi, į tą, kuri juos mato: jei Centrinė priėmimo komisija mato
fakulteto komisijos posėdžius, fakultete priimtas ir [patvirtintas](/visak/darbotvarkes-klausimai#patvirtinimas) klausimas lauks svarstymo
Centrinėje komisijoje.
**Abipusis ryšys** šios krypties nekeičia, bet leidžia perdavusiai institucijai matyti, kuo klausimas baigėsi.

Perduoti galima tik [klausimus pagal šabloną](/visak/darbotvarkes-klausimai#sablonai). Ryšio formos dalyje
**Perduodami klausimai** pažymimas šablonas ir, jei reikia, pareigos. Nepažymėjus jokių pareigų,
perduodami visi to šablono klausimai. PAK ryšys **Centrinis biuras ir padaliniai** iš karto perduoda tik profesorių
ir vyriausiųjų mokslo darbuotojų klausimus.

Pakeitus ryšį, laukiančių klausimų sąrašas pasikeičia iš karto. Kaip laukiantys klausimai įtraukiami į
posėdį, aprašyta puslapyje [Darbotvarkės klausimai](/visak/darbotvarkes-klausimai#laukiantys).

<ChangelogNote date="2026-12-25" title="Ryšys perduoda klausimus">

Ryšyje galima nurodyti, kurie priimti klausimai toliau svarstomi kitoje institucijoje.

</ChangelogNote>

## Veiksmai

### Tiesioginio ryšio kūrimas {#tiesioginio-rysio-kurimas}

1. Atverk institucijos kortelę ir pereik į skirtuką **Ryšiai**.
2. Spausk **Pridėti ryšį** skilties antraštėje.
3. Pasirink kitą instituciją, kryptį („Ši mato kitą“ arba „Kita mato šią“) ir ryšio pobūdį. Jei reikia,
   pažymėk **Abipusis ryšys**. Formoje sakiniu parašyta, kas ką matys, ir jis keičiasi kartu su pasirinkimais.
4. Spausk **Išsaugoti**.

Ryšys rodomas abiejų institucijų kortelėse ir tvarkomas iš bet kurios jų.

### Tipų ryšio kūrimas {#tipu-rysio-kurimas}

1. Atverk institucijos tipo kortelę (**Sistema → Tipai ir kategorijos → Institucijų tipai**) ir pereik į
   skirtuką **Ryšiai**.
2. Spausk **Pridėti ryšį**.
3. Pasirink kitą tipą (arba tą patį), kryptį, pobūdį, abipusiškumą ir [aprėptį](#apimtis).
4. Spausk **Išsaugoti**.

### Ryšio keitimas ir šalinimas

Institucijos kortelėje tiesioginiai ryšiai ir ryšiai per tipą rodomi viename sąraše; tiesioginis
ryšys pažymėtas „Tiesioginis ryšys“, ir tik jį galima keisti iš institucijos kortelės. Jo eilutės
meniu **⋯** spausk **Redaguoti ryšį** (tipo kortelėje – **Redaguoti**), kad pakeistum pobūdį,
abipusiškumą ar [perduodamus klausimus](#perduodami-klausimai). Norėdamas susieti kitą
instituciją, pakeisti kryptį ar apimtį, pašalink ryšį (**Pašalinti ryšį**, tipo kortelėje – **Pašalinti**) ir sukurk naują.
Šalinimas galutinis – šiukšliadėžė nenaudojama.

Institucijos kortelės skirtukas **Ryšiai** rodo ir visas susijusias institucijas, taip pat atsiradusias
per tipus. Jos pažymėtos „Per tipą“ ir keičiamos tipo kortelėje.

## Kas ką gali {#teises}

| Veiksmas                                              | Padalinio administratoriai ir stebėtojai | vusa.lt administratoriai |
| ----------------------------------------------------- | ---------------------------------------- | ------------------------ |
| Matyti susijusias institucijas institucijos kortelėje | ✓                                        | ✓                        |
| Kurti, keisti ir šalinti ryšius                       | –                                        | ✓                        |
| Matyti ryšius Institucijų grafe                       | ✓                                        | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai ir stebėtojai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“, „Matyti visas VU SA atstovavimo veiklas“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

Ryšius tvarkyti gali **Pilnai administruoti ir matyti vusa.lt**, superadministratorius arba narys,
kurio atsakomybei suteikti visos platformos ryšių leidimai.
Teisė redaguoti instituciją ar tipą ryšių tvarkyti neleidžia, nes ryšys atveria kitų institucijų duomenis.

## Pranešimai ir automatizavimas {#pranesimai}

- **El. laiškai**: apie ryšių kūrimą ar keitimą nepranešama.
- **Prieiga**: sukūrus, pakeitus ar pašalinus ryšį, priskyrus institucijai tipą ar perkėlus instituciją į
  kitą padalinį, narių prieiga ir paieška atnaujinamos be laukimo – pakanka iš naujo atverti puslapį.
- **Grafas**: pakeitimai matomi iš naujo įkėlus [Institucijų grafo puslapį](/visak/instituciju-grafas).
