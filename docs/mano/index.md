---
doc_status: reviewed
title: Mano
last_reviewed: 2026-11-12
tests:
  - tests/Feature/Season/SeasonTreeOrnamentTest.php
  - tests/Feature/Admin/Management/UserActivityRequestsTest.php
  - resources/js/Pages/Admin/__tests__/ShowAdminHome.component.test.ts
  - resources/js/Components/Home/__tests__/SiteContentLists.component.test.ts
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

<DocScreenshot name="admin-home" alt="Mano VU SA pradžia: tavo užduotys, greiti veiksmai ir artimiausi posėdžiai" caption="Pradžia – užduotys ir artimiausi tavo posėdžiai vienoje vietoje." href="/mano" />

<DocScreenshot name="admin-home-phone" phone alt="Pradžia telefone: užduotys, institucijos ir apatinė juosta su Mano, Užduotys, Veiksmai, Pranešimai ir Meniu" caption="Telefone skiltys ir Veiksmai perkeliami į apatinę juostą." />

Pradžios puslapio turinys priklauso nuo tavo pareigybių: studentų atstovas mato savo institucijų
posėdžius ir jų užduotis, išteklių valdytojas – tvirtinimo laukiančias rezervacijas.

**Naujausios naujienos** ir **Artimiausi renginiai** veda į viešą svetainę. Paspaudus įrašą,
jo viešas puslapis atveriamas tame pačiame naršyklės skirtuke; atgal galima grįžti naršyklės mygtuku.

## Pradėti ir grįžti prie darbo {#pradzia}

Pradžioje rodomos iki trijų neužbaigtų užduočių, kurių terminas jau praėjęs arba sueis per
artimiausias 14 dienų. Pirmiausia rodoma anksčiausią terminą turinti užduotis, todėl vėluojančios
užduotys pateikiamos prieš būsimas. Likusių užduočių skaičius apima visas tavo neužbaigtas užduotis.

<ChangelogNote date="2026-10-02" title="Pradžia rodo tai, ką turi padaryti">

Užduotys ir artimiausi posėdžiai padeda grįžti prie darbo. Nebaigtą rezervaciją galima tęsti iš jos
nuorodos; senasis pirmųjų žingsnių kontrolinis sąrašas ir pareigų pokyčių juosta pašalinti.

</ChangelogNote>

**Eiti į** rodo tau prieinamas sritis ir skiltis. **Veiksmai** atveria leidžiamus
veiksmus. **Greiti veiksmai** kompiuteryje rodo iki keturių dažniausiai laukiamų veiksmų: pirmiausia
**Fiksuoti posėdį** ir šalia jo **Posėdžio nebuvo**, tada **Nauja problema** ir po vieną kitų tau
prieinamų sričių veiksmą. ViSAK apžvalga skirta tavo institucijoms, [Padaliniai](/visak/padaliniai) – laiko
juostai ir prieinamiems padalinių rodikliams.

Jei pradėjai rezervaciją, bet jos nepateikei, Pradžioje gali ją tęsti. Krepšelis saugomas
serveryje ir daiktų dar neužima (plačiau – [Rezervacijos](/rezervacijos/rezervacijos)).

Pirmą kartą Pradžios turas parodo svarbiausias vietas. Jį vėl galima paleisti per paskyros meniu
**Pagalba → Parodyk, kaip veikia**, jei puslapis turi turą. Pareigos ir prieigos pokyčių
istorija pateikiama puslapyje [Paskyra ir prieiga](/mano/paskyra-ir-prieiga), o gauti pranešimai –
[Pranešimų puslapyje](/mano/pranesimai).

### Laukia tavo atsakymo {#veiklos-uzklausos}

Po užduotimis rodomos iki trijų tau gautų galiojančių neatsakytų veiklos užklausų, pirmiausia tos, kurių terminas baigsis greičiausiai. **Atsakyti** atveria atsakymo puslapį, o nuoroda **Visos veiklos užklausos** – [visą tavo istoriją](/mano/paskyra-ir-prieiga#veiklos-uzklausos). Atsakytos, užbaigtos ir pasibaigusios užklausos Pradžioje neberodomos, bet lieka asmeninėje istorijoje.

## Techninė informacija {#technine-informacija}

- Pradžios puslapis – `ShowAdminHome.vue`; skyriai, kurių tau nereikia (pvz., institucijos, kai jų
  neturi), nerodomi, o likę užima jų vietą.
- Kad puslapis telpa telefone, planšetėje ir kompiuteryje (390, 820, 1180 ir 1440 px pločio ekranuose,
  šviesia ir tamsia tema), tikrina `AdminHomeLayoutTest`.

## Sezoninė eglutė

Įjungus kalėdinį sezoną, prisijungę nariai gali papuošti bendrą eglutę. Visi gali rinktis stiklinį burbulą (vienos arba dviejų susiliejančių spalvų), šiaudinuką, aukštą šiaudinuką, šiaudinį sodą, popierinę žvaigždę, veltinio pirštinę, keraminį varpelį arba medinį paukštelį. Skiltyje *VU SA žaisliukai* – iš faneros išpjauti ir nudažyti VU SA ženklai, tarp jų ir istoriniai (pvz., KnF pelėda, GMF bebras, FsF varna, VU SA vėžliukas su Kalėdų kepure). Juos randi **advento kalendoriuje**: nuo gruodžio 1 d. kasdien atsidaro vienos durelės, o už jų esantis ženklas atsiduria tavo dėžutėje. Praleistas dureles gali atidaryti bet kada, būsimos lieka uždarytos; kabinti vis tiek gali vieną žaisliuką. Kol turi neatidarytų langelių, Pradžioje šalia kelio į eglutę tai primenama.

Žaisliuką galima papuošti: VU SA ženklui pasirinkti medžiagą, bet kuriam žaisliukui – siūlą ir kortelės rėmelį. Dažyta fanera, virvutė ir šiaudinukų rėmelis skirti visiems. Kitos puošmenos atrakinamos ir lieka atrakintos visam sezonui:

| Kada atrakinama | Medžiaga | Siūlas | Kortelės rėmelis |
|---|---|---|---|
| Visos tavo institucijos žalios | paauksuota, porcelianas | dryžuota virvutė, atlaso juostelė | snaigės, eglės šakelė |
| Bent 80 % bet kurio tavo padalinio institucijų žalios (skaičiuojamos ir institucijos be atstovų) | vitražas, krištolas | auksinė virvelė, karoliukai | tautinė juosta, auksiniai raštai |

Puošmenoms atrakinti skaičiuojamos tik aktyvios institucijos, įtrauktos į atstovavimo statistiką. Kiek institucijų dar trūksta, rodoma prie užrakintų puošmenų, o padalinio puošmena nurodo, kuris padalinys ją atrakino.

Paspaudus žaisliuką eglutėje (arba įrašą eglutės istorijoje) jis atsiveria didesniame lange: matai, kas jį pakabino, sveikinimą ir širdeles. Savo žaisliuko lange parašai ar pakeiti sveikinimą ir pasirenki kortelės rėmelį – tai žaisliuko nepajudina. Širdelę kito sveikinimui gali padovanoti ir tiesiai iš eglutės istorijos; jei jau padovanojai, širdelė užpildyta. „Rasti mano“ tik parodo, kur kabo tavo žaisliukas: jis sujuda ir sušvinta.

Išsaugojus sveikinimą kortelėje rodoma „Išsaugota“. Jei išsaugoti nepavyksta, klaida rodoma tame pačiame lange. Superadministratoriai gali paslėpti ir vėl parodyti sveikinimus bei peržiūrėti paslėptą tekstą ir uždarytose eglutėse. Advento durelių būsena ir žaisliuko perkabinimo laikas atsinaujina atvertame puslapyje.

Sniegas ant šakų kaupiasi sezonui einant. Krintantis sniegas priklauso nuo pasirinkto miesto orų. Palietus mažą žaisliuką po telefono antrašte, prasideda snygis, o palietus dar kartą jis sustoja.
