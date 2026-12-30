---
doc_status: reviewed
title: Platforma
last_reviewed: 2026-12-27
tests:
  - tests/Feature/System/AdminNavigationCatalogTest.php
  - resources/js/Components/Layouts/Shell/__tests__/WorkspacePicker.component.test.ts
  - resources/js/Composables/__tests__/useOptimisticVisit.test.ts
  - resources/js/Composables/__tests__/useCollectionSource.test.ts
  - resources/js/Search/admin/Composables/__tests__/useAdminCollectionSearch.pages.test.ts
  - resources/js/Search/core/__tests__/useBaseSearch.test.ts
  - tests/Feature/Profile/UIPreferencesTest.php
  - resources/js/Composables/__tests__/useAdminSearch.test.ts
  - resources/js/Search/admin/Composables/__tests__/useAdminCollectionSearch.initial.test.ts
  - tests/Feature/Api/Admin/RecordAbilitiesApiControllerTest.php
  - resources/js/Utils/__tests__/dateTime.test.ts
  - resources/js/Utils/__tests__/formatMonthAbbr.test.ts
  - resources/js/Composables/__tests__/useRowAbilities.test.ts
  - resources/js/Pages/Admin/Content/__tests__/RecordAbilityRowActions.component.test.ts
  - resources/js/Components/Collection/__tests__/CollectionRowActions.component.test.ts
  - resources/js/Components/Collection/__tests__/CollectionResults.component.test.ts
  - resources/js/Components/Collection/__tests__/CollectionPreviewNavigation.component.test.ts
  - tests/Browser/AdminCollectionPagesTest.php
  - resources/js/Components/Patterns/__tests__/RecordActionMenu.component.test.ts
  - resources/js/Composables/__tests__/useStartFm.test.ts
  - resources/js/Components/Shared/__tests__/StartFmPlayer.component.test.ts
  - resources/js/Components/Patterns/__tests__/TurtleTerrarium.component.test.ts
  - resources/js/Components/Layouts/__tests__/FormPage.component.test.ts
  - resources/js/Components/Patterns/__tests__/ModelTimestamps.component.test.ts
  - resources/js/Components/Patterns/__tests__/SheetForm.component.test.ts
  - resources/js/Components/Collection/__tests__/useCollectionRecordActions.test.ts
  - tests/Browser/CollectionTrashRefreshTest.php
  - tests/Browser/PostCreateNavigationTest.php
  - tests/Feature/Admin/Content/PageControllerTest.php
  - tests/Feature/Api/Admin/ContentEditorTest.php
  - resources/js/Pages/Admin/People/__tests__/CreateRecordNavigation.component.test.ts
  - resources/js/Composables/__tests__/useContentEditor.component.test.ts
  - tests/Feature/System/SharedInertiaPropsTest.php
  - resources/js/Composables/__tests__/useActionWindowCatalog.test.ts
  - tests/Feature/Search/SearchExperienceTest.php
  - tests/Browser/SearchExperienceTest.php
  - resources/js/Search/core/__tests__/SearchExperience.test.ts
  - resources/js/Search/core/__tests__/SearchExperience.component.test.ts
  - resources/js/Components/CommandPalette/__tests__/AdminCommandPalette.component.test.ts
  - resources/js/Search/core/__tests__/FacetOptions.component.test.ts
  - resources/js/__tests__/designTokens.test.ts
  - resources/js/Components/Patterns/__tests__/StatusBadge.component.test.ts
  - resources/js/Components/Layouts/__tests__/FormPage.component.test.ts
  - resources/js/Components/AdminForms/__tests__/DuplicateDutyWarning.component.test.ts
  - resources/js/Components/AdminForms/__tests__/DuplicateUserWarning.component.test.ts
  - resources/js/Components/Pickers/__tests__/SearchSelectDialog.component.test.ts
  - resources/js/Components/Search/__tests__/SearchHitRow.component.test.ts
  - resources/js/Components/Search/__tests__/SearchSplitView.component.test.ts
  - resources/js/Composables/__tests__/useListDetailSelection.test.ts
  - resources/js/Components/Layouts/__tests__/CollectionPage.component.test.ts
  - resources/js/Components/Patterns/__tests__/Preview.component.test.ts
  - tests/Browser/ActionWindowTest.php
  - resources/js/Components/AdminForms/__tests__/InstitutionForm.component.test.ts
  - resources/js/Components/AdminForms/__tests__/ResourceForm.component.test.ts
  - resources/js/Components/AdminForms/__tests__/UserForm.component.test.ts
  - resources/js/Components/AdminForms/__tests__/StudyProgramForm.component.test.ts
  - tests/Browser/AdminDesignSurfaceTest.php
  - tests/Browser/AdminSearchPickerLayoutTest.php
  - tests/Browser/AdminAccessibilityTest.php
  - tests/Browser/AdminShellTest.php
  - tests/Browser/DefaultThemeTest.php
  - tests/Feature/Admin/SoftDeletableResourcesTest.php
  - tests/Feature/Admin/Search/SearchControllerTest.php
  - tests/Feature/Admin/Search/SearchVisibilityParityTest.php
  - resources/js/Components/Layouts/Shell/__tests__/PaletteField.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/ShellTopBar.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/AdminShell.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/MobileBottomBar.component.test.ts
  - resources/js/Composables/__tests__/swPush.test.ts
  - resources/js/Composables/__tests__/useAgendaItemNotes.test.ts
  - resources/js/Composables/__tests__/usePWA.test.ts
  - tests/Feature/System/TranslationIntegrityTest.php
---

# Platforma

Mano VU SA sudaro **darbo sritys** (Mano, ViSAK, Rezervacijos, Svetainė, Organizacija, Sistema, Wiki).
Kiekviena sritis turi skiltis. **ViSAK** skirta tam, kas vyksta atstovaujant (posėdžiai, problemos,
stebėsena), o **Organizacija** – tam, kas yra (nariai, pareigybės, padaliniai). Viršutinė juosta leidžia perjungti sritis, o mygtukas **Veiksmai**
atveria leidžiamus veiksmus: fiksuoti posėdį, pranešti apie jo nebuvimą ar kurti įrašus.

<DocScreenshot name="admin-home" alt="Mano VU SA pradžios puslapis: viršutinė darbo sričių juosta, paieška, veiksmai ir asmeninė pradžia" caption="Pagrindinis Mano VU SA vaizdas: darbo sritys, paieška, mygtukas „Veiksmai“ ir tavo darbai." href="/mano" />

<DocScreenshot name="action-window" narrow alt="Langas „Ką norėtum padaryti?“, atidaromas mygtuku „Veiksmai“" caption="Mygtukas „Veiksmai“ atveria leidžiamų veiksmų langą." />

Veiksmų lange atsakoma po vieną klausimą; grįžus atgal ankstesnis pasirinkimas išsaugomas.

::: info Ko nematai – to neturi
Sritys, skiltys ir veiksmai rodomi tik tada, kai turi teisę jais naudotis. Jie niekada nerodomi
išjungti. Jei kolega mato skiltį, kurios tu nematai, skiriasi jūsų teisės (žr.
[Teisės](/pagrindai/teises)).
:::

## Mygtukai ir klaviatūra {#mygtukai-ir-klaviatura}

<ChangelogNote date="2026-10-02" title="Bendras veiksmų langas ir darbo sričių navigacija">

Vietoje seno administravimo meniu pasirenkama darbo sritis ir jos skiltis. **Veiksmai** rodo
leidžiamus veiksmus; telefono juostose pasiekiami tie patys pagrindiniai darbai.

</ChangelogNote>

<ChangelogNote date="2026-12-25" title="Visi puslapiai viename meniu">

Darbo sričių meniu šalia kiekvienos srities rodomos ir jos skiltys. Susiję puslapiai sudėti į vieną
skiltį, todėl sąrašai trumpesni.

</ChangelogNote>

Darbo sritį keiti viršutinės juostos meniu, o jos skiltis – skirtukuose. Meniu užvedus pelę ant darbo
srities, šalia parodomos jos skiltys: atverk iš karto reikiamą arba paspausk pačią sritį. Planšetėje
pirmas palietimas parodo skiltis, antras – atveria sritį. Klaviatūra tarp sričių ir skilčių
pereinama rodyklėmis.

Kai skiltis turi kelis puslapius, pvz., **Pareigybės** – ir **Pareigybių atnaujinimą**, šalia jos
pavadinimo yra rodyklė. Užvedus pelę ant skilties meniu ar skirtukuose, atsiveria jos puslapių sąrašas.
Planšetėje skirtuko sąrašą atveria rodyklė. Telefone šie puslapiai išvardyti po skiltimi. Visi puslapiai iš
karto matomi lange **Visi skyriai**.

Klaviatūra: **?** parodo sparčiųjų klavišų sąrašą, **/** perkelia į sąrašo paiešką, o
**⌘/Ctrl + K** atveria komandų paletę.

## Paieška ir įrašų pasirinkimas {#paieska-ir-pasirinkimas}

### Rasti skiltį ar įrašą {#bendra-paieska}

Viršutinėje juostoje paspaudus paiešką arba **⌘/Ctrl + K**, atidaroma komandų paletė su
prieinamomis skiltimis, veiksmais ir įrašų paieška. Žvaigždute galima prisegti dažnai naudojamą
puslapį – prisegtos nuorodos rodomos paletės pradžioje. Telefone paieška pasiekiama iš navigacijos.

<ChangelogNote date="2026-11-26" title="Tavo įrašai ir kūrimas komandų paletėje">

Paletėje iš karto matyti tavo institucijos ir pareigybės.

</ChangelogNote>

Atvėrus paletę, **Tavo įrašai** veda į institucijas, kuriose eini pareigas arba esi sekretorius, sekamas
institucijas ir einamas pareigybes. Įvedus „nauj“ arba „sukurti“ rodomos tau prieinamos kūrimo komandos.

Rezultatai pateikiami vienu sąrašu: pirmiausia įrašai, kurių vardas ar pavadinimas sutapo, o
kiekviena eilutė nurodo įrašo rūšį. **Rodyti visus** nuveda į atitinkamą sąrašą su detaliais
filtrais. Randami ir tau prieinami tipai, kategorijos, žymos, studijų programos, formos, padaliniai bei
atsakomybės. Paieška nesuteikia naujų teisių – matai tik tuos įrašus, kuriuos turi teisę matyti.

Puslapiai ir naujienos randami ir pagal išsaugotą turinio tekstą. Lietuvių ir anglų tekstuose paieška
atpažįsta skirtingas žodžio formas ir žodžio pradžią (pvz., „įstat“).

### Grįžti prie sąrašo {#sarasai}

Sąrašo paieška ir filtrai veikia tik tos rūšies įrašams. Pakeitus filtrus ar rikiavimą ir atvėrus
įrašą, grįžus atgal pasirinkta būsena išlieka. Jei tikėtinas įrašas nerodomas, paspausk
**Išvalyti filtrus**; prieš kuriant naują įrašą verta patikrinti, ar jis jau neegzistuoja.

Filtro parinkties skaičius rodo įrašus, atitinkančius paiešką ir **kitus filtrus**, neįskaitant to
filtro pasirinkimo. Kelios vieno filtro reikšmės praplečia rezultatus, o skirtingi filtrai taikomi
kartu. Brūkšnys reiškia, kad skaičius nežinomas. Ilgesniame filtro sąraše parinktį galima rasti per
filtro paieškos laukelį. Filtro antraštėje **Žymėti visus** pažymi visas parinktis iš karto, o
**Išvalyti** nuima to filtro pasirinkimus.

Greitieji veiksmai sąraše (pvz., užduoties pažymėjimas, publikavimas) parodomi iškart; jei
serveris veiksmo nepatvirtina arba nutrūksta ryšys, grąžinama ankstesnė būsena.

### Veiksmai sąraše {#veiksmai-sarase}

Plačiame ekrane įrašo eilutėje rodomas pagrindinis veiksmas (pvz., **Atidaryti**), pieštuko mygtukas,
jei įrašą gali redaguoti, ir meniu **⋯**. Telefone visi veiksmai yra šiame meniu, o redagavimas – pirmas.

<ChangelogNote date="2026-12-25" title="Vienoda veiksmų tvarka">

Meniu **⋯** visur sudarytas vienodai, o ištrynimas visada paskutinis.

</ChangelogNote>

Meniu **⋯** sąrašuose ir įrašų puslapiuose sudarytas vienodai: redagavimas, darbai su įrašu, nuorodos ir
peržiūra, sekimas, o ištrynimas visada paskutinis. Iš sąrašo galima nukopijuoti rezervacijos, ištekliaus,
posėdžio, darbotvarkės klausimo ar formos nuorodą, atverti viešą institucijos, tikslo ar formos puslapį ir
pranešti apie institucijos posėdžius (**Ar vyko posėdis?**).

### Peržiūra šalia sąrašo {#perziura}

<ChangelogNote date="2026-10-25" title="Vienoda įrašų peržiūra">

Sąrašai ir paieška naudoja tą pačią įrašo peržiūrą, o rodyklių klavišais galima pereiti prie kito įrašo.

</ChangelogNote>

Plačiame ekrane palaikomuose sąrašuose galima įjungti **Peržiūrą**: šalia sąrašo rodomi pasirinkto
įrašo pagrindiniai duomenys, būsena ir veiksmai. Pasirinktas įrašas išsaugomas puslapio adrese,
todėl nuoroda atveria tą patį įrašą. Rodyklėmis **↑** / **↓** pereinama prie kito įrašo, o
**Enter** atveria jo puslapį. Visi duomenys ir susijusių įrašų tvarkymas lieka įrašo puslapyje.

### Pasirinkti susijusį įrašą {#pasirinkti-susijusi-irasa}

Kai forma prašo susieti kitą įrašą, pasirinkimo lange galima ieškoti, filtruoti ir peržiūrėti
radinį prieš jį pridedant. Įrašas pasirenkamas paspaudus bet kurią jo eilutės vietą, o rodyklėmis
**↑** / **↓** pereinama prie kito. Telefone radinio duomenis atveria atskiras mygtukas eilutėje.
Nuoroda šalia radinio pavadinimo atveria jo puslapį naujame skirtuke, todėl pasirinkimas išlieka.
Nepasiekiamą išteklių galima peržiūrėti, bet negalima pasirinkti.

Formų nustatymai, kurie įsigalioja tik paspaudus **Išsaugoti**, žymimi varnelėmis; jungikliai
išsaugo pakeitimą iš karto.

Kuriant narį ar pareigybę, įspėjimas apie galimą dublikatą parodo sutapimus, bet savaime
neuždraudžia išsaugoti įrašo. Atverti ar sujungti kitą įrašą siūloma tik turint teisę jį tvarkyti.

<span id="formu-antrastes"></span>

### Klavišai formose {#formu-klavisai}

**⌘/Ctrl + Enter** išsaugo formą.

### Įrašo datos formose {#formu-datos}

Redaguojant išsaugotą įrašą, formoje rodomos **Sukurta** ir **Atnaujinta** datos Vilniaus laiku.
Kuriant naują įrašą datos dar nerodomos.

### Po sukūrimo {#po-sukurimo}

Atskiroje formoje sukūrus narį, pareigybę, instituciją, registracijos formą, problemą, išteklių ar
atsakomybę, atveriamas naujo įrašo puslapis. Sukūrus naujieną, puslapį, renginį, banerį, greitąją nuorodą,
studijų programą, studijų rinkinį ar meniu punktą – jo redagavimo forma.

Jei įrašą gali sukurti, bet negali jo peržiūrėti ar redaguoti, atveriamas prieinamas sąrašas arba
**Pradžia** – sukurtas įrašas lieka išsaugotas. Kuriant instituciją ar pareigybę vedlyje arba
pridedant susijusį įrašą atvertame puslapyje, liekama tame pačiame veiksme.

## Bendrosios platformos galimybės {#bendrosios-galimybes}

### Archyvuoti ar ištrinti? {#archyvavimas}

**Turi istorijos – archyvuok. Sukurta per klaidą – ištrink.** Archyvuojamos institucijos, pareigybės, studijų
programos, ištekliai, institucijų ir pareigybių tipai.

|              | Archyvuotas įrašas                                                   | Ištrintas įrašas                     |
| ------------ | -------------------------------------------------------------------- | ------------------------------------ |
| Kada tinka   | Nebenaudojamas, bet turi praeitį: laikotarpių, posėdžių, rezervacijų | Sukurtas per klaidą arba pasikartoja |
| Kur randamas | Tame pačiame sąraše, filtras **Būsena**                              | Šiukšliadėžėje                       |
| Istorija     | Matoma                                                               | Paslepiama kartu su įrašu            |
| Redagavimas  | Negalimas niekam, kol įrašas negrąžintas iš archyvo                  | Negalimas, kol įrašas neatkurtas     |

- **Archyvuoti** gali tie, kas gali įrašą redaguoti: įrašo ar jo eilutės meniu **⋯** arba formos apačioje.
- Archyvuoto įrašo negali keisti ir superadministratoriai. Prireikus pataisyti istoriją, įrašas grąžinamas mygtuku
  **Grąžinti iš archyvo**, pataisomas ir vėl archyvuojamas.
- Archyvuoti įrašai nesiūlomi kuriant naujus, bet lieka ten, kur jau buvo pasirinkti.
- Institucijos, pareigybės, programos ar ištekliaus, turinčio istorijos, ištrinti negalima: paspaudus **Ištrinti**
  parodoma, kas jame yra, ir siūloma archyvuoti.
- Anksčiau ištrintus įrašus su istorija iš šiukšliadėžės galima **Perkelti į archyvą**, po vieną arba pažymėjus kelis.
- Nariai nearchyvuojami. Pasibaigus pareigoms, narys tampa [buvusiu](/organizacija/nariai#sarasas), nieko daryti nereikia.

<ChangelogNote date="2026-12-27" title="Archyvavimas">

Vietoj būsenos „Nebeveikianti“ įrašai archyvuojami: jie lieka matomi, bet jų keisti nebegalima.

</ChangelogNote>

### Šiukšliadėžė ir atkūrimas {#siuksline}

Turinio ir konfigūracijos įrašai (naujienos, puslapiai, baneriai, kalendoriaus renginiai, failai,
ištekliai, institucijos, posėdžiai, problemos) ištrynus perkeliami į **šiukšliadėžę**:

- Prie kiekvieno įrašo rodoma, kada jis ištrintas.
- Turint trynimo teisę įrašą galima grąžinti mygtuku **Atkurti** (sąrašo meniu **⋯**).
  Atkūrus vieną įrašą, pranešime rodomas mygtukas **Atidaryti**.
- Jei šiukšliadėžėje yra ir susijusių įrašų, paspaudus **Atkurti** galima pažymėti, kas grįš kartu
  (žr. [žemiau](#atkurti-susijusius)).
- Ištrinta institucija ar posėdis atveriami peržiūroje šalia sąrašo. Prie institucijos matyti jos
  pareigybės, jas ėję žmonės ir posėdžiai, o ištrintieji pažymėti.
- Ištrinant instituciją, kartu ištrinamos ir jos pareigybės. Prieš patvirtinant parodoma, kiek jų.
- **Ištrinti visam laikui** leidžiama tik turint negrįžtamo trynimo teisę (pvz., atsakomybę
  **Pilnai administruoti ir matyti vusa.lt** arba superadministratoriui) ir tik tada, kai nėra tai
  draudžiančių ryšių. Skaičiuojami ir šiukšliadėžėje esantys susiję įrašai.
- Šiukšliadėžėje galima pažymėti kelis arba visus rodomus įrašus ir juos kartu **Atkurti** arba
  **Ištrinti visam laikui** – vienu metu iki 100. Jei kurio nors pažymėto įrašo ištrinti negalima, šalia
  mygtuko rodoma, kiek įrašų bus ištrinta, o kiti lieka šiukšliadėžėje. Įrašai, kurių negali nei atkurti, nei
  ištrinti, nepažymimi.
- **Operaciniai įrašai** (pvz., **rezervacijos**) į šiukšliadėžę nekeliami – jie ištrinami iš karto
  visam laikui.

#### Susijusių įrašų atkūrimas {#atkurti-susijusius}

<ChangelogNote date="2026-12-28" title="Susijusių įrašų atkūrimas">

Atkuriant įrašą, iš karto galima grąžinti ir su juo susijusius ištrintus įrašus.

</ChangelogNote>

| Atkuriama                        | Kartu siūloma                                  |
| -------------------------------- | ---------------------------------------------- |
| Institucija                      | Pareigybės ir jas ėję žmonės, posėdžiai, tipai |
| Pareigybė                        | Institucija, pareigas ėję žmonės, tipai        |
| Narys                            | Eitos pareigybės ir jų institucijos            |
| Posėdis                          | Institucijos ir kalendoriaus renginys          |
| Kalendoriaus renginys            | Posėdis                                        |
| Puslapis ar naujiena             | Versija kita kalba                             |
| Pareigybės ar institucijos tipas | Jį turintys įrašai                             |

- Žmonės iš pradžių nepažymėti: atkurtas narys, kurio pareigos dar nesibaigė, atgauna jų suteiktą
  prieigą. Tai parašyta prie jo vardo.
- Ištrintos institucijos pareigybė grįžta tik kartu su institucija, todėl ši pažymėta ir jos
  atžymėti negalima.
- Rodomi tik tie įrašai, kuriuos gali atkurti.
- Veikiančios institucijos ištrintas pareigybes rasi ir jos puslapyje: skilties **Pareigybės**
  viršuje paspausk **Ištrintos**.

### Daugiakalbiškumas ir vertimai {#vertimai}

Atvėrus svetainės nuorodą be kalbos kodo, ji nukreipia į pasirinktos kalbos puslapį, išsaugodama
filtrus ir paiešką.

- **Formose su verčiamais laukais** kalba perjungiama vienu **LT | EN** jungikliu (jei verčiamas
  tik vienas laukas – prie jo). Taškas ant kalbos mygtuko žymi trūkstamą tekstą, o nepavykus
  išsaugoti atveriama kalba su klaida. Privalomi laukai pažymėti `*`.
- **Peržiūroje** rodoma pasirinkta kalba; jei vertimo nėra, rodoma kita turima kalba. Puslapiai ir
  naujienos turi [atskirus susietus įrašus kiekvienai kalbai](/svetaine/puslapiai#kalbu-versijos).

### Datos ir laikas {#datos}

<ChangelogNote date="2026-11-03" title="Vienodos datos">

Datos ir laikas visur rodomi vienodai.

</ChangelogNote>

Datos ir laikas platformoje ir vusa.lt visada rodomi **Vilniaus laiku**, nepriklausomai nuo įrenginio laiko juostos. Netolimos datos rašomos santykinai („vakar“, „po 3 d.“), o senesnės nei savaitė – kaip data (`2026-09-19`).

### Pagalbos užklausos {#pagalbos-uzklausos}

Pastebėjus klaidą ar problemą platformoje, paskyros meniu per **Pagalba → Pranešti apie vusa.lt
problemą** galima pateikti pagalbos užklausą (pridedamas dabartinio puslapio adresas). Savo
užklausas rasi skiltyje **Mano → Užklausos → Pagalbos užklausos**; jų sprendimo eiga aprašyta
[Pagalbos užklausose](/sistema/pagalbos-uzklausos).

## Spalvos, ženklai ir formos {#spalvos-zenklai-ir-formos}

### Būsenos {#busenos}

Paieškoje, pranešimuose ir prie įrašų ikonos spalva rodo, kam jis priklauso: mėlynai violetinė – posėdžiams,
problemoms ir tikslams, žalia – institucijoms, padaliniams ir studijų programoms, violetinė – žmonėms ir
pareigybėms, rožinė – svetainės turiniui, gelsva – dokumentams, mėlyna – rezervacijoms, žalsvai mėlyna –
formoms ir užklausoms, oranžinė – užduotims ir mokymuisi. Apžvalgos ir nustatymai lieka pilki.

Būsenos ženkliukas visada turi tekstą; spalva padeda greitai atskirti skubumą:

| Spalva    | Ką reiškia                               | Pavyzdžiai                               |
| --------- | ---------------------------------------- | ---------------------------------------- |
| Pilka     | Juodraštis, atšaukta, archyvuota         | juodraštis, atšaukta                     |
| Mėlyna    | Pateikta arba artėja                     | pateikta, artėjantis posėdis             |
| Violetinė | Vyksta                                   | vykdoma                                  |
| Gintarinė | Reikia tavo veiksmo arba trūksta duomenų | laukia sprendimo, neišsaugoti pakeitimai |
| Žalia     | Atlikta, patvirtinta                     | atlikta, patvirtinta                     |
| Raudona   | Vėluoja, atmesta, nepavyko               | vėluoja, atmesta                         |

### Įrašo puslapis {#iraso-puslapis}

<ChangelogNote date="2026-12-02" title="Veiksmai vienoje vietoje">

Įrašo puslapio veiksmai rodomi prie pavadinimo: **Pridėti** atveria neprivalomus papildymus, o
**⋯** – kitus veiksmus.

</ChangelogNote>

### Kitų žmonių pakeitimai {#gyvi-pakeitimai}

Posėdžio ir rezervacijos puslapiai atsinaujina patys, kai įrašą pakeičia kas nors kitas. Virš pavadinimo trumpam parodoma, kas jį pakeitė ir kiek eilučių pridėjo, pataisė, perkėlė ar pašalino, o pasikeitusios eilutės pažymimos. Įrašą ištrynus, ten lieka užrašas „ištrinta“.

Kol rašai arba turi atidarytą langą, puslapis nesikeičia: rodoma „yra pakeitimų“, ir jie pritaikomi baigus. Nutrūkus ryšiui, pakeitimai pasirodo jam atsistačius arba atnaujinus puslapį.

<ChangelogNote date="2026-12-26" title="Kitų žmonių pakeitimai matomi iš karto">

Iki 2026-12-26 kitų žmonių pakeitimai pasirodydavo tik iš naujo atvėrus puslapį.

</ChangelogNote>

### Pakeitimų istorija {#pakeitimu-istorija}

Įrašo puslapio meniu **⋯** pasirink **Pakeitimų istorija**: matyti, kas, kada ir ką pakeitė, kokia buvo
ankstesnė reikšmė. Prie įrašo rodomi ir jo dalių pakeitimai, pavyzdžiui, institucijos istorijoje –
pareigų datos, kadencijos ir sekretoriai, o rezervacijos – daiktų kiekis ir laikas.

- Istorija saugoma dvejus metus, senesni pakeitimai ištrinami patys.
- Ištrynus registraciją, formos istorijoje lieka tik jos pateikimo laikas, be vardo ir atsakymų.
- Dar neprasidėjusių pareigų pakeitimus ir sekretorių sąrašo pakeitimus mato tik galintys redaguoti instituciją.
- Komentarai ir užduotys į istoriją neįrašomi: prie jų pačių matyti autorius ir data.

### Laiko juostų žymėjimas {#didžiosios-raidės-ir-kampai}

Posėdžių ir pareigybių laiko juostose gintarinė spalva žymi neišsaugotus pakeitimus arba vietas,
kurioms reikia dėmesio.

### Tema ir įrenginiai

- Platforma pagal nutylėjimą atsidaro **šviesia tema**. Tamsią temą galima įjungti paskyros
  meniu (paspaudus savo vardą) → **Tamsi tema**; pasirinkimas išsaugomas. Fonas, oras ir Pradžios nuotrauka keičiami
  [Išvaizdos puslapyje](/mano/paskyra-ir-prieiga#isvaizda).
- Prieinamumo valdikliai (teksto dydis, kontrastas, nuorodų pabraukimas, sumažintas judesys)
  pasiekiami per **Išvaizda → Prieinamumas** – plačiau
  [Paskyroje ir prieigoje](/mano/paskyra-ir-prieiga#prieinamumas).
- Telefone ir planšetėje pasiekiamos tos pačios funkcijos kaip kompiuteryje; mygtukas **Veiksmai**
  ir pranešimai yra apatinėje juostoje.

## Sąrašo eilutės veiksmai {#eilutes-veiksmai}

Sąraše prie kiekvienos eilutės rodomas pagrindinis veiksmas (pvz., **Darbotvarkė**, **Redaguoti**
arba **Atidaryti**), o kiti leidžiami veiksmai (tarp jų ištrynimas ir atkūrimas) yra meniu **⋯**.
Stulpelius su rikiavimo rodyklėmis galima rikiuoti paspaudus antraštę arba per **Rikiuoti**.
Daugumoje lentelių stulpelio plotis keičiamas tempiant jo antraštės dešinį kraštą, o dukart jį spustelėjus grąžinamas
pradinis. Plotis įsimenamas toje naršyklėje.

## Programėlė telefone {#programele-telefone}

<ChangelogNote date="2026-11-26" title="Programėlė telefone">

Piktogramos meniu tiesiai atveria užduotis ar pranešimus.

</ChangelogNote>

Be ryšio atvėrus programėlę, prisijunk prie interneto ir spausk **Bandyti dar kartą**. Palaikomuose įrenginiuose palaikyk nuspaudęs programėlės piktogramą, kad tiesiai atvertum užduotis ar pranešimus.

Puslapį ir jo sąrašus atnaujinsi patraukdamas jį žemyn nuo paties viršaus. Formose ir atvertuose languose tai neveikia,
kad neprarastum įrašyto teksto.

Jei nepavyko išsaugoti darbotvarkės klausimo pastabų, tuo pačiu įrenginiu ir ta pačia paskyra grįžk
į klausimą – galėsi sujungti juodraštį su pastabomis arba jį atmesti.

## START FM {#start-fm}

Studentų radijo gali klausytis pasirinkęs **Klausyti START FM** paskyros meniu, telefono meniu arba
komandų paletėje (viešoje svetainėje – mygtuku **Start FM** apačioje). Telefone garsumo
valdikliai išskleidžiami garsiakalbio mygtuku; jei naršyklė neleidžia keisti garsumo, naudok
įrenginio mygtukus. Paspaudus judančius stulpelius grotuvas susitraukia iki jų, o paspaudus dar kartą
vėl atsiveria. Svetainės ir įrenginio grotuvuose matyti, kas dabar groja. Jei radijo siųstame
kūrinio ar laidos pavadinime jau yra „START FM“, tas užrašas rodomas vieną kartą.
Kol radijas groja, tuščių sąrašų vėžliukas užsideda ausines ir linksi į ritmą.

Jei Mano VU SA įjungtas fonas, groja radijas, matai vėžliuką ir 20 sekundžių nieko nespaudi, meniu ir
puslapis pamažu išnyksta – lieka tik fonas, vėžliukas ir grotuvo stulpeliai. Tamsioje
temoje dangus už eglių ir žvaigždės mirga į ritmą. Viskas sugrįžta paspaudus
vėžliuką ar bet kurį klavišą arba sustabdžius radiją. Pranešimai palaukia, kol sugrįši.

Pereinant tarp tos pačios svetainės puslapių klausymas tęsiasi. Perkrovus puslapį arba perėjus tarp
viešos svetainės ir Mano VU SA radijas sustoja, o pranešimas paklausia, ar nori klausyti toliau.
Jį uždarius, kitą kartą paklausiama tik tada, kai radiją vėl įsijungi. Nepavykus prisijungti,
grotuve galima bandyti dar kartą.
