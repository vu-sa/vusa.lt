---
doc_status: reviewed
title: Failai
last_reviewed: 2026-12-25
tests:
  - tests/Browser/ContentEditorImageSaveTest.php
  - resources/js/Components/FileUpload/__tests__/ImageUploadMedia.component.test.ts
  - tests/Feature/Actions/Media/ImageConversionsTest.php
  - tests/Feature/Public/ResizedImageControllerTest.php
  - resources/js/Components/Brand/__tests__/MediaImage.component.test.ts
  - tests/Feature/Admin/Resources/FilesControllerTest.php
  - tests/Feature/Api/Admin/FileApiControllerTest.php
  - tests/Feature/Services/FileStorageServiceTest.php
  - tests/Feature/Services/FileUploadWriterTest.php
  - tests/Feature/Services/FileUsageScannerTest.php
  - tests/Unit/Services/FileReferenceMatcherTest.php
  - tests/Feature/Api/Admin/PendingUploadApiControllerTest.php
  - tests/Feature/Actions/Media/SyncImageMediaTest.php
  - resources/js/Components/FileManager/Components/__tests__/FilePropertiesDrawer.component.test.ts
  - resources/js/Components/FileManager/__tests__/FileManagerUpload.component.test.ts
  - resources/js/Components/FileManager/__tests__/FileManagerView.component.test.ts
  - resources/js/Components/FileManager/Components/__tests__/FolderStrip.component.test.ts
---

# Failai

Failų skiltyje tvarkomi svetainės dokumentai, nuotraukos, skaidrės ir kiti lankytojams ar turinio rengimui reikalingi failai. Į įkeltus dokumentus galima sukurti nuorodas tekste, o nuotraukas – tiesiogiai įterpti į puslapių bei naujienų blokus.

Skiltis pasiekiama adresu `/mano/files`. Failų tvarkyklę taip pat galima atverti teksto redaktoriuje.

<DocScreenshot name="svetaine-files" alt="Failų tvarkyklė su aplankų medžiu, failų sąrašu ir įkėlimo mygtuku" caption="Failų tvarkyklė: padalinių aplankai, failų filtrai ir įkėlimas." href="/mano/files" />

## Rekomendacijos {#rekomendacijos}

::: tip
- **Aiškūs pavadinimai:** rekomenduojama rinktis failo turinį nusakantį pavadinimą, pvz., `ataskaita-2026.pdf`. Geriau nenaudoti tokių pavadinimų kaip `FINAL-naujas-2.pdf`, iš kurių neaišku, kuri versija galutinė.
- **Tinkamas formatas:** skaityti skirtiems dokumentams patogu naudoti PDF. Jei kolegos turės dokumentą pildyti ar redaguoti, verta pateikti ir redaguojamą failą.
- **Nuotraukų dydis:** prieš įkeliant rekomenduojama sumažinti per dideles nuotraukas, išlaikant pakankamą kokybę. Taip puslapis greičiau įsikrauna ir naudojant mobilųjį ryšį.
- **Aplankų tvarka:** failus verta grupuoti pagal metus ar projektus, kad juos būtų lengva rasti.
:::

## Kaip tai veikia

### Padalinių katalogų atskyrimas

Kad skirtingų padalinių failai nesusimaišytų ir nebūtų atsitiktinai perrašyti, kiekvienam padaliniui skiriamas atskiras katalogas:

- **Padalinio katalogas:** kiekvienas padalinys turi savo numatytąjį katalogą `padaliniai/{padalinys}` (pvz., `padaliniai/vusapadalinys` arba `padaliniai/vusa-mif`).
- Padalinio koordinatorius, atvėręs failų naršyklę, iškart mato savo padalinio aplanką ir kuria jame poaplankius (pvz., `dokumentai`, `nuotraukos`, `archyvas`).
- **Formų nuotraukos** (naujienų, puslapių, banerių, institucijų, renginių, narių ir pareigybių) failų tvarkyklėje nebesaugomos – jos priklauso pačiam įrašui. Žr. [Formų nuotraukos](#formu-nuotraukos).
- **Saugūs failų keliai:** įkėlimai ir aplankų veiksmai negali išeiti už leistino aplanko ribų. Keliai, bandantys pasiekti aukštesnį aplanką, atmetami.

### Formų nuotraukos {#formu-nuotraukos}

<ChangelogNote date="2026-10-17" title="Nuotraukos priklauso įrašui">

Formose įkeltos nuotraukos saugomos prie įrašo, o svetainė kiekvienam ekranui parenka tinkamo dydžio versiją.

</ChangelogNote>

- Pasirinkus failą iš karto rodoma jo peržiūra. Kol rodoma **Įkeliama…**, nuotrauka dar siunčiama ir paruošiama; baigus rodomas patvirtinimas. Nepavykus įkelti, klaida lieka po nuotrauka ir galima spausti **Bandyk dar kartą** arba pasirinkti kitą failą. Nepavykęs pakeitimas anksčiau išsaugotos nuotraukos nepanaikina.
- Apkerpant nuotrauką, šalia jos iš karto rodoma, kaip atrodys galutinis vaizdas. Kraštinių santykis pasirenkamas sąraše.
- Nuotrauka formoje įkeliama iš karto, bet įrašui priskiriama tik paspaudus **Išsaugoti**. Neišsaugotos nuotraukos po mėnesio ištrinamos. Per valandą vienas žmogus gali įkelti iki 50 nuotraukų.
- Priskirti nuotrauką gali tas, kas gali redaguoti įrašą: naujienos nuotrauką – naujienos redaktorius, nario nuotrauką – pats narys arba narius tvarkantis koordinatorius. Kito žmogaus įkeltos, dar neišsaugotos nuotraukos panaudoti negalima.
- Fokuso taškas, nuotraukos autorius ir aprašas saugomi kartu su nuotrauka, todėl pakeitus nuotrauką jie nepasimeta kitame įraše.
- Ta pati nuotrauka gali būti naudojama keliuose įrašuose tik kaip kopija – pvz., kuriant naujienos vertimą jos nuotrauka nukopijuojama.
- Senosios nuotraukos iš bendrų aplankų (`news`, `contacts`, `banners`, `institutions`) po atnaujinimo palaipsniui nukopijuojamos prie įrašų; kol tai vyksta, rodoma senoji nuotrauka. Nuotraukos iš kitų svetainių ir nebeegzistuojantys failai lieka kaip buvę – jų fokuso tašką ir autorių vis tiek galima keisti. Pačius senus failus galima tvarkyti tik po to, kai patikrinama, kad jų niekas nebenaudoja.

### Nuotraukų dydžiai {#nuotrauku-dydziai}

Svetainė parenka nuotraukos dydį pagal ekraną. Jei anksčiau įkelta nuotrauka atrodo neryški,
įkelk didesnį originalą.

### Įkėlimų apdorojimas {#ikelimas}

- Vienas failas gali būti iki **50 MB**. JPEG, PNG ir WebP paveikslėliai sumažinami iki 3840 px ilgesniosios kraštinės ir saugomi WebP formatu. GIF animacijos, SVG ir kiti failai grupinio įkėlimo metu nekeičiami.
- Iš JPEG, PNG ir WebP nuotraukų pašalinama fotografavimo vieta ir kiti paslėpti duomenys. Nuotraukos kraštinės gali būti iki **12 000 px**, o bendras dydis – iki **50 megapikselių**.
- Jei pavadinimas jau užimtas, naujam failui pridedama laiko žyma, o prireikus – ir skaitiklis. Ankstesnis failas išlieka, net jei keli įkėlimai vyksta vienu metu.
- Jei dalies failų išsaugoti nepavyksta, sėkmingai įkelti failai išlieka, o pranešime nurodomi nepavykę failai. Jei aplanką tuo metu naudoja kitas įkėlimas, galima bandyti dar kartą.
- Prieiga peržiūrėti aplanką savaime nesuteikia teisės į jį įkelti failų. Įkėlimui tikrinamos būtent to aplanko kūrimo teisės.

## Veiksmai

### Failų naršyklė ir paieška {#narsykle}

<ChangelogNote date="2026-10-18" title="Patogesnė failų tvarkyklė">

Aplankų medis lieka matomas slenkant, failų tipų filtras rodo plėtinius, o lentelėje matomos miniatiūros. PDF failų miniatiūroje rodomas pirmasis puslapis.

</ChangelogNote>

<ChangelogNote date="2026-12-25" title="Paprastesnė failų tvarkyklė">

Aplankai rodomi vienoje vietoje, o įrankių juosta telpa ir telefone, ir failo pasirinkimo lange.

</ChangelogNote>

Failų tvarkyklėje (`/mano/files`) patogu naršyti tiek kompiuteryje, tiek telefone:

- **Aplankai:** kompiuteryje rodomi medyje kairėje. Telefone ir failo pasirinkimo lange aplankai surašyti virš failų; jei jų daugiau nei šeši, visi matomi paspaudus **Rodyti visus aplankus**.
- **Rodiniai:** **kortelės** patogios nuotraukoms, **lentelė** – dokumentams su ilgais pavadinimais. PDF failo miniatiūra rodo pirmąjį puslapį.
- **Failo tipas:** filtras rodo kiekvieno tipo plėtinius (pvz., _JPG, PNG, WEBP_) ir kiek tokių failų yra aplanke.
- **Rikiavimas:** pagal pavadinimą, įkėlimo datą ar dydį, abiem kryptimis. Naujausi failai matomi surikiavus pagal datą.
- **Paieška:** ieškoma dabartiniame aplanke. Pradėjus rašyti atsiranda mygtukas **Visuose aplankuose**, kuris ieško ir poaplankiuose. Klavišas `/` perkelia į paieškos lauką.
- **Rodoma po 50 failų**, daugiau – paspaudus **Rodyti daugiau**.
- **Nuoroda į vaizdą:** adrese išsaugomas aplankas, paieška, tipas, rikiavimas, rodinys ir atvertas failas, todėl nuorodą galima nusiųsti kolegai, o mygtukas **Atgal** grąžina į tą patį vaizdą.

### Failų įkėlimas ir aplankų kūrimas

1. **Įkelti failus:** spausk **Įkelti failus** arba nutempk failus į failų sąrašą. Nutempus failus ant aplanko, jie įkeliami į tą aplanką.
2. **Sukurti aplanką:** spausk **Pridėti aplanką**, įrašyk pavadinimą ir patvirtink. Sukurtas aplankas iškart atsiras sąraše.

### Failų žymėjimas ir grupiniai veiksmai {#zymejimas}

- Failą pažymėti galima jo varnele, o kelis iš eilės – laikant **Shift**. **Ctrl** (**⌘**) + paspaudimas prideda failą prie pažymėtų, **Ctrl** + **A** pažymi visus rodomus.
- Kai kas nors pažymėta, apačioje rodoma juosta: **Atsisiųsti**, **Perkelti** ir **Ištrinti**. Keli failai atsisiunčiami vienu ZIP archyvu, kurio pavadinime yra data ir laikas (iki 200 failų ir 300 MB vienu kartu).

### Failo informacija, peržiūra ir nuoroda {#failo-informacija}

Paspaudus failą atsidaro **informacijos skydelis**:

- **Peržiūrėti:** nuotraukos rodomos per visą ekraną didelės raiškos versija, PDF, vaizdo ir garso įrašai atidaromi naršyklėje. Rodyklėmis (ir klaviatūros ← →) galima pereiti prie kito aplanko failo.
- **Kopijuoti nuorodą:** nukopijuoja viešą nuorodą į iškarpinę.
- **Atsisiųsti:** atsisiunčia originalų failą.
- **Optimizuoti:** sumažina didelio JPG ar PNG paveikslėlio failo dydį.
- Tie patys veiksmai pasiekiami ir per failo meniu **⋯**.

### Pervadinimas ir perkėlimas {#pervadinimas}

<ChangelogNote date="2026-10-18" title="Failų pervadinimas ir perkėlimas">

Failus ir aplankus galima pervadinti, failus – perkelti į kitą aplanką, o tuščius aplankus – ištrinti.

</ChangelogNote>

- **Pervadinti** galima failą arba aplanką. Failo plėtinys nesikeičia – jis pridedamas automatiškai.
- **Perkelti** galima vieną ar kelis failus: pasirenkamas aplankas ir spaudžiama **Perkelti čia**. Jei paskirties aplanke jau yra toks pat pavadinimas, tas failas praleidžiamas, o kiti perkeliami.
- Pervadinus ar perkėlus failą, pasikeičia jo nuoroda. Puslapiai ir naujienos, kuriose jis įdėtas, jo neberodys, todėl pervadinant failą iš karto parodoma, kur jis naudojamas. Nuorodos turinyje automatiškai neatnaujinamos.

### Naudojimo patikra ir saugus trynimas {#naudojimo-patikra}

Prieš trinant failą, sistema leidžia apsisaugoti nuo puslapių sugadinimo:

- **Naudojimo patikra:** failo informacijos skydelyje spausk **Tikrinti naudojimą**. Rastas vietas
  galima atidaryti iš rezultatų. Patikra apima ir juodraščius bei įrašus šiukšliadėžėje.
- **Trynimas:** pasirink **Ištrinti**. Trynimo lange pirmiausia spausk **Tikrinti naudojimą** – mygtukas **Ištrinti** įsijungia tik po patikros. Jei failas kur nors naudojamas, matysi, kur – ištrinti vis tiek galima, bet tos nuorodos nustos veikti.
- **Kelių failų trynimas:** pažymėk kelis failus ir apačios juostoje spausk **Ištrinti**. Patikra vyksta iš karto visiems pažymėtiems failams; naudojami failai išvardijami su vietomis, kur jie naudojami.
- **Aplanko trynimas:** aplanko meniu **⋯** pasirink **Ištrinti aplanką**. Ištrinti galima tik tuščią aplanką – jei jame dar yra failų ar poaplankių, meniu parodo, kiek jų liko.

## Kas ką gali {#teises}

Jei nėra prieigos prie failų tvarkyklės, tiesioginė nuoroda parodo prieigos klaidą.
Turint prieigą prie savo padalinio aplanko, bendrojo aplanko nuoroda nukreipia į pasiekiamą aplanką.
Vien teisė peržiūrėti failus nesuteikia teisės kurti aplankų, optimizuoti paveikslėlių, pervadinti, perkelti ar trinti. Veiksmai, kurių atliktame aplanke negali, nerodomi.

| Veiksmas                                        | Padalinio administratoriai | Revizuoti VU SA veiklą   | vusa.lt administratoriai |
| ----------------------------------------------- | -------------------------- | ------------------------ | ------------------------ |
| Matyti savo padalinio aplanką                   | ✓                          | ✓                        | ✓                        |
| Matyti visus organizacijos aplankus             | –                          | ✓                        | ✓                        |
| Įkelti failus į savo aplanką                    | ✓                          | ✓                        | ✓                        |
| Kurti aplankus savo kataloge                    | ✓                          | ✓                        | ✓                        |
| Trinti failus ir tuščius aplankus savo kataloge | ✓                          | –                        | ✓                        |
| Pervadinti failus ir aplankus savo kataloge     | ✓                          | ✓                        | ✓                        |
| Perkelti failus tarp savo aplankų               | ✓                          | ✓                        | ✓                        |
| Pervadinti padalinio aplanką                    | –                          | ✓                        | ✓                        |
| Įkelti nuotrauką formoje                        | kas gali redaguoti įrašą   | kas gali redaguoti įrašą | kas gali redaguoti įrašą |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

## Pranešimai ir automatizavimas {#pranesimai}

- El. laiškai ar pranešimai tvarkant failus nesiunčiami.
- **Saugi failų patikra:** naudojimo patikra padeda išvengti neveikiančių nuorodų viešoje svetainėje.
