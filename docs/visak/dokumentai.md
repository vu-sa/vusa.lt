---
doc_status: reviewed
title: Dokumentai
last_reviewed: 2026-12-27
tests:
  - tests/Feature/Admin/Resources/DocumentControllerTest.php
  - tests/Feature/Admin/Resources/DocumentPublicationTest.php
  - tests/Feature/Admin/Resources/DocumentPickTest.php
  - tests/Feature/DocumentLinkConcurrencyTest.php
  - tests/Unit/Services/Sharepoint/SharepointPublicLinkTest.php
  - tests/Feature/Services/SharepointDocumentDiscoveryTest.php
  - tests/Feature/Services/SharepointDocumentFieldsTest.php
  - tests/Feature/DocumentShortcutSyncTest.php
  - tests/Feature/DocumentSyncTest.php
  - tests/Feature/DocumentPermissionRevocationTest.php
  - tests/Feature/DocumentSyncMissingModelTest.php
  - tests/Feature/Meetings/MeetingDocumentTest.php
  - tests/Feature/Search/SearchExperienceTest.php
  - tests/Browser/SearchExperienceTest.php
  - resources/js/Components/Files/__tests__/DocumentFolderBrowser.component.test.ts
---

# Dokumentai

Dokumentai – viešai skelbiami VU SA ir padalinių nuostatai, ataskaitos, veiklos planai ir
protokolai. Archyvą atverk per **ViSAK → Dokumentai** (`/mano/documents`). Dokumentus
tvarkantiems jis taip pat pasiekiamas Svetainės srityje.

<DocScreenshot name="visak-documents" alt="Dokumentų archyvas: paieška, filtrai pagal būseną ir rūšį bei dokumentų sąrašas" caption="Dokumentų archyvas: SharePoint dokumentų sąrašas su būsenomis ir filtrais." href="/mano/documents" />

## Susitarimai {#susitarimai}

### Ką keliame į dokumentų naršyklę

- VU SA P nuostatus;
- VU SA P tarpines ir metines ataskaitas;
- VU SA P metų veiklos planus;
- ataskaitinių-rinkiminių, neeilinių rinkiminių ir neeilinių ataskaitinių-rinkiminių konferencijų
  protokolus;
- kolegialaus valdymo organo (Valdybos, VU SA MIF atveju – Tarybos) protokolus.

### Kaip keliame

- Dokumentus kelia VU SA P administratoriai. Studentų iniciatyvos dokumentų kol kas nekelia.
- Protokolai keliami į archyvą ir svetainę **.pdf** formatu. Šablonai gali būti .docx ar kito
  formato.
- Jei padalinyje veikia tarptautiniai studentai, dokumentai keliami lietuvių ir anglų kalbomis.
- Pastebėjus klaidą įkeltame dokumente, jis ištrinamas, pataisomas ir įkeliamas iš naujo.

## Kaip tai veikia

### Archyvas ir susieti failai {#archyvas}

Archyvo įrašas saugo dokumento duomenis ir viešą SharePoint nuorodą. Pats failas lieka
SharePoint. Dokumento rūšis, data, kalba ir institucija padeda jį rasti ir viešoje svetainėje.

Prie posėdžio ar pareigybės skirtuke **Failai** įkelti failai nėra archyvo įrašai ir viešai
nerodomi – žr. [Įrašų failai](/visak/failai). Bendrą integraciją paaiškina
[SharePoint integracija](/sistema/sharepoint).
Posėdžio dokumentų susiejimas aprašytas [Posėdžių gide](/visak/posedziai).

Archyvą gali naršyti kiekvienas narys. Pirmą kartą sąrašas atrenkamas pagal tavo padalinius ir centrinę VU SA.

### SharePoint failai ir jų būsenos {#laukia}

Platforma kas 15 minučių pati perskaito SharePoint aplanką **Dokumentų sistema** ir kiekvieną jo
failą įrašo į Dokumentus. Failo nereikia rinktis SharePoint lange – jis atsiranda pats, o skubant galima spausti
**Tikrinti SharePoint** – kai patikrinimas baigiasi, nauji failai ir skaičiai atsinaujina patys.
Maždaug kartą per savaitę archyvas perskaitomas visas iš naujo.

Kiekvienas failas turi būseną:

| Būsena                       | Ką reiškia                                                                | Kur rodoma                |
| ---------------------------- | ------------------------------------------------------------------------- | ------------------------- |
| **Laukia**                   | Naujas SharePoint failas, dar nenuspręsta, ar jį rodyti                   | Tik dokumentų valdytojams |
| **Paskelbtas**               | Turi viešą nuorodą ir rodomas vusa.lt, paieškoje bei posėdžių puslapiuose | Visiems                   |
| **Paslėptas**                | Nusprendta vusa.lt nerodyti; vieša nuoroda atšaukta                       | Tik dokumentų valdytojams |
| **Pašalintas iš SharePoint** | Failas ištrintas ar perkeltas iš archyvo; vusa.lt nebėra rodomas          | Tik dokumentų valdytojams |

Pirmą kartą perskaičius archyvą, jau anksčiau jame buvę ir niekada neįkelti failai įrašomi kaip
**Paslėpti** – juos galima rasti ir paskelbti vėliau. Skiltyje **Laukia** atsiranda tik po to
SharePoint įkelti failai.

Dokumentų valdytojams Dokumentai rodomi kaip vienas failų sąrašas: visi
paskelbti dokumentai ir visi tavo tvarkomi failai, nesvarbu, kokios jų būsenos. Kitų padalinių
paskelbtus dokumentus matai, bet jų nekeiti. Po pavadinimu renkiesi, kaip žiūrėti:

- **Sąrašas** – visi failai pasirinktame aplanke ir giliau, naujausiai pakeisti pirmi; prie failo
  nurodomas jo aplankas;
- **Aplankai** – tie patys aplankai kaip SharePoint; prie aplanko nurodoma, kiek jame failų laukia,
  paskelbta ir paslėpta.

Abiem atvejais atsidaroma aplanke, kuriame yra tavo padalinio failai, o kelias viršuje leidžia
pakilti aukščiau. Failus galima atrinkti pagal būseną (**Visi**, **Laukia**, **Paskelbti**,
**Paslėpti**, o kai tokių yra – **Pašalinti iš SharePoint**) ir rūšį bei ieškoti pagal pavadinimą.
Pasirinkimas išlieka perjungiant tarp sąrašo ir aplankų. Iš pradžių rodoma 100 failų, kitus atveria
**Rodyti daugiau**.

Prie failo esantis mygtukas **SharePoint** atveria jį SharePoint, o pieštukas (**Keisti pavadinimą**;
siauresniame ekrane – meniu **⋯**) pakeičia dokumento pavadinimą ir čia, ir SharePoint. Paties failo
vardas nesikeičia; jei jis skiriasi nuo pavadinimo, rodomas po juo. Jei failas tuo metu pasikeitė
SharePoint, pavadinimas neišsaugomas ir prašoma formą atverti iš naujo. Pašalintų ir nesėkmingai
sinchronizuotų failų pavadinimo keisti negalima. Bandomojoje ir vietinėje aplinkoje pieštuko nėra, nes
ten SharePoint archyvas tik skaitomas.

Failo būsena keičiama ją paspaudus (**Paskelbtas** arba **Paslėptas**); pažymėjus kelis failus,
veiksmai pasiekiami apačioje. **Pašalinti iš SharePoint** rodo visus iš archyvo pašalintus failus.

Paskelbiant failui sukuriama vieša peržiūros nuoroda, o jo aplanko teisės SharePoint išlieka: kas
failą galėjo matyti ar redaguoti anksčiau, gali ir toliau.

Paslėpus anksčiau rodytą failą, jo vieša SharePoint nuoroda atšaukiama ir nustoja veikti. Vėl
parodžius sukuriama nauja nuoroda; trumpoji `vusa.lt/d/…` nuoroda lieka ta pati. Prie failo
nurodomas jo SharePoint aplankas ir pažymima, jei SharePoint trūksta padalinio, turinio rūšies,
datos ar kalbos, arba jei nurodytas padalinys nesutampa su jokia institucija. Kiti duomenys taisomi
SharePoint (**Atidaryti SharePoint**) ir per kelias minutes atsinaujina čia. Perkeltas ar
pervadintas failas ar aplankas čia atsiranda naujoje vietoje, net jei pats failas nepakeistas.
Jei SharePoint nurodytas padalinys dar neturėjo institucijos, ją sukūrus failai priskiriami jai
automatiškai.

Į Dokumentus patenka tik dokumentų failai: **PDF**, **Word** (.doc, .docx), **Excel** (.xls,
.xlsx), **PowerPoint** (.ppt, .pptx), **OpenDocument** (.odt, .ods, .odp), **.rtf**, **.txt** ir
SharePoint nuorodos (**.url**). Nuotraukos, vaizdo įrašai, maketų failai (pvz., .psd, .ai) ir
archyvai (.zip, .rar) lieka tik SharePoint. Kitame SharePoint aplanke esantis failas taip pat
neįtraukiamas, nebent jis jau buvo dokumentas anksčiau.

Padalinys lemia, kas failą mato ir tvarko: padalinio dokumentus tvarkantis narys mato tik savo padalinio
failus. Failas be padalinio rodomas tik visų padalinių dokumentus tvarkantiems.

Failui grįžus į SharePoint (pvz., atkūrus iš šiukšliadėžės), jis vėl įgauna ankstesnę būseną.
Trumpoji nuoroda `vusa.lt/d/…` veikia tik paskelbtam dokumentui; vėl paskelbus, ta pati nuoroda
vėl veikia.

<ChangelogNote date="2026-10-02" title="Visi SharePoint archyvo failai Dokumentuose">

Nauji archyvo failai patys atsiranda su būsena **Laukia**, o dokumentų valdytojas nusprendžia,
kuriuos rodyti vusa.lt – sąraše arba SharePoint aplankuose, keisdamas failo būseną. Įprastas
**Pasirinkti iš SharePoint** langas liko: pasirinktas failas iškart paskelbiamas.

</ChangelogNote>

### Sąrašas ir peržiūra {#sarasas}

Ieškok pagal pavadinimą, atverk filtrus arba pasirink greitąjį dokumentų rūšies filtrą.
Pradinius padalinių filtrus gali pakeisti. Lentelėje matai datą, pavadinimą, rūšį, instituciją
ir kalbą; peržiūros rodinyje – daugiau dokumento informacijos.

Paspaudęs viešą nuorodą turintį pavadinimą, atversi failą naujame naršyklės lange.
Jei nuorodos nėra, pavadinimas nėra aktyvus. Šis paskelbtų dokumentų sąrašas skirtas nariams,
kurie dokumentų netvarko; dokumentų valdytojai mato [visų failų sąrašą](#laukia).

### Vieša dokumentų paieška {#viesa-paieska}

Svetainės dokumentų paieška atpažįsta žodžių formas: **įstatai** randa ir **įstatų**, o
**įstat** ieško pagal rašomo žodžio pradžią. Sutapimas paryškinamas pačiame pavadinime.

<ChangelogNote date="2026-12-26" title="Paieška dokumentų tekste">

Ieškoma ne tik pavadinimuose, bet ir failų tekste.

</ChangelogNote>

Ieškoma ir PDF, Word, Excel bei PowerPoint failų tekste. Jei ieškomi žodžiai yra tik faile, po pavadinimu
rodoma ištrauka su žyma **Rasta tekste**. Dokumentai, kurių pavadinimas atitinka paiešką, rodomi aukščiau.
Skenuoti dokumentai be teksto randami tik pagal pavadinimą ir kitus duomenis.

Svarbių tipų dokumentai rodomi aukščiau tarp vienodai aktualių rezultatų.

Nustatymų valdytojas gali pasirinkti dokumentus ir frazes skiltyje
[Dokumentų nustatymai](/sistema/nustatymai#dokumentai). Jie rodomi atskiroje skiltyje
**Svarbiausi dokumentai** ir nekartojami bendrame sąraše. Pasirinkti filtrai taikomi ir
jiems. Pradinė bendro sąrašo tvarka – **Naujausi pirmi**, pažymėta ir rikiavimo
valdiklyje; svarbiausi dokumentai lieka virš jo. Įvedus paiešką sąrašas savaime rikiuojamas
**Pagal aktualumą**. **Seniausi pirmi** rodo vien chronologinį sąrašą.

Nebegaliojantys dokumentai (kurių galiojimo pabaigos data jau praėjo) iš pradžių nerodomi. Jei
paieška randa ir tokių, prie rezultatų skaičiaus atsiranda **Rodyti ir negaliojančius**. Juos
taip pat galima įjungti filtre **Galiojimas** pasirinkus **Negalioja**.

## Veiksmai {#veiksmai}

### Paskelbti ar paslėpti failą {#paskelbti}

1. Įkelk failą į SharePoint archyvą ir užpildyk jo duomenis pagal [susitarimus](#susitarimai).
2. Dokumentuose pasirink būseną **Laukia** ir rask failą sąraše ar aplanke. Jei failo dar nėra,
   spausk **Tikrinti SharePoint** ir palauk kelias minutes.
3. Paspausk failo būseną ir pasirink **Paskelbtas**. Jau paskelbtą failą paslėpsi pasirinkęs
   **Paslėptas**. Kelis failus pažymėk ir spausk **Paskelbti** ar **Paslėpti** apačioje.
4. Jei failui trūksta duomenų, prieš paskelbiant tai parodoma – gali paskelbti iš karto arba
   pirma pataisyti duomenis SharePoint.

Tą patį galima padaryti ir įprastu būdu: **Pasirinkti iš SharePoint** atveria SharePoint langą,
pasirinkti failai iškart paskelbiami. Jei patikrinimas failo dar nerado, jis įtraukiamas tuo pat
metu. Pasirinkti galima tik dokumentų archyvo (**Dokumentų sistema**) failus; jei failui trūksta
duomenų, tai parašoma pranešime po paskelbimo. Langas veikia tik per https.

Paskelbus vieša nuoroda sukuriama fone, todėl paskelbtųjų sąraše dokumentas atsiranda po kelių
minučių. Kol nuoroda kuriama, prie failo rodoma „Vieša nuoroda dar nesukurta“, o aplankas
atsinaujina pats, kai nuoroda sukuriama. Bandomojoje
ir vietinėje aplinkoje gyvo SharePoint archyvo nuorodos nekuriamos – ten failas lieka be nuorodos. Paslėptą failą vėliau galima vėl parodyti tame pačiame aplanke. Posėdžio puslapyje
laukiantys to padalinio failai atsiveria mygtuku **Laukia SharePoint** – **Paskelbti ir susieti**
pažymėtus failus paskelbia ir susieja su posėdžiu (žr. [Posėdžių gidą](/visak/posedziai)).

### Atnaujinti duomenis {#sinchronizavimas}

Pakeitimai SharePoint atsinaujina patys per 15 minučių; **Tikrinti SharePoint** sąrašo viršuje
patikrina archyvą iš karto, o rasti nauji ar pakeisti failai atsiranda neperkrovus puslapio.
Dokumento turinį ir archyvo metaduomenis keisk SharePoint; atskiros redagavimo formos nėra.

Pranešimas apie užduoties įtraukimą į eilę dar nereiškia, kad sinchronizacija baigta.
Dokumentų sąrašas nuorodos būseną atnaujina pats. Jei rodoma „Nepavyko sukurti viešos nuorodos“,
patikrink, ar failas vis dar yra SharePoint ir ar jo duomenys tinkami, tada spausk
**Bandyti dar kartą**.
Jei nepavyksta, pateik [pagalbos užklausą](/sistema/pagalbos-uzklausos) su dokumento pavadinimu
ir atliktais žingsniais.

### Nerodyti dokumento {#trynimas}

SharePoint esančio dokumento platformoje ištrinti negalima: failas kitą kartą vėl atsirastų sąraše.
Vietoj to pakeisk jo būseną į **Paslėptas** – jis nebebus rodomas vusa.lt, o vieša nuoroda
atšaukiama. Visai pašalinti failą galima tik SharePoint; tada jis pažymimas
**Pašalintas iš SharePoint**.

Tokius įrašus galima ištrinti: pasirink būseną **Pašalinti iš SharePoint**, prie įrašo spausk
**Ištrinti** (arba pažymėk kelis ir spausk **Ištrinti** apačioje) ir patvirtink. Įrašas ir jo
sąsaja su posėdžiu ištrinami visam laikui.

Jei paskelbto dokumento nuorodos sukurti nepavyko, po pavadinimu rodoma „Nepavyko sukurti viešos
nuorodos“ ir **Bandyti dar kartą**. Toks dokumentas neatsiranda paskelbtųjų sąraše, kol nuoroda
sukuriama.

## Kas ką gali {#teises}

| Veiksmas                                                 | Bet kuris prisijungęs narys | Padalinio administratoriai | Savo institucijų dokumentus tvarkantis | vusa.lt administratoriai |
| -------------------------------------------------------- | --------------------------- | -------------------------- | -------------------------------------- | ------------------------ |
| Naršyti paskelbtus dokumentus ir atverti viešas nuorodas | ✓                           | ✓                          | ✓                                      | ✓                        |
| Tikrinti SharePoint iš karto                             | –                           | ✓                          | ✓                                      | ✓                        |
| Matyti laukiančius, paslėptus ir pašalintus failus       | –                           | ✓ Savo padalinio           | ✓ Savo institucijų                     | ✓ Visų, ir be padalinio  |
| Paskelbti, paslėpti ar pasirinkti iš SharePoint          | –                           | ✓ Savo padalinio           | ✓ Savo institucijų                     | ✓ Visų, ir be padalinio  |
| Atnaujinti ar bandyti dar kartą sukurti nuorodą          | –                           | ✓ Savo padalinio           | ✓ Savo institucijų                     | ✓ Visų padalinių         |
| Ištrinti pašalintus iš SharePoint                        | –                           | ✓ Savo padalinio           | ✓ Savo institucijų                     | ✓ Visų, ir be padalinio  |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“, „Registruoti padalinio susirinkimus ir dokumentus“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

Kitų padalinių paskelbti failai sąraše rodomi, bet jų būsena nekeičiama.

**Savo institucijų** dokumentus tvarko atsakomybė, kurios dokumentų teisė suteikta lygiu
„Savo institucijų“. Tai skirta organams, veikiantiems padalinio viduje, pvz., Revizijos komisijai:
jos nariai tvarko tik failus, kurių SharePoint „Padalinys“ yra Revizijos komisija, o ne visus
centrinės VU SA failus. Failas priskiriamas institucijai, kurios pavadinimas ar trumpinys sutampa
su SharePoint nurodytu padaliniu. Failą be padalinio gali paskelbti tik **Pilnai administruoti ir
matyti vusa.lt** ir superadministratorius, todėl kitiems pirmiausia reikia užpildyti padalinį SharePoint.

<ChangelogNote date="2026-10-26" title="Dokumentus galima tvarkyti pagal instituciją">

Organai padalinio viduje, pvz., Revizijos komisija, tvarko tik savo institucijos failus, o ne visus
centrinės VU SA dokumentus.

</ChangelogNote>

**Revizuoti VU SA veiklą** leidžia matyti visų padalinių paskelbtus dokumentus ir tvarkyti savo
padalinio dokumentus. Vien atsakomybė **Administruoti padalinio rezervacijas ir resursus**
dokumentų valdymo nesuteikia.

## Pranešimai ir automatizavimas {#pranesimai}

- SharePoint archyvas tikrinamas kas 15 minučių, o kartą per savaitę perskaitomas visas. Jei
  tikrinimas ilgiau nei valandą nepavyksta arba dalis failų praleidžiama dėl netinkamų duomenų,
  tai rodoma [Sistemos būsenoje](/sistema/sistemos-busena).
- Paskelbtų dokumentų viešos nuorodos tikrinamos fone kas 14 dienų; paslėpus dokumentą, jo vieša
  SharePoint nuoroda atšaukiama automatiškai.
