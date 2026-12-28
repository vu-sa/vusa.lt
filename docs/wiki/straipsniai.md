---
title: Wiki įrašai
doc_status: reviewed
last_reviewed: 2026-12-27
tests:
  - tests/Browser/WikiCompletionTest.php
  - tests/Feature/Admin/Learning/KnowledgeItemDocumentPreviewTest.php
  - tests/Feature/Admin/Learning/KnowledgeSourceUrlCheckTest.php
  - tests/Feature/Admin/Learning/SafeUrlFetcherTest.php
  - tests/Feature/Admin/Learning/KnowledgeItemsTest.php
  - tests/Feature/Admin/Learning/KnowledgeKindsTest.php
  - tests/Feature/Admin/Learning/KnowledgeStructureNodeTest.php
  - tests/Feature/Admin/Learning/LearningDocumentsTest.php
  - tests/Feature/Admin/Learning/LearningLibraryTest.php
  - tests/Feature/Admin/Learning/LearningRoutesTest.php
  - tests/Feature/Admin/Learning/LearningSectionsTest.php
  - tests/Feature/Admin/Learning/LearningWritesTest.php
  - tests/Feature/Admin/Learning/ResolveLearningPathTest.php
  - tests/Feature/System/AdminNavigationCatalogTest.php
  - resources/js/Pages/Admin/Knowledge/__tests__/ShowKnowledgeBase.component.test.ts
  - resources/js/Features/Admin/Knowledge/__tests__/WikiProse.component.test.ts
  - resources/js/Features/Admin/Knowledge/__tests__/WikiLinkPreview.component.test.ts
  - resources/js/Features/Admin/Knowledge/__tests__/WikiLinkCard.component.test.ts
  - resources/js/Pages/Admin/Knowledge/__tests__/ShowKnowledgeSection.component.test.ts
  - resources/js/Features/Admin/Knowledge/__tests__/WikiMaterialList.component.test.ts
  - resources/js/Components/CommandPalette/__tests__/AdminCommandPalette.component.test.ts
  - resources/js/Search/admin/__tests__/wikiSearch.test.ts
  - resources/js/Pages/Admin/Knowledge/__tests__/IndexKnowledgeItem.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/KnowledgeItemForm.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/LearningSectionsSheet.component.test.ts
  - resources/js/Pages/Admin/Knowledge/__tests__/ShowKnowledgeItem.component.test.ts
  - resources/js/Features/Admin/Learning/__tests__/LearningCompletionControl.component.test.ts
  - resources/js/Features/Admin/Knowledge/__tests__/WikiSubjectsSheet.component.test.ts
  - resources/js/Components/TipTap/__tests__/TiptapLinkButton.component.test.ts
---

# Wiki įrašai

Wiki sudaro **įrašai**, ir jie būna dviejų rūšių:

- **Sąvoka** – tai, ką verta suprasti: trumpa sąvoka (pvz., _Kvorumas_), institucija
  (_Studijų kokybės vertinimo centras_, SKVC) ar dokumentas su paaiškinimu (_VU SA įstatai_,
  _Padalinio nuostatai_). Sąvokos rodomos ir **Rodyklėje A–Ž**.
- **Medžiaga** – konkretus dokumentas, kurį verta perskaityti: pavyzdys (_Studentų atstovo komitete
  veiklos plano pavyzdys_) ar vieno padalinio nuostatai. Mokymų skaidrės ir įrašai laikomi atskirai,
  skiltyje [Mokymai](/wiki/mokymai).

Abiejų rūšių įrašai turi pavadinimą, trumpą santrauką, jei reikia – santrumpą, išsamesnį tekstą ir
šaltinį, gali būti skirti auditorijoms, komentuojami ir žymimi išmoktais. Įrašai vienas į kitą
nurodo tekste, todėl iš vieno lengva pereiti prie susijusių.

<DocScreenshot name="wiki-home" alt="Wiki pradžios puslapis su paieška ir skyriais" caption="Wiki pradžia: paieška, nuoroda į tavo skaitinius ir skyriai." href="/mano/knowledge" />

<ChangelogNote date="2026-11-13" title="Wiki">

Sąvokos ir žinių bazės medžiaga sujungtos į įrašus. Nuorodos tekste rodo trumpą paaiškinimą,
o susiję įrašai surenkami automatiškai.

</ChangelogNote>

<ChangelogNote date="2026-12-27" title="Paprastesnė Wiki">

Skyriai nebeskirstomi į temas ir rinkinius, tau skirti įrašai perkelti į Mokymosi kelią, o įrašo
puslapyje matyti turinys ir kas jį paskutinis atnaujino.

</ChangelogNote>

## Susitarimai

- **Santrauka – vienas sakinys** (iki 200 ženklų): kas tai yra. Kaip Vikipedijoje, ji pradedama
  paryškintu pavadinimu: „**Kvorumas** – mažiausias narių skaičius…“. Santrauka rodoma paieškoje,
  sąrašuose ir užvedus ant nuorodos, todėl turi būti suprantama be viso įrašo. Visa kita – įrašo tekste.
- **Viena sąvoka – vienas įrašas.** Jei to paties dokumento yra daug variantų (pvz., kiekvieno
  padalinio nuostatai), sąvoka _Padalinio nuostatai_ būna viena, o kiekvieno padalinio dokumentas –
  atskira medžiaga apie ją.
- **Nuoroda vietoj pakartojimo.** Jei tekste minima sąvoka ar institucija, turinti savo įrašą,
  ji susiejama nuoroda, o ne paaiškinama iš naujo.
- **Šaltiniai laikomi Archyve.** Naujas dokumentas ar pristatymas pirmiausia įkeliamas į SharePoint
  „Dokumentų sistemą“ (Archyvą), o įrašas į jį nurodo. Vieši teisės aktai susiejami nuoroda. Įvedus
  nuorodą į PDF, formoje primenama, kad VU SA dokumentą geriau įkelti į Archyvą: tada rodoma jo
  peržiūra ir sekami pakeitimai.
- **Būtinų įrašų nedaug.** Vienai auditorijai pakanka kelių būtinų įrašų; visa kita –
  rekomenduojama, papildoma arba tiesiog lieka Wiki be auditorijos.

## Kaip tai veikia

### Įrašai ir nuorodos {#nuorodos}

Įrašo puslapyje rodomas pavadinimas su santrumpa, tekstas (pradedamas santrauka), šaltinis
(dokumentas – su pirmojo puslapio peržiūra), **Apie ką šis įrašas** ir įžvalgos (žr.
[Komentarai](/visak/komentarai#temos)). Kai tekste yra bent trys antraštės, šalia rodomas **turinys**
(telefone jis išskleidžiamas virš teksto). Apačioje nurodyta, kas ir kada įrašą paskutinis atnaujino.

**Susiję įrašai** surenkami automatiškai (įrašai, į kuriuos šis nurodo tekste per `[[`, ir įrašai,
kurie nurodo į šį). Telefone pirmas palietimas ant nuorodos atveria santraukos peržiūrą, antras –
įrašą. Jei susietas įrašas ištrintas ar paslėptas, nuoroda rodoma kaip paprastas tekstas. Tokios
pačios `[[` nuorodos veikia ir [Mokymosi kelio](/wiki/kelias) žingsnių aprašymuose.

### Apie ką įrašas {#apie}

Įrašą galima susieti su institucija, institucijos tipu ar pareigybės tipu – pvz., įrašą
_Studijų programos komitetas_ su institucijos tipu „Studijų programos komitetas“.

Medžiagą galima susieti ir su **sąvoka**: tada sąvokos puslapyje ji rodoma bloke **Susijusi
medžiaga**, pirmiausia – tavo padalinių medžiaga (pvz., sąvokos _Padalinio nuostatai_ puslapyje
pirmiausia matysi savo padalinio nuostatus).

„Apie ką“ nenulemia, kam įrašas rodomas Mokymosi kelyje – tam skirtos auditorijos.

### Schemos {#schemos}

Įrašą galima pastatyti į vieną ar kelias struktūros schemas: VU SA, Vilniaus universiteto,
kamieninio akademinio padalinio, Seimo, Vyriausybės, Švietimo, mokslo ir sporto ministerijos ar
aukštojo mokslo valdymo. Kiekvienoje schemoje galima pasirinkti elementą, kurį įrašas aprašo.
Įrašo puslapyje po tekstu, bloke **Vieta struktūroje**, rodoma kiekviena pasirinkta schema su
apvestu elementu; pasirinkus tik schemą, rodoma visa schema, be pažymėto elemento.

Vienas elementas gali būti susietas tik su vienu įrašu. Paspaudus susietą schemos elementą rodoma
**trumpa to įrašo santrauka** ir nuoroda **Skaityti**, todėl schemos aprašymas keičiamas redaguojant
įrašą – lietuviškai ir angliškai. Kol elementas įrašo neturi arba įrašas nerodomas, schemoje matomas
tik jo pavadinimas. Pačios schemos (elementai ir ryšiai) keičiamos sistemoje – pastebėjus klaidą ar
pasikeitusią struktūrą, parašyk IT.

### Išmokta {#ismokta}

Kiekvieną įrašą galima pažymėti išmoktu langeliu prie pavadinimo – ir tą, kuris tau skirtas, ir
bet kurį kitą. Pažymėti įrašai rodomi su varnele Wiki pradžioje ir rodyklėje.

Įrašai, kurie skirti tau, surinkti [Mokymosi kelyje](/wiki/kelias#skaitiniai), prie **Ką perskaityti**.
Įrašas, kuris niekam nepriskirtas, lieka Wiki ir paieškoje. Archyve paslėptą dokumentą gali atidaryti
visi, kurie mato įrašą, o viešame vusa.lt jis nerodomas.

### Pradžia {#pradzia}

Wiki pradžioje yra paieška, kuri ieško pavadinimuose, santrumpose ir santraukose (lietuviškos raidės
nebūtinos: „skvc“ ar „studiju“ randa tai, ko reikia). Įvedus užklausą vietoj pradžios blokų rodomi
rezultatai.

Be paieškos rodoma:

- **Ką perskaityti** – kiek tau skirtų įrašų jau perskaityta; eilutė veda į
  [Mokymosi kelią](/wiki/kelias#skaitiniai).
- **Skyriai** su aprašymu ir pirmaisiais įrašais; skyriaus pavadinimas atveria jo puslapį. Įrašai be
  skyriaus rodomi prie **Kiti įrašai**.
- **Neseniai atnaujinta** ir raidžių juosta, vedanti į rodyklę.

### Skyriaus puslapis {#skyrius}

Skyriaus puslapyje rodomas pavadinimas, aprašymas ir įrašai ta tvarka, kuria jie rodomi visur. Kas
gali redaguoti skyrių, mato mygtukus **Redaguoti skyrių** ir **Keisti tvarką**.

### Rodyklė A–Ž {#rodykle}

Visos sąvokos pagal abėcėlę su santrumpa ir santrauka (medžiaga čia nerodoma – ją rasi skyriuose
ir paieškoje).

### Biblioteka {#biblioteka}

Biblioteka skirta tiems, kas tvarko Wiki ar Mokymosi kelią (žr. [Kas ką gali](#teises)): visi įrašai
su paieška, filtrais ir skyrių tvarkymu. Filtras **Matomumas → Nerodomi** parodo įrašus, kurių dar
nemato kiti. Išorinės nuorodos tikrinamos kas naktį; žyma **Nuoroda neveikia** atsiranda, kai nuoroda
neatsidaro tris dienas iš eilės (puslapiai, kuriems reikia prisijungimo, laikomi veikiančiais).

### Pakeitimų istorija {#istorija}

<ChangelogNote date="2026-12-27" title="Wiki pakeitimų istorija">

Įrašų, skyrių, mokymų ir kelio žingsnių pakeitimus galima peržiūrėti jų istorijoje.

</ChangelogNote>

Įrašo **⋯** meniu ir redagavimo lange redaktoriai atveria pakeitimų istoriją: kas, kada ir ką pakeitė –
tekstą abiem kalbomis, šaltinį, schemas, „Apie ką“ ir kam įrašas skirtas. Vien tvarkos keitimas
istorijoje nerodomas.

Mokymosi kelio žingsniai tvarkomi greta: **Wiki → Turinio tvarkymas → Kelio žingsniai**.

## Veiksmai

### Ieškoti ir skaityti

1. Atverk [Wiki](app:/mano/knowledge) darbo sričių pasirinkime arba ieškok komandų paletėje
   (**Ctrl K**) – Wiki įrašai rodomi atskiroje grupėje.
2. Įrašyk sąvoką, santrumpą ar dokumento pavadinimą arba pasirink skyrių.
3. Įraše užvesk pelę ant nuorodos (telefone – paliesk), kad pamatytum trumpą paaiškinimą.
4. Kai išmoksi, pažymėk langelį prie pavadinimo – tai galima bet kuriam įrašui.

### Parašyti įrašą {#prideti-straipsni}

1. **+ Sukurti** → **Naujas žinių bazės įrašas**.
2. Įrašyk pavadinimą, pasirink, ar tai **sąvoka**, ar **medžiaga**, ir parašyk vieno sakinio
   santrauką (**Trumpai**), prasidedančią pavadinimu; jį paryškink (**Ctrl+B**). Ir santraukoje
   `[[` susieja su kitu įrašu: įrašo puslapyje tokia nuoroda veikia kaip tekste, o kortelėse ir
   sąrašuose rodoma kaip paprastas tekstas.
3. Tekste parašyk `[[` ir kelias pavadinimo raides – pasirink įrašą, į kurį nori nurodyti.
   Esamą nuorodą pakeisi ją pažymėjęs ir paspaudęs **Redaguoti nuorodą**: skirtuke **Wiki įrašas**
   gali pakeisti nuorodos tekstą ar įrašą, į kurį ji veda. Tekste galima formatuoti, pridėti
   paveikslėlių ir YouTube vaizdo įrašų.
4. Po tekstu pridėk tik tai, ko reikia: **Trumpinys**, **Šaltinis** arba **Schemos**.
   - _Šaltinis_ – dokumentas iš Archyvo arba nuoroda (įklijavus adresą į dokumento paiešką, jis tampa
     nuoroda). Jei šaltinis yra tik viena kalba, rodomas abiem. PDF nuoroda gauna pirmojo puslapio
     peržiūrą, tinklalapis – jo paties nurodytą paveikslėlį.
   - _Schemos_ – **Pridėti schemą**, tada pasirink schemą ir, jei reikia, elementą, kurį įrašas
     aprašo. Žr. [Schemos](#schemos).
5. Dešinėje pasirink, **kas redaguoja** įrašą, ir skyrių. Padalinio įrašą redaguoja to padalinio Wiki
   redaktoriai, **Visa VU SA** – tik visos VU SA redaktoriai. Tai nelemia, kas įrašą mato: skaityti
   gali visi. Naujas įrašas atsiduria skyriaus gale; tvarką keisk skyriaus puslapyje.
6. Jei gali tvarkyti Mokymosi kelią, skiltyje **Kam skirta** pridėk auditorijas su svarba. Pasirinkti
   nariai įrašą ras Mokymosi kelyje, prie **Ką perskaityti**.
7. Jei įrašas dar nebaigtas, nuimk varnelę **Rodomas**: jis dings iš Wiki, paieškos ir kelio, bet
   liks bibliotekoje.
8. Išsaugok. Įrašo puslapyje prie **Apie ką šis įrašas** spausk **Tvarkyti**, jei įrašas apie
   instituciją ar tipą. Medžiagą čia susiek ir su sąvoka, kurią ji paaiškina.

### Tvarkyti skyrius

1. Bibliotekoje atverk **Skyriai**.
2. Spausk **Sukurti skyrių** arba pieštuką prie esamo. Įrašyk pavadinimą ir aprašymą lietuviškai,
   tada perjunk **EN** ir įrašyk angliškai; padalinį – jei jis privalomas. Naujas skyrius atsiduria
   sąrašo gale.
3. **Keisti tvarką** leidžia tempti skyrius už rankenėlės arba perkelti rodyklėmis; spausk
   **Išsaugoti tvarką**. Tvarką keisti gali tas, kas gali redaguoti visus skyrius.
4. Įrašų tvarką keisk skyriaus puslapyje: atverk skyrių, spausk **Keisti tvarką**, perkelk įrašus ir
   spausk **Išsaugoti tvarką**.
5. **Ištrinti** paprašys patvirtinimo. Skyriaus įrašai liks prie **Kiti įrašai**.

## Kas ką gali {#teises}

| Kas                   | Ką gali                                                                                                   |
| --------------------- | --------------------------------------------------------------------------------------------------------- |
| Kiekvienas narys      | Skaityti visą Wiki, žymėti bet kurį įrašą išmoktu, praleisti sau skirtus rekomenduojamus, rašyti įžvalgas |
| Superadministratorius | Atverti **Biblioteką**, rašyti ir redaguoti visus įrašus, skyrius ir auditorijas                          |

Nė viena įprasta atsakomybė šiuo metu neturi Wiki įrašų, skyrių ar auditorijų redagavimo teisių –
juos tvarko superadministratorius. Teisę rašyti Wiki galima suteikti ir kitoms atsakomybėms – tada
jos gali redaguoti įrašus, bet ne jų auditorijas.

## Pranešimai ir automatizavimas

Ši skiltis pranešimų nesiunčia. Ar šaltinis atnaujintas, tikrinama atvėrus įrašą ar Wiki.
