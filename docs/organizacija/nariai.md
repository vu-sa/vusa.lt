---
doc_status: reviewed
title: Nariai
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Management/UserActivityRequestsTest.php
  - resources/js/Components/Public/__tests__/ContactWithPhoto.component.test.ts
  - resources/js/Utils/__tests__/String.test.ts
  - tests/Feature/Search/ContactSearchIndexSyncTest.php
  - tests/Feature/Admin/Management/UserControllerTest.php
  - tests/Unit/Models/UserTimestampTest.php
  - tests/Browser/UserDuplicateFilterTest.php
  - tests/Browser/UserMergeContactDetailsTest.php
  - tests/Feature/Admin/Management/UserDuplicateFilterTest.php
  - tests/Feature/Admin/Management/UserMergeContactDetailsTest.php
  - tests/Feature/Admin/UserMergeTest.php
  - tests/Feature/System/UserMergeCoverageTest.php
  - tests/Feature/Auth/UserUpdateAuthorizationTest.php
  - tests/Feature/Auth/AuthControllerTest.php
  - tests/Feature/Permissions/UserSelfLockoutTest.php
  - tests/Feature/Permissions/UserDestructiveAuthorizationTest.php
  - tests/Feature/Permissions/UserIdentityAuthorizationTest.php
  - tests/Feature/Permissions/UnclaimedUserVisibilityTest.php
  - tests/Feature/Api/Admin/UserSearchApiControllerTest.php
  - tests/Feature/DigestEmailPreferencesTest.php
  - resources/js/Components/Pickers/__tests__/UserSearchField.component.test.ts
  - resources/js/Pages/Admin/People/__tests__/ShowUser.component.test.ts
  - resources/js/Components/AdminForms/__tests__/UserForm.component.test.ts
  - resources/js/Components/AdminForms/__tests__/DuplicateUserWarning.component.test.ts
  - resources/js/Components/Merge/__tests__/MergeRecordsDialog.component.test.ts
  - resources/js/Components/Merge/__tests__/UserMergeDetails.component.test.ts
  - resources/js/Components/Merge/__tests__/UserMergeDutyEmails.component.test.ts
  - resources/js/Pages/Admin/People/__tests__/IndexUser.component.test.ts
  - resources/js/Composables/__tests__/useDatabaseCollectionSource.test.ts
  - resources/js/Components/AdminForms/__tests__/useDuplicateUserCheck.test.ts
---

# Nariai

**Nariai** – tai VU SA bendruomenės nariai, studentų atstovai ir kiti asmenys, turintys paskyras platformoje
Mano VU SA. Kiekvienas narys turi profilį, kuriame matomi jo pareigybių laikotarpiai, užduotys ir pranešimai.

Narių sąrašas pasiekiamas adresu `/mano/users`, o kiekvieno nario profilio kortelė atveriama adresu
`/mano/users/{id}`.

## Rekomendacijos {#rekomendacijos}

::: tip
- **Esama paskyra:** prieš kuriant narį verta paieškoti jo sąraše. Pradėjus eiti kitas pareigas ar perėjus į kitą padalinį, esamai paskyrai priskiriamas naujas pareigybės laikotarpis.
- **Asmeninis el. paštas:** prisijungimui rekomenduojama rinktis paties nario naudojamą adresą, pvz., studentinį `@stud.vu.lt`. Pareigybės institucinis adresas nurodomas prie pareigybės, kad pasikeitus ją einančiam žmogui paskyros istorija liktų susieta su tuo pačiu asmeniu.
- **Laikotarpio pabaiga:** baigus eiti pareigas, paprastai pakanka užbaigti [pareigybės laikotarpį](/visak/pareigybiu-laikotarpiai). Vien dėl kadencijos pabaigos paskyros trinti nereikia.
  Vietą, skirtą pagal kito padalinio kvotą, tvarkyk pareigybės puslapyje.
:::

## Kaip tai veikia

Atskiroje formoje sukūrus narį, atveriamas jo puslapis.

### Tapatybė ir prisijungimas {#tapatybe}

Nario paskyrą sudaro:

- **Vardas ir pavardė** – asmens vardas, rodomas visoje platformoje ir viešoje svetainėje.
- **Prisijungimo el. paštas** – unikalus naudotojo el. pašto adresas, pagal kurį atpažįstama tapatybė jungiantis per bendrą universiteto prisijungimą (Microsoft OAuth) arba slaptažodžiu.
- **Kontaktiniai duomenys** – telefonas, nuotrauka, Facebook nuoroda ir įvardžiai.

::: tip Studentinis el. paštas
Prisijungimo el. paštui rekomenduojama naudoti asmeninį studentinį adresą (pvz., `@stud.vu.lt`),
o ne pareigybinį `@vusa.lt`. Pareigybiniai el. paštai keičiantis kadencijoms perduodami kitiems nariams,
todėl asmeninė paskyros istorija turi likti susieta su konkrečiu žmogumi.
:::

### Nuotraukos {#nuotraukos}

<ChangelogNote date="2026-12-30" title="Nario nuotraukos vienoje vietoje">

Kartą įkeltą nuotrauką galima pasirinkti ir profiliui, ir bet kurioms savo pareigoms.

</ChangelogNote>

Visos nario nuotraukos laikomos kartu. Profiliui ir kiekvienam pareigybės laikotarpiui pasirenkama viena iš jų arba
įkeliama nauja. Pakeista ar pašalinta iš lauko nuotrauka neištrinama – ją galima pasirinkti vėl.

- **Narys** savo nuotraukas mato [paskyroje](/mano/paskyra-ir-prieiga#mano-nuotraukos): gali jas ištrinti ir pasirinkti, kuri
  rodoma prie dabartinių ir būsimų pareigų.
- **Kas gali redaguoti narį**, tas mato ir gali pasirinkti visas jo nuotraukas.
- **Kas gali tik priskirti narį ar tvarkyti jo pareigas**, tas mato jau naudojamas ir paties įkeltas nuotraukas.

Paspaudus nuotrauką pasirinkimo lange, matyti, kur ji naudojama, kas ir kada ją įkėlė. Prie anksčiau įkeltų nuotraukų įkėlusio
žmogaus vardo nėra.

Fokuso taškas priklauso nuotraukai, todėl jį pakeitus, pasikeičia visur, kur ji rodoma. Ištrynus nuotrauką, prie pareigų vietoj
jos rodoma profilio nuotrauka.

Integracijos koordinatoriui galima pasirinkti atskirą **nuotrauką virš kuratorių**. Ji rodoma tik
[padalinio kuratorių puslapyje](/organizacija/pareigybes#integracijos-koordinatorius).

Viešoje kontaktų kortelėje pirmojo rodomo pareigybės laikotarpio nuotrauka turi pirmenybę prieš
profilio nuotrauką. Jei laikotarpis savo nuotraukos neturi, rodoma profilio nuotrauka. Kartu
naudojamas būtent tos nuotraukos fokuso taškas. Sujungus persidengiančius laikotarpius lieka
išsaugomo laikotarpio nuotrauka, o jei jos nebuvo – prijungiamo laikotarpio nuotrauka.

### Teisės ir padaliniai per pareigybes {#padaliniai-ir-teises}

1. **Prieiga suteikiama per pareigybes.** Naudotojas pats savaime dažniausiai neturi jokių administravimo
   teisių (bazinė nario prieiga leidžia matyti savo užduotis, pranešimus ir teikti rezervacijas).
   Papildomos teisės gaunamos per [pareigybes](/organizacija/pareigybes) ir joms suteiktas
   [atsakomybes](/pagrindai/atsakomybes). Tiesiogiai paskyrai suteikiamos tik superadministratoriaus teisės.
2. **Padalinys nustatomas iš pareigybių.** Platformoje narys nepriklauso padaliniui tiesioginiu lauku – nario padaliniai
   nustatomi pagal jo einamas pareigybes.
3. **Nariai be pareigų istorijos.** Nariai, kurie niekada neturėjo pareigybės laikotarpio, sąraše žymimi
   **Be padalinio**. Juos mato **Matyti visas VU SA atstovavimo veiklas**, **Revizuoti VU SA veiklą**,
   **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius. Padalinio koordinatoriai mato
   savo padalinyje esamas, buvusias ar suplanuotas pareigas turinčius narius.

### Tapatybės ir prieigos apsauga {#apsauga}

Siekiant apsaugoti narių paskyras nuo netyčinio ar piktavališko perėmimo, sistemoje galioja griežtos taisyklės:

- **Vardo keitimas**: nario vardą ir pavardę gali pakeisti tik superadministratorius. Pats narys
  savo vardo pakeisti negali – reikia kreiptis į administratorių
  ([Paskyra ir prieiga](/mano/paskyra-ir-prieiga#profilis)).
- **El. pašto keitimas**: prisijungimo el. paštas savo paskyros formoje užrakintas. Jį keičia
  superadministratorius arba atitinkamą nario administravimo prieigą turintis koordinatorius. Padalinio koordinatorius kito nario el. paštą gali pakeisti tik tuo atveju,
  jei visi šio nario padaliniai (įskaitant tuos, kuriuose jis ėjo pareigas anksčiau) įeina į koordinatoriaus administruojamus
  padalinius ir narys neturi tiesioginių atsakomybių. Jei narys kada nors ėjo pareigas kitame padalinyje,
  laukelis rodomas su spyna ir paaiškinimu, kad tapatybė apsaugota.
- **Savęs užsirakinimo apsauga**: jei administratorius bando redaguoti savo paties profilį taip, kad
  prarastų kurią nors savo atsakomybę, sistema nieko neišsaugo, parodo perspėjimą apie prieigos pasikeitimą ir
  laukia aiškaus patvirtinimo. Patvirtinus pakeitimas išsaugomas ir atveriama Pradžia. Superadministratorius
  perspėjamas tik tada, kai šalina savo Super Admin atsakomybę.
- **Savęs trynimo blokavimas**: administratorius negali ištrinti savo paties paskyros.

## Veiksmai

### Narių sąrašas ir filtrai {#sarasas}

Narių sąraše (`/mano/users`) pateikiama visų pasiekiamų narių suvestinė:

- **Paieška**: galima ieškoti pagal vardą, pavardę, el. pašto adresą ar telefono numerį.
- **Rikiavimas**: galima rikiuoti pagal vardą (A–Z arba Z–A), paskutinį prisijungimą arba sukūrimo datą.
  Stulpelis **Atnaujinta** rodo, kada paskutinį kartą keisti nario duomenys; prisijungimai, nustatymai ir
  pranešimų pasirinkimai jo nekeičia.
- **Stulpelis „Paskutinis veiksmas“** – jį mato ir stulpelių meniu gali įjungti tik superadministratoriai.
  Rodoma, prieš kiek laiko narys naudojosi platforma, o užvedus pelę – tikslus laikas.
- **Greitieji filtrai „Dabartiniai“ ir „Buvę“**: sąrašas iš pradžių rodo dabartinius, kurie šiandien eina bent
  vienas pareigas. Buvę turi pareigų istoriją, bet nebeturi nei dabartinių, nei būsimų laikotarpių. Paskyros, turinčios tik tiesiogines atsakomybes, nėra nei viena, nei kita.
- **Greitasis filtras „Galimi dublikatai“** – atrenka matomus narius, kurių vardas ir pavardė sutampa
  su kitu neištrintu profiliu, atsižvelgiant į žodžių tvarką, lietuviškas raides ir papildomus vardus.
  Kitas profilis gali priklausyti kitam padaliniui: filtras neišplečia tavo prieigos ir neatskleidžia jo duomenų.
  Sutapimas nėra patvirtinimas, kad tai tas pats žmogus ar kad įrašus leidžiama sujungti. Filtrą galima
  derinti su paieška ir narystės filtrais; šiukšliadėžėje jis netaikomas.
- **Stulpelis „Metai“** rodo, kuriais metais narys ėjo pareigas: nuo pirmųjų pareigų pradžios iki
  dabar (pvz., „2023–dabar“) arba iki paskutinių pareigų pabaigos (pvz., „2019–2021“).
- **Stulpelis „Pareigos“** rodo, kiek pareigų narys eina dabar ir kiek jų turėjo iš viso (paspaudus
  atsiveria institucijų sąrašas).
- **Filtrai**:
  - _Narystė_ – tas pats pasirinkimas tarp dabartinių ir buvusių narių.
  - _Suplanuotos pareigybės_ – atrenka narius, kuriems priskirti būsimi pareigybių laikotarpiai (kurių pradžios data yra ateityje).

Kai renkantis narį ieškoma pagal vardą (pvz., [priskiriant pareigybę](/organizacija/pareigybes#priskirti-nari)),
buvę nariai iš pradžių nerodomi. Jie parodomi paspaudus **Rodyti buvusius** ir pažymimi metais.

Užvedus ar paspaudus nario nuotrauką sąrašuose ir įrašuose, atsiveria jo kortelė su kontaktais. Turint teisę
peržiūrėti narį, joje matyti ir vienos dabartinės jo pareigos, kiek dar pareigų jis eina (pvz., „+2“), ir
nuoroda į nario puslapį.

<ChangelogNote date="2026-10-02" title="Dabartiniai ir buvę nariai">

Narių sąraše atsirado filtrai „Dabartiniai“ ir „Buvę“, o buvę nariai pažymimi pareigų pabaigos metais.

</ChangelogNote>
- **Šiukšliadėžė**: viršuje rodo ištrintų narių skaičių ir leidžia peržiūrėti bei atkurti pašalintas paskyras.

### Nario profilio kortelė {#kortele}

Paspaudus nario sąraše atveriamas nario profilis (`/mano/users/{id}`). Viršuje pateikiama esminė informacija:
kontaktinis el. paštas, telefonas ir veiklos metai. Kada narys prisijungė, profilyje ir redagavimo formoje nerodoma: kiti naudotojai narių sąrašą gali tik rikiuoti pagal paskutinį prisijungimą, tikslų laiką mato tik superadministratoriai, o atstovų aktyvumo grupės (per 7 d., per 30 d., seniau ar niekada) rodomos [Padaliniuose](/visak/padaliniai#aktyvumas).

Profilis suskirstytas į skirtukus:

<DocScreenshot name="user-record" alt="Nario puslapis: el. paštas, telefonas, dabartinės ir buvusios pareigos su datomis" caption="Narys, kuris anksčiau buvo parlamento narys, o dabar eina pirmininko pareigas." />

1. **Pareigos**:
   - _Būsimos pareigos_ – pareigos, kurios prasidės ateityje.
   - _Laikotarpių istorija_ – dabartinės ir buvusios pareigos pagal kadencijas, naujausios viršuje. Pasibaigę laikotarpiai pritemdyti. Kelias kadencijas eitos pareigos rodomos prie kiekvienos iš jų.
   - Mygtukas **Pridėti pareigybę** atidaro [pareigybės pasirinkimo langą](/organizacija/pareigybes#priskirti-nari), kuriame pasirenkama pareigybė ir pareigų datos, o kuratoriams – ir studijų programa.
2. **Prieiga** (matoma superadministratoriui arba kai narys pats yra superadministratorius):
   - Jungiklis **Super administratorius** suteikia arba atima visą prieigą prie platformos. Jį perjungti gali tik superadministratorius; prieš išsaugant prašoma patvirtinti.
   - Kitas teises narys gauna per savo pareigybių atsakomybes. Anksčiau tiesiogiai paskyrai suteiktos atsakomybės matomos ir atimamos [atsakomybės skirtuke „Kam suteikta“](/sistema/roles-ir-leidimai#atsakomybes-suteikimas).
3. **Užduotys**:
   - Visi nariui priskirti darbai, jų terminai ir atlikimo būsenos.
     Nario įrašo [pakeitimų istorija](/pagrindai/platforma#pakeitimu-istorija) atveriama iš meniu **⋯**; tai nėra atskiras profilio skirtukas.
     Nario ar pareigybės formoje pakeitus dabartinę ar būsimą narystę, pakeitimas iškart matomas
     abiejuose veiklos žurnaluose. Kol pareigos neprasidėjo, jas žurnale mato pats narys ir galintys redaguoti
     instituciją. Perkėlus narį į padalinio kvotą toje pačioje pareigybėje, jo pareigos tęsiasi.

Per meniu **⋯** profilio viršuje pasiekiami veiksmai: **Redaguoti**, laikotarpių tvarkyklė,
**Generuoti naują slaptažodį** (tik superadministratoriui) ir **Ištrinti narį**.
**Pridėti pareigybę** yra pagrindinis profilio veiksmas.

### Naujo nario sukūrimas {#kurimas}

Buvusį narį, kurio sistemoje dar nėra, patogiausia sukurti tiesiai
[priskiriant pareigybę](/organizacija/pareigybes#priskirti-nari) – ten užtenka vardo ir pavardės, o el. paštas nebūtinas.
Narys be el. pašto negali prisijungti ir negauna laiškų.

Naujas narys su paskyra kuriamas paspaudus **Naujas narys (-ė)** sąrašo viršuje (`/mano/users/create`):

1. **Vardas ir pavardė** – įrašyk tikslų asmens vardą ir pavardę.
2. **El. paštas** – įrašyk asmeninį studentinį adresą. Jei sistemoje jau yra narys su panašiu
   vardu ar el. paštu, parodomas dublikato įspėjimas su nuoroda į esamą profilį.
   Jei adresas jau užimtas, klaida prie lauko parodoma dar prieš išsaugant.
3. **Pareigybės priskyrimas** – kuriant profilį privaloma iškart priskirti bent vieną pareigybę iš savo
   administruojamų padalinių. Kitas pareigybes galėsi pridėti vėliau nario kortelėje.

::: warning Pakvietimai nesiunčiami
Naujo nario profilio sukūrimas **nesiunčia** automatinių el. laiškų ar prisijungimo pakvietimų.
Narys prie sistemos jungiasi savarankiškai per Microsoft OAuth su savo VU el. paštu.
:::

### Nario duomenų redagavimas {#redagavimas}

Atidarius formą per **Redaguoti narį** (`/mano/users/{id}/edit`):

- **El. paštas** – redaguojant nebūtinas, todėl buvusio nario įrašą galima išsaugoti ir be jo.
  Keisti ar ištrinti esamą el. paštą gali tik tas, kam leidžiama keisti nario tapatybę.

- **Telefonas** ir **Facebook nuoroda** – kontaktinė informacija, matoma viešuose kontaktuose.
- **Profilio nuotrauka** – įkeliama arba pasirenkama iš [nario nuotraukų](#nuotraukos). Jai galima nustatyti fokusavimo tašką
  (kad apvaliuose kadruose veidas nebūtų nukirptas).
- **Įvardžiai** – naudok skiltį **Kreipinys ir įvardžiai**. Žr. [profilio ir matomumo nustatymus](/mano/paskyra-ir-prieiga#profilis).

### Narių sujungimas {#sujungimas}

Kiekvienam asmeniui turėtų būti tik viena paskyra. Kartais tas pats žmogus sukuriamas dar kartą su kitu
el. paštu (pavyzdžiui, vieną kartą su `@stud.vu.lt`, kitą – su asmeniniu adresu), tada abu įrašus galima sujungti.

Sujungti galima tik to paties asmens įrašus:

- **vardai ir pavardės turi sutapti** – žodžių tvarka, lietuviškos raidės ir antrasis vardas nesvarbūs
  („Jonas Čiurlionis“ ir „Ciurlionis Jonas“ sutampa, „Jonas Jonaitis“ ir „Jonas Petraitis“ – ne);
- prijungiamas įrašas negali turėti tiesiogiai priskirtų atsakomybių ar teisių;
- prijungiamo įrašo dabartines ir būsimas rankiniu būdu skirtas pareigas turi galėti priskirti
  paliekamai paskyrai.

Superadministratorius gali sujungti ir įrašus, kurių vardai nesutampa – tai daroma iš narių
sąrašo, nes redagavimo formoje rodomi tik to paties vardo įrašai. Tiesiogiai priskirtų atsakomybių ar teisių draudimas galioja visiems.

**Nario redagavimo formoje** viršuje rodoma, jei sistemoje yra kitas to paties vardo įrašas. Jei turi teisę
juos sujungti, prie įrašo matomas mygtukas **Sujungti**; jei ne – paaiškinama, kodėl.

Sujungti galima ir iš narių sąrašo:

1. Narių sąraše viršuje spausk **Sujungti narius** (įsijungia kelių įrašų žymėjimo režimas).
2. Pažymėk bent du narius ir apačioje spausk **Sujungti**.
3. Pasirink, kurį įrašą palikti, ir **prisijungimo el. paštą** – vieną iš sujungiamų įrašų adresų.
   Jei paliekamo nario el. pašto keisti negali, rodoma tik jo dabartinio adreso parinktis.
4. Jei siūlomi pareigybių laikotarpiai, pažymėk tuos, kuriuose nori išsaugoti prijungiamo nario
   seną el. paštą kaip kontaktinį. Iš pradžių nepažymėtas nė vienas laikotarpis.
5. Patvirtink sujungimą.

El. pašto parinktys rodomos tik tuštiems laikotarpių kontaktams, kuriuos leidžiama redaguoti.
Esami adresai neperrašomi. Persidengiantiems laikotarpiams, kurie bus sujungti, galima pasirinkti
vieną adresą. Kontaktinis adresas nesuteikia papildomo prisijungimo būdo.

Sujungus:

- pareigybių laikotarpiai ir kiti susiję įrašai perkeliami į paliktą profilį; jei abu įrašai turėjo tą patį (pvz., abu sekė tą patį organą), lieka vienas;
- paliktas profilis perima prijungto įrašo telefoną, nuotrauką ar įvardžius, jei pats jų neturėjo;
- paliktam profiliui perduodamos visos prijungto nario nuotraukos;
- prijungiamo profilio nuotrauka lieka rodoma prie jo pareigybių laikotarpių; jei laikotarpis ar su juo sujungiamas persidengiantis laikotarpis jau turi savo
  nuotrauką, ji išlieka ir profilio nuotrauka jos nepakeičia;
- išsaugomi perkeliamuose turinio juodraščiuose naudojami, dar nepriskirti nuotraukų įkėlimai;
- prijungti įrašai **ištrinami visam laikui** – į šiukšliadėžę jie nepatenka ir atkurti jų negalima;
- prisijungti galima tik pasirinktu el. paštu, kiti sujungtų įrašų adresai prisijungti nebeleidžia;
- jei palikto įrašo prisijungimo el. pašto keisti negali, prijungtų įrašų „Microsoft“ prisijungimas ir naršyklės
  pranešimai neperkeliami.

### Šiukšliadėžė ir galutinis trynimas {#trynimas}

- Trinami tik per klaidą sukurti ar pasikartojantys nariai. Buvusių narių trinti nereikia: baigę pareigas, jie patys tampa buvusiais.
- Pasirinkus **Ištrinti narį**, profilis perkeliamas į šiukšliadėžę. Narys nebegali prisijungti prie platformos, tačiau jo buvusi veiklos istorija išlieka.
- Ištrintą narį galima bet kada **atkurti** šiukšliadėžės rodinyje paspaudus **Atkurti**.
- **Trynimas visam laikui yra blokuojamas**, jei narys sistemoje yra palikęs komentarų, pranešimų
  „Posėdžio nebuvo“ arba problemų, net jei tos problemos jau šiukšliadėžėje.
- Ištrynus narį visam laikui, jo priimti rezervacijų sprendimai lieka istorijoje su jo vardu ir pavarde.

### Veiklos užklausos {#veiklos-uzklausos}

Nario puslapio skiltis **Veiklos užklausos** rodo jam gautas užklausas apie tas institucijas, kurių veiklos gali klausti. Atsakomybės **Vadovauti padaliniui**, **Redaguoti vusa.lt padalinio puslapio informaciją**, **Koordinuoti studentų (-čių) atstovus (-es) padalinyje** ir **Redaguoti savo iniciatyvų informaciją ir resursus** leidžia matyti savo administruojamų institucijų užklausas, o **Pilnai administruoti ir matyti vusa.lt** bei superadministratorius – visų padalinių. Institucijai studentų atstovų koordinavimo atsakomybę turintis narys mato tos institucijos užklausas, jei gali atverti nario puslapį. Vien nario profilio skaitymo prieigos nepakanka.

Jei narys dirba keliuose padaliniuose, kito padalinio užklausos savaime neatskleidžiamos. Skiltis nerodoma, kai nėra matomų užklausų. Po institucijos pavadinimu rodoma, ko klausta ir už kokį laikotarpį. Koordinatorius mato būseną, atsakymą arba užbaigimo priežastį ir susijusius įrašus; atsakyti kito gavėjo vardu negalima. Savo gautas užklausas kiekvienas narys pasiekia per [Mano veiklos užklausas](/mano/paskyra-ir-prieiga#veiklos-uzklausos).

## Kas ką gali {#teises}

| Veiksmas                                         | Bet kuris narys | Padalinio administratoriai                     | Stebėtojai        | Pilnai administruoti ir matyti vusa.lt | Superadministratorius |
| ------------------------------------------------ | --------------- | ---------------------------------------------- | ----------------- | -------------------------------------- | --------------------- |
| Matyti savo profilį                              | ✓               | ✓                                              | ✓                 | ✓                                      | ✓                     |
| Matyti padalinio narius                          | –               | ✓                                              | ✓, visų padalinių | ✓, visų padalinių                      | ✓                     |
| Matyti paskyras be pareigų istorijos             | –               | –                                              | ✓                 | ✓                                      | ✓                     |
| Sukurti naują narį                               | –               | ✓                                              | –                 | ✓                                      | ✓                     |
| Redaguoti nario kontaktus ir nuotrauką           | tik savo        | ✓, savo padalinio                              | tik savo          | ✓                                      | ✓                     |
| Keisti nario el. paštą                           | –               | ✓, tik jei narys priklauso tik šiam padaliniui | –                 | ✓ (išskyrus superadministratorių)      | ✓                     |
| Keisti nario vardą ir pavardę                    | –               | –                                              | –                 | –                                      | ✓                     |
| Priskirti padalinio pareigybes                   | –               | ✓                                              | –                 | ✓                                      | ✓                     |
| Sujungti to paties asmens įrašus                 | –               | ✓, tik savo padaliniui priklausančius          | –                 | ✓                                      | ✓                     |
| Suteikti ar atimti superadministratoriaus teises | –               | –                                              | –                 | –                                      | ✓                     |
| Generuoti / trinti slaptažodį                    | –               | –                                              | –                 | –                                      | ✓                     |
| Ištrinti narį į šiukšliadėžę / atkurti           | –               | ✓, tik savo padaliniui priklausantį narį       | –                 | ✓                                      | ✓                     |
| Ištrinti narį visam laikui (jei nėra blokatorių) | –               | –                                              | –                 | ✓                                      | ✓                     |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“, „Redaguoti savo iniciatyvų informaciją ir resursus“.
- **Stebėtojai**: „Matyti visas VU SA atstovavimo veiklas“, „Revizuoti VU SA veiklą“.

::: warning Bendrų narių apsauga
Jei narys praeityje ar šiuo metu turi pareigybių keliuose padaliniuose, vieno padalinio koordinatorius
negali pakeisti jo prisijungimo el. pašto ar ištrinti paskyros. Tokiems veiksmams reikalinga visų
nario padalinių prieiga arba kreipimasis į narį su atsakomybe **Pilnai administruoti ir matyti
vusa.lt** arba superadministratorių.
:::

## Pranešimai ir automatizavimas {#pranesimai}

| Kada                                          | Kas nutinka                                                                       | Kas gauna        |
| --------------------------------------------- | --------------------------------------------------------------------------------- | ---------------- |
| Paskyrai priskiriamas pareigybės laikotarpis  | Narys įgyja pareigybės atsakomybes ir prieigos teises                             | Paskirtas narys  |
| Baigiasi pareigybės laikotarpio pabaigos data | Prieiga iš šio laikotarpio nustoja galioti                                        | Buvęs narys      |
| Sukuriamas naujas narys                       | Įrašomi duomenys; **pranešimai ar el. laiškai nesiunčiami**                       | Niekas           |
| Sukuriamas slaptažodis                        | Slaptažodis parodomas vieną kartą ekrane administratoriui; el. paštu nesiunčiamas | Administratorius |
| Nariui paskiriama užduotis                    | Narys gauna vidinį pranešimą ir užduotį darbų sąraše                              | Narys            |
