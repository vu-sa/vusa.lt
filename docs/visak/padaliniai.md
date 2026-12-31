---
doc_status: reviewed
title: Padaliniai
last_reviewed: 2026-12-25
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
  - resources/js/Features/Admin/VisakStatistics/__tests__/InstitutionStatusTrendChart.component.test.ts
  - resources/js/Features/Admin/VisakStatistics/__tests__/statusFlow.test.ts
  - resources/js/Features/Admin/VisakStatistics/__tests__/statisticsViews.test.ts
  - resources/js/Features/Admin/VisakStatistics/__tests__/termStory.test.ts
  - resources/js/Pages/Admin/Dashboard/__tests__/ShowAtstovavimasStatistika.component.test.ts
  - tests/Feature/Admin/Dashboard/VisakStatisticsTest.php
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
  - resources/js/Features/Admin/VisakStatistics/__tests__/statusTrend.test.ts
  - resources/js/Components/Home/__tests__/HomeSections.component.test.ts
  - tests/Browser/VisakOverviewPagesTest.php
---

# Padaliniai

**ViSAK → Stebėsena → Padalinių apžvalga** (`/mano/dashboard/atstovavimas/padaliniai`) rodo institucijas, kurioms reikia dėmesio, atstovų aktyvumą, posėdžių laiko juostą ir atstovavimo rodiklius.

<DocScreenshot name="visak-padaliniai" alt="Padalinių apžvalga su dėmesio sąrašu, atstovų aktyvumu ir posėdžių laiko juosta" href="/mano/dashboard/atstovavimas/padaliniai" />

## Kaip tai veikia

### Kurių padalinių rodiklius matai {#rodikliai}

Rodikliai rodomi tų padalinių, kurių institucijas naudotojas gali matyti (žr. [Kas ką gali](#teises)). PKP
rodikliai nerodomi. Jei nė vieno padalinio rodiklių matyti negalima, puslapyje lieka tik posėdžių
laiko juosta.

Viršuje esančiu pasirinkimu **Rodikliai** galima nurodyti, kurių padalinių rodiklius rodyti. Pirmą kartą
pasirenkamas vienas naudotojo padalinys. Bent vienas visada lieka pasirinktas, o pasirinkimas
įsimenamas.

<ChangelogNote date="2026-12-07" title="Padalinių ir institucijų tipų filtrai">

Rodiklius galima atsirinkti ir pagal institucijų tipus.

</ChangelogNote>

Turint teisę skaityti visų padalinių institucijas, viršuje galima pasirinkti ir institucijų tipus. Abu
pasirinkimai taikomi dėmesio sąrašui, atstovų aktyvumui, atstovavimo rodikliams ir posėdžių laiko juostai.

Institucijų būsenos skaičiuojamos taip pat kaip [Apžvalgoje](/visak/apzvalga#busenos).

### Kurios institucijos skaičiuojamos {#skaiciuojamos-institucijos}

Dabartiniuose rodikliuose skaičiuojamos tik **nearchyvuotos institucijos**. Archyvuotų institucijų posėdžiai,
užduotys ir atstovai neprisideda prie dabartinių rodiklių, jei nesusiję ir su kita skaičiuojama institucija.
Jau užfiksuoti ankstesnių dienų rodikliai išsaugomi.

<ChangelogNote date="2026-10-20" title="Rodikliai skaičiuojami VU organams">

Rodikliai pagal nutylėjimą skaičiuojami tik VU organų institucijoms ir jų atstovams; VU SA organai rodomi posėdžių laiko juostoje.

</ChangelogNote>

Sąrašas **Reikia dėmesio**, būklės pokyčiai, taip pat atstovų aktyvumas ir
atstovavimo rodikliai skaičiuojami tik tų organų institucijoms, kurie pažymėti
[atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas) – pagal nutylėjimą tik **VU organams**
(Senatui, Tarybai, fakultetų taryboms ir pan.). Ar institucija yra VU, VU SA, nacionalinis ar
tarptautinis organas, nustato jos [tipas](/sistema/tipai). Atstovas skaičiuojamas, jei eina
studento atstovo pareigas tokioje institucijoje.

Posėdžių laiko juostoje rodomos visos aktyvios institucijos, ir VU SA organai. Neatskaitomų organų
institucijos laiko juostoje rodomos su visais savo posėdžiais, bet be periodiškumo juostelių aplink
posėdžius ir neskaičiuojamos.

### Kurias institucijas matai laiko juostoje {#laiko-juosta}

Archyvuotos institucijos laiko juostoje nerodomos, įskaitant susijusias institucijas.

| Institucija                                                                 | Kaip rodoma                              |
| --------------------------------------------------------------------------- | ---------------------------------------- |
| Visos padalinio institucijos, jei rodomi jo rodikliai                       | Pilnai                                   |
| Tavo institucijos ir tos, kurias administruoji kaip sekretorius             | Pilnai                                   |
| Institucijos, su kuriomis tavo institucija susieta [ryšiu](/sistema/rysiai) | Pilnai                                   |
| Institucijos, kurios pačios susietos su tavo institucija (vienpusiu ryšiu)  | Tik skaitymui, posėdžiai be darbotvarkių |
| Viešai posėdžiaujančios institucijos bet kuriame padalinyje                 | Tik skaitymui                            |

**Tik skaitymui** rodomos institucijos neturi būsenos, o jų posėdžiai neturi užpildymo informacijos
(ar įkeltas protokolas, ar užpildyta darbotvarkė). Kitų institucijų posėdžiai nerodomi visai.

## Veiksmai

### Reikia dėmesio

Rodomos institucijos, kurios vėluoja, neturi veiklos arba kurioms artėja terminas (svarbiausios
pirmiausia). Rodomos pirmos keturios. **Rodyti visas** atveria [institucijų sąrašą](/visak/institucijos#sarasas) su pritaikytu dėmesio filtru ir pasirinktais padalinių bei tipų filtrais. Mygtukas **Ar vyko posėdis?** leidžia užregistruoti posėdį arba pranešti, kad posėdžio
nebuvo, o **Paklausti atstovų** atveria užklausos langą su pasirinktais padaliniais (numatytai tik
**VU organai**; žr. [užklausų taisykles ir 100 institucijų ribą](/visak/veiklos-uzklausos#paklausti)).

### Statistikos puslapis {#statistika}

**ViSAK → Stebėsena → Statistika** turi keturias korteles: **Apžvalga**, **Posėdžiai**, **Atstovai** ir
**Kadencijos eiga**. Kortelė įrašoma į puslapio adresą, todėl nuoroda atveria būtent ją.

Filtrai yra toje pačioje juostoje kaip ir kortelės ir galioja visoms: kadencija su semestru, padaliniai ir institucijų tipai.
Slenkant jie lieka ekrano viršuje, telefone juos atveria vienas mygtukas. Padalinius ir tipus gali
sužymėti ramiai: rezultatai pasikeičia vieną kartą, kai sąrašą uždarai.

- **Tik šis** palieka vieną padalinį ar tipą.
- **Išvalyti** nuima visas varneles, tada pažymėk, ko reikia.
- Nieko nepažymėjus rodoma viskas.

Jei duomenų nepavyksta įkelti, spausk **Bandyti dar kartą**.

<ChangelogNote date="2026-12-25" title="Nauja statistika vienam ir keliems padaliniams">

Kiekviena skiltis atsako į vieną klausimą, o jos duomenis galima atsisiųsti.

</ChangelogNote>

Kiekvienos skilties antraštėje galima pasirinkti kitą vaizdą, atverti tuos pačius skaičius lentele arba
atsisiųsti paveikslą (PNG) ar duomenis (CSV).

Rodinys priklauso nuo to, kiek padalinių pasirinkta:

| Kortelė   | Keli padaliniai                                                                             | Vienas padalinys                                                                                                    |
| --------- | ------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| Apžvalga  | **Institucijos pagal padalinį**, institucijų būklė                                          | Keturi rodikliai šalia visų padalinių vidurkio ir praėjusios kadencijos, institucijos pagal tipą, institucijų būklė |
| Posėdžiai | Kuriuose padaliniuose balsavimai sutampa su studentų pozicija, ar posėdžiaujama reguliariai | Tas pats pagal institucijas                                                                                         |
| Atstovai  | Pareigybės pagal padalinį                                                                   | Atstovai ir neužimtos pareigybės kiekvienoje institucijoje                                                          |

**Klausimai pagal šabloną.** Filtre pasirinkus institucijų tipą, kuris turi [klausimų šabloną](/visak/darbotvarkes-klausimai#sablonai)
(pvz., PAK), kortelėje **Apžvalga** atsiranda to šablono diagrama. Kiekvienas kvadratas yra vienas svarstymas, o
spalva rodo sprendimą. Jei studentai balsavo kitaip, kvadratas perskirtas: viršuje sprendimas, apačioje studentų balsas. Kvadratus galima sugrupuoti pagal pareigas, procedūrą arba padalinį, o paspaudus
atveriamas pats klausimas. Užvedus pelę matyti klausimo pavadinimas ir balsai. Rodomi tik tie klausimai, kuriuos gali atverti. **Be šablono**
rodo, kiek balsuotų klausimų į diagramą nepatenka, nes jų šablono laukai neužpildyti.

<ChangelogNote date="2026-12-25" title="Statistika pagal klausimo šabloną">

Pasirinkus PAK tipą, statistikoje rodomos darbuotojų atestacijos ir konkursai.

</ChangelogNote>

**Vieno padalinio rodikliai** lyginami su praėjusia kadencija iki tos pačios dienos. Pokytį procentiniais
punktais (p. p.) rodo rodyklė ir skaičius šalia.
Žalia reiškia, kad padėtis pagerėjo, raudona – kad pablogėjo. Jei niekas nepasikeitė arba ankstesnės kadencijos
duomenų nėra, rodyklės nėra.

Ko grafikas nepasako pats, paaiškina ⓘ šalia jo pavadinimo.

Grafike **Ar posėdžiaujama reguliariai?** taško spalva rodo posėdžio formą, o eilutės gale parašyta
ilgiausia pertrauka tarp posėdžių, įskaitant laiką po paskutinio.

Balsavimų grafike padalinį galima paspausti: filtras susiaurinamas iki jo.

**Vidurkis** skaičiuojamas iš visų padalinių, todėl jį mato ir tie, kurie turi prieigą tik prie savo
padalinio. Kitų padalinių pavadinimai ir skaičiai jiems nerodomi. Vidurkio nėra, kai duomenų turi
mažiau nei penki padaliniai, kai vienas padalinys sudaro daugiau nei pusę duomenų arba kai pasirinkti
keli, bet ne visi institucijų tipai. **Praėjusi kadencija** lyginama iki tos pačios dienos, o ne visa.

**Neužpildyti balsavimai** įskaičiuojami į visų balsavimų skaičių. Todėl mažas procentas dažnai reiškia
trūkstamus duomenis, o ne nesėkmingus balsavimus. Šalia parašyta, kiek balsavimų neužpildyta, ir pateikta
nuoroda į neužpildytus posėdžius. Kai balsavimų mažiau nei dešimt, vietoj procento rodomas jų skaičius.

#### Kadencijos eiga {#kadencijos-eiga}

<ChangelogNote date="2026-12-25" title="Kadencijos eiga">

Tie patys duomenys pasakojami po žingsnį slenkant puslapį.

</ChangelogNote>

Atverk kortelę **Kadencijos eiga** ir slink žemyn arba spausk **Toliau**. Taškas visada reiškia vieną posėdį,
eilutė – padalinį arba instituciją:

1. **Pradžia** – posėdžiai atsiranda vienas po kito.
2. **Visa kadencija** – kiek jų iš viso ir kiek tai daugiau ar mažiau nei praėjusioje kadencijoje iki tos pačios dienos.
3. **Nesupildyta** – institucijos, apie kurias šiuo laikotarpiu nėra jokių žinių.
4. **Kuo baigėsi** – taško spalva rodo, ar sprendimai sutapo su studentų pozicija. Tuščiaviduriams dar trūksta
   darbotvarkės arba rezultatų. Paspaudus tašką, prie jo atsiveria to posėdžio darbotvarkė.
5. **Palyginimas** – kuo skiriasi padaliniai, o pasirinkus vieną – kaip jis atrodo šalia kitų.
6. **Ką daryti** – nuorodos į tai, ką verta užpildyti pirmiausia.

Sąraše **Sekti** (arba paspaudus pavadinimą) pasirinktas padalinys ar institucija lieka paryškinta, o prie
daugumos žingsnių parašoma, kaip sekėsi būtent jai. Pakeitus filtrą liekama tame pačiame žingsnyje.

Jei daug posėdžių neužpildyta, prie palyginimo parašoma, kad palyginti dar anksti. Kai institucijų daug,
rodomos aktyviausios, o likusias atveria mygtukas **Rodyti dar**.

Balsų suvestinė ir „Excel“ eksportas neapima privačių darbotvarkės klausimų.
Jei posėdžio darbotvarkėje yra privatus klausimas, posėdis įtraukiamas į bendrą skaičių,
o jo užpildymo būsena nerodoma.

### Būklės pokyčiai {#busenos-pokyciai}

Kortelėje **Apžvalga** grafikas **Institucijų būklė** rodo, kiek institucijų kiekvieną pasirinkto laikotarpio dieną buvo kiekvienos
būsenos. Vaizdas **Tada ir dabar** palygina pirmą ir paskutinę laikotarpio dieną. Dienos iki 2026-04-25 atkurtos iš posėdžių įrašų.
Kai laikotarpis ilgesnis nei 180 dienų ir pasirinkti tipai, rodoma viena diena per savaitę.

**Posėdis skaičiuojamas tik nuo jo įvedimo.** Vėliau užregistruotas posėdis nepadengia ankstesnių dienų. Perkėlimai, ištrinti pranešimai apie veiklą ir ankstesni institucijų nustatymai ne visada atkuriami, todėl atkurtos dienos turi paaiškinimą grafiko užuominoje.

Juosta po grafiku rodo, kiek institucijų pateko į **Reikia dėmesio** ir kiek iš jo išėjo.
Užvesk, paliesk arba pasirink dieną klaviatūros rodyklėmis, kad matytum tos dienos būsenas ir
pasirinkto intervalo pokyčius. Punktyras žymi palyginimo kadencijos pabaigą.

Praėjusios dienos išsaugomos kiekvienam padaliniui atskirai. Jei bent vieno pasirinkto padalinio dienos trūksta, grafike paliekamas tarpas ir paleidžiamas atkūrimas. Dalinis skaičius nerodomas kaip visų padalinių rezultatas. Pasirinkus konkrečius tipus ankstesnės dienos atkuriamos iš išlikusių įrašų pagal dabartinius institucijų tipus. Šiandienos būsena skaičiuojama gyvai; įprastas pakartotinis istorijos pildymas jau išsaugotų dienų nekeičia.

**Pranešimo laikotarpis baigėsi** turi atskirą grafiko dalį: šios institucijos neįtraukiamos nei į
tvarkingų institucijų skaičių, nei į **Reikia dėmesio**. Laikotarpis skaičiuojamas pagal
[bendras būklės taisykles](/visak/apzvalga#busenos).

### Atstovų aktyvumas {#aktyvumas}

<span id="atstovai"></span>

Šalia **Reikia dėmesio** esanti juosta rodo, kada dabartiniai atstovai paskutinį kartą naudojosi Mano VU SA. Grupės apima prisijungusius per 7 dienas, per 8–30 dienų, seniau ir dar nė karto neprisijungusius. Atstovas, einantis pareigas keliose pasirinktose institucijose, skaičiuojamas vieną kartą.

<DocScreenshot name="visak-atstovu-aktyvumas" alt="Atstovų aktyvumo juosta ir keturios prisijungimo grupės" />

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

**Užklausos atstovams.** Tie, kurie gali [klausti atstovų](/visak/veiklos-uzklausos#paklausti), mato
visas dar neatsakytas užklausas, o atstovai – tik jiems išsiųstas. Tokia institucija pažymėta
mėlynu laiško ženklu: **Ar vyko posėdis?** rodoma kaip mėlyna punktyrinė juosta per klausiamą
laikotarpį, o **Papildyk posėdžių įrašus** pažymi neužpildytus posėdžius. Pasirinkus ženklą matyti
išsiuntimo data, galiojimas ir gavėjų skaičius.

<ChangelogNote date="2026-10-18" title="Grupavimas pagal tipus ir užklausos laiko juostoje">

Laiko juostą galima grupuoti pagal institucijų tipus, ji seka rodiklių padalinių pasirinkimą, rodo
neatsakytas užklausas atstovams ir greičiau kraunasi atitolinus vaizdą. Išsamios eilutės pašalintos.

</ChangelogNote>

### Atstovavimo rodikliai {#atstovavimo-rodikliai}

Rodomi trys pasirinktų padalinių rodikliai:

| Rodiklis                         | Kas skaičiuojama                                                                                                                                                                                                            |
| -------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Posėdis užfiksuotas per 7 d.     | Jau įvykusių, sistemoje užregistruotų posėdžių dalis, kurių įrašas sukurtas iki posėdžio arba per 7 dienas po jo pradžios. Darbotvarkės užpildymas šiuo rodikliu nematuojamas. Neužregistruotų posėdžių sistema nežino.     |
| Užpildyti darbotvarkės klausimai | Nurodytas klausimo tipas; balsavimo klausimui užpildytas pagrindinis balsavimas, o jei jo nėra – visi balsavimai. VU valdymo organuose taip pat būtinas studentų atstovo balsas. Nebalsuojamiems klausimams balsų nereikia. |
| Įvykdytos užduotys               | Laikotarpiu sukurtų institucijos ar posėdžio užduočių dalis, kurios dabar įvykdytos. Asmeninės ir rezervacijų užduotys neįtraukiamos.                                                                                       |

**Dabartinė kadencija** matuojama nuo bendros organizacijos kadencijos pradžios iki šiandien. **Palyginimo kadencija** matuojama visa, nuo pradžios iki pabaigos imtinai. Kiekvieno rodiklio eilutėje pilnas taškas rodo dabartinę kadenciją, o tuščiaviduris – palyginimo; abu pavadinti šalia. Tikslios datos ir skaičiavimo taisyklės pateikiamos išskleidus **Kaip skaičiuojama**. Prie procentų pateikiami skaitiklis ir vardiklis. Bendri kelių padalinių procentai skaičiuojami iš unikalių įrašų, ne vidurkinant padalinių procentus.

Numatytoji palyginimo kadencija – ankstesnė baigta bendra kadencija. Sistemos nustatymus tvarkantis administratorius ją gali pakeisti [atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas). Institucijų kadencijų išimtys šio bendro palyginimo nekeičia. Jei kadencijos nėra arba pasirinkta kadencija pašalinta, palyginimas neparenkamas tyliai; rodoma trūkstamo laikotarpio žinutė. Kai nėra ką skaičiuoti, procento vietoje rodoma „—“.

Tai **retrospektyvus** skaičiavimas pagal dabar išlikusius įrašus, ne tiksli anksčiau matyto ekrano kopija. Vėliau įvestas posėdis įtraukiamas į jo datos kadenciją; vėliau užpildytas darbotvarkės klausimas ar atlikta užduotis gali pakeisti ankstesnės kadencijos skaičius. Dabartinė kadencija dar nesibaigusi, todėl jos imtis ir metų dalis skiriasi nuo visos palyginimo kadencijos.

<DocScreenshot name="visak-atstovu-rodikliai" alt="Pasirinktų padalinių dabartinės ir palyginimo kadencijų rodikliai" />

## Kas ką gali {#teises}

Puslapį atidaryti gali **kiekvienas** prisijungęs narys.

| Atsakomybė                                                                                                         | Rodikliai      | Laiko juosta                            | Atviros užduotys |
| ------------------------------------------------------------------------------------------------------------------ | -------------- | --------------------------------------- | ---------------- |
| Narys be atsakomybės, **Atstovauti studentams (-ėms) savo darinyje**                                               | –              | Viešos, savo ir susijusios institucijos | –                |
| **Redaguoti vusa.lt padalinio puslapio informaciją**                                                               | Savo padalinio | Savo padalinys pilnai, kitur – viešos   | –                |
| **Vadovauti padaliniui**, **Koordinuoti studentų (-čių) atstovus (-es) padalinyje**                                | Savo padalinio | Savo padalinys pilnai, kitur – viešos   | ✓                |
| **Matyti visas VU SA atstovavimo veiklas**, **Revizuoti VU SA veiklą**, **Pilnai administruoti ir matyti vusa.lt** | Visų padalinių | Visi padaliniai pilnai                  | ✓                |

Laiko juosta atsidaro su tais pačiais padaliniais, kurių rodikliai rodomi. Kas rodiklių nemato, tam
laiko juosta pirmą kartą atsidaro su jo institucijų padaliniais, o vėliau – su paskutiniu
pasirinkimu.
