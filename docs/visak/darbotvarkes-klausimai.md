---
doc_status: reviewed
title: Darbotvarkės klausimai
last_reviewed: 2026-11-08
tests:
  - tests/Feature/Permissions/MeetingPermissionsTest.php
  - tests/Feature/Admin/Search/SearchVisibilityParityTest.php
  - tests/Browser/AgendaItemPrivacyTest.php
  - resources/js/Components/Public/__tests__/PublicAgendaItemRow.component.test.ts
  - tests/Feature/Meetings/AgendaItemPrivacyTest.php
  - tests/Feature/Admin/Problems/AgendaItemProblemControllerTest.php
  - tests/Feature/Admin/Calendar/AgendaItemControllerTest.php
  - tests/Feature/AgendaItemSearchableTest.php
  - tests/Feature/Admin/Calendar/AgendaItemNoteTest.php
  - tests/Feature/Admin/Discussions/AgendaItemPageAccessTest.php
  - tests/Feature/Admin/Calendar/MeetingControllerTest.php
  - tests/Feature/Admin/Calendar/VoteControllerTest.php
  - tests/Feature/Meetings/AgendaItemVotesTest.php
  - tests/Feature/Meetings/AgendaItemBreakTest.php
  - tests/Feature/Meetings/AgendaItemWithdrawnTest.php
  - resources/js/Components/AgendaItems/__tests__/AgendaItemTypeDialog.component.test.ts
  - tests/Feature/Meetings/AgendaItemTimetableTest.php
  - tests/Feature/Meetings/MeetingStudentPerspectiveTest.php
  - tests/Feature/Meetings/MeetingTranslationsTest.php
  - tests/Feature/AgendaItemSearchableTest.php
  - tests/Feature/Admin/Search/SearchControllerTest.php
  - tests/Feature/Admin/Search/SearchVisibilityParityTest.php
  - tests/Feature/Tasks/Subscribers/MeetingTaskSubscriberTest.php
  - tests/Unit/Services/MeetingCompletionServiceTest.php
  - resources/js/Composables/__tests__/useAgendaItemStyling.test.ts
  - resources/js/Composables/__tests__/useAgendaItemAutosave.test.ts
  - resources/js/Components/AgendaItems/__tests__/AgendaItemBody.component.test.ts
  - resources/js/Components/AgendaItems/__tests__/AgendaItemVotes.component.test.ts
  - resources/js/Components/AgendaItems/__tests__/AgendaItemVotesSheetForm.component.test.ts
  - resources/js/Components/AgendaItems/__tests__/AgendaItemSheetForm.component.test.ts
  - resources/js/Pages/Admin/Representation/__tests__/ShowAgendaItem.component.test.ts
  - resources/js/Components/Meetings/__tests__/MeetingAgendaList.component.test.ts
  - tests/Browser/VisakRecordPagesTest.php
---

# Darbotvarkės klausimai

Darbotvarkės klausimas (punktas) – vienas posėdyje svarstomas klausimas. Jis priklauso vienam
[posėdžiui](/visak/posedziai), o prie jo žymima, kas nuspręsta, kaip balsavo studentų atstovai ir
ar sprendimas palankus studentams. Taip kaupiama istorija, kaip institucijose sprendžiamos
panašios temos.

Visų posėdžių klausimų sąrašas pasiekiamas adresu `/mano/agendaItems`, o kiekvienas klausimas turi
savo puslapį `/mano/agendaItems/{id}`.

<DocScreenshot name="agenda-item-record" alt="Darbotvarkės klausimo puslapis: būsena, institucija, posėdis, rezultato laukai Sprendimas, Studentų balsas ir Nauda studentams bei atstovų pastabos" caption="Klausimas, kuriam dar nepažymėta nauda studentams." />

## Susitarimai {#susitarimai}

- **Rodoma tik ViSAK** skirta darbo medžiagos skelbimui valdyti. Rekomenduojama nekelti ir nesaugoti
  perteklinės asmeninės informacijos ar asmeninių failų — tai galioja ir vidaus klausimams bei pastaboms.
- Viešas pavadinimas pasirenkamas toks, kurį galima skelbti. Nebūtina jame kartoti originalaus pavadinimo.
- Atskirai paskelbti dokumentai, failų nuorodos ir į kitą turinį nukopijuotas tekstas turi savo
  skelbimo nustatymus. Klausimo matomumo žyma jų nekeičia. Viešuose tiksluose su vidaus
  klausimu susieti žingsniai nerodomi.

## Kaip tai veikia

Neužpildytas aprašymas, studentų pozicija, susijusios problemos, tikslai ar komentarai (kai jų dar nėra) nerodomi kaip atskiri
skyriai. Juos galima pridėti punktyriniais mygtukais klausimo turinio pabaigoje, po balsavimo, aprašymo, pozicijos ir problemų, pvz., „Pridėti aprašymą“, „Pridėti komentarą“
ar „Susieti problemą“. Tipo pasirinkimas ir telefone atstovų pastabos lieka turinio viršuje. Paspaudus atsiveria
redagavimo langas su tuo lauku, susiejimo langas arba komentarų skiltis. Jei komentaro neparašius paspaudžiama „Atšaukti“,
tuščia komentarų skiltis vėl pasislepia už mygtuko. Kas klausimo redaguoti negali, tuščių redagavimo skyrių nemato.
Susiję tikslai matomi tik bandomojoje tikslų funkcijoje.

### Matomumas: Rodoma tik ViSAK {#matomumas}

Klausimo puslapio kortelėje **Matomumas** spaudžiant klaustuko mygtuką atveriamas langas, kuriame išvardyta, kas iš šio klausimo rodoma vusa.lt, o kas nerodoma. Viešo klausimo studentų pozicija rodoma vusa.lt kartu su aprašymu, o balsavimų pastabos viešai neperduodamos.

Posėdis gali būti viešas, o atskiras jo klausimas skirtas vidaus darbui. Matomumas pasirenkamas
jau sukurtame klausime: atvėrus **Redaguoti punktą** arba paspaudus pieštuko mygtuką matomumo kortelėje (redagavimo langas iškart nuslenka iki matomumo skilties). Įjungiama parinktis
**Nerodyti punkto turinio viešai** ir, jei reikia, įrašomas **Viešas pavadinimas**.
Peržiūra parodo, kaip atrodys vieša eilutė. Išskleidus **Kas matys klausimą?**, pateikiamas prieigos
paaiškinimas. Kuriant posėdį ar jo klausimus rodoma tik trumpa nuoroda į šią galimybę.

Viešai lieka klausimo numeris ir įrašytas viešas pavadinimas; matomumo žyma nerodoma.
Jei jo nėra, pavadinimas yra **Nerodoma**. Originalus pavadinimas, aprašymas, studentų pozicija,
laikas, tipas, balsavimai, pastabos ir užpildymo duomenys viešai nerodomi. Tai galioja ir
prisijungusio nario apsilankymui viešoje svetainėje. Vieši posėdžio rodikliai neįtraukia tokių
klausimų balsavimų.

Jei posėdis dar neviešas, jo puslapyje prieiga nepasikeičia. Šią parinktį vis tiek verta įjungti
vidaus darbui skirtiems klausimams: institucijos tipas vėliau gali leisti viešinti posėdžius
arba posėdis gali būti susietas su viešu kalendoriaus renginiu. Parinktis saugo punkto turinį
ir tokiais atvejais. Svarbu saugoti tik darbui būtiną asmeninę informaciją.

Visą klausimą Mano VU SA ir toliau gali skaityti institucijos nariai, turintys prieigą pagal
posėdžio datą, atitinkamos apimties studentų atstovai ir koordinatoriai, prieigą per institucijų
ryšius turintys nariai bei super administratorius. Vien prisijungti neužtenka. Klausimo pakeitimų istorija taip pat neatskleidžiama be vidaus prieigos. Turint teisę matyti
tik viešą posėdį, klausimo puslapyje taip pat rodoma tik vieša eilutė. Matomumą gali keisti tie
patys asmenys, kurie gali redaguoti klausimą.

Žyma nekeičia vidaus darbo: klausimui galioja tos pačios užpildymo taisyklės. Nuėmus žymą,
viešame posėdyje paskelbiamas jo įprastas turinys, todėl prieš išsaugant verta jį peržiūrėti.
Kopijuojant ankstesnę darbotvarkę, matomumo žyma išlieka; viešas pavadinimas naujam
klausimui įrašomas atskirai.

<ChangelogNote date="2026-10-02" title="Atskiro klausimo matomumas">

Žyma **Rodoma tik ViSAK** leidžia atskirti vidaus darbo klausimą nuo kitų viešo posėdžio klausimų.
Redagavimo lange rodomas prieigos paaiškinimas ir viešos eilutės peržiūra.

</ChangelogNote>

### Klausimo tipas {#tipai}

Kiekvienam klausimui pažymimas tipas. Kol jis nepažymėtas, klausimas laikomas nepilnu ir virš turinio rodomas paryškintas mygtukas **Pasirinkti tipą**. Pasirinkus tipą, jis rodomas virš klausimo pavadinimo (nuspalvintas pagal būseną) kartu su pieštuko mygtuku jam pakeisti — paspaudus atsiveria atskiras langas su penkiais variantais. Tipą galima pakeisti ir lange **Redaguoti punktą**.
Lango klausimas prisitaiko prie posėdžio: įvykusiam klausiama, kaip klausimas *buvo* svarstomas,
būsimam – kaip *bus*, o sprendimui el. paštu – kaip jis sprendžiamas el. paštu.

| Tipas | Kada | Reikia balsavimo? |
|---|---|---|
| **Klausimas su balsavimu** | Dėl klausimo sprendžiama balsuojant ar bendru sutarimu | Taip |
| **Aptarimas** | Klausimas pristatomas ar aptariamas, bet dėl jo nebalsuojama | Ne |
| **Atidėtas** | Svarstymas perkeliamas į vėlesnį posėdį | Ne |
| **Išbrauktas** | Klausimas išbrauktas iš darbotvarkės ar atsiimtas ir nesvarstomas | Ne |
| **Pertrauka** | Pertrauka tarp klausimų | Ne |

Pasirinkus **Klausimas su balsavimu**, automatiškai pridedamas pirmas balsavimas.

<ChangelogNote date="2026-10-20" title="Aptarimas ir Išbrauktas">

Tipas **Informacinis** pervadintas į **Aptarimas** – jis tinka ir pristatymui, ir aptarimui be
balsavimo. Naujas tipas **Išbrauktas** skirtas klausimams, kurie išbraukti iš darbotvarkės ar
atsiimti, o ne atidėti.

</ChangelogNote>

### Balsavimai {#balsavimai}

Klausimas gali turėti kelis balsavimus (pvz., dėl atskirų pataisų). Vieną jų galima pažymėti
**pagrindiniu** – tada klausimo būsena nustatoma tik pagal jį. Jei pagrindinio nėra, būsena
nustatoma pagal visus balsavimus: kai jų rezultatas vienodas, rodomas tas rezultatas, o kai
skiriasi – **Skirtingi rezultatai**. Pagrindinis nebūtinas ir pats neparenkamas. Balsavimų tvarka,
pavadinimai ir pagrindinis (paspaudus dar kartą – atžymimas) keičiami lange **Tvarkyti balsavimus**.

<ChangelogNote date="2026-10-20" title="Pagrindinis balsavimas nebūtinas">

Anksčiau vienas balsavimas visada buvo pagrindinis: pirmas pažymimas automatiškai, o ištrynus
pagrindinį juo tapdavo kitas.

</ChangelogNote>

Kiekviename balsavime žymimi trys laukai:

| Laukas | Reikšmės |
|---|---|
| **Sprendimas** – ar institucija klausimą priėmė | Priimtas · Nepriimtas · Susilaikyta |
| **Studentų balsas** – kaip balsavo studentų atstovai | Pritarė · Nepritarė · Susilaikė |
| **Nauda studentams** – ar sprendimas palankus studentams | Palanku · Nepalanku · Neutralu |

Tais pačiais žodžiais reikšmės rodomos ir sąrašo filtruose. **Bendru sutarimu** pažymi visus tris
laukus teigiamai. Jis išsijungia pats, jei pakeičiamas sprendimas arba studentų balsas (bet ne nauda
studentams).

### VU SA darinių išimtis {#vusa-isimtis}

Kai posėdis vyksta **VU SA darinyje** (parlamente, valdyboje ir pan.), atstovai ir yra
organizacija, todėl žymimas **tik sprendimas**. Jei posėdis bendras VU SA darinio ir VU organo
(ar kito išorinio organo), reikia visų trijų laukų. Institucijos rūšis aprašyta puslapyje
[ViSAK](/visak/#institucijos-rusis).

### Kada klausimas užpildytas {#uzpildyta}

Klausimas **užpildytas**, kai:

- pažymėtas jo tipas **ir**
- tipas nereikalauja balsavimo (Aptarimas, Atidėtas, Išbrauktas, Pertrauka) **arba** pagrindiniame
  balsavime užpildyti visi reikiami laukai (VU SA dariniuose – tik sprendimas). Jei pagrindinio
  nėra, laukai turi būti užpildyti visuose balsavimuose.

Kai pagrindinis pažymėtas, kiti balsavimai užpildymui įtakos neturi. Ta pati taisyklė taikoma posėdžio
[būsenai](/visak/posedziai#busena), užpildymo užduočiai ir sąrašo filtrui **Užpildymo būsena**.

### Klausimo būsena

Klausimo tipas ir jo būsenos spalva rodomi virš pavadinimo. Kai tipas yra **Klausimas su balsavimu**, rezultatas rodomas pirmoje spalvotoje kortelėje po pavadinimu: **Studentų pozicija priimta** (studentų balsas sutampa
su sprendimu), **Studentų pozicija nesutampa**, **Pritarta bendru sutarimu**, **Nėra balsavimo rezultato** (dar
nėra sprendimo, o išoriniame organe – ir studentų balso), **Skirtingi rezultatai** (keli balsavimai be pagrindinio, jų rezultatai skiriasi). Nebalsuojamiems tipams būsena sutampa su tipu: **Aptarimas**, **Atidėtas**,
**Išbrauktas**, **Pertrauka** arba **Nepažymėtas** (nėra tipo). VU SA darinyje rodomas pats sprendimas: **Priimtas**,
**Nepriimtas** arba **Neutralus sprendimas**.

Būsena gali būti „Studentų pozicija priimta“, nors dar nepažymėta nauda studentams. Ar klausimui
dar kažko trūksta, rodo posėdžio darbotvarkė.

### Laikas, aprašymas ir pastabos

- **Laikas** – nebūtinas; formatas `HH:MM`. Pabaiga turi būti vėlesnė už pradžią; galima nurodyti
  tik pabaigą. Įrašytas laikas rodomas laikrodyje kairėje nuo pavadinimo kartu su klausimo numeriu (kai nurodyta pradžia ir pabaiga, laikrodyje pažymima trukmė). Pradžia siūloma pagal ankstesnio klausimo pabaigą arba posėdžio pradžią.
  Laiko pasiūlymai pateikiami kas 15 minučių; galima įrašyti ir tikslų laiką, pvz., 14:32.
- **Aprašymas** ir **Studentų pozicija** – laisvas tekstas. Pavadinimas ir tekstai saugomi
  lietuviškai; angliškas vertimas pridedamas atskirai, o jo nesant rodomas lietuviškas tekstas.
- **Iškėlė studentų atstovai** – žymima, jei klausimą į darbotvarkę įtraukė studentai; klausimo puslapyje rodoma vienos eilutės kortelėje šalia atstovų ir matomumo.
- **Atstovų pastabos** (privačios) – bendras atstovų užrašų laukas. Jį mato visi, kas gali matyti
  visą klausimo puslapį, o pildo – galintys redaguoti klausimą. Jame galima paminėti posėdžio
  atstovus (@). Pastabos nerodomos viešai ir tiems, kas mato tik viešą posėdį. Keli atstovai
  gali rašyti vienu metu: kiekvieno pakeitimai sujungiami, o ne perrašomi. Jei pastabų nepavyksta
  įkelti, laukas lieka užrakintas, kol spaudi **Bandyti dar kartą**.

## Veiksmai

### Rezultato žymėjimas

Klausimo puslapyje rezultatas žymimas **vienu paspaudimu** – redagavimo režimo nėra, pakeitimai
išsaugomi automatiškai. Pažymėtas atsakymas susitraukia; jį galima pakeisti arba grąžinti į
„nefiksuota“. Pavadinimą, aprašymą, laiką ir studentų poziciją keisk mygtuku **Redaguoti punktą**.
Kairėje nuo pavadinimo esančiame numerio žymeklyje (`X / Y`) galima atverti visą darbotvarkę arba rodyklėmis pereiti prie ankstesnio ir kito klausimo; po pavadinimu pateikiamos nuorodos į instituciją ir posėdį.

### Klausimų pridėjimas ir tvarka

Klausimai pridedami posėdžio puslapyje (žr. [Posėdžiai](/visak/posedziai)); nauji atsiranda
darbotvarkės gale. Tvarką keisk posėdžio darbotvarkėje (**Keisti tvarką**).

### Ištrynimas {#istrynimas}

Klausimas ištrinamas **negrįžtamai** – jis nepatenka į šiukšlinę. Ištrynus posėdį, jo klausimai
išsaugomi kartu su juo šiukšlinėje: kol posėdis ten, jie nerodomi paieškoje, o jų puslapiai
neatsidaro. Atkūrus posėdį, klausimai vėl pasiekiami.

### Susijusios problemos {#problemos}

Skiltyje **Susijusios problemos** klausimą susieji su [problema](/visak/problemos), kurią atstovai
jame kėlė: spausk **Susieti problemą** ir pasirink iš atvirų ar vykdomų problemų. Problemai kartu
priskiriamos posėdžio institucijos, jei jos yra problemos padalinyje, o problemos puslapyje
klausimas matomas skirtuke **Svarstyta posėdžiuose**. **Atsieti** panaikina ryšį.

### Klausimų sąrašas

Sąraše (`/mano/agendaItems`) matyti visų tau prieinamų posėdžių klausimai. Pirmą kartą rodomi tavo
padalinių klausimai. Lentelėje ir peržiūroje rodomas [klausimo tipas](#tipai), o klausimas be tipo
pažymėtas **Nepažymėtas**. Filtrai: **Posėdžio
metai**, **Tipas**, **Užpildymo būsena**, **Studentų balsas**, **Sprendimas**, **Palankumas studentams**,
**Studentų pozicija** (**Įrašyta** arba **Neįrašyta**), **Pateikė studentai**, **Balsavimo atitikimas** ir **Padalinys**.

## Kas ką gali {#teises}

Posėdį redaguojantis narys gali tvarkyti ir jo darbotvarkę. Atsakomybė su atskira klausimų
kūrimo teise taip pat leidžia pridėti klausimų prie matomų posėdžių jos padaliniuose, nors
paties posėdžio redaguoti negalima. Ši teisė neleidžia perrikiuoti, redaguoti ar trinti esamų
klausimų ir nesuteikia prieigos prie neviešo jų turinio. Vien posėdžio peržiūros teisės
neviešiems klausimams neužtenka – jų peržiūra tikrinama atskirai.


| Veiksmas | Bet kuris narys | Institucijos narys posėdžio metu | Studentų atstovas | Studentų atstovų / Komunikacijos koordinatorius | Centrinio biuro studentų atstovų koordinatorius |
|---|---|---|---|---|---|
| Matyti viešo posėdžio klausimus (be pastabų) | ✓ | ✓ | ✓ | ✓ | ✓ |
| Matyti klausimą su pastabomis | – | ✓ | ✓, savo institucijų | ✓, savo padalinio | ✓ |
| Pridėti klausimų | – | ✓ | ✓, savo institucijų | ✓, savo padalinio | ✓ |
| Keisti tvarką | – | ✓ | ✓, savo institucijų | ✓, savo padalinio | ✓ |
| Žymėti rezultatą, redaguoti, ištrinti | – | ✓ | ✓, savo institucijų | ✓, savo padalinio | ✓ |
| Susieti ir atsieti problemas | – | ✓ | ✓, savo institucijų | ✓, savo padalinio | ✓ |

Institucijos narys posėdžio metu – žmogus, kuris posėdžio dieną ėjo pareigas jo institucijoje, net
jei jo pareigos jau baigėsi. Jis klausimus pildo taip pat, kaip ir patį posėdį; jo pakeitimai matomi
posėdžio istorijoje.

<ChangelogNote date="2026-10-20" title="Darbotvarkę pildo ir buvę nariai">

Anksčiau institucijos narys be atsakomybės klausimų redaguoti negalėjo, nors galėjo keisti patį
posėdį.

</ChangelogNote>

## Pranešimai ir automatizavimas {#pranesimai}

- Pridėjus pirmą klausimą, atstovų užduotis „Sukurti posėdžio darbotvarkės klausimus“ užbaigiama,
  o sukuriama užduotis **„Užpildyti darbotvarkės klausimų informaciją“**.
- Užduoties eiga (pvz., „1 iš 3“) skaičiuojama pagal [užpildytus](#uzpildyta) klausimus ir
  atnaujinama kaskart išsaugojus klausimą ar balsavimą. Užpildžius visus, užduotis užbaigiama, o
  koordinatoriai ir institucijos sekėjai gauna pranešimą, kad darbotvarkė užpildyta.
- Jei užpildytas klausimas vėl tampa nepilnas (pvz., pakeistas į Balsavimą), užduotis atveriama.

Kai darbotvarkėje yra vidaus klausimų, pranešimas apie jos užpildymą siunčiamas tik visus juos
skaityti galintiems gavėjams.

Plačiau – [Posėdžiai](/visak/posedziai#pranesimai) ir [Užduotys](/mano/uzduotys).

## Techninė informacija {#technine-informacija}

### Teisės

- Klausimų teises sprendžia `AgendaItemPolicy`. Bazinė peržiūra remiasi `MeetingAccessService`,
  papildoma peržiūra – `agendaItems.read.{*|padalinys}`. Viešas posėdis suteikia `viewSummary`,
  bet neviešas klausimas be `view` pateikiamas uždengtas.
- Kurti: posėdžio `update` **arba** `agendaItems.create.{padalinys|*}` pagal konkretaus posėdžio
  padalinius kartu su posėdžio `viewSummary`. Perrikiuoti: posėdžio `update`.
- Redaguoti ir trinti: posėdžio `update` arba atitinkama `agendaItems.{update|delete}.{padalinys|*}`.
- Balsavimai autorizuojami per klausimo `update` (`StoreVoteRequest`).
- Studentų atstovams darbotvarkės tvarkymą suteikia `meetings.update.own`; atskiros klausimų
  `.own` teisės nesiūlomos. Koordinatorių atsakomybės turi ir atskiras klausimų teises.
- Paieška remiasi bazine prieiga ir `agendaItems.read.{padalinys|*}`, neviešiems klausimams
  papildomai taiko gyvą `view` patikrą. `meetings.read` nesuteikia neviešų klausimų peržiūros.

### Kaip tai įgyvendinta

- Tipai: `AgendaItemType`; `requiresVote()` – vienintelė vieta, nusprendžianti, kuriems reikia
  balsavimo.
- Užpildymas: `MeetingCompletionService::itemIsComplete()`; jį naudoja posėdžio būsena,
  `AgendaCompletionTaskHandler` ir paieškos indekso `is_complete`.
- VU SA išimtis: `Meeting::requiresStudentPerspective()`.
- Rezultatą lemiantys balsavimai: `AgendaItem::outcomeVotes()` (serveris) ir `getOutcomeVotes()` /
  `getAgendaItemStatus()` (`useAgendaItemStyling.ts`) – pagrindinis, jei pažymėtas, kitaip visi.
- Daugiausia vienas pagrindinis: `AgendaItemController::ensureSingleMainVote()`.
- Reikšmių pavadinimai: `VoteValue` (serveris), `useAgendaItemStyling.ts` ir sąrašo filtrų
  `FACET_VALUE_LABELS` – visur tie patys.
- Senas redagavimo adresas `/mano/agendaItems/{id}/edit` nukreipia į klausimo puslapį.

### Diegimas ir paieška

- `AgendaItemPresenter` parenka viešą eilutę arba vidaus turinį. Vidaus paieškoje klausimą
  leidžiama rasti tik turint `AgendaItemPolicy::view`; `viewSummary` prieiga suteikia viešą eilutę.
- Ribojantis pakeitimas pirmiausia pašalina senus klausimo ir posėdžio paieškos įrašus.
  Jei paieškos tarnyba nepasiekiama, pakeitimas neišsaugomas. Indeksavimo darbai naudoja tą
  patį posėdžio užraktą ir iš naujo nuskaito dabartinį įrašą.
- Diegiant šį pakeitimą, priežiūros režimu pritaikomos migracijos, paleidžiama `search:reindex`
  klausimų, posėdžių ir viešų posėdžių schemoms bei duomenims atnaujinti. Prieš vėl leidžiant
  kurti vidaus klausimus, pakeičiamas ankstesnis administravimo paieškos pirminis raktas ir atšaukiamas senasis
  (`typesense:rotate-keys --force --delete-old`), atnaujinamas konfigūracijos podėlis bei perkraunami
  darbuotojai. Reikia patikrinti, kad senieji raktai nebeveikia; vien podėlio išvalymas jų neatšaukia.
  Raktų rotavimo komanda šalina ankstesnius platformos generuotus raktus, todėl bendroje
  Typesense instancijoje pirmiausia patikrinami kitų aplinkų naudojami raktai.
