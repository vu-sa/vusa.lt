---
doc_status: reviewed
title: Darbotvarkės klausimai
last_reviewed: 2026-12-31
tests:
  - tests/Feature/Meetings/AgendaItemConfirmationTest.php
  - tests/Feature/Meetings/PendingAgendaItemsTest.php
  - tests/Feature/Meetings/AgendaItemHandoffThreadTest.php
  - tests/Feature/Meetings/ShowPendingAgendaItemTest.php
  - resources/js/Components/AgendaItems/__tests__/PendingAgendaItems.component.test.ts
  - tests/Feature/Meetings/AgendaItemTemplateTest.php
  - resources/js/Components/AgendaItems/__tests__/AgendaItemTemplateFields.component.test.ts
  - resources/js/Components/AgendaItems/__tests__/agendaTemplates.test.ts
  - resources/js/Components/AgendaItems/__tests__/ApplyTemplateSheet.component.test.ts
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
  - resources/js/Composables/__tests__/useSaveBeforeLeaving.component.test.ts
  - resources/js/Components/AgendaItems/__tests__/agendaItemTexts.component.test.ts
  - tests/Browser/AgendaItemMeetingEditTest.php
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

<DocScreenshot name="agenda-item-record" alt="Darbotvarkės klausimo puslapis: būsena, institucija, posėdis, rezultato laukai Sprendimas, Studentų balsas ir Nauda studentams bei atstovų pastabos" caption="Klausimas, kuriam dar nepažymėtas studentų balsas." />

## Susitarimai {#susitarimai}

- **Rodoma tik ViSAK** skirta darbo medžiagos skelbimui valdyti. Rekomenduojama nekelti ir nesaugoti
  perteklinės asmeninės informacijos ar asmeninių failų — tai galioja ir vidaus klausimams bei pastaboms.
- Viešas pavadinimas pasirenkamas toks, kurį galima skelbti. Nebūtina jame kartoti originalaus pavadinimo.
- Atskirai paskelbti dokumentai, failų nuorodos ir į kitą turinį nukopijuotas tekstas turi savo
  skelbimo nustatymus. Klausimo matomumo žyma jų nekeičia. Viešuose tiksluose su vidaus
  klausimu susieti žingsniai nerodomi.

## Kaip tai veikia

Klausimo puslapyje viskas pateikiama iš eilės: **Klausimo kelias** (jei klausimą reikia patvirtinti ar jis
perduotas kitai institucijai), **Rezultatas**, **Svarstymas** (svarstymo eiga ir studentų pozicija), susijusios
problemos ir tikslai, komentarai. Kol nepažymėtas tipas, klausiama tik jo. Dalyje **Apie klausimą** nurodyta, kas atstovauja, kas klausimą mato ir ar jį iškėlė
studentai.

Balsai, svarstymo eiga ir studentų pozicija pildomi tame pačiame puslapyje ir išsaugomi patys. Mygtuku **Redaguoti**
keičiami pavadinimas, tipas, laikas, matomumas ir vertimai. Tipą ir balsus galima pažymėti ir
[posėdžio darbotvarkėje](/visak/posedziai#klausimu-perziura).

Jei išsaugoti nepavyksta, atsakymas lieka ekrane su žyma **Neišsaugota** ir mygtuku **Bandyti dar kartą**. Einant iš
puslapio tada paklausiama, ar likti, ar **Išeiti neišsaugojus**.

<ChangelogNote date="2026-12-28" title="Vienas klausimo puslapis be skirtukų">

Skirtuko **Kontekstas** nebėra: ankstesni svarstymai matomi dalyje **Klausimo kelias**, o problemos ir tikslai –
po svarstymo.

</ChangelogNote>

Neužpildytos papildomos dalys (susijusios problemos, tikslai ar
komentarai) pridedamos mygtukais klausimo puslapio apačioje (pvz., **Susieti
problemą**, **Pridėti komentarą**). Komentuoti gali visi, kam klausimo puslapis rodomas ne tik kaip viešo posėdžio
dalis, o kitas dalis pildo tie, kas klausimą gali redaguoti. Susiję tikslai matomi
tik bandomojoje tikslų funkcijoje.

### Matomumas: Rodoma tik ViSAK {#matomumas}

Klausimo puslapio dalyje **Apie klausimą**, prie **Matomumas** spaudžiant klaustuko mygtuką, atveriamas langas, kuriame išvardyta, kas iš šio klausimo rodoma vusa.lt, o kas nerodoma. Viešo klausimo studentų pozicija rodoma vusa.lt kartu su svarstymo eiga, o balsavimų pastabos viešai neperduodamos.

Posėdis gali būti viešas, o atskiras jo klausimas skirtas vidaus darbui. Kuriant posėdį ar
pridedant klausimų, klausimas pažymimas spynos mygtuku eilutėje; įklijuojant sąrašą vienas pažymėjimas
galioja visiems klausimams. Jau sukurto klausimo matomumas keičiamas per **Redaguoti** (arba pieštuku prie **Matomumas**): įjungiama parinktis
**Nerodyti klausimo turinio viešai** ir, jei reikia, įrašomas **Viešas pavadinimas**.
Peržiūra parodo, kaip atrodys vieša eilutė. Išskleidus **Kas matys klausimą?**, pateikiamas prieigos
paaiškinimas.

Viešai lieka klausimo numeris ir įrašytas viešas pavadinimas; matomumo žyma nerodoma.
Jei jo nėra, pavadinimas yra **Nerodoma**. Originalus pavadinimas, svarstymo eiga, studentų pozicija,
laikas, tipas, balsavimai, pastabos ir užpildymo duomenys viešai nerodomi. Tai galioja ir
prisijungusio nario apsilankymui viešoje svetainėje. Vieši posėdžio rodikliai neįtraukia tokių
klausimų balsavimų.

Jei posėdis dar neviešas, jo puslapyje prieiga nepasikeičia. Šią parinktį vis tiek verta įjungti
vidaus darbui skirtiems klausimams: institucijos tipas vėliau gali leisti viešinti posėdžius
arba posėdis gali būti susietas su viešu kalendoriaus renginiu. Parinktis saugo klausimo turinį
ir tokiais atvejais. Svarbu saugoti tik darbui būtiną asmeninę informaciją.

Visą klausimą Mano VU SA ir toliau gali skaityti institucijos nariai, turintys prieigą pagal
posėdžio datą, atitinkamos apimties studentų atstovai ir koordinatoriai, prieigą per institucijų
ryšius turintys nariai bei superadministratorius. Vien prisijungti neužtenka. Klausimo pakeitimų istorija taip pat neatskleidžiama be vidaus prieigos. Turint teisę matyti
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

Kol tipas nepažymėtas, klausimas laikomas nepilnu, o jo puslapis prasideda tipo pasirinkimu. Vėliau tipas
keičiamas pieštuku virš pavadinimo arba per **Redaguoti**.

| Tipas                      | Kada                                                              | Reikia balsavimo? |
| -------------------------- | ----------------------------------------------------------------- | ----------------- |
| **Klausimas su balsavimu** | Dėl klausimo sprendžiama balsuojant ar bendru sutarimu            | Taip              |
| **Aptarimas**              | Klausimas pristatomas ar aptariamas, bet dėl jo nebalsuojama      | Ne                |
| **Atidėtas**               | Svarstymas perkeliamas į vėlesnį posėdį                           | Ne                |
| **Išbrauktas**             | Klausimas išbrauktas iš darbotvarkės ar atsiimtas ir nesvarstomas | Ne                |
| **Pertrauka**              | Pertrauka tarp klausimų                                           | Ne                |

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
pavadinimai ir pagrindinis (paspaudus dar kartą – atžymimas) keičiami lange **Tvarkyti balsavimus**. Kol balsavimas vienas, šis
veiksmas ir **Pridėti balsavimą** yra dalies **Rezultatas** meniu **⋯**.

<ChangelogNote date="2026-10-20" title="Pagrindinis balsavimas nebūtinas">

Anksčiau vienas balsavimas visada buvo pagrindinis: pirmas pažymimas automatiškai, o ištrynus
pagrindinį juo tapdavo kitas.

</ChangelogNote>

Kiekviename balsavime žymimi du pagrindiniai laukai ir neprivalomas vertinimas:

| Laukas                                                                 | Reikšmės                            |
| ---------------------------------------------------------------------- | ----------------------------------- |
| **Sprendimas** – ar institucija klausimą priėmė                        | Priimtas · Nepriimtas · Susilaikyta |
| **Studentų balsas** – kaip balsavo studentų atstovai                   | Pritarė · Nepritarė · Susilaikė     |
| **Nauda studentams** (neprivaloma) – ar sprendimas palankus studentams | Palanku · Nepalanku · Neutralu      |

Tais pačiais žodžiais reikšmės rodomos ir sąrašo filtruose. **Bendru sutarimu** teigiamai pažymi
sprendimą ir studentų balsą. Jis išsijungia pats, jei kuris nors iš jų pakeičiamas.

**Nauda studentams** yra atstovų vertinimas. Jei abejojama, laukas paliekamas tuščias, o **Neutralu**
reiškia, kad sprendimas įvertintas kaip nei naudingas, nei žalingas. Tuščias laukas klausimo
užpildymui įtakos neturi ir skaitantiems nerodomas.

Kai atsakymas nesiderina su rezultatu, pavyzdžiui, studentai nepritarė, klausimas priimtas, o žymima
**Palanku**, jo mygtukas rodomas punktyru. Paspaudus pirmą kartą klausiama, ar tikrai, ir niekas neišsaugoma;
paspaudus antrą kartą atsakymas pažymimas. Jei studentų pozicija dar neįrašyta, siūloma ją parašyti, kad vėliau
būtų aišku, kodėl studentai taip vertino.

<ChangelogNote date="2026-12-27" title="Nauda studentams neprivaloma">

Anksčiau klausimas likdavo neužpildytas, kol nepažymėta nauda studentams, o **Bendru sutarimu** ją
pažymėdavo kaip palankią.

</ChangelogNote>

### VU SA darinių išimtis {#vusa-isimtis}

Kai posėdis vyksta **VU SA darinyje** (parlamente, valdyboje ir pan.), atstovai ir yra
organizacija, todėl žymimas **tik sprendimas**. Jei posėdis bendras VU SA darinio ir VU organo
(ar kito išorinio organo), reikia ir studentų balso. Institucijos rūšis aprašyta puslapyje
[ViSAK](/visak/#institucijos-rusis).

### Kada klausimas užpildytas {#uzpildyta}

Klausimas **užpildytas**, kai:

- pažymėtas jo tipas **ir**
- tipas nereikalauja balsavimo (Aptarimas, Atidėtas, Išbrauktas, Pertrauka) **arba** pagrindiniame
  balsavime užpildyti visi reikiami laukai (VU SA dariniuose – tik sprendimas). Jei pagrindinio
  nėra, laukai turi būti užpildyti visuose balsavimuose.

[Klausimui pagal šabloną](#sablonai) dar reikia privalomų šablono laukų; kol jie neužpildyti,
darbotvarkėje rodoma **Trūksta šablono laukų**.

Kai pagrindinis pažymėtas, kiti balsavimai užpildymui įtakos neturi. Ta pati taisyklė taikoma posėdžio
[būsenai](/visak/posedziai#busena), užpildymo užduočiai ir sąrašo filtrui **Užpildymo būsena**.

### Klausimo būsena {#klausimo-busena}

Kai tipas yra **Klausimas su balsavimu**, rodomas rezultatas: **Sutampa su studentų balsu**
(sprendimas toks, kaip balsavo studentai), **Nesutampa su studentų balsu**, **Pritarta bendru sutarimu**, **Nėra
balsavimo rezultato** (dar nėra sprendimo, o išoriniame organe – ir studentų balso) arba **Skirtingi
rezultatai** (keli balsavimai be pagrindinio su skirtingais rezultatais). Nebalsuojamiems tipams
būsena sutampa su tipu (**Aptarimas**, **Atidėtas**, **Išbrauktas**, **Pertrauka**) arba
**Nepažymėtas**. VU SA darinyje rodomas pats sprendimas: **Priimtas**, **Nepriimtas** arba
**Neutralus sprendimas**.

Ar klausimui dar kažko trūksta, rodo posėdžio darbotvarkė.

### Svarstymo eiga {#svarstymo-eiga}

<ChangelogNote date="2026-12-28" title="Aprašymas tapo svarstymo eiga">

Laukas **Aprašymas** pervadintas į **Svarstymo eiga**, nes jame dažniausiai ir rašoma, kas aptarta bei nutarta.
Ankstesni tekstai liko savo vietoje.

</ChangelogNote>

Čia rašoma, kas pristatyta, ką kas pasakė ir kas nutarta. Tai, ką apie klausimą galvoja studentai, turi atskirą lauką
[Studentų pozicija](#studentu-pozicija). Prieš posėdį galima įrašyti jau žinomą kontekstą, o po posėdžio jį papildyti.

|         | Pavyzdys                                                                               |
| ------- | -------------------------------------------------------------------------------------- |
| Aišku   | Pristatyti programos pakeitimai. Diskutuota dėl praktikos trukmės, sutarta ją palikti. |
| Neaišku | Aptarta, pritarta.                                                                     |

Viešo klausimo svarstymo eiga ir studentų pozicija rodomos vusa.lt, todėl žmonių vardų jose nerašoma.

### Laikas, vertimai ir pastabos {#laikas-aprasymas-ir-pastabos}

- **Laikas** – nebūtinas; formatas `HH:MM`. Pabaiga turi būti vėlesnė už pradžią; galima nurodyti
  tik pabaigą. Siūlomi laikai kas 15 minučių, bet galima įrašyti ir tikslų laiką (pvz., `14:32`).
- Angliškas svarstymo eigos ir studentų pozicijos vertimas pridedamas per **Redaguoti**.
- **Iškėlė studentų atstovai** – žymima, jei klausimą į darbotvarkę įtraukė studentai.
- **Atstovų pastabos** (privačios) – bendras atstovų užrašų laukas. Jį mato visi, kas gali matyti
  visą klausimo puslapį, o pildo – galintys redaguoti klausimą. Jame galima paminėti posėdžio
  atstovus (@). Pastabos nerodomos viešai ir tiems, kas mato tik viešą posėdį. Keli atstovai
  gali rašyti vienu metu: kiekvieno pakeitimai sujungiami, o ne perrašomi. Jei pastabų nepavyksta
  įkelti, laukas lieka užrakintas, kol spaudi **Bandyti dar kartą**.

### Studentų pozicija {#studentu-pozicija}

<ChangelogNote date="2026-12-28" title="Studentų pozicija rašoma puslapyje">

Anksčiau ji buvo pildoma redagavimo formoje, o neužpildyti laukai puslapyje nebuvo rodomi.

</ChangelogNote>

Tai studentų nuomonė ir jos priežastys, o ne posėdžio protokolas. Prieš posėdį ji padeda pasiruošti kalbėti,
o po posėdžio įrašoma, net jei jame nebuvo pasakyta. Kas iš tikrųjų pasakyta ir kaip kiti reagavo, rašoma svarstymo eigoje.

|         | Pavyzdys                                                              |
| ------- | --------------------------------------------------------------------- |
| Aišku   | Pritariame, nes liks laiko mainams. Apklausoje to prašė 38 studentai. |
| Neaišku | Pritarėme.                                                            |

Balsas jau pažymėtas prie rezultato, todėl svarbiausia paaiškinti kodėl, ypač kai balsuota prieš ar susilaikyta.

Spausk mygtuką **Įrašyti** arba jau parašytą tekstą ir rašyk. Tekstas išsaugomas pats, prie lauko matyti, ar jis jau įrašytas.
Keli žmonės vienu metu gali pildyti skirtingus laukus. Jei du žmonės keičia tą patį lauką, lieka paskutinis tekstas.

Klausime pagal šabloną **Darbuotojo atestacija ar konkursas** yra keturi laukai:

| Laukas                              | Ką rašyti                                          | Ar perduodamas kitai institucijai |
| ----------------------------------- | -------------------------------------------------- | --------------------------------- |
| **Studentų nuomonė**                | Kodėl studentai balsavo taip, kaip balsavo         | Taip                              |
| **Studentų argumentai**             | Faktai, studentų atsiliepimai, apklausų rezultatai | Taip                              |
| **Vertinimo formos pastabos**       | Į ką atkreiptas dėmesys vertinimo formoje          | Ne                                |
| **Kitų komisijos narių argumentai** | Kaip savo sprendimą aiškino kiti nariai            | Ne                                |

Prie antraštės rodoma, kiek laukų užpildyta, pavyzdžiui, **2 / 4**. Patvirtinti klausimą galima ir neužpildžius visų.
Jei studentai balsavo prieš ar susilaikė, primenama poziciją pagrįsti. Jau patvirtintame klausime prieš rašant
įspėjama, kad pakeitus jį reikės patvirtinti iš naujo.

### Klausimai pagal šabloną {#sablonai}

<ChangelogNote date="2026-12-25" title="Darbotvarkės klausimų šablonai">

Kai kurių institucijų klausimus galima pildyti pagal šabloną.

</ChangelogNote>

Kai kurių tipų institucijoms, pvz., PAK, siūlomi klausimų **šablonai**. Pridedant klausimą
pasirenkama, pagal kurį šabloną jis pildomas, arba **Paprastas klausimas**. Toje pačioje
darbotvarkėje gali būti ir vienų, ir kitų. Bendrame kelių institucijų posėdyje siūlomi visų jų
šablonai.

- **Šablono laukai** – vietoj laisvo aprašymo pildomi iš anksto nustatyti laukai; privalomi
  pažymėti formoje. Pavadinimas sudaromas automatiškai.
- **Privatumas** – priklauso nuo šablono. Klausimo pagal šabloną **Darbuotojo atestacija ar
  konkursas** paviešinti negalima: viešame posėdžio ar renginio puslapyje rodoma tik „Uždaras klausimas“.
- **Klausimo tipas** – šablonas gali jį parinkti iš karto. Darbuotojo atestacija ar konkursas pradedamas
  kaip **Klausimas su balsavimu**, o prireikus tipą galima pakeisti. **Pertrauka** klausimui pagal
  šabloną nesiūloma.
- **Studentų iškeltas klausimas** – šiame šablone neklausiama: tokie klausimai niekada nežymimi kaip
  iškelti studentų.
- **Studentų pozicija** – šiame šablone pildoma [keturiais atskirais laukais](#studentu-pozicija).

Klausimus galima ir **įklijuoti**: pasirink, pagal kurį šabloną pildomos eilutės, ir spausk
**Toliau**. Kiekviena eilutė tampa klausimu, kurio laukus dar galima pataisyti prieš pridedant. Jei
eilutėje parašytos pareigos, procedūra ar laikas (pvz., „Vardas Pavardė, docentas, atestacija“),
jie užpildomi automatiškai.

#### Studento prašymas {#studento-prasymas}

<ChangelogNote date="2026-12-31" title="Šablonas „Studento prašymas“">

Studentų prašymus galima suskirstyti pagal tai, ko prašoma.

</ChangelogNote>

Šablonas **Studento prašymas** skirtas klausimams, kai svarstomas konkretus studento prašymas. Lauke
**Ko prašoma** pasirink:

- **Dalyko įskaitymas** arba **Praktikos įskaitymas**;
- **Praktikos vieta ar atlikimas**;
- **Individualus studijų planas**;
- **Baigiamojo darbo tema ar vadovas**;
- **Kitas prašymas**, pavyzdžiui, studijuoti nuotoliu.

Lauke **Kas įskaitoma ar keičiama** galima patikslinti, pavyzdžiui, „Anglų kalba (IELTS)“. Klausimas gali būti
viešas, todėl studento vardo nerašyk, o su studento numeriu šio lauko išsaugoti nepavyks. Prireikus klausimą
pažymėk privačiu. Šio šablono klausimų tvirtinti nereikia, ir jie neperduodami kitai institucijai.

Jei į studento numerį panašus skaičius yra paprasto viešo klausimo pavadinime ar svarstymo eigoje, forma tai
primena, bet išsaugoti leidžia.

#### Šablono pritaikymas esamiems klausimams {#pritaikyti-sablona}

<ChangelogNote date="2026-12-31" title="Šablonas esamiems klausimams">

Šablonas siūlomas pagal pavadinimą, o sąraše jį galima pritaikyti keliems klausimams iš eilės.

</ChangelogNote>

Jei paprasto klausimo pavadinimas atitinka šabloną, klausimo puslapyje rodomas mygtukas **Naudoti šabloną**.
Atpažinti laukai užpildomi, bet juos patikrink: išsaugojus senas pavadinimas pakeičiamas sudarytu pagal šabloną.

Keliems klausimams iš eilės:

1. Atidaryk **Darbotvarkės klausimai** ir, jei reikia, filtruok pagal **Šablonas** → **Be šablono** ir
   **Institucijos tipas**.
2. Pažymėk klausimus. Pažymėti galima tik tuos, kuriuos gali redaguoti ir kurių institucijai siūlomas šablonas.
3. Spausk **Pritaikyti šabloną** ir, jei tinka keli, pasirink vieną.
4. Kiekvienam klausimui užpildyk laukus ir spausk **Išsaugoti ir toliau** arba **Praleisti**.

Uždarius langą, jau išsaugoti klausimai lieka su šablonu, o kiti nepasikeičia.

#### Šablono keitimas {#keisti-sablona}

Jau sukurto klausimo šabloną galima pakeisti: meniu **⋯** → **Keisti šabloną**. Jei klausimas jau turėjo
svarstymo eigą ar studentų poziciją, kurias pakeičia šablono laukai, senas tekstas lieka klausimo puslapyje
(**Ankstesnė svarstymo eiga**, **Ankstesnė studentų pozicija**). Atsisakius šablono,
jo laukai ištrinami, pavadinimas pakeičiamas bendru, o privatus klausimas lieka privatus.

Kokie šablonai siūlomi, platformos administratorius pažymi institucijos tipo formoje. Ten pat,
paspaudus akies ženkliuką, matyti šablono laukai, privatumas, klausimo tipai ir ar klausimą reikia
patvirtinti.

### Užpildyto klausimo duomenų patvirtinimas {#patvirtinimas}

<ChangelogNote date="2026-12-25" title="Klausimo duomenų patvirtinimas">

Klausimas pagal šabloną laikomas užbaigtu ir perduodamas toliau tik tada, kai kas nors patvirtina jo duomenis.

</ChangelogNote>

Užpildyto darbuotojo atestacijos ar konkurso klausimo duomenis reikia **patvirtinti**. Taip pažymima, kad
viskas įrašyta teisingai. Tai nereiškia, kad klausimui pritarta, ir antro žmogaus nereikia: patvirtinti gali kiekvienas, kas gali
klausimą redaguoti – jį užpildęs atstovas arba koordinatorius.

Prieš patvirtinimą:

1. Peržiūrėk vardą ir pavardę, pareigas, procedūrą ir balsavimo rezultatą. Šiuos duomenis užpildyti būtina.
2. Papildyk studentų poziciją. Patvirtinti galima ir be jos, bet vėliau ji padeda suprasti, kodėl studentai
   taip balsavo.
3. Klausimo puslapio viršuje, dalyje **Klausimo kelias**, pasitikrink, ar nieko netrūksta. Paspaudus trūkstamos dalies
   pavadinimą, pavyzdžiui, **Balsavimo rezultatas**, atveriama jos vieta puslapyje.
4. Ten pat pažiūrėk, kas gaus pranešimą. Jei parašyta **Niekas kitas pranešimo negaus**, kitos institucijos
   atstovams pranešk pats: sistemoje jai nepriskirtas nei sekretorius, nei studentų atstovai.

Tada:

- **Vienas klausimas** – ten pat spausk **Patvirtinti duomenis**. Jei klausimą toliau svarstys kita
  institucija, mygtukas vadinasi **Perduoti**: perduodant kartu patvirtinama, kad duomenys teisingi. Kuri institucija klausimą svarstytų
  toliau, matyti dar prieš pažymint rezultatą.
- **Visas posėdis** – posėdžio puslapio viršuje, pranešime apie nepatvirtintus duomenis, spausk **Patvirtinti visų duomenis**, peržiūrėk klausimų sąrašą ir patvirtink.
  Patvirtinami tik užpildyti klausimai.

Kol klausimo duomenys nepatvirtinti, posėdis nelaikomas užbaigtu. Patvirtinti reikia ir nepriimtų ar
atidėtų klausimų duomenis.

Klausimo puslapyje matyti, kas ir kada patvirtino duomenis. Pakeitus klausimo tipą, šabloną, jo laukus ar
balsavimo rezultatą, patvirtinimas nuimamas ir duomenis reikia patvirtinti iš naujo – apie tai prieš pakeičiant įspėjama. Pastabos, komentarai ir
laikas patvirtinimo nekeičia. Suklydus galima spausti **Atšaukti patvirtinimą**.

### Klausimai iš kitos institucijos {#laukiantys}

<ChangelogNote date="2026-12-25" title="Laukiantys klausimai">

Vienoje institucijoje priimtas ir patvirtintas klausimas pats atsiranda kitos institucijos laukiančiųjų sąraše.

</ChangelogNote>

Kai kuriuos klausimus po vienos institucijos svarsto kita. Pavyzdžiui, fakulteto komisijoje priimtas
profesorius toliau svarstomas Centrinėje priėmimo komisijoje. Jei tai numatyta
[institucijų ryšyje](/sistema/rysiai#perduodami-klausimai), klausimas, kurio sprendimas – **Priimtas**, jį
[patvirtinus](#patvirtinimas) kitoje institucijoje pažymimas **Laukia svarstymo**.

Laukiantys klausimai rodomi:

- institucijos puslapio santraukoje ir ViSAK apžvalgoje (savo institucijų);
- fiksuojant posėdį – pasirinkus **Pridėti laukiančius klausimus**;
- pridedant klausimus prie jau sukurto posėdžio.

#### Klausimo kelias {#kelias}

<ChangelogNote date="2026-12-28" title="Klausimo kelias">

Abi institucijos vienoje vietoje mato, kur klausimas jau svarstytas, kas jį svarstys toliau ir koks rezultatas.

</ChangelogNote>

Dalis **Klausimo kelias** yra klausimo puslapio viršuje ir abiejose institucijose atrodo taip pat. Joje iš eilės
surašytos klausimą svarstančios institucijos, o prie kiekvienos – sprendimas ir posėdžio data arba būsena,
pavyzdžiui, **Laukia svarstymo**. Šalia pavadinimo matyti institucijos nariai: paspaudus nuotraukas, atsiveria
jų sąrašas. Kitos institucijos klausimą atverti gali tik tie, kas turi prieigą prie jo posėdžio. Kad perdavusi
institucija matytų rezultatą, ryšys turi būti [abipusis](/sistema/rysiai#perduodami-klausimai).

#### Laukiančio klausimo puslapis {#laukiancio-puslapis}

Paspaudus laukiantį klausimą sąraše ar pranešime, atsidaro jo puslapis. Jį mato tie, kas fiksuoja klausimą
gavusios institucijos posėdžius. Puslapyje rodoma:

- ankstesnės institucijos sprendimas ir studentų balsas;
- studentų pozicija: šablone **Darbuotojo atestacija ar konkursas** – laukai **Studentų nuomonė** ir
  **Studentų argumentai**. Vertinimo formos pastabos, kitų komisijos narių argumentai, atstovų pastabos ir
  komentarai neperduodami;
- vardas ir pavardė, pareigos ir procedūra.

Ką daryti toliau:

- **Įtraukti į … posėdį** – prideda klausimą prie artimiausio suplanuoto posėdžio. Jei tokio nėra, spausk
  **Fiksuoti posėdį**. Vardas ir pavardė, pareigos ir procedūra įrašomi į naują eilutę, kurią dar galima
  pataisyti. Balsavimą ir studentų poziciją naujos institucijos atstovai pildo patys.
- **Nereikia svarstyti** – meniu **⋯**. Tokie klausimai lieka sąrašo apačioje, iš kur juos galima **Grąžinti**.

Įtrauktas klausimas toliau pildomas kaip įprastas darbotvarkės klausimas, o ankstesnis svarstymas matomas jo kelyje.

Jei patvirtinimas nuimamas, klausimas iš laukiančiųjų dingsta, o jo puslapyje rodoma **Tikslinama**: pokalbis
lieka, bet vardas, rezultatas ir studentų pozicija paslepiami, kol klausimas bus patvirtintas iš naujo.
Ištrynus posėdį, laukiantis klausimas dingsta visai. Į kitos institucijos posėdį jau įtrauktas klausimas ten lieka.
Ištrynus naująjį klausimą, ankstesnis vėl laukia.

#### Pokalbis tarp institucijų {#pokalbis}

<ChangelogNote date="2026-12-28" title="Pokalbis tarp institucijų">

Prie perduoto klausimo atstovai gali susirašyti su kita institucija.

</ChangelogNote>

Prie perduoto klausimo galima susirašyti su kita institucija, pavyzdžiui, paklausti, kada jis bus svarstomas.
Dalyje **Klausimo kelias**, prie kitos institucijos, spausk **Pradėti pokalbį**, o jei jau rašyta – **Pokalbis**.

Šį pokalbį mato ir rašyti gali abi institucijos: tie, kas mato bent vieną iš susietų klausimų arba fiksuoja
klausimą gavusios institucijos posėdžius. Pats klausimas ir įprasti jo [komentarai](/visak/komentarai) kitai institucijai
dėl to neatsiveria. Pokalbis atsiranda, kai kitai institucijai pranešama apie klausimą arba ji pati ką nors su juo padaro.

## Veiksmai

### Rezultato žymėjimas {#rezultatas}

Klausimo puslapyje rezultatas žymimas **vienu paspaudimu** – redagavimo režimo nėra, pakeitimai
išsaugomi automatiškai. Pažymėtas atsakymas susitraukia; jį galima pakeisti arba grąžinti į
„nefiksuota“. Pavadinimą ir laiką keisk mygtuku **Redaguoti**, o svarstymo eigą ir studentų poziciją rašyk pačiame puslapyje.
Kai tą patį klausimą pildo keli žmonės, kolegos atsakymai puslapyje atsiranda patys, o viršuje trumpai
parodoma, kas juos pakeitė. Tavo dar neišsaugoti pakeitimai lieka.
Kairėje nuo pavadinimo esančiame numerio žymeklyje (`X / Y`) galima atverti visą darbotvarkę arba rodyklėmis pereiti prie ankstesnio ir kito klausimo; po pavadinimu pateikiamos nuorodos į instituciją ir posėdį.

### Klausimų pridėjimas ir tvarka

Klausimai pridedami posėdžio puslapyje (žr. [Posėdžiai](/visak/posedziai)); nauji atsiranda
darbotvarkės gale. PAK posėdyje eilutės pildomos pagal šabloną.
**Kitas klausimas** prideda įprastą klausimą su pavadinimu (pvz., darbotvarkės
tvirtinimą). Tvarką keisk posėdžio darbotvarkėje (**Keisti tvarką**).

### Ištrynimas {#istrynimas}

Klausimas ištrinamas **visam laikui** – jis nepatenka į šiukšliadėžę. Ištrynus posėdį, jo klausimai
išsaugomi kartu su juo šiukšliadėžėje: kol posėdis ten, jie nerodomi paieškoje, o jų puslapiai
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

| Veiksmas                                     | Bet kuris narys | Institucijos narys posėdžio metu | Atstovai ir posėdžių registruotojai | Padalinio administratoriai | Matyti visas VU SA atstovavimo veiklas | Pilnai administruoti ir matyti vusa.lt |
| -------------------------------------------- | --------------- | -------------------------------- | ----------------------------------- | -------------------------- | -------------------------------------- | -------------------------------------- |
| Matyti viešo posėdžio klausimus (be pastabų) | ✓               | ✓                                | ✓                                   | ✓                          | ✓                                      | ✓                                      |
| Matyti klausimą su pastabomis                | –               | ✓                                | ✓, savo institucijų                 | ✓, savo padalinio          | ✓, visų padalinių                      | ✓                                      |
| Pridėti klausimų                             | –               | ✓                                | ✓, savo institucijų                 | ✓, savo padalinio          | –                                      | ✓                                      |
| Keisti tvarką                                | –               | ✓                                | ✓, savo institucijų                 | ✓, savo padalinio          | –                                      | ✓                                      |
| Žymėti rezultatą, redaguoti, ištrinti        | –               | ✓                                | ✓, savo institucijų                 | ✓, savo padalinio          | –                                      | ✓                                      |
| Susieti ir atsieti problemas                 | –               | ✓                                | ✓, savo institucijų                 | ✓, savo padalinio          | –                                      | ✓                                      |

Šias atsakomybes turi:

- **Atstovai ir posėdžių registruotojai**: „Atstovauti studentams (-ėms) savo darinyje“, „Registruoti padalinio susirinkimus ir dokumentus“.
- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“.

Institucijos narys posėdžio metu – žmogus, kuris posėdžio dieną ėjo pareigas jo institucijoje, net
jei jo pareigos jau baigėsi. Jis klausimus pildo taip pat, kaip ir patį posėdį; jo pakeitimai matomi
posėdžio istorijoje. **Revizuoti VU SA veiklą** mato visų padalinių klausimus, o tvarko tik savo
institucijų posėdžių klausimus.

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

- Kai kita institucija perduoda [klausimų](#laukiantys), pranešimą gauna juos svarstysiančios institucijos
  dabartiniai sekretoriai, o jei jų nėra – studentų atstovai. Jis siunčiamas iš karto, kai klausimas
  [patvirtinamas](#patvirtinimas), o patvirtinus kelis klausimus kartu ateina vienas; žmonių vardai jame nerašomi. Pranešimas apie vieną klausimą atveria jo puslapį, apie kelis – institucijos sąrašą. Ar pranešimas ateis ir el. paštu, pasirenkama
  [pranešimų nustatymuose](/mano/pranesimai).
- Apie naują žinutę [pokalbyje tarp institucijų](#pokalbis) pranešama abiejų institucijų sekretoriams, o jei jų
  nėra – studentų atstovams, ir klausimą patvirtinusiam žmogui. Žmogaus, dėl kurio svarstoma, vardas antraštėje nerašomas.

Kai darbotvarkėje yra vidaus klausimų, pranešimas apie jos užpildymą siunčiamas tik visus juos
skaityti galintiems gavėjams.

Plačiau – [Posėdžiai](/visak/posedziai#pranesimai) ir [Užduotys](/mano/uzduotys).
