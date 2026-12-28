---
doc_status: reviewed
title: Nustatymai
last_reviewed: 2026-12-27
tests:
  - tests/Feature/Season/SeasonTest.php
  - tests/Feature/Season/SeasonCountdownTest.php
  - tests/Feature/Season/SendSeasonGreetingTest.php
  - tests/Feature/Season/SeasonTreePictureTest.php
  - tests/Feature/Admin/Core/SeasonSettingsTest.php
  - tests/Feature/Admin/Settings/FormSettingsTest.php
  - tests/Feature/Admin/Settings/SystemPurposesSettingsTest.php
  - tests/Feature/Admin/Settings/CadenceControllerTest.php
  - tests/Feature/Admin/People/CadenceResolutionTest.php
  - tests/Feature/Admin/People/ResolveCadenceForInstitutionTest.php
  - tests/Feature/Admin/Core/AtstovavimasSettingsTest.php
  - tests/Feature/Api/Admin/RepMetricCadenceTest.php
  - tests/Feature/Admin/Core/SiteSettingsTest.php
  - tests/Feature/Admin/Core/DocumentSettingsTest.php
  - tests/Feature/Admin/Settings/KeyExpirySettingsTest.php
  - tests/Feature/Search/SearchExperienceTest.php
  - tests/Browser/SearchExperienceTest.php
  - tests/Feature/Public/PublicMeetingVisibilityTest.php
---

# Nustatymai

Skiltis **Nustatymai** (`/mano/settings`) skirta platformos formų, posėdžių, kadencijų ir kitiems
nustatymams tvarkyti. Ją gali atverti superadministratorius ir nariai, turintys nustatymų peržiūros
arba valdymo teisę. Institucijų kadencijas taip pat galima tvarkyti turint teisę redaguoti instituciją.

<DocScreenshot name="sistema-settings" alt="Platformos nustatymų puslapis su sričių kortelėmis" caption="Nustatymai suskirstyti į atskiras sritis: kadencijos, paskirtys, formos, posėdžiai, atstovavimas, dokumentai ir svetainė." href="/mano/settings" />

## Kaip tai veikia

Nustatymai suskirstyti pagal sritis. Bendri nustatymai taikomi visai platformai, o institucijos
kadencijos leidžia aprašyti konkrečios institucijos rinkimų ciklą.

## Nustatymų sritys {#sritys}

### Kadencijos {#kadencijos}

**Kadencija** – laikotarpis, kuriam renkami nariai, dažniausiai nuo liepos 1 d. iki kitų metų
birželio 30 d. Kadencijos tvarkomos adresu `/mano/settings/cadences`.

- **Bendros VU SA kadencijos** galioja visoms institucijoms. Jas kurti, keisti ir trinti gali
  superadministratorius ir narys, kurio atsakomybė turi teisę keisti nustatymus. Dvi bendros
  kadencijos negali prasidėti tą pačią dieną.
- **Institucijos kadencijos** – kai institucija renkama kitu ritmu. Jas savo padalinio institucijoms
  kuria **Vadovauti padaliniui**, **Redaguoti vusa.lt padalinio puslapio informaciją**,
  **Koordinuoti studentų (-čių) atstovus (-es) padalinyje** ir **Redaguoti savo iniciatyvų
  informaciją ir resursus**, o visų padalinių – **Pilnai administruoti ir matyti vusa.lt** bei
  superadministratorius. Kitų padalinių institucijų ir bendrų kadencijų padalinio atsakomybės keisti
  negali. Jei institucija turi bent vieną savą kadenciją, bendros jai **visai nebetaikomos**.
- Kadencijos ribą galima susieti su **posėdžiu** (pvz., rinkimų konferencija): tada jos data imama iš
  posėdžio ir pasikeičia, kai perkeliamas posėdis. Kadencija baigiasi dieną prieš ją užbaigiantį posėdį,
  todėl tas pats posėdis gali pradėti kitą.
- Tos pačios institucijos kadencijos, kaip ir bendros, **negali persidengti**. Jei perkėlus posėdį jos
  persidengtų, kadencijų datos lieka tokios, kokios buvo.
- Numatytosios pradžios ir pabaigos dienos (mėnuo ir diena) nurodomos tame pačiame puslapyje ir
  siūlomos kuriant naują kadenciją.
- Dvejus kalendorinius metus apimanti kadencija vadinama abiem metais (pvz., „2025–2026“).

Kadencijos rodomos [Laikotarpių tvarkyklėje](/visak/pareigybiu-laikotarpiai#kadencijos) ir padeda
derinti pareigybių laikotarpių datas. Pagal jas pabaigos datą siūlo ir
[Pareigybių atnaujinimo vedlys](/organizacija/pareigybiu-atnaujinimas#zingsnis-3).

### Kas gali keisti nustatymus {#autorizacija}

Nustatymus keičia superadministratorius ir nariai, kurių atsakomybė turi teisę **Nustatymai ·
redaguoti · visur** (skiltyje [Atsakomybės](/sistema/roles-ir-leidimai)). Teisė **Nustatymai ·
matyti · visur** leidžia tik peržiūrėti: puslapiai atsiveria be mygtuko „Išsaugoti“, o keisti
nieko negalima. Atskiro autorizacijos puslapio nebėra.

### Sistemos paskirtys {#sistemos-paskirtys}

<ChangelogNote date="2026-10-19" title="Sistemos paskirtys nustatymuose">

Nauja sritis nurodo, kuri atsakomybė ir kurie pareigybių tipai atlieka sistemos numatytas paskirtis.

</ChangelogNote>

Adresas: `/mano/settings/purposes`. Puslapis turi dvi dalis:

- **Atsakomybių paskirtys**: kuri atsakomybė laikoma _studentų atstovavimu_, _studentų atstovų
  koordinavimu_, _narių registracija_ ir _rezervacijų administravimu_. Pagal jas sistema randa žmones – kam siųsti užduotis,
  registracijas ir pranešimus. Viena atsakomybė gali atlikti tik vieną paskirtį. Kaip tai veikia,
  aprašyta [Atsakomybėse](/pagrindai/atsakomybes#paskirtys).
- **Viešieji kontaktai**: kurie pareigybių tipai rodomi kaip _Koordinatoriai_ ir _Kuratoriai_
  padalinių kontaktų puslapiuose. Mentoriai yra kuratoriai, kuruojantys
  [anglų kalba](/organizacija/pareigybes#kuravimo-kalba), todėl atskiro tipo jiems nereikia. Nuorodos (`/kontaktai/koordinatoriai` ir kt.)
  nesikeičia. Kol tipas nepasirinktas, naudojamas tipas su ta pačia nuoroda.

Čia pat pasirenkamas **valdybos institucijų tipas**. Padalinio, turinčio aktyvią šio tipo ar jo potipio
instituciją, kontaktuose atsiranda kortelė _Valdyba_ (`/kontaktai/valdyba`) su jos nariais ir nuoroda į
atskirą valdybos puslapį. Šio institucijų tipo ištrinti negalima.

<ChangelogNote date="2026-12-25" title="Valdyba padalinio kontaktuose">

Valdybos nariai rodomi padalinio kontaktų puslapyje, šalia koordinatorių ir kuratorių.

</ChangelogNote>

Pareigybės tipo lauke pasirinkimų galima ieškoti įvedus tekstą.

Paskirtį atliekančios atsakomybės ar kontaktuose naudojamo tipo ištrinti negalima.

### Formų nustatymai {#formos}

Adresas: `/mano/settings/forms`. Čia nurodomos pagrindinės platformos registracijos anketos (bet kurią jų galima palikti „Nepasirinkta (išjungta)“):

- **Narių registracijos forma**: forma, kuria viešai registruojasi nauji VU SA nariai.
- **Kas gauna registracijas**: registracijas gauna ir mato _narių registracijos_ paskirtį turinčios
  atsakomybės pareigybės savo padalinyje. Puslapyje matyti, kuriuose padaliniuose registracijų
  niekas negauna.
- **Studentų atstovų registracijos forma**: forma, kuria studentai registruojasi tapti atstovais VU organuose.
- **Institucijų tipai atstovų registracijai**: institucijų tipai, kuriems leidžiama registruotis kaip
  studentų atstovui.

### Posėdžių nustatymai {#posedziai}

Adresas: `/mano/settings/meetings`. Čia nustatomas posėdžių atvaizdavimas ir viešumas:

- **Viešų posėdžių institucijų tipai**: institucijų tipai, kurių posėdžių puslapiai yra viešai
  prieinami ir indeksuojami viešojoje paieškoje.

### Atstovavimo nustatymai {#atstovavimas}

**Palyginimo kadencija** nustato, su kuria visa baigta bendra kadencija lyginami [padalinių rodikliai](/visak/padaliniai#atstovavimo-rodikliai). Automatinė parinktis naudoja ankstesnę kadenciją. Nustatymą keičia tik sistemos nustatymus tvarkantys nariai; vien peržiūros teisės neužtenka. Parinktyje matyti kadencijos datos. Institucijų kadencijų išimtys šio palyginimo nekeičia.

**Kurie organai skaičiuojami rodikliuose** nustato, kurių organų institucijos ir atstovai
įtraukiami į [padalinių rodiklius](/visak/padaliniai#skaiciuojamos-institucijos): VU organai,
VU SA organai, nacionaliniai ar tarptautiniai. Pagal nutylėjimą pažymėti tik VU organai; bent vienas
turi likti pažymėtas. Posėdžių laiko juostoje visos institucijos rodomos nepriklausomai nuo šio
pasirinkimo. Pakeitimas taikomas iš karto; jau išsaugotos praėjusių dienų būklės istorijos jis nekeičia.

Adresas: `/mano/settings/atstovavimas`. **Studentų atstovų organų šakninis tipas** ir jo potipiai
nurodo, pagal kurį institucijų tipą sudaromas viešas puslapis **Studentų atstovai** (`/kontaktai/studentu-atstovai`) ir kurioms institucijoms kontaktų paieškoje (`/kontaktai`) rodomos studentų atstovų kortelės vietoje standartinių.
Palikus „Nepasirinkta (išjungta)“, puslapis **Studentų atstovai** bus tuščias, o kontaktų paieškoje bus rodomos tik standartinės institucijų kortelės. Atstovavimo rodiklius lemia aukščiau pažymėti organai,
o ne šis tipas.

**Tipai, rodomi po vieną instituciją** – kuriems šakninio tipo potipiams [**ViSAK → Stebėsena → Statistika**](app:/mano/dashboard/atstovavimas/statistika)
skiria atskirą grafiką su kvadratėliu kiekvienai institucijai (pvz., SPK). Kitų tipų institucijos
sumuojamos: vienas kvadratėlis padalinio ir tipo sankirtoje.

**Tipai, kuruojantys studijų programas** – kurių tipų ir jų potipių institucijoms (pvz., SPK) galima nurodyti
[studijų programas](/organizacija/studiju-programos#komitetai).

### Dokumentų nustatymai {#dokumentai}

Adresas: `/mano/settings/documents`. Čia pažymimi **svarbūs dokumentų turinio tipai**. Šie tipai tiesiogiai veikia dviejose vietose:

- **Viešojoje dokumentų paieškoje**: jie siūlomi kaip greitieji filtrai, padedantys
  atsirinkti svarbiausius dokumentus (pvz., įstatus, darbo reglamentus). Vienodai aktualūs
  šių tipų rezultatai rodomi aukščiau. Be paieškos frazės bendras sąrašas rodomas nuo naujausių.
- **Vidiniame dokumentų sąraše** (`/mano/documents`): jie siūlomi kaip greitojo filtravimo parinktys.

#### Svarbiausi dokumentai {#svarbiausi-dokumentai}

Tame pačiame puslapyje pridedami dokumentai, kuriuos viešoji paieška rodo atskiroje skiltyje
**Svarbiausi dokumentai**, virš bendro sąrašo ir jo nekartodama. Dokumentas pakeičiamas paspaudus jo
pavadinimą, o tvarka keičiama rodyklėmis. Prie kiekvieno nustatoma, kada jį rodyti:

- **Rodyti ieškant** – įrašyk frazes, atskirtas kableliais, pvz., **VU SA įstatai**. Dokumentas rodomas, kai
  frazėje yra visi įvesti žodžiai: jį randa **įstat**, **įstatų** ar **SA įstatus**, bet ne **pakeisti įstatai** –
  tokiai užklausai pridėk atskirą frazę. Žodžių formos atpažįstamos automatiškai. Be frazių dokumentas
  ieškant nerodomas.
- **Rodyti ir tuščioje paieškoje** – dokumentas rodomas, kol nieko neįvesta. Naujiems dokumentams tai pažymėta.
- **Laikinai išjungti** – paslepia dokumentą jo neištrinant.

Lankytojo pasirinkti filtrai galioja ir šiems dokumentams, o neaktyvūs ar pašalinti dokumentai nerodomi.
Kaip rikiuojamas bendras sąrašas, aprašyta [viešoje dokumentų paieškoje](/visak/dokumentai#viesa-paieska).
Rikiuojant **Seniausi pirmi** svarbiausi dokumentai nerodomi, o rikiuojant pagal datą svarbūs tipai
pirmenybės neturi.

### Svetainės nustatymai {#svetaine}

Adresas: `/mano/settings/site`. Čia nurodomi privatumo politikos puslapiai lietuvių ir anglų kalbomis.
Puslapių pasirinkimo laukas ne superadministratoriams rodo tik jų pačių padalinio puslapius.

### Žiemos sezonas {#ziemos-sezonas}

Sezono nustatymuose galima įjungti žiemos papuošimus ir pasirinkti sezono pradžią, eglutės uždarymo bei sezono pabaigos datas. Taip pat nustatomas laikas papuošimui pataisyti ir pertrauka prieš jį perkabinant. Pradžioje savaitę iki sezono pradžios rodomas atgalinis skaičiavimas.

Jei pasirinkta vasario 29 d., nekeliamaisiais metais naudojama vasario 28 d.

#### Kalėdinis sveikinimas {#kaledinis-sveikinimas}

<ChangelogNote date="2026-12-19" title="Kalėdinis sveikinimas su eglute">

Studentų atstovams ir visiems koordinatoriams galima išsiųsti sveikinimą su eglutės paveikslėliu.

</ChangelogNote>

Sveikinimas siunčiamas rankiniu būdu, kol eglutė dar neuždaryta. Jį gauna visi, kas šiuo metu eina
studentų atstovo ar koordinatoriaus pareigas. Koordinatoriais laikomi visi, kurių pareigybės tipas yra
„Koordinatorius (-ė)“ arba jo potipis, todėl sveikinimą gauna ir padalinių bei iniciatyvų vadovai ir
administratoriai. Kas nutildė pranešimus arba atsisakė šio laiško, sveikinimą mato tik varpelyje.

Laiške be autorių vardų cituojami trys daugiausia širdelių surinkę eglutės sveikinimai ir parašoma, kiek dar jų yra. Superadministratoriaus
paslėpti sveikinimai į laišką nepatenka.

1. Superadministratorius kompiuteryje atveria `/mano/eglute`, spaudžia **Paveikslėlis laiškui**, peržiūri
   paveikslėlį ir spaudžia **Išsaugoti**. Paveikslėlis tinka vieną parą.
2. Serverio administratorius [išsiunčia sveikinimą](/sistema/serverio-darbai#kaledinis-sveikinimas).

## Veiksmai

1. Atverk **Nustatymai** ir pasirink reikiamą sritį.
2. Pakeisk laukų reikšmes ir paspausk **Išsaugoti**.
3. Jei forma rodo klaidas, pataisyk nurodytus laukus ir išsaugok dar kartą.

### Raktų galiojimas {#raktai}

<ChangelogNote date="2026-12-27" title="Raktų galiojimas">

Superadministratorius nurodo, iki kada galioja Microsoft ir kiti prieigos raktai, o sistema įspėja prieš
jiems pasibaigiant.

</ChangelogNote>

Adresas: `/mano/settings/keys`. Kortelę ir puslapį mato tik superadministratorius. Čia saugomos tik datos
ir pavadinimai, pačių raktų įrašyti nereikia.

- **Microsoft prisijungimas** ir **SharePoint** rodomi visada. Jų datas rasi Entra administravimo
  centre, programos skiltyje _Certificates & secrets_.
- **Kiti raktai** – savo sąrašas. Kiekvienam nurodomas pavadinimas ir data, iki kada raktas galioja.

Kada įspėjama, aprašyta [Sistemos būsenoje](/sistema/sistemos-busena#raktu-galiojimas).

Naują raktą įrašo serverio administratorius, žr. [Serverio darbai](/sistema/serverio-darbai#raktai). Po to čia įrašyk naują datą
ir paspausk **Išsaugoti**.

## Kas ką gali {#teises}

| Veiksmas                                                                                   | Padalinio administratoriai | Revizoriai ir vusa.lt administratoriai                      | Superadministratorius |
| ------------------------------------------------------------------------------------------ | -------------------------- | ----------------------------------------------------------- | --------------------- |
| Peržiūrėti nustatymų puslapius                                                             | –                          | ✓                                                           | ✓                     |
| Keisti formų, posėdžių, dokumentų, atstovavimo, svetainės nustatymus ir sistemos paskirtis | –                          | –                                                           | ✓                     |
| Matyti ir keisti raktų galiojimo datas                                                     | –                          | –                                                           | ✓                     |
| Kurti ir keisti bendras VU SA kadencijas                                                   | –                          | –                                                           | ✓                     |
| Kurti ir keisti institucijų kadencijas                                                     | ✓, savo padalinyje         | **Pilnai administruoti ir matyti vusa.lt** – visų padalinių | ✓                     |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“, „Redaguoti savo iniciatyvų informaciją ir resursus“.
- **Revizoriai ir vusa.lt administratoriai**: „Revizuoti VU SA veiklą“, „Pilnai administruoti ir matyti vusa.lt“.

Nustatymus ir bendras kadencijas taip pat gali keisti narys, kurio atsakomybei atskirai suteikta
teisė **Nustatymai · redaguoti · visur**. Raktų galiojimo datoms jos nepakanka.

Superadministratorius gali tvarkyti visus nustatymus. Institucijų kadencijoms kurti pakanka
teisės redaguoti instituciją. Vien teisės keisti nustatymus tam nepakanka.

## Pranešimai ir automatizavimas {#pranesimai}

- **Navigacijos atnaujinimas**: pakeitus formų nustatymus, sistema išvalo visų naudotojų navigacijos
  talpyklą, kad nuorodos į registracijos formas kairėje juostoje atsinaujintų.
- **Paieškos atnaujinimas**: pakeitus viešų posėdžių tipus, foninė užduotis atnaujina
  viešųjų posėdžių ir institucijų paieškos indeksus.
- **Susietų posėdžių sinchronizavimas**: pakeitus su kadencija susieto posėdžio laiką, automatiškai
  perskaičiuojamos ir atnaujinamos su juo susietos kadencijos datos.
