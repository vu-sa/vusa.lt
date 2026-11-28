---
doc_status: reviewed
title: Mano
last_reviewed: 2026-11-26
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

Darbo sritis **Mano** – pirmas puslapis po prisijungimo (`/mano`). Ji atsako į klausimą *kas laukia
manęs?*: tau priskirtos užduotys, artimiausi tavo posėdžiai, tavo rezervacijos ir nauji pranešimai.
Sritis rodoma **visiems** naudotojams.

| Skiltis | Adresas | Kas mato |
|---|---|---|
| Apžvalga | `/mano` | Visi |
| Užduotys | `/mano/tasks` | Visi – tik savo užduotis |
| Pranešimai (varpelis) | `/mano/notifications` | Visi – tik savo pranešimus |
| [Mano kelias](/mano/kelias) | `/mano/learning` | Visi |

<DocScreenshot name="admin-home" alt="Mano VU SA pradžia: tavo užduotys, greiti veiksmai ir artimiausi posėdžiai" caption="Virš tavo užduočių ir artimiausių posėdžių matyti nuotraukos juosta su data ir pasisveikinimu." href="/mano" />

<DocScreenshot name="admin-home-phone" phone alt="Pradžia telefone: užduotys, institucijos ir apatinė juosta su Mano, Užduotys, Veiksmai, Pranešimai ir Meniu" caption="Telefone skiltys ir Veiksmai perkeliami į apatinę juostą." />

Pradžios puslapio turinys priklauso nuo tavo pareigybių: studentų atstovas mato savo institucijų
posėdžius ir jų užduotis, išteklių valdytojas – tvirtinimo laukiančias rezervacijas.
Žiemos fonas už sąrašų ir nuorodų plytelių švelniai suliejamas.

**Naujausios naujienos** ir **Artimiausi renginiai** veda į viešą svetainę. Paspaudus įrašą,
jo viešas puslapis atveriamas tame pačiame naršyklės skirtuke; atgal galima grįžti naršyklės mygtuku.

## Pradėti ir grįžti prie darbo {#pradzia}

Pradžioje rodomos iki trijų neužbaigtų užduočių, kurių terminas jau praėjęs arba sueis per
artimiausias 14 dienų. Pirmiausia rodoma anksčiausią terminą turinti užduotis, todėl vėluojančios
užduotys pateikiamos prieš būsimas. Likusių užduočių skaičius apima visas tavo neužbaigtas užduotis. Jei užduoties posėdis pašalintas, užduotis rodoma kaip tekstas.

<ChangelogNote date="2026-10-02" title="Pradžia rodo tai, ką turi padaryti">

Užduotys ir artimiausi posėdžiai padeda grįžti prie darbo. Nebaigtą rezervaciją galima tęsti iš jos
nuorodos; senasis pirmųjų žingsnių kontrolinis sąrašas ir pareigų pokyčių juosta pašalinti.

</ChangelogNote>

**Eiti į** rodo tau prieinamas sritis ir skiltis. **Veiksmai** atveria leidžiamus
veiksmus. **Greiti veiksmai** rodo iki keturių eilučių su dažniausiais veiksmais: pirmoje eilutėje
šalia vienas kito **Pranešk apie posėdį** ir **Posėdžio nebuvo**, tada **Pranešk apie studentų problemą**,
**Rezervuok VU SA įrangą** ir **Kreipkis dėl vusa.lt pagalbos**. ViSAK apžvalga skirta tavo institucijoms, [Padaliniai](/visak/padaliniai) – laiko
juostai ir prieinamiems padalinių rodikliams.

Jei pradėjai rezervaciją, bet jos nepateikei, Pradžioje gali ją tęsti. Krepšelis saugomas
serveryje ir daiktų dar neužima (plačiau – [Rezervacijos](/rezervacijos/rezervacijos)).

Pirmą kartą Pradžios turas parodo svarbiausias vietas. Jį vėl galima paleisti per paskyros meniu
**Pagalba → Parodyk, kaip veikia**, jei puslapis turi turą. Pareigos ir prieigos pokyčių
istorija pateikiama puslapyje [Paskyra ir prieiga](/mano/paskyra-ir-prieiga), o gauti pranešimai –
[Pranešimų puslapyje](/mano/pranesimai).

### Laukia tavo atsakymo {#veiklos-uzklausos}

Po užduotimis rodomos iki trijų tau gautų galiojančių neatsakytų veiklos užklausų, pirmiausia tos, kurių terminas baigsis greičiausiai. **Atsakyti** atveria atsakymo puslapį, o nuoroda **Visos veiklos užklausos** – [visą tavo istoriją](/mano/paskyra-ir-prieiga#veiklos-uzklausos). Atsakytos, užbaigtos ir pasibaigusios užklausos Pradžioje neberodomos, bet lieka asmeninėje istorijoje.

## Žiemos šventės {#ziemos-sventes}

Nuo gruodžio 1 d. iki sausio 6 d. Mano VU SA pasipuošia žiemos šventėms. Sezono datas ir tai, ar jis vyksta, nustato administratoriai ([Žiemos sezonas](/sistema/nustatymai#ziemos-sezonas)).

<ChangelogNote date="2026-11-28" title="Žiemos šventės Mano VU SA">

Papuošimai, žiemos fonas, bendra eglutė, advento kalendorius ir atrakinamos puošmenos.

</ChangelogNote>

### Papuošimai ir žiemos fonas {#papuosimai}

**Šventinės dekoracijos** – šiaudinė girlianda virš skirtukų ir telefone po antrašte (tamsioje temoje – šiltos lemputės), eglutė Pradžioje ir puslapio įkėlimo vėžliukas su žiemine kepure. Prisijungimo puslapį puošia eglės šaka. **Žiemos fonas** – už puslapio rodomas dangus, debesys ir blankus miškas, o sniegas krenta pagal pasirinkto miesto (Vilniaus, Kauno ar Šiaulių) orą; miestą galima pakeisti orų eilutėje Pradžioje arba eglutės puslapyje.

Formose ir darbo lentose (pvz., redaguojant naujieną) sniegas ir žaisliukai nerodomi, lieka tik dangus.

Pirmą kartą sezono metu atvėrus Mano VU SA, pasirodo uždaromas pranešimas su mygtuku **Peržiūrėti**, atveriančiu trumpą švenčių pristatymą su papuošimų jungikliais. Abu jungikliai yra eglutės mygtuke šalia varpelio, paskyros ir telefono meniu skiltyje **Išvaizda**, taip pat profilio puslapyje. Jie veikia atskirai: išjungus dekoracijas, žiemos fonas lieka, ir atvirkščiai.

Paspaudus vidurinį girliandos žaisliuką (kompiuteryje) ar žaisliuką Pradžioje, kurį laiką smarkiai sninga; paspaudus dar kartą, snygis sustoja. Jei įrenginyje ar Mano VU SA įjungtas judesio mažinimas, žaisliukas tik sublizga.

### Bendra eglutė {#eglute}

Eglutė (`/mano/eglute`) bendra visiems prisijungusiems nariams. Ji pasiekiama iš Pradžios ir paskyros meniu. Laikant telefoną gulsčiai, eglutės istoriją galima slinkti kartu su šoninės juostos turiniu. Kiekvienas gali pakabinti vieną žaisliuką: stiklinį burbulą (vienos arba dviejų susiliejančių spalvų), šiaudinuką, aukštą šiaudinuką, šiaudinį sodą, popierinę žvaigždę, veltinio pirštinę, keraminį varpelį, medinį paukštelį, iškart prieinamą VU SA žaisliuką, pavyzdžiui, COINS obuolį, studentų klubo ar iniciatyvos ženklą (skiltis „Klubų ir iniciatyvų žaisliukai“), pavyzdžiui, ESN žvaigždę ar Kendo klubo herbą, arba iš advento kalendoriaus gautą istorinį VU SA ženkliuką. Žaisliuką galima perkabinti iki eglutės uždarymo.

Eglutė gyva: matyti, kas šiuo metu ją žiūri, kaip kiti neša ir kabina žaisliukus, o nauji sveikinimai ir širdelės atsiranda neperkrovus puslapio. Pažymėjus **Apsimesti vėžliuku**, kiti sąraše „Dabar žiūri“ ir tada, kai neši ar paliesi žaisliuką, mato vėžliuką, o ne tavo vardą ir nuotrauką; pakabintas žaisliukas visada rodo tavo vardą. Pasirinkimas įsimenamas.

Paspaudus žaisliuką eglutėje (arba įrašą eglutės istorijoje) jis atsiveria didesniame lange: matai, kas jį pakabino, sveikinimą ir širdeles. Savo žaisliuko lange parašai ar pakeiti sveikinimą ir pasirenki kortelės rėmelį – tai žaisliuko nepajudina. Išsaugojus rodoma „Išsaugota“, o nepavykus – klaida tame pačiame lange. Širdelę kito sveikinimui gali padovanoti ir tiesiai iš eglutės istorijos; savo žaisliukui širdelės dovanoti negalima. „Rasti mano“ parodo, kur kabo tavo žaisliukas: jis sujuda ir sušvinta.

Skiltyje *VU SA žaisliukai* yra ir **VU SA burbulas** – stiklinis burbulas su VU SA logotipu, renkamas iš keturių VU SA spalvų: raudonas, geltonas, baltas arba tamsus. Logotipas visada baltas arba juodas.

Sezono metu tavo pakabintas žaisliukas matomas ir mažame ženkliuke kampe prie tavo nuotraukos visoje Mano VU SA (pvz., komentaruose, narių sąrašuose), bet ne persidengiančiose nuotraukų grupėse ir ne mažiausiose nuotraukose. Pakabinus ar pakeitus žaisliuką, ženkliukas atsinaujina iš karto. Išjungus **Šventines dekoracijas**, ženkliukų nematai.

Superadministratoriai gali paslėpti netinkamą sveikinimą ir vėl jį parodyti, taip pat ir uždarytoje eglutėje. Paslėptą tekstą mato tik jo autorius ir superadministratoriai.

Sniegas ant šakų kaupiasi sezonui einant. Gruodžio 25 d. eglutė uždaroma: žaisliukų nebegalima kabinti, perkabinti ar dovanoti širdelių. Po sezono eglutę galima peržiūrėti per paskyros meniu.

### Advento kalendorius ir puošmenos {#advento-kalendorius}

Eglutės puslapyje yra **advento kalendorius**. Telefone jį galima atverti iš kompaktiškos eilutės po eglute. Nuo gruodžio 1 d. kasdien gali atverti tos dienos dureles – už kiekvienų laukia istorinis VU SA ženkliukas, pavyzdžiui, KnF pelėda ar VU SA OC tigras. Už paskutiniųjų, 24-ųjų, durelių laukia Klėja su Kalėdų kepure. Kuris ženkliukas laukia, paaiškėja atvėrus dureles. Jis atsiranda žaisliukų dėžutėje, skiltyje „Istoriniai VU SA ženkliukai“. Prie neatidarytų durelių rodoma jų atidarymo data. Praleistas dureles gali atidaryti iki sezono pabaigos. Jau pakabintą istorinį ženkliuką gali vėl rinktis iš dėžutės, net jei jo durelės uždarytos. Kol turi neatidarytų durelių, Pradžioje šalia kelio į eglutę tai primenama.

Žaisliuką galima papuošti: VU SA ženklui pasirinkti medžiagą, bet kuriam žaisliukui – siūlą ir kortelės rėmelį. Dažyta fanera, virvutė ir šiaudinukų rėmelis skirti visiems. Kitos puošmenos atrakinamos ir lieka atrakintos visam sezonui:

| Kada atrakinama | Medžiaga | Siūlas | Kortelės rėmelis |
|---|---|---|---|
| Visų tavo institucijų veikla atnaujinta | paauksuota, porcelianas | dryžuota virvutė, atlaso juostelė | snaigės, eglės šakelė |
| Bent 80 % bet kurio tavo padalinio institucijų veikla atnaujinta (skaičiuojamos ir institucijos be atstovų) | vitražas, krištolas | auksinė virvelė, karoliukai | tautinė juosta, auksiniai raštai |

Veikla atnaujinta, kai institucijoje užregistruotas posėdis arba pranešta, kad jo nebuvo – tai ta pati būsena, kurią rodo Pradžia ir ViSAK. Skaičiuojamos tik aktyvios institucijos, įtrauktos į atstovavimo statistiką. Kiek institucijų dar trūksta, rodoma prie užrakintų puošmenų, o padalinio puošmena nurodo, kuris padalinys ją atrakino.

## Techninė informacija {#technine-informacija}

- Pradžios puslapis – `ShowAdminHome.vue`; skyriai, kurių tau nereikia (pvz., institucijos, kai jų
  neturi), nerodomi, o likę užima jų vietą.
- Kad puslapis telpa telefone, planšetėje ir kompiuteryje (390, 820, 1180 ir 1440 px pločio ekranuose,
  šviesia ir tamsia tema), tikrina `AdminHomeLayoutTest`.
- Žiemos šventės: datos ir jungiklis – `SeasonSettings`, sezono būsena – `App\Support\Season`; eglutės
  gyvas vaizdas eina per Reverb kanalą `season-tree.{metai}`, orai – Open-Meteo (talpinama 15 min.).
