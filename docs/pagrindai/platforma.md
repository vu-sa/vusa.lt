---
doc_status: reviewed
title: Platforma
last_reviewed: 2026-12-02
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

Mano VU SA sudaro **darbo sritys** (Mano, ViSAK, Rezervacijos, Svetainė, Organizacija, Sistema).
Kiekviena sritis turi skiltis. Viršutinė juosta leidžia perjungti sritis, o mygtukas **Veiksmai**
atveria leidžiamus veiksmus: fiksuoti posėdį, pranešti apie jo nebuvimą ar kurti įrašus.

<DocScreenshot name="action-window" narrow alt="Langas „Ką norėtum padaryti?“, atidaromas mygtuku „Veiksmai“" caption="Mygtukas „Veiksmai“ viršutinėje juostoje atveria šį langą." />

Lango pasirinkimų „Kaip studentų atstovas“, „Kaip VU SA narys“ ir „Kaip koordinatorius“ galūnės
pritaikomos pagal tavo profilio įvardžius, o jų nesant – pagal vardą. Pavyzdžiui, pasirinkus
„ji / jos“, matysi „Kaip studentų atstovė“ ir „Kaip koordinatorė“.

Lange atsakoma po vieną klausimą. Grįžus atgal rodykle lango viršuje, anksčiau pasirinktas atsakymas
(institucija, data, laikotarpis ar prašymo rūšis) lieka pažymėtas, todėl matai, ką buvai pasirinkęs.

::: info Ko nematai – to neturi
Sritys, skiltys ir veiksmai rodomi tik tada, kai turi teisę jais naudotis. Jie niekada nerodomi
išjungti. Jei kolega mato skiltį, kurios tu nematai, skiriasi jūsų teisės (žr.
[Teisės ir rolės](/pagrindai/teises)).
:::

## Mygtukai ir klaviatūra {#mygtukai-ir-klaviatura}

<ChangelogNote date="2026-10-02" title="Bendras veiksmų langas ir darbo sričių navigacija">

Vietoje seno administravimo meniu pasirenkama darbo sritis ir jos skiltis. **Veiksmai** rodo
leidžiamus veiksmus; telefono juostose pasiekiami tie patys pagrindiniai darbai.

</ChangelogNote>

Mygtukas **Veiksmai** pažymėtas žymeklio simboliu ir rašomas didžiosiomis raidėmis. Pagrindiniai kūrimo veiksmai išsiskiria ryškia spalva ir didžiosiomis raidėmis. Kiti veiksmai
rašomi įprastai, kad būtų lengviau juos perskaityti. Naršant klaviatūra, aktyvi nuoroda turi
matomą apvadą.

Viešuose naujienų, renginių, posėdžių ir dokumentų sąrašuose atverk **Rikiuoti** klavišu
**Enter** arba tarpo klavišu. Parinktį rask rodyklėmis aukštyn ir žemyn, patvirtink **Enter**
arba tarpo klavišu. **Esc** užveria meniu ir grąžina žymeklį į mygtuką. Kalendoriaus mėnesio
ir metų laukų bei dialogų uždarymo mygtukų pavadinimai ekrano skaitytuvui pateikiami sąsajos kalba.

Darbo sritį gali pakeisti viršutinės juostos meniu. Pasirinktos srities skiltys pasiekiamos skirtukuose. Darbo srities pasirinkimas yra tokio pat aukščio kaip paieškos laukas. Jutikliniame ekrane mygtukas lieka didesnis, kad būtų patogu paspausti. Galintiems matyti padalinių atstovavimo rodiklius (pvz., studentų atstovų koordinatoriams), po darbo sritimi **ViSAK** šiame meniu rodoma tiesioginė nuoroda į **Padalinius**.

Skilčių piktogramos nusako jų paskirtį: Wiki žymi knyga, tau skirtus straipsnius – knyga su varnele,
Mokymosi kelią – maršrutas, atstovus – žmonės. Tos pačios piktogramos naudojamos telefono meniu ir skilčių nuorodose.

Slenkant puslapį, viršutinė juosta lieka matoma viršuje, kad navigacija ir formos veiksmai visada būtų pasiekiami.

Sąrašuose įrašo veiksmai matomi tiek eilutėse, tiek lentelėje. Vien piktograma pažymėti mygtukai
turi aiškų pavadinimą ekrano skaitytuvui, o telefone jų paspaudimo vieta yra bent 44 × 44 taškai.
Įrašų rūšys, turinčios šiukšlinę, leidžia atkurti įrašą arba, turint teisę ir nesant susiejimų apribojimų, ištrinti jį visam laikui.

## Paieška ir įrašų pasirinkimas {#paieska-ir-pasirinkimas}

### Rasti skiltį ar įrašą {#bendra-paieska}

Viršutinėje juostoje paspaudus paiešką arba klavišus **⌘/Ctrl + K**, atidaroma komandų paletė.
Joje pateikiamos prieinamos skiltys, veiksmai ir įrašų paieška. Žvaigždute galima prisegti dažnai
naudojamą puslapį – prisegtos nuorodos rodomos paletės pradžioje. Telefone paieška pasiekiama iš navigacijos.
Puslapio prisegimas ir neseniai lankytų puslapių atnaujinimas išsaugomi nepriklausomai vienas nuo kito.

<ChangelogNote date="2026-11-26" title="Tavo įrašai ir kūrimas komandų paletėje">

Atvėrus paletę, **Tavo įrašai** veda į institucijas, kuriose eini pareigas arba esi sekretorius, sekamas institucijas ir šiuo metu einamas pareigybes. Įvesk „nauj“ arba „sukurti“, kad rastum tau prieinamas kūrimo komandas. Jas žymi pliusas. Kiti veiksmai pasirodo įvedus paiešką. Klaviatūra paspausk **↓**, kad pereitum į pirmą rezultatą, tada **Enter**, kad atvertum pasirinktą rezultatą. „Naujas kelio žingsnis“ ir „Naujas Wiki įrašas“ pasiekiami per paiešką ir atitinkamus sąrašus.

</ChangelogNote>

Paletėje rezultatai pateikiami vienu sąrašu: pirmiausia įrašai, kurių vardas ar pavadinimas sutapo, o kiekviena eilutė nurodo įrašo rūšį (pvz., narys, pareigybė, naujiena ar darbotvarkės punktas). **Rodyti visus** nuveda į atitinkamą sąrašą, kuriame galima tikslinti paiešką ir filtrus.
Paieška nesuteikia naujų teisių: kitų įrašų ar jų veiksmų prieiga priklauso nuo tavo pareigų ir rolių.

<ChangelogNote date="2026-10-02" title="Paieška turinyje ir aiškesni filtrai">

Puslapiai ir naujienos randami pagal išsaugotą turinio tekstą. Rezultato ištrauka parodo, kur sutapo paieška. Lietuvių ir anglų tekstuose paieška atpažįsta ir skirtingas žodžio formas. Pagal aktualumą rikiuojami teksto atitikmenys; pasirinktas rikiavimas pagal datą ar pavadinimą taikomas tiesiogiai.

Pirmiausia rodomi atitikmenys paties įrašo varde ar pavadinime. Ieškant žmogaus vardo pirmiausia pateikiamas jo profilis, o pagal pareigybės pavadinimą, pavyzdžiui, „Prezidentė“ – pareigybė. Susijusių žmonių, pareigybių ir institucijų paminėjimai turi mažesnį svorį; dabartinė darbo sritis nekeičia paieškos rezultatų eilės. Sutapęs vardas ar pavadinimas paryškinamas pačioje antraštėje, taip pat viešoje dokumentų paieškoje. Dokumento pavadinimas randamas ir pradėjus rašyti žodį, pavyzdžiui, „įstat“. Kitas sutapimas paryškinamas ten, kur ta reikšmė jau rodoma, pavyzdžiui, dokumento rūšyje. Turinio ištrauka rodoma vietoj trumpo aprašymo, todėl rezultatai rašant nepailgėja; HTML žymos nerodomos.

</ChangelogNote>

### Grįžti prie sąrašo {#sarasai}

Rašant paiešką ar keičiant filtrus, pateikiami naujausio pasirinkimo rezultatai, net jei ankstesnė paieška dar nebaigta. Kol įkeliami nauji pirmieji rezultatai, **Rodyti daugiau** nepapildo jų ankstesnės paieškos įrašais.

Užduoties pažymėjimas, turinio publikavimas ir žymos šalinimas sąraše parodomi iškart. Jei serveris veiksmo nepatvirtina arba nutrūksta ryšys, grąžinama ankstesnė būsena; kitų tuo metu atliekamų veiksmų pakeitimai lieka.

Atvėrus sąrašo nuorodą su paieška ar filtrais, jie taikomi nuo pirmųjų rezultatų ir filtrų skaičių. Paieškos langas, sąrašai ir įrašų pasirinkimo langai dalijasi trumpa laukimo pauze, jei ieškoma per dažnai.

Sąrašo paieška ir filtrai veikia tik tos rūšies įrašams. Pakeitus filtrus ar rikiavimą ir
atvėrus įrašą, grįžus atgal sąrašas išlaiko pasirinktą būseną. Mygtukas **Išvalyti filtrus**
praverčia, jei tikėtinas įrašas nerodomas. Prieš kartojant kūrimą verta patikrinti, ar įrašas jau nėra sukurtas.

Filtro parinkties skaičius rodo įrašus, atitinkančius paiešką ir **kitus filtrus**, neįskaitant to filtro pasirinkimo. Pavyzdžiui, pasirinkus vieną padalinį vis dar rodomi kitų padalinių skaičiai pagal pasirinktą kalbą ir paieškos tekstą. Kelios vieno filtro reikšmės praplečia rezultatus, o skirtingi filtrai taikomi kartu. Įrašai gali patekti į kelias parinktis, todėl šie skaičiai nesumuojami. Brūkšnys reiškia, kad skaičius nežinomas.

Ilgesniame parinkčių sąraše ieškomą reikšmę galima įrašyti į filtro paieškos laukelį. Ji ieško ir tarp iš pradžių nematomų parinkčių; pasirinkimai lieka matomi ir juos galima pašalinti. Ši laikina paieška nekeičia pagrindinės frazės, filtrų ar puslapio adreso. Tie patys susitarimai galioja svetainės archyvuose ir susijusių įrašų pasirinkimo languose.

### Peržiūra šalia sąrašo {#perziura}

<ChangelogNote date="2026-10-25" title="Vienoda įrašų peržiūra">

Sąrašai ir paieška naudoja tą pačią įrašo peržiūrą. Peržiūra atsirado narių, naujienų ir renginių sąrašuose, o rodyklių klavišais galima pereiti prie kito įrašo.

</ChangelogNote>

Plačiame ekrane sąrašą galima rodyti kaip **Peržiūrą**: kairėje lieka įrašai, dešinėje – pasirinkto įrašo pagrindiniai duomenys, būsena ir veiksmai. Ši parinktis siūloma tik tuose sąrašuose, kurie turi peržiūrą. Peržiūros veiksmai rodomi tokio pat stiliaus mygtukais kaip sąrašo veiksmai. Pasirinktas įrašas įrašomas į puslapio adresą, todėl nuoroda atveria tą patį įrašą.

Peržiūroje klavišais **↑** ir **↓** pereinama prie kito įrašo, o **Enter** atveria jo puslapį. Kol rašoma lauke, klavišai lieka laukui. Tokia pati peržiūra rodoma ir susijusių įrašų pasirinkimo languose; ten rodyklėmis galima judėti ir iš paieškos laukelio. Joje matoma tik santrauka: ilgi sąrašai, pvz., institucijos ryšiai, sutrumpinami, o visi duomenys ir jų tvarkymas lieka įrašo puslapyje.

### Pasirinkti susijusį įrašą

Nario ir problemos atsakingo asmens paieškos rezultatai pateikiami tokiomis pačiomis eilutėmis
kaip bendra paieška. Institucijų paieška veiksmų lange išlaiko pasirinkimo korteles, o sutapę
žodžiai pavadinime ar aprašyme paryškinami.

Kai forma prašo susieti kitą įrašą, pasirinkimo lange galima ieškoti, filtruoti ir peržiūrėti radinį prieš jį pridedant. Pasirinkimo lange naudojama ta pati paieškos eilutė, **Filtrai**, aktyvių filtrų žymos ir rikiavimo sąrašas kaip sąrašų puslapiuose; kol ieškoma, paieškos lauke sukasi indikatorius, o prie metų rodomas rezultatų skaičius. Pažymėti įrašai patvirtinami lango apačioje; jei laukas neprivalomas, pasirinkimą galima išvalyti. Telefone peržiūrėjus radinį mygtuku „Atgal į sąrašą“ grįžtama prie rezultatų. Nepasiekiamą išteklių galima peržiūrėti, bet negalima pasirinkti.

Formų nustatymai, kurie įsigalioja tik išsaugojus formą (pvz., ar rodyti naujieną pagrindiniame puslapyje), pažymimi varnelėmis. Jungikliai paliekami tik ten, kur pakeitimas įrašomas iš karto.

Kuriant narį ar pareigybę, perspėjimas apie galimą dublikatą parodo sutapimus ir galimus veiksmus. Tai patarimas: sutampantys vardai savaime neuždraudžia išsaugoti įrašo. Atverti ar sujungti kitą įrašą siūloma tik tada, kai turi teisę jį tvarkyti.

### Formų antraštės {#formu-antrastes}

Redaguojant įrašo pavadinimą, didžioji formos antraštė iškart atspindi rašomą tekstą. Viršutinėje
juostoje lieka išsaugotas įrašo pavadinimas, o kuriant – formos paskirtis, pvz., „Nauja naujiena“.

### Klavišai formose {#formu-klavisai}

**⌘/Ctrl + Enter** išsaugo formą. **Esc** tik išeina iš laukelio, kuriame rašai, – formos puslapis
neuždaromas. Jei atvertas pasirinkimo sąrašas, pirmas **Esc** jį užveria.

### Įrašo datos formose {#formu-datos}

Redaguojant išsaugotą įrašą, mažosios formos lange po laukais rodomos **Sukurta** ir **Atnaujinta** datos su laiku. Jos pateikiamos Vilniaus laiku, tuo pačiu stiliumi kaip pilnos formos šoninėje skiltyje. Kuriant naują įrašą datos dar nerodomos.

### Po sukūrimo {#po-sukurimo}

<ChangelogNote date="2026-10-02" title="Sukurto įrašo atvėrimas">

Atskiroje formoje sukūrus narį, pareigybę, instituciją, registracijos formą, problemą, išteklių ar rolę,
atveriamas naujo įrašo puslapis. Sukūrus naujieną, puslapį, renginį, banerį, greitąją nuorodą,
studijų programą, studijų rinkinį ar meniu punktą, atveriama jo redagavimo forma.

</ChangelogNote>

Jei sukurti įrašą galima, bet jo puslapio peržiūrėti ar redaguoti neleidžiama, atveriamas prieinamas
sąrašas; jei neprieinamas ir jis – **Pradžia**. Sėkmingai sukurtas įrašas išlieka išsaugotas.
Kuriant instituciją ar pareigybę vedlyje arba pridedant susijusį įrašą atvertame puslapyje,
liekama tame pačiame veiksme. Esamų įrašų redagavimo, šalinimo ir atkūrimo eiga nesikeičia.

## Bendrosios platformos galimybės {#bendrosios-galimybes}

Platforma turi bendrų mechanizmų, kurie vienodai veikia visose darbo srityse ir moduliuose:

### Šiukšlinė ir atkūrimas {#siuksline}

Turinio ir konfigūracijos įrašai (naujienos, puslapiai, baneriai, kalendoriaus renginiai, failai, ištekliai) palaiko laikiną ištrynimą:
- Ištrintas įrašas nepašalinamas iš duomenų bazės iš karto – jis perkeliamas į **šiukšlinę**.
- Naudotojai, turintys įrašo trynimo teisę, gali jį **atkurti** mygtuku „Atkurti“.
- Visiškas pašalinimas („Ištrinti visam laikui“) reikalauja super administratoriaus teisės, apsaugančios nuo netyčinio duomenų praradimo.
- Atkūrus arba galutinai ištrynus įrašą, sąrašas atsinaujina automatiškai. Jei atkūrimo veiksmas atidaro įrašą, iškart pereinama į jo puslapį.
- **Operaciniai įrašai** (pvz., **rezervacijos**) į šiukšlinę nekeliami: juos ištrynus, įrašas iš karto negrįžtamai pašalinamas kartu su susijusiais tarpiniais duomenimis.

### Daugiakalbiškumas ir vertimai {#vertimai}

Atvėrus svetainės nuorodą be kalbos kodo, ji nukreipia į pasirinktos kalbos puslapį. Nuorodoje nurodyti filtrai, paieškos tekstas ir puslapio numeris išsaugomi.

VU SA platforma yra dvikalbė (lietuvių ir anglų k.):
- **Formose su verčiamais laukais** kalbas perjungi LT ir EN valdikliu – tiek puslapio formose, tiek šoniniuose languose (pvz., žymų, kategorijų ar registracijos formos laukų). Jei verčiamas tik vienas laukas (pvz., posėdžio aprašymas), jungiklis rodomas šalia to lauko pavadinimo. Taškas ant kalbos mygtuko rodo, kad toje kalboje trūksta teksto, o nepavykus išsaugoti atveriama kalba su klaida. Privalomos kalbos ir laukai priklauso nuo įrašo rūšies – vadovaujamasi forma bei jos gidu.
  Kalba perjungiama visai formai, todėl prie laukų pavadinimų kalba nerašoma. Privalomi laukai pažymėti žvaigždute (*), o formos pradžioje esanti pastaba primena, kad kitus galima praleisti.
- **Verčiamų laukų peržiūroje** rodoma pasirinkta kalba; trūkstamas vertimas gali būti pakeičiamas atsargine kalba. Puslapiai ir naujienos turi [atskirus susietus įrašus kiekvienai kalbai](/svetaine/puslapiai#kalbu-versijos), todėl jų vertimas savaime nesukuriamas.

### Datos ir laikas {#datos}

<ChangelogNote date="2026-11-03" title="Vienodos datos">

Datos ir laikas platformoje ir vusa.lt rodomi Vilniaus laiku, nepriklausomai nuo įrenginio laiko
juostos. Netolimos datos rašomos trumpai – „prieš 2 val.“, „vakar“, „po 3 d.“, o senesnės nei
savaitė rodomos kaip data (2026-09-19). Užduočių terminai skaičiuojami kalendorinėmis dienomis:
„šiandien“, „rytoj“, „po 3 d.“.

</ChangelogNote>

## Spalvos, ženklai ir formos {#spalvos-zenklai-ir-formos}

Mano VU SA turi atrodyti ramiai ir aiškiai: popieriaus spalvos fonas, tamsus tekstas, VU SA raudona
(tamsioje temoje – gintarinė), kampai beveik statūs, o sritis skiria plonos linijos, ne rėmeliai ir
šešėliai. Kiekvienas ekranas pirmiausia atsako, *kas laukia tavęs*, ir tik tada – *kur gali eiti*.

Spalva platformoje visada ką nors reiškia, o ką – nusako **forma**:

| Ką matai | Ką tai reiškia | Pavyzdys |
|---|---|---|
| **Vientisas raudonas (gintarinis) mygtukas** | Vienas pagrindinis veiksmas toje ekrano dalyje arba „tu esi čia“ | **+ SUKURTI**, **IŠSAUGOTI** |
| **Spalvotas ženkliukas su žodžiu ir piktograma** | Būsena | „Vėluoja“, „Patvirtinta“ |
| **Mažas spalvotas taškas ar brūkšnelis** | Kategorija: įrašo tipas, renginio tipas, padalinys, grafiko serija | Posėdžio tipo žymė kalendoriuje |

Raudona (VU SA spalva) niekada nereiškia būsenos, o būsenos spalva niekada nėra vienintelis
ženklas – šalia visada yra žodis ir piktograma.

### Būsenos {#busenos}

| Spalva | Kada naudojama | Pavyzdžiai |
|---|---|---|
| Pilka | Juodraštis, atšaukta, archyvuota | juodraštis, atšaukta |
| Mėlyna | Pateikta arba artėja | pateikta, artėjantis posėdis |
| Violetinė | Vyksta | vykdoma |
| Gintarinė | Reikia tavo veiksmo arba trūksta informacijos | laukia sprendimo, neišsaugoti pakeitimai |
| Žalia | Atlikta, patvirtinta | atlikta, patvirtinta |
| Raudona | Vėluoja, atmesta, nepavyko | vėluoja, atmesta |

Kai viskas gerai, ženkliuko dažniausiai nėra – rodoma tik tai, į ką verta atkreipti dėmesį.

### Įrašo puslapis {#iraso-puslapis}

<ChangelogNote date="2026-12-02" title="Veiksmai vienoje vietoje">

Įrašo (posėdžio, institucijos, pareigybės ir kt.) puslapyje visi **veiksmai** yra vienoje vietoje. Mygtukai
rodomi dešinėje nuo pavadinimo, jei telpa vienoje eilėje ir pavadinimui lieka pakankamai vietos.
Kai šalia trūksta vietos, mygtukai rodomi po pavadinimu. Pirmas mygtukas – pagrindinis veiksmas, toliau – tai, ko įrašui
dar reikia, punktyrinis **Pridėti** (neprivalomi papildymai) ir **⋯** su kitais veiksmais. Žemiau – pagrindinė
informacija: pirmoji kortelė nuspalvinta pagal **būseną**, kitos – vienodo pločio, o telefone viskas rodoma
vienu sąrašu. Institucijų, posėdžių, tikslų, pareigybių ir kai kurių kitų įrašų kortelės mažesnės, dažniausiai vienos eilutės. Skirtuko skaičius kortelėje nekartojamas. Institucijos puslapyje papildymai išvardyti
eilutėje po kortelėmis, o darbotvarkės klausimo – turinio pabaigoje (tipo pasirinkimas lieka viršuje).

Užvedus pelę ant narių nuotraukų grupės, atsiveria jų sąrašas; telefone ir klaviatūra jis atveriamas paspaudus.

</ChangelogNote>

### Didžiosios raidės ir kampai

- **Didžiosiomis raidėmis** rašomi tik pagrindiniai kūrimo mygtukai, skilčių pavadinimai, formų laukų
  pavadinimai, virš antraščių esantys trumpi užrašai (pvz., „VISAK · POSĖDŽIAI“) ir skirtukai. Visi
  kiti mygtukai, filtrai ir būsenos rašomi įprastai.
- **Kampai beveik statūs**, tik šiek tiek suapvalinti. Rėmelis aplink ką nors reiškia objektą, su kuriuo gali ką nors daryti;
  kortelių kortelėse nebūna.
- **Grafikuose** (posėdžių ir pareigybių laiko juostose) tamsios juostos – tikri duomenys, pilkos –
  praeitis, gintarinės – tai, kas dar neišsaugota arba reikalauja dėmesio.

### Tema, dydis ir įrenginiai

- Platforma pagal nutylėjimą atsidaro **šviesia tema**, net jei tavo įrenginys nustatytas tamsiai.
  Tamsią temą galima įjungti pasirinkus savo vardą → **Išvaizda → Tamsi tema**; pasirinkimas išsaugomas.
- **Išvaizda → Prieinamumas** leidžia padidinti tekstą, paryškinti linijas ir pabraukti nuorodas.
- Už lentelių, kai kurių sąrašų ir įrašų informacijos kortelių žiemos fonas švelniai suliejamas. Įrašų skirtukų juosta skaidri, o įjungus didesnį kontrastą rodoma vientisu fonu.
- Telefone ir planšetėje galima atlikti tą patį, ką kompiuteryje: telefone mygtukas **Veiksmai** ir
  pranešimai persikelia į apatinę juostą, o niekas nepasiekiama tik užvedus pelę.
- Klaviatūra: **?** parodo sparčiųjų klavišų sąrašą, **/** perkelia į sąrašo paiešką.



## Sąrašo eilutės veiksmai {#eilutes-veiksmai}

Lentelėje vienas eilutės veiksmas rodomas su tekstu: darbo žingsnis (pvz., „Darbotvarkė“), o kai jo nėra – „Redaguoti“ arba „Atidaryti“. Likę atidarymo ir redagavimo veiksmai rodomi piktogramomis su paaiškinimu. Kiti veiksmai, įskaitant ištrynimą, yra meniu „Daugiau veiksmų“ (⋯). Rodomi tik tai eilutei leidžiami veiksmai. „Redaguoti“ rodoma tik tada, kai leidžiama redaguoti tą įrašą.

Stulpelį, kurio antraštėje yra rodyklės, galima rikiuoti: paspaudus antraštę tvarka apsiverčia. Tą pačią tvarką galima pasirinkti ir per „Rikiuoti“. Veiksmų stulpelis lieka dešinėje slenkant plačią lentelę. Kai nė viena rodoma eilutė neturi veiksmų, veiksmų stulpelis nerodomas. Meniu telefone atsidaro ekrano apačioje. Ištrintų įrašų atkūrimas ir galutinis ištrynimas taip pat yra ⋯ meniu; kai leidžiama tik atkurti, rodomas mygtukas „Atkurti“.

Peržiūros srityje taip pat lieka nuorodos į susijusius įrašus, o rankiniu būdu atliekamą užduotį galima pažymėti atlikta arba grąžinti į neatliktas. Kol veiksmas vykdomas, tos užduoties veiksmai laikinai neprieinami.

## Programėlė telefone {#programele-telefone}

<ChangelogNote date="2026-11-26" title="Programėlė telefone">

Be ryšio atvėręs programėlę, prisijunk prie interneto ir spausk **Bandyti dar kartą**, kad grįžtum į pasirinktą puslapį. Palaikomuose įrenginiuose palaikyk nuspaudęs programėlės piktogramą, kad atvertum užduotis ar pranešimus.

</ChangelogNote>

Jei nepavyko išsaugoti darbotvarkės klausimo pastabų, tuo pačiu įrenginiu ir ta pačia paskyra grįžk į klausimą. Peržiūrėk juodraštį ir pasirink, ar sujungti jį su pastabomis, ar atmesti.

## Techninė informacija {#technine-informacija}

Typesense laukų svoriai ir schemos aprašyti `config/scout.php`; naršyklė gauna patikrintus kolekcijų paieškos profilius. `search:reindex` atkuria kiekvienos kolekcijos schemą, patikrina laukus ir tik tada įjungia tos kolekcijos antrą profilio versiją. Iki atkūrimo naudojami ankstesnės schemos laukai. `TYPESENSE_SEARCH_PROFILE_VERSION=1` ir konfigūracijos podėlio atnaujinimas grąžina ankstesnius paieškos laukus nekeičiant duomenų. Po Redis podėlio išvalymo profilio įjungimas atkuriamas tuo pačiu indeksavimo veiksmu.

Turinio tekstas įtraukiamas po patvirtintų pakeitimų; dinaminiai blokų sąrašai, formų pateikimai ir PDF failų tekstas neišplečiami. Lietuvių ir anglų kamienų laukai naudoja tik tikrus tos kalbos vertimus ar įrašo kalbą. Filtro skaičiavimo ir parinkčių paieškos užklausos išlaiko kolekcijos prieigos raktą ir privalomus pagrindinius filtrus.


::: details Kuriantiems platformą
Spalvos aprašytos kaip kintamieji `resources/css/theme/design-tokens.css` ir
`resources/css/theme/base-tokens.css`: `--brand` / `--brand-fill` – VU SA spalva, `--status-*` –
šešios būsenos, `--cat-1…8` – kategorijos. Taisyklės, kada kurį naudoti, – `.ai/rules/css.md` ir
`.ai/rules/js-pages-admin.md`; kontrastą tikrina Storybook istorija `Patterns/ColourSystem`.
Būsena visada rodoma per `StatusBadge`, nenaudojant atskirų spalvų.
:::

- Spalvų kintamieji abiem temoms ir kategorijų atspalvių atstumai tikrinami `designTokens.test.ts`.
- `StatusBadge` visada rodo žodį ir piktogramą, o spalvą ima iš būsenos vaidmens.
- Stačiakampius kampus, šriftą ir fokuso apvadą naršyklėje tikrina `AdminDesignSurfaceTest`, šviesią
  temą pagal nutylėjimą – `DefaultThemeTest`, prieinamumo nustatymus – `AdminAccessibilityTest`,
  telefono juostą ir sparčiuosius klavišus – `AdminShellTest`, langą **Veiksmai** – `ActionWindowTest`.
- Laikiną ištrynimą (`SoftDeletes`) ir jo elgseną sąrašuose tikrina `SoftDeletableResourcesTest`; visiškas ištrynimas reikalauja `*.forceDelete` teisės, kurią turi tik super administratorius.
- Daugiakalbių laukų elgseną (Spatie `HasTranslations`, `toFullArray()` administravimo formose ir `toArray()` lokalizuotai peržiūrai) bei vertimų vientisumą užtikrina `TranslatableExpectationsTest` ir `TranslationIntegrityTest`.

## START FM {#start-fm}

Studentų radijo gali klausytis pasirinkęs **Klausyti START FM** paskyros meniu, telefono
meniu arba komandų paletėje. Viešoje svetainėje grotuvas atidaromas muzikos natos mygtuku
puslapio apačioje. Pasirinkus radiją, jis pradeda groti iškart.

Grotuve gali pristabdyti transliaciją, keisti garsumą arba nutildyti garsą. Telefone garsumo
valdikliai išskleidžiami garsiakalbio mygtuku. Jei naršyklė neleidžia keisti garsumo,
grotuvas pasiūlo naudoti įrenginio mygtukus. Užvėrus grotuvą transliacija sustabdoma;
pristabdžius grotuvas lieka matomas, o tęsiant klausoma tiesioginės transliacijos.

Kompiuteryje grotuvas rodomas apatiniame dešiniajame kampe. Telefone jis yra virš apatinio
meniu arba formos išsaugojimo juostos. Pereinant tarp tos pačios svetainės puslapių klausymas
tęsiasi. Perkrovus puslapį arba perėjus tarp viešos svetainės ir Mano VU SA, radiją reikia
įjungti iš naujo. Nepavykus prisijungti, grotuve galima bandyti dar kartą.

Kol pakeitimas saugomas, susiję veiksmai palaukia, o kitus įrašus gali keisti toliau. Nepavykę pakeitimai grąžinami į ankstesnę būseną.
