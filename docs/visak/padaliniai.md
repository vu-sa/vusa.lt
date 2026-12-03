---
doc_status: reviewed
title: Padaliniai
last_reviewed: 2026-11-21
tests:
  - tests/Feature/Api/Admin/RecordActivityStatusTest.php
  - tests/Feature/Admin/Dashboard/AtstovavimasDashboardTest.php
  - tests/Feature/Services/GanttTimelineBoundsTest.php
  - tests/Feature/Api/Admin/AtstovavimasApiControllerTest.php
  - tests/Feature/Api/Admin/RepStatisticsTest.php
  - tests/Feature/Admin/Core/AtstovavimasSettingsTest.php
  - tests/Feature/Institutions/InstitutionScopeTest.php
  - tests/Feature/Admin/Core/InstitutionStatusSnapshotTest.php
  - tests/Unit/Services/InstitutionActivityStatusServiceTest.php
  - tests/Unit/Enums/InstitutionActivityStatusTest.php
  - resources/js/Pages/Admin/Dashboard/__tests__/ShowAtstovavimasPadaliniai.component.test.ts
  - resources/js/Pages/Admin/Dashboard/Components/__tests__/TenantScopeSelector.component.test.ts
  - resources/js/Pages/Admin/Dashboard/Components/__tests__/GanttFilterDropdown.component.test.ts
  - resources/js/Pages/Admin/Dashboard/Components/__tests__/InstitutionStatusTrendChart.component.test.ts
  - resources/js/Pages/Admin/Dashboard/Composables/__tests__/statusFlow.test.ts
  - resources/js/Pages/Admin/Dashboard/Composables/__tests__/useTimelineFilters.test.ts
  - resources/js/Pages/Admin/Dashboard/Composables/__tests__/useTenantMeetings.test.ts
  - resources/js/Components/Graphs/composables/__tests__/useGanttSettings.test.ts
  - resources/js/Pages/Admin/Dashboard/Components/__tests__/TenantTimelineSection.component.test.ts
  - resources/js/Components/Graphs/__tests__/MeetingsGantt.component.test.ts
  - resources/js/Components/Graphs/composables/__tests__/useGanttLayout.test.ts
  - resources/js/Components/Graphs/composables/__tests__/useGanttFiltering.test.ts
  - resources/js/Components/Graphs/composables/__tests__/useGanttLabels.test.ts
  - resources/js/Components/Graphs/__tests__/MeetingsGanttToolbar.component.test.ts
  - resources/js/Components/Graphs/composables/__tests__/useGanttInteractions.test.ts
  - resources/js/Pages/Admin/Dashboard/Composables/__tests__/statusTrend.test.ts
  - resources/js/Components/Home/__tests__/HomeSections.component.test.ts
  - tests/Browser/VisakOverviewPagesTest.php
---

# Padaliniai

**ViSAK → Padaliniai** (`/mano/dashboard/atstovavimas/padaliniai`) yra viso padalinio vaizdas:
kurioms institucijoms reikia dėmesio, kaip keičiasi jų būklė ir kada vyksta posėdžiai. Atstovų
aktyvumas ir atstovavimo rodikliai yra [Atstovų](/visak/atstovai) puslapyje. Puslapį sudaro dvi dalys:

- **Rodikliai** – skaičiai, dėmesio sąrašas ir būklės pokyčiai. Jie rodomi tik
  tų padalinių, kurių institucijas naudotojas turi teisę matyti.
- **Posėdžių laiko juosta** – ją mato **visi**, bet kiekvienas tik tiek, kiek jam leidžiama.

<DocScreenshot name="visak-padaliniai" alt="Padalinių apžvalga: skaičiai, institucijos, kurioms reikia dėmesio, būklės pokyčių grafikas ir posėdžių laiko juosta" caption="Koordinatorės vaizdas: jos padalinio rodikliai ir posėdžių laiko juosta." href="/mano/dashboard/atstovavimas/padaliniai" />

## Kaip tai veikia

### Kurių padalinių rodiklius matai {#rodikliai}

Rodikliai rodomi tų padalinių, kurių institucijas naudotojas gali matyti (žr. [Kas ką gali](#teises)). PKP
rodikliai nerodomi. Jei nė vieno padalinio rodiklių matyti negalima, puslapyje lieka tik posėdžių
laiko juosta.

Viršuje esančiu pasirinkimu **Rodikliai** galima nurodyti, kurių padalinių rodiklius rodyti. Pirmą kartą
pasirenkamas vienas naudotojo padalinys. Bent vienas visada lieka pasirinktas, o pasirinkimas
įsimenamas.

Institucijų būsenos skaičiuojamos taip pat kaip [Apžvalgoje](/visak/apzvalga#busenos).

### Kurios institucijos skaičiuojamos {#skaiciuojamos-institucijos}

Dabartiniuose rodikliuose skaičiuojamos tik **aktyvios institucijos**. Neaktyvių institucijų posėdžiai,
užduotys ir atstovai neprisideda prie dabartinių rodiklių, jei nesusiję ir su kita skaičiuojama institucija.
Jau užfiksuoti ankstesnių dienų rodikliai išsaugomi.


<ChangelogNote date="2026-10-20" title="Rodikliai skaičiuojami VU organams">

Rodikliai pagal nutylėjimą skaičiuojami tik VU organų institucijoms ir jų atstovams; VU SA organai rodomi posėdžių laiko juostoje.

</ChangelogNote>

Skaičiai, sąrašas **Reikia dėmesio**, būklės pokyčiai, taip pat [atstovų](/visak/atstovai) aktyvumas ir
atstovavimo rodikliai skaičiuojami tik tų organų institucijoms, kurie pažymėti
[atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas) – pagal nutylėjimą tik **VU organams**
(Senatui, Tarybai, fakultetų taryboms ir pan.). Ar institucija yra VU, VU SA, nacionalinis ar
tarptautinis organas, nustato jos [tipas](/sistema/tipai). Atstovas skaičiuojamas, jei eina
studento atstovo pareigas tokioje institucijoje. Po skaičiais rodoma, kurie organai skaičiuojami.

Posėdžių laiko juostoje rodomos visos aktyvios institucijos, ir VU SA organai. Neatskaitomų organų
institucijos laiko juostoje rodomos su visais savo posėdžiais, bet be periodiškumo juostelių aplink
posėdžius ir neskaičiuojamos.

### Kurias institucijas matai laiko juostoje {#laiko-juosta}

Neaktyvios institucijos laiko juostoje nerodomos, įskaitant susijusias institucijas.


| Institucija | Kaip rodoma |
|---|---|
| Visos padalinio institucijos, jei rodomi jo rodikliai | Pilnai |
| Tavo institucijos ir tos, kurias administruoji kaip sekretorius | Pilnai |
| Institucijos, su kuriomis tavo institucija susieta [ryšiu](/sistema/rysiai) | Pilnai |
| Institucijos, kurios pačios susietos su tavo institucija (vienpusiu ryšiu) | Tik skaitymui, posėdžiai be darbotvarkių |
| Viešai posėdžiaujančios institucijos bet kuriame padalinyje | Tik skaitymui |

**Tik skaitymui** rodomos institucijos neturi būsenos, o jų posėdžiai neturi užpildymo informacijos
(ar įkeltas protokolas, ar užpildyta darbotvarkė). Kitų institucijų posėdžiai nerodomi visai.

## Veiksmai

### Skaičiai

| Skaičius | Ką rodo |
|---|---|
| **Vėluoja** | Pasirinktų padalinių institucijos, kurios vėluoja |
| **Artėja terminas** | Institucijos, kurioms artėja terminas |
| **Pranešimo laikotarpis baigėsi** | Institucijos, kurių pranešimas baigėsi, bet pusė periodiškumo dar nepraėjo |
| **Nėra duomenų** | Institucijos be jokios užregistruotos veiklos |

### Reikia dėmesio

Rodomos institucijos, kurios vėluoja, neturi veiklos arba kurioms artėja terminas (svarbiausios
pirmiausia). Rodomos pirmos keturios, o likusias atveria **Rodyti visas** – ten jas galima ir
ieškoti. Mygtukas **Fiksuoti veiklą** leidžia užregistruoti posėdį arba pranešti, kad posėdžio
nebuvo, o **Paklausti atstovų** atveria užklausos langą su pasirinktais padaliniais (numatytai tik
**VU organai**; žr. [užklausų taisykles ir 100 institucijų ribą](/visak/institucijos#paklausti)).

### Būklės pokyčiai {#busenos-pokyciai}

Grafikas rodo, kiek institucijų kiekvieną dieną buvo kiekvienos būsenos per pastarąsias **30, 90
arba 180 dienų** (numatytoji – 90).

**Posėdis skaičiuojamas tik nuo jo įvedimo.** Vėliau užregistruotas posėdis nepadengia ankstesnių dienų. Perkėlimai, ištrinti pranešimai apie veiklą ir ankstesni institucijų nustatymai ne visada atkuriami, todėl atkurtos dienos turi paaiškinimą grafiko užuominoje.

Juosta po grafiku rodo, kiek institucijų pateko į **Reikia dėmesio** ir kiek iš jo išėjo.
Užvesk, paliesk arba pasirink dieną klaviatūros rodyklėmis, kad matytum tos dienos būsenas ir
pasirinkto intervalo pokyčius. Punktyras žymi palyginimo kadencijos pabaigą.

Praėjusios dienos išsaugomos kiekvienam padaliniui atskirai. Jei bent vieno pasirinkto padalinio dienos trūksta, grafike paliekamas tarpas ir paleidžiamas atkūrimas. Dalinis skaičius nerodomas kaip visų padalinių rezultatas. Šiandienos būsena skaičiuojama gyvai; įprastas pakartotinis istorijos pildymas jau išsaugotų dienų nekeičia.

**Pranešimo laikotarpis baigėsi** turi atskirą grafiko dalį: šios institucijos neįtraukiamos nei į
tvarkingų institucijų skaičių, nei į **Reikia dėmesio**. Laikotarpis skaičiuojamas pagal
[bendras būklės taisykles](/visak/apzvalga#busenos).

### Atstovai {#atstovai}

Po posėdžių laiko juosta rodoma, kiek pasirinktų padalinių atstovų buvo aktyvūs per 30 dienų, ir
nuoroda į [Atstovų](/visak/atstovai) puslapį su tais pačiais padaliniais. Ten rasi atstovus, kuriems
reikia dėmesio, jų aktyvumą ir [atstovavimo rodiklius](/visak/atstovai#atstovavimo-rodikliai).

### Posėdžių laiko juosta

Laiko juosta rodoma didesniame ekrane, o telefone siūloma nuoroda į posėdžių sąrašą.

Laiko juostos padaliniai pasirenkami mygtuku **Rodoma** šalia filtrų. Kai puslapio viršuje pakeičiamas
rodiklių padalinių pasirinkimas, laiko juosta pradeda rodyti tuos pačius padalinius, taip pat ir kitą
kartą atvėrus puslapį. Laiko juostoje galima laikinai pridėti daugiau padalinių – rodiklių pasirinkimas
nuo to nesikeičia.

**Filtrai** – tai rodymo nustatymai: rodyti tik aktyvias ar tik viešas institucijas, slėpti VU SA
darinius, rodyti narius ir užklausas atstovams. **Atstatyti filtrus** grąžina numatytuosius
nustatymus.

Laiko juostos įrankių juostoje:

- **Mastelis** keičiamas mygtukais, slankikliu arba klavišais **+** ir **−** – nuo maždaug
  trejų metų iki kelių mėnesių viename ekrane.
- **Rikiuoti** keičia institucijų tvarką: pagal pavadinimą, **paskutinę veiklą**, **artimiausią
  posėdį** arba **paskutinį įvykusį posėdį**. Paskutinė veikla – vėliausias posėdžio, jo darbotvarkės
  klausimo ar balsavimo pakeitimas arba pranešimas apie veiklą. Institucijos be tokios datos rodomos
  gale. Tvarka galioja kiekvienoje grupėje. Data šalia institucijos pavadinimo rodo tai, pagal ką
  rikiuojama; rikiuojant pagal pavadinimą – vėliausią iš artimiausio ar paskutinio posėdžio ir
  pranešimo „Posėdžio nebuvo“ pabaigos.
- **Grupuoti** sudeda institucijas **pagal padalinius**, **pagal institucijų tipus**, **pagal
  artimiausią posėdį** arba palieka vienu sąrašu. Institucija, turinti kelis tipus, rodoma prie
  kiekvieno, o institucijos be tipo – sąrašo gale, skiltyje **Be tipo**. Grupuojant pagal artimiausią
  posėdį skiltys eina laiko tvarka: **Šią savaitę**, **Kitą savaitę**, **Šį mėnesį**, **Vėliau**,
  tada **Praėjusi veikla** ir **Nėra informacijos**.
- **Legenda** (ⓘ) paaiškina spalvas ir žymėjimus; laiko juostą galima atidaryti per visą ekraną.

**Užklausos atstovams.** Tie, kurie gali [klausti atstovų](/visak/institucijos#paklausti), mato
visas dar neatsakytas užklausas, o atstovai – tik jiems išsiųstas. Tokia institucija pažymėta
mėlynu laiško ženklu: **Ar vyko posėdis?** rodoma kaip mėlyna punktyrinė juosta per klausiamą
laikotarpį, o **Papildyk posėdžių įrašus** pažymi neužpildytus posėdžius. Pasirinkus ženklą matyti
išsiuntimo data, galiojimas ir gavėjų skaičius.

<ChangelogNote date="2026-10-18" title="Grupavimas pagal tipus ir užklausos laiko juostoje">

Laiko juostą galima grupuoti pagal institucijų tipus, ji seka rodiklių padalinių pasirinkimą, rodo
neatsakytas užklausas atstovams ir greičiau kraunasi atitolinus vaizdą. Išsamios eilutės pašalintos.

</ChangelogNote>

## Kas ką gali {#teises}

Puslapį atidaryti gali **kiekvienas** prisijungęs narys.

| Rolė | Rodikliai | Laiko juosta | Atviros užduotys |
|---|---|---|---|
| Narys be rolės | – | Viešos, savo ir susijusios institucijos | – |
| Studentų atstovas | – | Viešos, savo ir susijusios institucijos | – |
| Studentų atstovų koordinatorius | Savo padalinio | Savo padalinys pilnai, kitur – viešos | – |
| Komunikacijos koordinatorius | Savo padalinio | Savo padalinys pilnai, kitur – viešos | – |
| Centrinio biuro studentų atstovų koordinatorius | Visų padalinių | Visi padaliniai pilnai | ✓ |

Laiko juosta atsidaro su tais pačiais padaliniais, kurių rodikliai rodomi. Kas rodiklių nemato, tam
laiko juosta pirmą kartą atsidaro su jo institucijų padaliniais, o vėliau – su paskutiniu
pasirinkimu.
