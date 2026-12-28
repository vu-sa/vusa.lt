---
doc_status: reviewed
title: Rezervacijos
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Responsibilities/ReservationHandlingTest.php
  - tests/Feature/Tasks/Subscribers/ApprovalTaskSubscriberTest.php
  - tests/Feature/Admin/Reservations/ReservationControllerTest.php
  - tests/Feature/Admin/Reservations/ReservationMergeTest.php
  - tests/Feature/Admin/Reservations/ReservationCartTest.php
  - tests/Feature/Admin/Reservations/ResourceReservationTest.php
  - tests/Feature/Admin/Reservations/ReservationResourceConcurrencyTest.php
  - tests/Feature/Admin/Dashboard/ReservationsDashboardTest.php
  - tests/Feature/Approvals/ApprovalServiceTest.php
  - tests/Feature/Approvals/ApprovalControllerTest.php
  - tests/Feature/Tasks/Subscribers/ReservationTaskSubscriberTest.php
  - resources/js/Components/Reservations/__tests__/ReservationCart.component.test.ts
  - resources/js/Components/Reservations/__tests__/ReservationDecisionDialog.component.test.ts
  - resources/js/Components/Reservations/__tests__/ReservationResourceList.component.test.ts
  - resources/js/Components/Reservations/__tests__/ReservationStateSummary.component.test.ts
  - resources/js/Pages/Admin/Dashboard/__tests__/ShowReservations.component.test.ts
  - resources/js/Pages/Admin/Reservations/__tests__/ShowReservation.component.test.ts
  - resources/js/Utils/__tests__/ReservationStatus.test.ts
  - tests/Browser/ReservationPagesTest.php
---

# Rezervacijos

Rezervacija yra užklausa pasiskolinti vieną ar kelis išteklius tam tikram laikotarpiui. Ją sudaro:

- pavadinimas;
- aprašymas;
- laikotarpis (nuo atsiėmimo iki grąžinimo);
- teikėjai;
- rezervuojamų išteklių sąrašas su kiekiais.

Rezervacijų sąrašas pasiekiamas adresu `/mano/reservations`, o kiekviena rezervacija turi savo
puslapį `/mano/reservations/{id}`.

## Susitarimai {#susitarimai}

Šie susitarimai yra organizaciniai: sistema jų neužtikrina, bet valdytojai jų laikosi.

### Rezervacijos atlikimas

- Daiktai rezervuojami likus **bent 7 darbo dienoms** iki renginio ar mokymų.
- Pavadinime nurodomas tikslus renginio ar mokymų pavadinimas.
- Aprašyme nurodoma, kam skirti daiktai, kada planuojama juos atsiimti ir kas atsiims.
- Laikotarpis – nuo atsiėmimo iki grąžinimo.
- Daiktai iš kelių padalinių (VU SA CB, VU SA P, studentų iniciatyvų) renkami į vieną rezervaciją.
  Atskirų kurti nereikia.
- Pateikdamas rezervaciją patvirtini, kad visiškai atsakai už daiktų grąžinimą sutartu laiku, jų
  būklę ir žalos atlyginimą, jei ji padaryta. Perdavimo akto pasirašyti nebereikia, nes jis
  skaitmenizuotas.

### Rezervacijos administravimas

- Valdytojas užklausą patvirtina arba atmeta per **1–2 darbo dienas**.
- Komentaruose valdytojas nurodo, kada daiktas bus paruoštas atsiimti, ir daiktą perduosiančio
  žmogaus kontaktus.
- Atmesdamas valdytojas visada nurodo priežastį.

## Kaip tai veikia

### Krepšelis

Rezervacija pradedama nuo **krepšelio**. Skiltyje **Rezervacijos → Ištekliai** prie išteklio
spausk „Pridėti“, ir jis patenka į tavo krepšelį. Krepšelis:

- priklauso tik tau;
- **išsaugomas serveryje**, todėl jį matai ir kitame įrenginyje;
- ištrinamas automatiškai, jei jo nekeitei **14 dienų**;
- **nerezervuoja daiktų**. Kol renkiesi, tuos pačius daiktus gali užsirezervuoti kiti.

Išteklių sąraše ir išteklio puslapyje pradėtos rezervacijos krepšelio juosta iš karto matoma apačioje, net jei daiktų dar nėra. Joje galima peržiūrėti krepšelį, o pridėjus daiktą – tęsti rezervaciją.

Pakeitus laiką, pasirinkti ištekliai neišvalomi. Kiekis dar kartą tikrinamas pateikiant, net jei du
žmonės pateikia vienu metu.

Jei kas nors pateikia rezervaciją, dėl kurios tavo krepšelyje pasirinkto kiekio tuo laikotarpiu
nebeužtenka, gauni pranešimą. Krepšelyje tada matysi, kiek dar laisva, ir galėsi sumažinti kiekį
arba pakeisti laiką.

### Pateikimas

<DocScreenshot name="reservation-form" alt="Rezervacijos pateikimo forma su pavadinimu, laikotarpiu ir krepšelio ištekliais" caption="Pateikimas: krepšelio ištekliai, laikotarpis ir rezervacijos aprašymas." href="/mano/reservations/create" />

Pateikiant krepšelį (`/mano/reservations/create` → „Pateikti“) sistema:

1. **Dar kartą patikrina užimtumą**. Jei kiekio nebeužtenka, rezervacija nesukuriama,
   o krepšelis lieka nepakeistas.
2. Sukuria rezervaciją ir kiekvienam ištekliui priskiria būseną **pateikta**. Visi ištekliai gauna
   rezervacijos laikotarpį.
3. Tave pažymi rezervacijos teikėju ir ištrina tavo krepšelį.
4. Kiekvienam ištekliui paprašo patvirtinimo: jo padalinio valdytojai gauna pranešimą ir užduotį.

::: tip Viena rezervacija – daug padalinių
Toje pačioje rezervacijoje gali būti išteklių iš kelių padalinių. Kiekvieną išteklių tvirtina
**jo** padalinio valdytojai, nepriklausomai nuo kitų, todėl rezervacijos būsena gali būti
„Mišri“.
:::

### Užimtumas

Išteklio kiekis laikomas užimtu, kol jo rezervacija yra būsenos **pateikta**, **rezervuota** arba
**paskolinta**. Tai reiškia, kad dar nepatvirtinta užklausa jau „laiko“ daiktus. Rodomas laisvas
kiekis visada skaičiuojamas pasirinktam laikotarpiui. Viena rezervacija gali prasidėti tą pačią minutę, kai baigiasi kita. Plačiau – [Ištekliai](/rezervacijos/istekliai#uzimtumas).

### Rezervacijos būsenos {#busenos}

Būseną turi kiekvienas rezervacijos išteklius. Rezervacijos būsena sąraše yra jos išteklių būsenų
suvestinė.

| Būsena         | Reikšmė                                                               | Kas toliau                                                                                         |
| -------------- | --------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| **pateikta**   | Užklausa pateikta, laukiama valdytojo sprendimo.                      | Valdytojas **tvirtina** → rezervuota, arba **atmeta** → atmesta. Teikėjas gali **atšaukti**.       |
| **rezervuota** | Valdytojas patvirtino, daiktas laukia atsiėmimo.                      | Valdytojas **išduoda** arba teikėjas pažymi, kad pasiėmė → paskolinta. Teikėjas gali **atšaukti**. |
| **paskolinta** | Daiktas atiduotas teikėjui.                                           | Valdytojas pažymi **grąžinta**.                                                                    |
| **grąžinta**   | Daiktas grąžintas, užfiksuotas grąžinimo laikas.                      | Galutinė būsena.                                                                                   |
| **atmesta**    | Valdytojas atmetė užklausą. Priežastis – pastabose arba komentaruose. | Galutinė būsena.                                                                                   |
| **atšaukta**   | Teikėjas atšaukė užklausą iki atsiėmimo.                              | Galutinė būsena.                                                                                   |

## Veiksmai

Rezervacijos neturi šiukšliadėžės. **Atšaukti** ir **Ištrinti** yra skirtingi veiksmai: ištrynus įrašas
pašalinamas visam laikui.

### Rezervacijų sujungimas {#sujungimas}

<ChangelogNote date="2026-12-03" title="Rezervacijų sujungimas">

Kelias rezervacijas galima sujungti į vieną.

</ChangelogNote>

Išteklių datos, kiekiai, būsenos, sprendimai ir komentarai perkeliami į paliekamą rezervaciją. Senos nuorodos ją atvers žmonėms, kurie turi teisę ją matyti.

1. Rezervacijų sąraše pažymėk įrašus ir apačioje atsiradusioje juostoje spausk **Sujungti**. Mygtukas rodomas, kai pažymėtus įrašus galima sujungti.
2. Jei pažymėjai vieną, paliekamos rezervacijos ieškok pagal pavadinimą. Jei kelis, pasirink paliekamą įrašą. Patikrink, kurie teikėjai gaus prieigą prie sujungtos informacijos. Teikėjai, kurių paskyros ištrintos, taip pat išlieka ir pažymėti „paskyra ištrinta“. Jei reikia, pakeisk aprašymą.
3. Patvirtink sujungimą. Paliekamas pasirinkto įrašo pavadinimas, o kiti pasirinkti įrašai pašalinami.

Sujungti galima, kai gali peržiūrėti visus pasirinktus įrašus, keisti paliekamą rezervaciją ir ištrinti kitas. Rezervacijos teikėjas gali ištrinti savo įrašą, kol visi jo ištekliai dar laukia pirmojo sprendimo.

### Rezervacijų sąrašas ir filtrai

<DocScreenshot name="reservations-index" alt="Rezervacijų sąrašas su greitaisiais filtrais ir būsenomis" caption="Rezervacijų sąrašas: galima filtruoti pagal būseną, vėlavimą arba perjungti tarp savo ir administruojamų rezervacijų." href="/mano/reservations" />

Rezervacijų sąraše (`/mano/reservations`) pateikiama visų pasiekiamų rezervacijų suvestinė. Greitieji filtrai viršuje leidžia vienu paspaudimu atsirinkti:

- **Laukia sprendimo** – pateiktos rezervacijos, kuriose yra tavo administruojamų daiktų.
- **Mano rezervacijos** – rezervacijos, kurių teikėjas esi tu (rodoma, jei turi teisę matyti ir kitų rezervacijas).
- **Administruoju** – visos rezervacijos, kuriose yra bent vienas tavo padalinio išteklius.

Šoniniuose filtruose galima papildomai filtruoti pagal konkrečią būseną arba pasirinkti **Terminas pasibaigęs** – taip randamos visos neužbaigtos rezervacijos, kurių laikas jau praėjo.

### Rezervacijos puslapis {#rezervacijos-puslapis}

<ChangelogNote date="2026-12-25" title="Ištekliai pagal kitą žingsnį">

Vietoj eigos juostos prie kiekvieno ištekliaus rodoma viena visos rezervacijos eiga, o ištekliai sugrupuoti pagal tai, ko jie laukia.

</ChangelogNote>

<ChangelogNote date="2026-12-01" title="Atnaujintas rezervacijos puslapis">

Aprašymas rodomas tiesiai puslapyje virš išteklių, ištekliai grupuojami pagal padalinį su atsakingais žmonėmis ir 4 žingsnių eigos juosta, o dalyvių kontaktai ir laikotarpis pateikiami šoniniame skydelyje **Informacija**.

</ChangelogNote>

Rezervacijos puslapyje (`/mano/reservations/{id}`) svarbiausia informacija pateikiama viename vaizde:

- **Aprašymas** – kam reikia išteklių, parašyta iškart po pavadinimu.
- **Rezervacijos eiga** – virš išteklių matyti keturi žingsniai (pateikta → rezervuota → paskolinta → grąžinta) ir kiek išteklių yra prie kiekvieno. Atmesti ir atšaukti ištekliai suskaičiuojami atskirai.
- **Ištekliai pagal padalinį** – kiekvieno padalinio viršuje vieną kartą rodomi **Atsakingi**. Užvedus pelę ar paspaudus vardą, matyti el. paštas ir telefono numeris.
- **Ištekliai pagal kitą žingsnį** – padalinio ištekliai sugrupuoti pagal tai, ko laukia, pvz., **Laukia patvirtinimo**, **Paruošta atsiimti**, **Paskolinta**, o šalia parašyta atsiėmimo ar grąžinimo data. Atskiras laikotarpis rodomas tik tada, kai jis skiriasi nuo visos rezervacijos laikotarpio.
- **Veiksmai** – prie kiekvieno ištekliaus matyti vienas mygtukas, pvz., **Tvirtinti**, o kiti veiksmai yra meniu „…“. Kai tą patį veiksmą galima atlikti su keliais ištekliais iš karto, bendras mygtukas su jų skaičiumi rodomas prie žingsnio.
- **Pažymėti** – kai padalinys turi bent du išteklius, dėl kurių gali spręsti, juos galima pažymėti ir apačioje pasirinkti bendrą veiksmą. Siūlomi tik tie veiksmai, kurie tinka visiems pažymėtiems ištekliams.
- **Nuotrauka** – paspaudus ištekliaus nuotrauką, ji atsiveria didelė, o rodyklėmis galima peržiūrėti ir kitų išteklių nuotraukas.
- **Informacija** – šoniniame skydelyje rodomas bendras laikotarpis, pateikimo data ir **Rezervacijos dalyviai** su el. paštu bei telefono numeriu. Išteklių pridėjimas ar redagavimas ir dalyvių pridėjimas atveriami šoniniame lange.
- **Įspėjimai** – jei rezervacijos laikas pasibaigęs, o dalis išteklių neuždaryti, puslapio viršuje rodomas vienas bendras vėlavimo pranešimas.

### Valdytojo sprendimai

<ChangelogNote date="2026-12-25" title="Paskolinimą gali pažymėti ir teikėjas">

Pasiėmus patvirtintą išteklių, nebereikia laukti, kol jį paskolintu pažymės valdytojas.

</ChangelogNote>

<DocScreenshot name="reservation-decisions" alt="Rezervacijos puslapis: kiekvienas išteklius su savo būsena ir kitu veiksmu – Grąžinta, Išduoti, Tvirtinti" caption="Kiekvienas rezervacijos išteklius turi savo būseną ir savo kitą veiksmą." />

Rezervacijos puslapyje ir apžvalgoje prie kiekvieno išteklio valdytojas mato vieną mygtuką – kitą
leistiną veiksmą: **Tvirtinti** (pateikta), **Išduoti** (rezervuota) arba **Grąžinta** (paskolinta).
**Atmesti**, atšaukti, redaguoti ir pašalinti galima per meniu **⋯** šalia. Veiksmus galima atlikti
ir su keliais pasirinktais ištekliais iš karto.

- **Pasiėmei pats.** Rezervacijos dalyviai patvirtintą išteklių gali patys pažymėti mygtuku **Pažymėti kaip
  paskolintą**. Grąžinimą patvirtina valdytojas; jis gali ir atšaukti klaidingą žymėjimą. Istorijoje matyti, kas pažymėjo.
- **Kai laikas jau pasibaigė.** Neišduotų išteklių tvirtinti ar išduoti nebesiūloma. Nepatvirtintą
  užklausą galima **Atmesti** (jos tvirtinimo užduotis [atšaukiama](/mano/uzduotys#atsauktos) naktį), o patvirtintą, bet neatsiimtą išteklių – pažymėti **Neatsiėmė** (jis
  atšaukiamas). Jei išteklius vis dėlto buvo paimtas ir grąžintas, meniu **⋯** pasirink **Grąžinta**.
- **Dalinis patvirtinimas.** Kai rezervacijoje yra keli daiktai arba daiktai iš kelių padalinių, kiekvieno padalinio administratorius sprendžia dėl savų daiktų nepriklausomai nuo kitų (nepatvirtinti daiktai lieka laukti sprendimo, o rezervacijos būsena tampa „Mišri“).
- **Jau pakeisti daiktai.** Jei kol buvo atvertas puslapis kažkas jau pakeitė daikto būseną, tavo sprendimas tam daiktui
  nepritaikomas ir parodomas pranešimas. Įkelk puslapį iš naujo ir pasitikrink.
- **Pastabos.** Prie kiekvieno sprendimo galima parašyti pastabą. Atmetant ji tampa priežastimi,
  kurią mato teikėjas.
- **Užbaigti.** Iš karto perkelia išteklius į būseną „grąžinta“, praleisdamas likusius žingsnius.
  Kiekvienas praleistas žingsnis vis tiek įrašomas į istoriją.
- **Atšaukti paskutinį veiksmą.** Jei suklydai, išteklius grąžinamas viena būsena atgal:
  rezervuota → pateikta, paskolinta → rezervuota, grąžinta → paskolinta. Atšauktas patvirtinimas lieka
  istorijoje su tavo nurodyta priežastimi. Grąžinimo atšaukti nepavyks, jei daiktą tam laikui jau
  rezervavo kiti ir laisvo kiekio nebeužtenka.

::: tip Išteklių filtravimas rezervacijos puslapyje
Jei rezervacijoje yra daiktų iš kelių padalinių, rezervacijos puslapyje (`/mano/reservations/{id}`)
atsiranda padalinio pasirinkimo filtras. Taip administratorius gali matyti tik savo padalinio daiktus
ir netrukdomas atlikti sprendimus.
:::

### Teikėjo veiksmai

- **Atšaukti** išteklių ar visą rezervaciją, kol daiktas neišduotas (būsena „pateikta“ arba
  „rezervuota“).
- **Pridėti išteklių** prie jau sukurtos rezervacijos. Išteklį, jo kiekį ar laiką galima keisti tik būsenoje **pateikta**. Patvirtintą išteklį pirmiausia reikia grąžinti į pateiktą būseną (tai gali išteklio administratorius)
  arba atšaukti ir pateikti iš naujo. Norėdamas vienam
  daiktui nustatyti kitą skolinimosi laiką nei visai rezervacijai, pridėk jį jau sukūręs rezervaciją.
- **Pridėti kitus teikėjus.** Narį randi įvesdamas bent dvi vardo raides. Pridėti naudotojai gauna pranešimą ir tampa lygiaverčiais teikėjais:
  mato rezervaciją, gali ją keisti ir atšaukti.
- **Ištrinti** rezervaciją – ją ištrinti gali jos teikėjas, kol nė vienas jos daiktas dar nepatvirtintas (vėliau ją ištrinti gali tik rezervacijų administratorius). Rezervacija ištrinama **iškart ir visam laikui**
  (ji nepatenka į šiukšliadėžę). Kartu atlaisvinami visi joje buvę ištekliai ir pašalinami su ja susiję komentarai bei užduotys.

Pačios rezervacijos (pavadinimo, laikotarpio) po pateikimo tiesiogiai redaguoti negalima. Keičiami
tik jos ištekliai.

Keičiant ar pridedant išteklių tikrinamas laisvas kiekis pasirinktu laikotarpiu. Jei jo neužtenka,
pakeitimai neišsaugomi ir forma parodo klaidą. Galima rezervuoti ir kitų padalinių išteklius.

## Kas ką gali {#teises}

Čia svarbios rezervacijos **teikėjo** ir
[išteklių administravimo](/rezervacijos/#istekliu-administratorius) teisės.

| Veiksmas                                        | Bet kuris narys | Teikėjas                                | Išteklių administratoriai           | Visų rezervacijų administratoriai |
| ----------------------------------------------- | --------------- | --------------------------------------- | ----------------------------------- | --------------------------------- |
| Sukurti rezervaciją                             | ✓               | ✓                                       | ✓                                   | ✓                                 |
| Matyti rezervaciją                              | –               | ✓                                       | ✓, savo padalinio daiktų ar teikėjų | ✓, visų padalinių                 |
| Pridėti ar keisti išteklius, pridėti teikėjų    | –               | ✓                                       | ✓, savo padalinio                   | ✓, visų padalinių                 |
| Atšaukti išteklių (kol neišduotas)              | –               | ✓                                       | –                                   | –                                 |
| Tvirtinti, atmesti, išduoti, grąžinti, užbaigti | –               | –                                       | ✓, tik savo padalinio daiktus       | ✓, visų padalinių daiktus         |
| Atšaukti paskutinį veiksmą                      | –               | –                                       | ✓, tik savo padalinio daiktus       | ✓, visų padalinių daiktus         |
| Ištrinti rezervaciją                            | –               | ✓, kol nė vienas daiktas nepatvirtintas | ✓, savo padalinio                   | ✓, visų padalinių                 |

Šias atsakomybes turi:

- **Išteklių administratoriai**: „Administruoti padalinio rezervacijas ir resursus“, „Vadovauti padaliniui“, „Redaguoti savo iniciatyvų informaciją ir resursus“.
- **Visų rezervacijų administratoriai**: „Valdyti VU SA rezervacijos sistemą“, „Pilnai administruoti ir matyti vusa.lt“.

**Revizuoti VU SA veiklą** leidžia peržiūrėti visų padalinių rezervacijas (be redagavimo ir
sprendimų).

Užbaigiant kelis pasirinktus išteklius vienu veiksmu, visų jų būsenos išlieka, jei bent vieno ištekliaus
negalima atverti dėl teisių.

Teikėjai savo rezervaciją mato visada. Kiti ją mato pagal padalinio teises: rezervacija priklauso
jos daiktų padaliniams ir padaliniams, kuriuose teikėjai šiuo metu eina (ar netrukus pradės eiti)
pareigas. Padalinio, kuriame teikėjas pareigas ėjo tik anksčiau, administratoriai jos nebemato.

::: warning Tik savo padalinio daiktai
Tvirtinimo teisė tikrinama pagal **daikto** padalinį. MIF administratorius mato rezervaciją, kurioje
yra MIF daiktas, bet tos pačios rezervacijos FSF daikto tvirtinti negali. Sąraše jis pažymėtas
„Šis išteklius priklauso padaliniui … – jo tvirtinti negali“.
:::

::: info Niekas negauna pranešimų?
Pranešimus ir peržiūros užduotis gauna dabartiniai pareigybių nariai, kurių atsakomybė atlieka
**Rezervacijų administravimo** paskirtį tam padaliniui. Vien plačių administravimo teisių tam
neužtenka. Patikrink paskirtį [Sistemos paskirtyse](/sistema/nustatymai#sistemos-paskirtys),
atsakomybės apimtį ir pareigas einančių žmonių datas. Sprendimams vis tiek reikia išteklių
administravimo teisių.
:::

### Dabartiniai kontaktai ir istorija {#kontaktai-ir-istorija}

Išteklio puslapyje rodomi **Dabartiniai administratoriai**, o rezervacijos puslapyje prie kiekvieno padalinio išteklių grupės – **Atsakingi**.
Jie parenkami pagal dabartinę atsakomybę, todėl kontaktai atsinaujina ir senose rezervacijose.
**Rezervacijos dalyviai** yra užsakymą pateikę ar prie jo pridėti žmonės.

**Sprendimų istorija** prie daikto išlaiko, kas ir kada priėmė sprendimą, net jei tas žmogus jau
nebeadministruoja išteklių. Pasikeitus pareigoms, nebaigtos peržiūros ir jų priminimai tenka
naujiems atsakingiems žmonėms; atliktų užduočių ir sprendimų autoriai nekeičiami. Jei atsakingo
žmogaus nėra, peržiūra lieka laukti, kol pareigybė bus užpildyta.

<ChangelogNote date="2026-10-25" title="Rezervacijų administravimo atsakomybė">

Dabartiniai kontaktai, peržiūros užduotys ir pranešimai remiasi viena paskirtimi. Sprendimų istorija
lieka susieta su žmonėmis, kurie tuos sprendimus priėmė.

</ChangelogNote>

## Pranešimai ir automatizavimas {#pranesimai}

| Kada                                                   | Kas gauna                                                          | Ką                                                                                              |
| ------------------------------------------------------ | ------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------- |
| Pateikiama rezervacija arba pridedamas išteklius       | Rezervacijų administravimo paskirtį tam padaliniui turintys žmonės | Pranešimą „laukia patvirtinimo“ ir **tvirtinimo užduotį**                                       |
| Pasikeičia išteklio būsena                             | Visi teikėjai, išskyrus pakeitusįjį                                | Pranešimą su nauja būsena. Jei ištekliaus laikas pasibaigė daugiau nei prieš 14 d., nepranešama |
| Išteklius tampa „rezervuota“                           | Teikėjai                                                           | Užduotį **„Atsiimti rezervacijos išteklius“**, kurios terminas yra vėliausias atsiėmimo laikas  |
| Išteklius tampa „paskolinta“                           | Teikėjai                                                           | Užduotį **„Grąžinti rezervacijos išteklius“**, kurios terminas yra vėliausias grąžinimo laikas  |
| Visi ištekliai atsiimti / grąžinti                     | Teikėjai                                                           | Užduotis pažymima atlikta automatiškai                                                          |
| Kito pateikta rezervacija užima tavo krepšelio daiktus | Krepšelio savininkas                                               | Pranešimą, kurių daiktų nebeužtenka                                                             |
| Pridedamas naujas teikėjas                             | Pridėtas naudotojas                                                | Pranešimą apie priskyrimą                                                                       |

Užduočių eiga (pvz., „2 iš 3“) skaičiuojama pagal išteklių būsenas. Rankiniu būdu jų užbaigti
nereikia. Plačiau apie užduotis – [Užduotys](/mano/uzduotys).

::: details Dažni klausimai
**Ar yra limitas, kiek daiktų galima skolintis?** Ne. Galima skolintis tiek, kiek įkelta į sistemą
ir laisva pasirinktu laikotarpiu.

**Patvirtinau išteklį, bet negaliu jo paskolinti. Ką daryti?** Galima naudoti veiksmą **Atšaukti paskutinį
veiksmą**: išteklius grįš į būseną „pateikta“, tada jį galima atmesti ir komentare nurodyti priežastį.

**Daiktas sugadintas prieš renginį, per jį ar po jo.** Pirmiausia reikėtų informuoti daikto padalinio
išteklių administratorių (jei jo nėra – padalinio ar iniciatyvos vadovą) ir sutarti, ar reikės
atlyginti nuostolius.
:::
