---
doc_status: reviewed
title: Rezervacijos
last_reviewed: 2026-11-29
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
  - resources/js/Components/Reservations/__tests__/ReservationLifecycleTrack.component.test.ts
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

- priklauso tik tau. Adrese nėra jo numerio, todėl kito žmogaus krepšelio pasiekti neįmanoma;
- **išsaugomas serveryje**, todėl jį matai ir kitame įrenginyje;
- ištrinamas automatiškai, jei jo nekeitei **14 dienų**;
- **nerezervuoja daiktų**. Kol renkiesi, tuos pačius daiktus gali užsirezervuoti kiti.

Išteklių sąraše ir išteklio puslapyje pradėtos rezervacijos krepšelio juosta iš karto matoma apačioje, net jei daiktų dar nėra. Joje galima peržiūrėti krepšelį, o pridėjus daiktą – tęsti rezervaciją.

<ChangelogNote date="2026-10-02" title="Rezervacija išsaugoma kaip juodraštis">

Nebaigtas pasirinkimas išlieka ir kitame įrenginyje, o pakeitus laiką ištekliai neišvalomi.
Krepšelis daiktų neužima: kiekis dar kartą tikrinamas pateikiant, net jei du žmonės pateikia vienu metu.

</ChangelogNote>

Jei kas nors pateikia rezervaciją, dėl kurios tavo krepšelyje pasirinkto kiekio tuo laikotarpiu
nebeužtenka, gauni pranešimą. Krepšelyje tada matysi, kiek dar laisva, ir galėsi sumažinti kiekį
arba pakeisti laiką.

### Pateikimas

<DocScreenshot name="reservation-form" alt="Rezervacijos pateikimo forma su pavadinimu, laikotarpiu ir krepšelio ištekliais" caption="Pateikimas: krepšelio ištekliai, laikotarpis ir rezervacijos aprašymas." href="/mano/reservations/create" />

Pateikiant krepšelį (`/mano/reservations/create` → „Pateikti“) sistema:

1. **Dar kartą patikrina užimtumą**. Patikrinimas daromas užrakinus eilutes, todėl dvi tuo pačiu
   metu pateiktos rezervacijos negali paimti to paties paskutinio daikto. Jei kiekio nebeužtenka,
   rezervacija nesukuriama, o krepšelis lieka nepakeistas.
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
kiekis visada skaičiuojamas pasirinktam laikotarpiui. Plačiau – [Ištekliai](/rezervacijos/istekliai#uzimtumas).

### Rezervacijos būsenos {#busenos}

Būseną turi kiekvienas rezervacijos išteklius. Rezervacijos būsena sąraše yra jos išteklių būsenų
suvestinė.

| Būsena | Reikšmė | Kas toliau |
|---|---|---|
| **pateikta** | Užklausa pateikta, laukiama valdytojo sprendimo. | Valdytojas **tvirtina** → rezervuota, arba **atmeta** → atmesta. Teikėjas gali **atšaukti**. |
| **rezervuota** | Valdytojas patvirtino, daiktas laukia atsiėmimo. | Valdytojas **išduoda** → paskolinta. Teikėjas gali **atšaukti**. |
| **paskolinta** | Daiktas atiduotas teikėjui. | Valdytojas pažymi **grąžinta**. |
| **grąžinta** | Daiktas grąžintas, užfiksuotas grąžinimo laikas. | Galutinė būsena. |
| **atmesta** | Valdytojas atmetė užklausą. Priežastis – pastabose arba komentaruose. | Galutinė būsena. |
| **atšaukta** | Teikėjas atšaukė užklausą iki atsiėmimo. | Galutinė būsena. |

Sistema leidžia tik šiuos perėjimus:

```text
pateikta ──tvirtinti──▶ rezervuota ──išduoti──▶ paskolinta ──grąžinti──▶ grąžinta
    │                       │
    ├──atmesti──▶ atmesta    └──atšaukti──▶ atšaukta
    └──atšaukti─▶ atšaukta
```

Veiksmas, kurio dabartinė būsena neleidžia (pavyzdžiui, atmesti jau išduotą daiktą), atmetamas dar
prieš jį išsaugant.

## Veiksmai

<ChangelogNote date="2026-10-02" title="Ištrinta rezervacija nebeatkuriama">

Rezervacijos neturi šiukšlinės. **Atšaukti** ir **Ištrinti** yra skirtingi veiksmai: ištrynus įrašas pašalinamas visam laikui.

</ChangelogNote>

### Rezervacijų sujungimas {#sujungimas}

<ChangelogNote date="2026-12-03" title="Rezervacijų sujungimas">

Išteklių datos, kiekiai, būsenos, sprendimai ir komentarai perkeliami į paliekamą rezervaciją. Senos nuorodos ją atvers žmonėms, kurie turi teisę ją matyti.

</ChangelogNote>

1. Rezervacijų sąraše spausk **Sujungti rezervacijas** ir pažymėk įrašus. Jei pažymėjai vieną, paliekamos rezervacijos ieškok pagal pavadinimą.
2. Spausk **Sujungti**, pasirink paliekamą įrašą ir patikrink, kurie teikėjai gaus prieigą prie sujungtos informacijos. Jei reikia, pakeisk aprašymą.
3. Patvirtink sujungimą. Paliekamas pasirinkto įrašo pavadinimas, o kiti pasirinkti įrašai pašalinami.

Sujungti galima, kai gali peržiūrėti visus pasirinktus įrašus, keisti paliekamą rezervaciją ir ištrinti kitas. Rezervacijos teikėjas gali ištrinti savo įrašą, kol visi jo ištekliai dar laukia pirmojo sprendimo.

### Rezervacijų sąrašas ir filtrai

<DocScreenshot name="reservations-index" alt="Rezervacijų sąrašas su greitaisiais filtrais ir būsenomis" caption="Rezervacijų sąrašas: galima filtruoti pagal būseną, vėlavimą arba perjungti tarp savo ir administruojamų rezervacijų." href="/mano/reservations" />

Rezervacijų sąraše (`/mano/reservations`) pateikiama visų pasiekiamų rezervacijų suvestinė. Greitieji filtrai viršuje leidžia vienu paspaudimu atsirinkti:
- **Laukia sprendimo** – pateiktos rezervacijos, kuriose yra tavo administruojamų daiktų.
- **Mano rezervacijos** – rezervacijos, kurių teikėjas esi tu (rodoma, jei turi teisę matyti ir kitų rezervacijas).
- **Administruoju** – visos rezervacijos, kuriose yra bent vienas tavo padalinio išteklius.

Šoniniuose filtruose galima papildomai filtruoti pagal konkrečią būseną arba pasirinkti **Vėluoja grąžinti**.

### Rezervacijos puslapis {#rezervacijos-puslapis}

<ChangelogNote date="2026-12-01" title="Atnaujintas rezervacijos puslapis">

Aprašymas rodomas tiesiai puslapyje virš išteklių, ištekliai grupuojami pagal padalinį su atsakingais žmonėmis ir 4 žingsnių eigos juosta, o dalyvių kontaktai ir laikotarpis pateikiami šoniniame skydelyje **Informacija**.

</ChangelogNote>

Rezervacijos puslapyje (`/mano/reservations/{id}`) svarbiausia informacija pateikiama viename vaizde:

- **Kam reikia?** – rezervacijos aprašymas matomas iškart virš išteklių sąrašo.
- **Ištekliai pagal padalinį** – kiekvieno padalinio grupės viršuje vieną kartą rodomi **Atsakingi** su nuotraukomis ir, kai aktualu, bendras padalinio veiksmas (pvz., **Tvirtinti**, **Išduoti**, **Grąžinti**).
- **Kiekvieno ištekliaus eiga** – 4 žingsnių juosta (pateikta → rezervuota → paskolinta → grąžinta) su būsenų piktogramomis, paaiškinimais užvedus ar bakstelėjus ir paryškinta dabartine būsena. Atskiras laikotarpis rodomas tik tada, kai jis skiriasi nuo visos rezervacijos laikotarpio; sprendimų istorija išskleidžiama čia pat prie ištekliaus. Fonas po išteklių eilutėmis švelniai suliejamas.
- **Informacija** – šoniniame skydelyje rodomas bendras laikotarpis, pateikimo data ir **Rezervacijos dalyviai** su el. paštu bei telefono numeriu. Išteklių pridėjimas ar redagavimas ir dalyvių pridėjimas atveriami šoniniame lange.
- **Įspėjimai** – jei rezervacijos laikas pasibaigęs, o dalis išteklių neuždaryti, puslapio viršuje rodomas vienas bendras vėlavimo pranešimas.

### Valdytojo sprendimai

<ChangelogNote date="2026-09-14" title="Klaidingą sprendimą galima grąžinti vienu žingsniu">

**Atšaukti paskutinį veiksmą** grąžina patvirtinimą, išdavimą ar grąžinimą į ankstesnę būseną. Tai skiriasi nuo rezervacijos atšaukimo ar jos ištrynimo; veiksmo priežastis lieka istorijoje.

</ChangelogNote>

<DocScreenshot name="reservation-decisions" alt="Rezervacijos puslapis: kiekvienas išteklius su savo būsena ir kitu veiksmu – Grąžinti, Išduoti, Tvirtinti" caption="Kiekvienas rezervacijos išteklius turi savo būseną ir savo kitą veiksmą." />

Rezervacijos puslapyje ir apžvalgoje prie kiekvieno išteklio valdytojas mato vieną mygtuką – kitą
leistiną veiksmą: **Tvirtinti** (pateikta), **Išduoti** (rezervuota) arba **Grąžinti** (paskolinta).
**Atmesti**, atšaukti, redaguoti ir pašalinti galima per meniu **⋯** šalia. Veiksmus galima atlikti
ir su keliais pasirinktais ištekliais iš karto.

- **Dalinis patvirtinimas.** Kai rezervacijoje yra keli daiktai arba daiktai iš kelių padalinių, kiekvieno padalinio administratorius sprendžia dėl savų daiktų nepriklausomai nuo kitų (nepatvirtinti daiktai lieka laukti sprendimo, o rezervacijos būsena tampa „Mišri“).
- **Pastabos.** Prie kiekvieno sprendimo galima parašyti pastabą. Atmetant ji tampa priežastimi,
  kurią mato teikėjas.
- **Užbaigti.** Iš karto perkelia išteklius į būseną „grąžinta“, praleisdamas likusius žingsnius.
  Kiekvienas praleistas žingsnis vis tiek įrašomas į istoriją.
- **Atšaukti paskutinį veiksmą.** Jei suklydai, išteklius grąžinamas viena būsena atgal:
  rezervuota → pateikta, paskolinta → rezervuota, grąžinta → paskolinta. Atšauktas patvirtinimas lieka
  istorijoje su tavo nurodyta priežastimi.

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
- **Ištrinti** rezervaciją – ją ištrinti gali jos teikėjas, kol nė vienas jos daiktas dar nepatvirtintas (vėliau ją ištrinti gali tik rezervacijų administratorius). Rezervacija ištrinama **iškart ir negrįžtamai**
  (ji nepatenka į šiukšlinę). Kartu atlaisvinami visi joje buvę ištekliai ir pašalinami su ja susiję komentarai bei užduotys.

Pačios rezervacijos (pavadinimo, laikotarpio) po pateikimo tiesiogiai redaguoti negalima. Keičiami
tik jos ištekliai.

Keičiant ar pridedant išteklių tikrinamas laisvas kiekis pasirinktu laikotarpiu. Jei jo neužtenka,
pakeitimai neišsaugomi ir forma parodo klaidą. Galima rezervuoti ir kitų padalinių išteklius.

## Kas ką gali {#teises}

Čia svarbios dvi rolės: rezervacijos **teikėjas** ir
[išteklių administratorius](/rezervacijos/#istekliu-administratorius).

| Veiksmas | Bet kuris narys | Teikėjas | Išteklių administratorius |
|---|---|---|---|
| Sukurti rezervaciją | ✓ | ✓ | ✓ |
| Matyti rezervaciją | – | ✓ | ✓, jei joje yra jo padalinio daiktų |
| Pridėti ar keisti išteklius, pridėti teikėjų | – | ✓ | – |
| Atšaukti išteklių (kol neišduotas) | – | ✓ | – |
| Tvirtinti, atmesti, išduoti, grąžinti, užbaigti | – | – | ✓, tik savo padalinio daiktus |
| Atšaukti paskutinį veiksmą | – | – | ✓, tik savo padalinio daiktus |
| Ištrinti rezervaciją | – | ✓, kol nė vienas daiktas nepatvirtintas | – |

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

| Kada | Kas gauna | Ką |
|---|---|---|
| Pateikiama rezervacija arba pridedamas išteklius | Rezervacijų administravimo paskirtį tam padaliniui turintys žmonės | Pranešimą „laukia patvirtinimo“ ir **tvirtinimo užduotį** |
| Pasikeičia išteklio būsena | Visi teikėjai, išskyrus pakeitusįjį | Pranešimą su nauja būsena |
| Išteklius tampa „rezervuota“ | Teikėjai | Užduotį **„Atsiimti rezervacijos išteklius“**, kurios terminas yra vėliausias atsiėmimo laikas |
| Išteklius tampa „paskolinta“ | Teikėjai | Užduotį **„Grąžinti rezervacijos išteklius“**, kurios terminas yra vėliausias grąžinimo laikas |
| Visi ištekliai atsiimti / grąžinti | Teikėjai | Užduotis pažymima atlikta automatiškai |
| Kito pateikta rezervacija užima tavo krepšelio daiktus | Krepšelio savininkas | Pranešimą, kurių daiktų nebeužtenka |
| Pridedamas naujas teikėjas | Pridėtas naudotojas | Pranešimą apie priskyrimą |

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

## Techninė informacija {#technine-informacija}

Šis skyrius skirtas tiems, kurie tvarko roles ar tikrina sistemos elgseną.

### Teisės

- Rezervacijos teises sprendžia `ReservationPolicy`. Rezervacijos išteklių (tarpinės eilutės)
  teisės visada perduodamos rezervacijai (`ReservationResourcePolicy`).
- Išteklių administratorius = `resources.update.padalinys` išteklio padalinyje
  (`permission.resource_managership_indicating_permission`). `resources.update.*` (Centrinio
  biuro rolė) apima visus padalinius.
- Išteklių administratoriaus rolė: `resources.create|update|delete.padalinys`, `resources.read.*`,
  `reservations.create|read|update|delete.padalinys`.
- Be `reservations.read.padalinys` rezervacijų sąraše rodomos tik tavo rezervacijos, nepaisant
  filtrų. Rezervacijos ištrynimas yra galutinis (nenaudoja minkštojo ištrynimo / šiukšliadėžės).

### Kaip tai įgyvendinta

- Būsenų perėjimai apibrėžti `ReservationResourceState::config()`; neleistinas sprendimas
  atmetamas `ReservationResource::isDecisionAllowed()`.
- Pateikiant kiekis tikrinamas užrakinus eilutes (`EnsureReservationCapacity`).
- Krepšelio galiojimas – `config('vusa.reservation_draft_ttl_days')` (14 d.).
- Dabartinius kontaktus ir pranešimų gavėjus parenka `GetResourceManagers` per
  `ResponsibilityResolver` ir `reservation_handling` paskirtį. Teisę spręsti toliau tikrina
  `resources.update.padalinys` arba `resources.update.*`.
- `ReservationReviewTaskSynchronizer` susieja nebaigtą peržiūrą su daiktu ir žingsniu per užduoties
  `metadata`, po pareigų pakeitimų ir prieš priminimus atnaujina jos gavėjus. Datų ribos papildomai
  tikrinamos kasdien 00:05 Vilniaus laiku. Užbaigtų užduočių gavėjai nekeičiami.
- Rezervacijos neturi minkštojo ištrynimo (`SoftDeletes`): ištrynus įrašą per `reservations.destroy`,
  jis pašalinamas iškart ir visam laikui, o `Reservation::booted()` trynimo kabliukas automatiškai
  atjungia išteklius (`reservation_resource`), naudotojus ir ištrina polimorfinius komentarus.


- Serverio metodas `ReservationResource::updateApprovedQuantity` palaiko dalinio kiekio patvirtinimą; tai nėra atskiras šiame gide aprašomas sąsajos veiksmas.
