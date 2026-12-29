---
doc_status: reviewed
title: Pareigybės
last_reviewed: 2026-12-27
tests:
  - tests/Browser/CollectionTrashRefreshTest.php
  - resources/js/Components/AdminForms/__tests__/DutyForm.component.test.ts
  - resources/js/Pages/Admin/People/__tests__/ShowDuty.component.test.ts
  - tests/Feature/Api/Admin/RecordActivityStatusTest.php
  - tests/Feature/Permissions/DutyTypeAssignmentTest.php
  - resources/js/Pages/Admin/People/__tests__/IndexDuty.component.test.ts
  - tests/Feature/CrossTenantDutyTest.php
  - tests/Feature/Admin/Search/SearchVisibilityParityTest.php
  - tests/Feature/Api/Admin/DutyApiControllerTest.php
  - tests/Browser/PostCreateNavigationTest.php
  - tests/Browser/DutySeatReferenceTest.php
  - resources/js/Pages/Admin/People/__tests__/CreateRecordNavigation.component.test.ts
  - resources/js/Utils/__tests__/String.test.ts
  - resources/js/Features/Admin/DutiableTimeline/__tests__/dutyNames.test.ts
  - tests/Feature/Public/ContactEagerLoadingTest.php
  - tests/Feature/Public/PublicPagesTest.php
  - resources/js/Components/Public/__tests__/ContactWithPhoto.component.test.ts
  - tests/Feature/Search/ContactSearchIndexSyncTest.php
  - tests/Browser/DutyNamePresentationTest.php
  - tests/Feature/Duties/UpdateDutyTest.php
  - tests/Feature/Duties/DutyAssignmentServiceTest.php
  - tests/Feature/Admin/Management/DutyControllerTest.php
  - tests/Feature/Admin/People/DutyForceDeleteTest.php
  - tests/Feature/Admin/People/DutyResponsibilityControllerTest.php
  - tests/Feature/Permissions/DutySelfLockoutTest.php
  - tests/Feature/CrossTenantDutyTest.php
  - tests/Feature/Permissions/ScheduledDutyAuthorizationTest.php
  - tests/Feature/Api/Admin/DutyApiControllerTest.php
  - tests/Feature/Api/Admin/DutySearchApiControllerTest.php
  - tests/Feature/Api/Admin/DutyCadenceApiControllerTest.php
  - tests/Feature/Admin/Management/DutiableControllerTest.php
  - tests/Feature/Admin/Management/DelegatedDutyTermsTest.php
  - tests/Unit/Services/DutyNameNormalizerTest.php
  - tests/Browser/DutyResponsibilitiesLayoutTest.php
  - resources/js/Pages/Admin/People/__tests__/ShowDuty.component.test.ts
  - resources/js/Pages/Admin/People/__tests__/ShowUser.component.test.ts
  - resources/js/Components/Duties/__tests__/DutyHolderCard.component.test.ts
  - resources/js/Components/Duties/__tests__/DutyLabel.component.test.ts
  - resources/js/Components/Duties/__tests__/MyDutyTermRow.component.test.ts
  - resources/js/Components/Duties/__tests__/InflectedDutyName.component.test.ts
  - resources/js/Components/AdminForms/__tests__/DuplicateDutyWarning.component.test.ts
  - resources/js/Components/AdminForms/__tests__/DutyForm.component.test.ts
  - resources/js/Features/Admin/Responsibilities/__tests__/DutyResponsibilitiesSection.component.test.ts
  - resources/js/Utils/__tests__/occupancy.test.ts
  - resources/js/Features/Admin/Occupancy/__tests__/AssignDutyUserSheet.component.test.ts
  - resources/js/Features/Admin/Occupancy/__tests__/DutySearchField.component.test.ts
  - tests/Feature/Search/SearchExperienceTest.php
  - resources/js/Components/Pickers/__tests__/UserSearchField.component.test.ts
  - resources/js/Components/Duties/__tests__/DutyPreview.component.test.ts
  - resources/js/Components/AdminForms/__tests__/useDuplicateDutyCheck.test.ts
---

# Pareigybės

**Pareigybė** – tai VU SA ar universiteto institucijoje einamos pareigos (pavyzdžiui, padalinio
pirmininkas, komunikacijos koordinatorius, kuratorius, studentų atstovas taryboje ar komisijoje).

Pareigybės yra visos platformos teisių ir atsakomybių ašis: **naudotojai patys savaime dažniausiai neturi
jokių administratoriaus teisių** (tik išskirtiniais atvejais). Kasdieniame darbe administravimo prieiga suteikiama per pareigybės atsakomybes. Bazinė nario prieiga,
tiesiogiai paskirtos teisės ir superadministratoriaus prieiga aprašytos [Teisėse](/pagrindai/teises).

Pareigybių sąrašas pasiekiamas adresu `/mano/duties`, o kiekviena pareigybė turi savo puslapį
`/mano/duties/{id}`.

## Kaip tai veikia

Atskiroje formoje sukūrus pareigybę, atveriamas jos puslapis, kuriame galima tvarkyti narius ir ryšius.

### Teisės ir atsakomybės per pareigybes {#teises-ir-roles}

Kasdieniame administravimo darbe atsakomybes suteik **pareigybei**, kad keičiantis nariams nereikėtų
iš naujo sudėlioti prieigos.

1. Kai naudotojas paskiriamas į pareigybę (sukuriant [pareigybės laikotarpį](/visak/pareigybiu-laikotarpiai#laikotarpis)),
   jis automatiškai įgyja visas pareigybės atsakomybes ir jų teises.
2. Jei pareigybę eina keli žmonės (pvz., keli kuratoriai ar kolegialaus organo nariai), visi jie
   naudojasi tomis pačiomis pareigybės teisėmis.
3. Pasibaigus paskutinei pareigų dienai, prieiga iš šio laikotarpio nustoja galioti.
   Kitos pareigybės ir bazinė nario prieiga dėl to neišnyksta.

::: tip Pareigos pasikeitė – keičiamas narys
Kai keičiasi padalinio pirmininkas ar koordinatorius, **nereikia kurti naujos pareigybės**.
Pakanka senajam nariui nustatyti kadencijos pabaigos datą ir prie tos pačios pareigybės priskirti
naująjį narį. Taip išsaugoma visa pareigybės istorija, instituciniai ryšiai ir el. pašto adresas.
Masiniam narių keitimui skirtas [Pareigybių atnaujinimo vedlys](/organizacija/pareigybiu-atnaujinimas).
:::

### Tipai ir automatinis atsakomybių suteikimas {#tipai}

Pareigybių sąrašo **Filtrai → Pareigybės tipas** leidžia pasirinkti konkretų tipą arba **Be tipo**.
**Be tipo** taip pat pasiekiamas greituoju filtru virš sąrašo. Filtras veikia ir šiukšliadėžėje.

Kiekvienai pareigybei galima priskirti vieną ar kelis **tipus** (pvz., _Pirmininkas_,
_Koordinatoriai_, _Kuratoriai_, _Studentų atstovai_).

Tipai atlieka dvi svarbias funkcijas:

- **Viešas grupavimas ir atvaizdavimas**: pagal tipą viešoje svetainėje kontaktai atvaizduojami
  tinkamose skiltyse (pvz., padalinio kontaktų bloke ar studentų atstovų sąrašuose).
- **Automatinis atsakomybių suteikimas**: kai kuriems tipams suteiktos atsakomybės:
  - Priskyrus tipą **Studentų (-čių) atstovas (-ė)**, pareigybė automatiškai gauna atsakomybę **Atstovauti studentams (-ėms) savo darinyje** (studentų atstovavimas: leidžia institucijoje fiksuoti posėdžius ir darbotvarkės klausimus, o pareigybė laikoma studentų atstovu).
  - Priskyrus tipą **Koordinatorius (-ė)**, pareigybė automatiškai gauna atsakomybę **Atnaujinti ir tvarkyti problemų sąrašą** (leidžiančią kelti, redaguoti ir trinti padalinio problemas).
  - **Svarbu:** pats tipas _Koordinatorius (-ė)_ **nesuteikia** padalinio svetainės, pareigybių ar išteklių valdymo teisių. Kitos padalinio atsakomybės (pvz., **Vadovauti padaliniui**, **Redaguoti vusa.lt padalinio puslapio informaciją**, **Koordinuoti studentų (-čių) atstovus (-es) padalinyje**, **Administruoti padalinio rezervacijas ir resursus**) suteikiamos atitinkamiems potipiams arba atskirai pareigybės puslapio skirtuke **Atsakomybės**.
  - Nuėmus tipą, per jį gauta atsakomybė iš pareigybės pašalinama, nebent ji suteikta ir tiesiogiai.

::: warning Kas gali priskirti tipą
Tipą priskirti ar pašalinti gali jį deleguoti įgaliotas narys arba atsakomybes valdantis administratorius, turintis teisę redaguoti konkrečią pareigybę. Pavyzdžiui, **Redaguoti vusa.lt padalinio puslapio informaciją** leidžia priskirti tipus _Koordinatorius (-ė)_, _Kuratorius (-ė)_, _Studentų (-čių) atstovas (-ė)_ ir koordinatorių potipius, o **Koordinuoti studentų (-čių) atstovus (-es) padalinyje** – _Studentų (-čių) atstovas (-ė)_. Delegavimas kyla tik iš šiuo metu einamų pareigų. Esami tipai, kurių keisti negalima, formoje rodomi atskirai ir išsaugomi keičiant kitus laukus.
:::

### Vietų skaičius ir užimtumas {#uzimtumas}

**Vietų skaičius** – neprivalomas, ranka įrašomas informacinis skaičius, pavyzdžiui,
Parlamento ar komisijos vietų skaičius. Jis pildomas pareigybės formos
**Papildomuose nustatymuose**. Kai skaičius nenustatytas, rodomas mygtukas **Pridėti vietų skaičių**:
jį paspaudus atsiveria laukas su pradine reikšme **1**. Mygtukas **Išvalyti** pašalina skaičių ir vėl paslepia lauką.
Pakeitimai įrašomi išsaugojus formą. Kai skaičius įrašytas, pareigybės puslapyje jis rodomas atskirai nuo dabartinių narių skaičiaus.

Šis skaičius neriboja narių priskyrimo ir nenustato, ar pareigybė pilnai užimta.
Institucijos puslapyje rodomi dabartiniai nariai, nesumuojant pareigybių vietų.
Bendrų pareigybių [padalinių kvotos](#bendros-pareigybes) tikrinamos atskirai.

- Pareigybė be dabartinių narių laikoma **neužimta**. Sąrašuose ji žymima perspėjimo
  ženklu, o pareigybės puslapyje pirmoje kortelėje rodoma būsena **Neužimta**. Klausimo ženklo mygtukas šalia būsenos atveria paaiškinimą.
- Kai pareigybės šiuo metu niekas neeina, prie jos rodomas paskutinis narys ir jo paskutinė diena, pvz., „Vardenis
  Pavardenis · iki 2024-11-04“. Jei tą dieną baigė keli, rodomi visi. Taip yra pareigybių sąraše, institucijos ir
  pareigybės puslapiuose, taip pat ir archyvuotose.
- [Archyvuota](/organizacija/pareigybiu-istorija#istorija) pareigybė neužimta nelaikoma – jos niekas ir nebeturi eiti.

<ChangelogNote date="2026-10-25" title="Vietų skaičius – tik informacijai">

Ankstesni vietų skaičiai išvalyti. Naujos pareigybės kuriamos be šio skaičiaus; ten, kur jis
naudingas, galima įrašyti ranka. Narių priskyrimo languose ir laikotarpių tvarkyklėje nebėra
pagal šį skaičių rodomų užimtumo perspėjimų.

</ChangelogNote>

### Atsakomybės {#atsakomybes}

Pareigybės puslapyje yra skirtukas **Atsakomybės**. Čia nustatoma, už kokį padalinį, institucijos
tipą ar konkretų organą ši pareigybė atsako (pavyzdžiui, _Studentų atstovų koordinavimas_).

Atsakomybė nurodo sistemai, kas gauna atstovų registracijos anketas, posėdžių klausimus ir veiklos
ataskaitas. Plačiau apie atsakomybių mechanizmą skaityk skyriuje [Atsakomybės](/pagrindai/atsakomybes).

Atsakomybę, kurią pareigybė gauna per tipą ar instituciją, galima išjungti tik jai: prie atsakomybės spausk
**Netaikyti**. Pavyzdžiui, dvi pareigybės turi tą patį koordinatoriaus tipą, bet už atstovus atsako tik viena.
Išjungta atsakomybė lieka sąraše su žyma **Netaikoma**, o mygtukas **Taikyti vėl** ją grąžina. Visos išimtys
matomos ir [atsakomybės puslapyje](/sistema/roles-ir-leidimai#atsakomybes-suteikimas). Tiesiogiai
pareigybei suteikta atsakomybė galioja ir toliau. Mygtukus mato tie, kas gali redaguoti pareigybę ir suteikti tą atsakomybę.

<ChangelogNote date="2026-12-27" title="Atsakomybės netaikymas">

Vienai pareigybei galima išjungti per tipą ar instituciją gautą atsakomybę.

</ChangelogNote>

### Bendros pareigybės tarp padalinių (kvotos) {#bendros-pareigybes}

Kai kurios institucijos (pvz., VU SA Parlamentas) priklauso bendram dariniui, tačiau jų nariai renkami iš visų fakultetinių
padalinių.

Tokioms pareigybėms naudojamas **padalinių kvotų mechanizmas**:

- Kurie padaliniai gali skirti atstovus ir kiek vietų (kvotą) turi kiekvienas, nustato tie, kurie
  gali redaguoti pareigybes visuose padaliniuose (pvz., Centrinio biuro administratoriai).
- Koordinatorius, kurio teisės apsiriboja vienu padaliniu, redaguodamas pareigybę gali keisti
  savo padalinio kvotą. Kitų padalinių kvotos ir jų atstovų pareigos išlieka.
- Fakulteto koordinatorius mato šią instituciją ir pareigybę savo sąraše kaip išorinę, gali atidaryti
  jos puslapį peržiūrai ir paskirti savo fakulteto studentą, neviršydamas skirtos kvotos.
- Fakulteto administratorius negali keisti pačios pareigybės pavadinimo ar kitų padalinių atstovų,
  tačiau gali valdyti savo deleguotus narius. Pareigybės redagavimo puslapyje jis mato savo padalinio kvotą
  ir atstovus, o mygtukas **Tvarkyti padalinio atstovus** atveria pareigybės puslapį, kuriame jie keičiami.

Kurio padalinio kvotai skaičiuojama konkreti vieta, galima pakeisti **Priskirti** lange, lauke
**Kieno kvotai skaičiuojama**. Laukas rodomas tik turintiems teisę redaguoti pareigybių laikotarpius
pareigybės padalinyje (superadministratoriui – visur). Pasirinkus „Pareigybės padalinio vieta (ne
kvota)“, vieta priklauso pačios pareigybės padaliniui.

- Pareigybę redaguoti galintys administratoriai, taip pat kvotą **Priskirti** lange pasirinkę ranka,
  gali viršyti kvotą (pvz., keičiantis atstovams). Kito padalinio administratoriams
  pilna kvota neleidžia pridėti naujo nario ar atnaujinti jo pasibaigusio laikotarpio.
- Kvota skaičiuojama kiekvienai dienai: tuo pačiu metu negali būti daugiau žmonių, nei leidžia kvota.
  Kiekvienas žmogus įskaičiuojamas vieną kartą, o būsimi ir _ex officio_ laikotarpiai vietą užima tik savo dienomis. Paskutinė pareigų diena dar įskaitoma, o ištrinti nariai vietos neužima.
- Pašalinus padalinį iš pareigybės kvotų, jo pradėti rankiniai laikotarpiai baigiasi vakar, o dar neprasidėję atšaukiami.
- Kito padalinio administratoriai gali valdyti savo kvotai priskirtą vietą, jei narys turi tame
  padalinyje dabartinių arba būsimų pareigų. Jei tokių pareigų nėra, išsaugant parodomas įspėjimas.
- Prie deleguoto nario rodoma žyma **Deleguota** su padalinio pavadinimu.

<ChangelogNote date="2026-10-26" title="Kvotos pasirinkimas laikotarpyje">

Anksčiau vietą prie padalinio kvotos susiedavo tik pats fakulteto koordinatorius, paskirdamas narį.
Dabar ją galima nustatyti ar pataisyti ir redaguojant laikotarpį.

</ChangelogNote>

### Ex officio pareigos {#ex-officio}

Kai kurios pareigos pagal įstatus priklauso automatiškai (_ex officio_), pavyzdžiui, padalinio
pirmininkas pagal pareigas yra ir padalinio tarybos narys.

- Prie pirmininko pareigybės nurodomos tikslinės pareigybės.
- Paskyrus naują pirmininką arba pakeitus jo kadencijos datas, sistema automatiškai sukuria arba
  atnaujina susietus tarybos nario laikotarpius.
- Kaip laikotarpiai keičiasi pridėjus ar pašalinus ryšį, aprašyta [laikotarpių tvarkyklės gide](/visak/pareigybiu-laikotarpiai#ex-officio-sekimas).
- Žmogaus puslapyje _ex officio_ pareigos rodomos po jas suteikiančiomis pareigomis.
- Rankiniu būdu keisti _ex officio_ laikotarpio datų negalima – jos visada seka pagrindinių
  pareigų datas.

### Iš narių renkamos pareigos {#renkamos-pareigos}

Kai kurias pareigas eina vienas iš institucijos narių, pavyzdžiui, Parlamento pirmininkas yra ir Parlamento narys.
Pirmininko pareigybės formoje, **Papildomuose nustatymuose**, lauke **Renkama iš** pasirenkama nario pareigybė.
Tai tinka bet kurioms pareigoms, ne tik pirmininko.

- Skiriant žmogų, kuris tomis datomis nėra narys, pasiūloma **Pridėti ir į pareigybę „…“**. Pasiūlymo galima atsisakyti.
- Nario pareigybės puslapyje žmogus rodomas vieną kartą, su žyma, pavyzdžiui, _Pirmininkas_.
- Jei pareigų laikotarpis nepatenka į narystės laikotarpį, tai parodoma
  [laikotarpių tvarkyklėje](/visak/pareigybiu-laikotarpiai). Datos pačios nekeičiamos.
- Abi pareigybės turi būti toje pačioje institucijoje. Pareigybė, iš kurios renkama, pati negali būti renkama iš kitos.

Kitaip nei [ex officio](#ex-officio) atveju, narystė čia nesukuriama automatiškai: pirma tampama nariu, tada – pirmininku.

<ChangelogNote date="2026-12-27" title="Iš narių renkamos pareigos">

Pareigybę galima susieti su ta, iš kurios narių ji renkama.

</ChangelogNote>

### Kadencijos istorijoje {#kadencijos-istorijoje}

Pareigybės puslapio **Laikotarpių istorijoje** žmogus rodomas prie kiekvienos kadencijos, kurią ėjo pareigas, net jei jo
laikotarpis vienas. Nuo antrosios parašoma, kelinta tai kadencija, pavyzdžiui, _2-oji kadencija_. Skaičiuojamos visos
kadencijos toje institucijoje, nesvarbu, kurią pareigybę žmogus ėjo. Trumpesnis nei 90 dienų persidengimas su kadencija neskaičiuojamas,
nebent tai vienintelė laikotarpio kadencija.

### Archyvuotos pareigybės, ankstesni pavadinimai ir pirmtakės {#istorija}

Pareigybę, kurios nebeinama, archyvuok, o ne ištrink. Pervadintos, sujungtos ar padalintos pareigybės istorija neturi
nutrūkti: kaip ją išsaugoti, aprašyta puslapyje [Pareigybių istorija](/organizacija/pareigybiu-istorija).

### Pareigybių pavadinimai ir dublikatai {#lytis-ir-dublikatai}

Lietuviškas pareigybės pavadinimas prie nario gali būti pritaikytas pagal jo įvardžius, pvz.,
„Koordinatorė“. Jei reikia išlaikyti įrašytą pavadinimą, naudok
[originalaus pavadinimo parinktį priskyrimo lange](#priskirti-nari).

Pareigybę kurk vienu pavadinimu. Įspėjimas **Aptiktas pareigybės dublikatas** parodo panašų esamą
įrašą, net jei skiriasi pavadinimo galūnė. Patikrink ir ankstesnius pavadinimus bei archyvuotas
pareigybes. Jei tai ta pati pareigybė, naudok esamą įrašą arba jį vėl aktyvuok, kad istorija liktų
vienoje vietoje.

## Veiksmai

### Pareigybių sąrašas ir filtrai {#sarasas}

Pareigybių sąraše (`/mano/duties`) pateikiamos visos pasiekiamos pareigybės, taip pat tos, kurias pats eini ar ėjai:

- **Paieška**: galima ieškoti pagal pareigybės pavadinimą, el. paštą arba instituciją.
- Institucijos pavadinimas atveria institucijos puslapį, jei jį gali peržiūrėti.
- Stulpelis **Nariai** rodo, kiek žmonių pareigybę eina šiandien: pasibaigę ir dar neprasidėję pareigybės laikotarpiai neskaičiuojami. Kai dabartinių narių nėra, rodoma **Neužimta**. Pagal šį skaičių galima ir rikiuoti.
- **Greitasis filtras „Neužimtos“**: vienu paspaudimu atrenka pareigybes, kurios šiuo metu neturi
  narių.
- **Greitasis filtras „Galimi dublikatai“**: atrenka pareigybes, kurių pavadinimas toje pačioje
  institucijoje sutampa su kita pareigybe – tiksliai, kita gimine („Koordinatorius“ ir „Koordinatorė“)
  arba su kitos pareigybės ankstesniu pavadinimu. Tai tos pačios taisyklės, pagal kurias perspėjama
  [kuriant ar redaguojant pareigybę](#lytis-ir-dublikatai). Rastus dublikatus gali
  [sujungti](/organizacija/pareigybiu-istorija#sujungimas) Superadministratorius; šiukšliadėžėje šis filtras nerodomas.
- **Duomenų kokybės filtrai** šoninėje juostoje:
  - _Neužimtos_ – pareigybės be aktyvių narių.
  - _Trūksta EN pavadinimo_ – pareigybės, neturinčios angliško vertimo.
  - _Trūksta LT pavadinimo_ – pareigybės be lietuviško pavadinimo.
  - _Pasikartojantys nariai_ – pareigybės, kuriose tas pats žmogus turi kelis persidengiančius
    laikotarpius.
  - _Galimi dublikatai_ – tas pats kaip greitasis filtras.
- **Filtras „Istorija“** (ir greitasis filtras **„Su istorija“**) atrenka pareigybes, kurios buvo
  _pervadintos_, _perėmė ar perdavė darbą_ kitai pareigybei arba turi bet kurį iš šių pakeitimų.
- **Šiukšliadėžė** viršuje leidžia peržiūrėti ištrintas pareigybes ir jas atkurti.

### Pareigybės puslapis {#puslapis}

Atidarius pareigybę (`/mano/duties/{id}`), viršuje matai instituciją, padalinį, pareigybės el. paštą ir,
jei įrašytas, [vietų skaičių](#uzimtumas). Puslapis suskirstytas į skirtukus:

<DocScreenshot name="duty-record" alt="Pareigybės puslapis: institucija, el. paštas, dabartiniai nariai su veiksmais Redaguoti ir Užbaigti pareigas bei laikotarpių istorija" caption="Parlamento nario pareigybė su trimis dabartiniais nariais." />

1. **Nariai**:
   - _Dabartiniai nariai_: kas šiuo metu eina pareigas ir nuo kada. Žyma **Ex-officio** rodo, kad
     pareigos kyla iš kitos pareigybės, o **Deleguota** – kad narys atstovauja kitam padaliniui.
   - _Būsimi nariai_: nariai, kurių pareigos prasidės ateityje (rodoma, tik jei tokių yra).
   - _Laikotarpių istorija_: pasibaigę laikotarpiai – kas ir kada šias pareigas ėjo anksčiau,
     įskaitant [pirmtakės](/organizacija/pareigybiu-istorija#istorija) narius. Nariai sugrupuoti pagal kadencijas, naujausios viršuje, o su
     kadencija nesutampantys laikotarpiai pateikiami dalyje **Kitos datos**. Jei tuo metu pareigybė vadinosi kitaip, rodomas tas pavadinimas.
   - Jei pareigybės laikotarpis turi savo nuotrauką, ji rodoma prie vardo ir nuotraukos peržiūroje. Kitu atveju rodoma nario profilio nuotrauka. Turint prieigą prie narių, vardas yra nuoroda į nario puslapį.
   - Mygtukas **Priskirti** atidaro nario priskyrimo formą. Prie kiekvieno nario rasi
     **Redaguoti**, o prie dabartinių – ir **Užbaigti pareigas**.
2. **Apie pareigybę**:
   - Pareigybės aprašymas.
   - Kitos tos pačios institucijos pareigybės ir kiek narių jas eina. Paspaudus eilutę, taip pat ir ties **+N** žyma, atveriamas tos pareigybės puslapis.
   - _Pareigybės istorija_: datuota laiko juosta – pervadinimai, pirmtakės ir pareigybės, perėmusios šios darbą
     (žr. [Istorija](/organizacija/pareigybiu-istorija#istorija)). Mygtukas **Nurodyti ankstesnę pareigybę** leidžia pasirinkti ir archyvuotas pareigybes.
3. **Atsakomybės**:
   - Padaliniai, institucijų tipai ar konkretūs organai, kuriuos ši pareigybė koordinuoja.
   - Mygtukas **Pridėti atsakomybę** leidžia priskirti naują koordinavimo sritį.
   - Rodomos ir per tipą ar instituciją gautos atsakomybės; jų teisės lemia, ką pareigybė gali daryti platformoje.
4. **Failai** (rodoma, jei pareigybė turi SharePoint aplanką):
   - Su pareigybe susieti dokumentai ir ataskaitos.

### Laikotarpio datos {#laikotarpio-datos}

**Abi datos įskaitomos:** laikotarpis nuo 2025-05-30 iki 2025-06-01 apima gegužės 30, 31 ir birželio 1 d.
Nenurodžius pradžios datos, naujas laikotarpis pradedamas šiandien.
Pradžia negali būti vėlesnė už pabaigą. Pabaigos data yra paskutinė aktyvi diena. **Užbaigti pareigas šiandien** įrašo šiandieną;
narys lieka dabartinių narių sąraše iki dienos pabaigos ir tampa buvusiu kitą dieną.
Istorinis įrašas išlieka. Jei paskutinė pareigų diena buvo vakar, įrašyk vakarykštę datą.

### Nario priskyrimas ir šalinimas {#priskirti-nari}

Paspaudus **Priskirti** pareigybės puslapyje:

1. Pasirenkamas narys. Buvę nariai paieškoje parodomi paspaudus **Rodyti buvusius** ir pažymimi „Buvęs narys · metai“.
   Jei žmogaus sistemoje dar nėra, jį galima sukurti čia pat – užtenka vardo ir pavardės, o el. paštas
   nebūtinas (aktualu buvusiems nariams; be el. pašto jie tiesiog negauna laiškų). Sukurti naują narį
   gali tie, kurie turi teisę kurti narius.
2. Pasirenkama **kadencija**. Pagal nutylėjimą – dabartinė: pradžia šiandien, pabaiga – kadencijos
   pabaiga. Pasirinkus ankstesnę kadenciją, datos užpildomos visam jos laikotarpiui. Jei pareigos prasideda
   [konferencijoje](/visak/institucijos#kadenciju-pradzia), įrašoma jos diena ir parodoma, kuris tai posėdis.
3. Jei reikia, datos pataisomos ranka – tada pasirinkimas tampa „Kitos datos“.
   Jei narys tuo metu pareigybę jau eina arba pabaiga ankstesnė už pradžią, klaida parodoma dar prieš išsaugant.
4. Dalyje **Rodoma vusa.lt** galima nurodyti papildomą el. paštą, nuotrauką, **Papildomą aprašymą**
   (viešame kontaktų sąraše jis rodomas vietoj pareigybės aprašymo) ir pažymėti **Viešame puslapyje
   naudoti originalų pareigybės pavadinimą**. Kuratorių pareigybėms čia pat rodomos ir
   [studijų programos](#kuratoriaus-programos), jų pastaba bei [kuravimo kalba](#kuravimo-kalba).
5. **Kaip matys vusa.lt** iš karto rodo, kaip kontaktas atrodys viešoje svetainėje. Kompiuteryje
   peržiūra yra šalia laukų, telefone – virš jų.

#### Kuratoriaus studijų programos {#kuratoriaus-programos}

<ChangelogNote date="2026-12-25" title="Kelios studijų programos">

Kuratoriui galima priskirti kelias studijų programas arba visą pakopą.

</ChangelogNote>

Lauke **Studijų programos** pasirink vieną ar kelias programas. Jei kuratorius atsakingas už visą pakopą,
pasirink ją sąrašo viršuje, pvz., **Visos magistrantūros programos**. Siūlomos tik tos pakopos, kurių programų
padalinys turi.

Kai studijų programa ar pakopa nurodyta bent pusei padalinio kuratorių, kontaktų kortelė _Kuratoriai_
suskirstoma pagal programas. Kelių programų kuratorius rodomas prie kiekvienos iš jų, visos pakopos
kuratoriai turi atskirą skiltį, o likusieji rodomi pabaigoje, skiltyje **Kiti kuratoriai**.

#### Kuravimo kalba {#kuravimo-kalba}

<ChangelogNote date="2026-12-25" title="Kuravimo kalba">

Kuratoriai ir mentoriai yra viename sąraše, o kalba nurodoma kiekvieno kuratoriaus pareigose.

</ChangelogNote>

Kuratoriaus kalba imama iš jo studijų programų [dėstymo kalbos](/organizacija/studiju-programos#destymo-kalba).
Laukas **Kuravimo kalba** rodomas tik tada, kai pasirinktos programos dėstomos ir lietuviškai, ir angliškai arba kuruojama
visa pakopa. Jame žymima **Lietuvių**, **Anglų** arba abi. Kai nenurodyta nei programos, nei kuravimo kalba, laikoma, kad
kuruojama lietuviškai.

Padalinio kontaktuose, kortelėje _Kuratoriai_, vietoj pareigybės pavadinimo rodoma vėliava ir žodis: kuruojantys lietuviškai
yra **Kuratoriai**, angliškai – **Mentors**, o kuruojantys abiem kalbomis turi abi žymas. Pagal jas sąrašą galima ir atsirinkti.
Iš pradžių matomi visi, pirmiausia – kuruojantys puslapio kalba. Kortelėje _Visi_ vėliavų nėra: tik angliškai kuruojantys rodomi
sąrašo pabaigoje, su anglišku pareigybės pavadinimu.

#### Integracijos koordinatorius {#integracijos-koordinatorius}

<ChangelogNote date="2026-12-29" title="Integracijos koordinatorius prie kuratorių">

Kortelėje _Kuratoriai_ virš kuratorių rodomas ir jų darbą koordinuojantis žmogus.

</ChangelogNote>

Kad integracijos koordinatorius būtų rodomas virš padalinio kuratorių, jo pareigybei pridėk tipą
**Integracijos koordinatorius (-ė)**. Tipas _Koordinatorius (-ė)_ gali likti. Kuris tipas tam naudojamas, nurodoma
[sistemos paskirtyse](/sistema/nustatymai#sistemos-paskirtys).

Priskiriant narį prie tokios pareigybės ar redaguojant jo laikotarpį, laukelyje **Nuotrauka kuratorių puslapyje** galima
pasirinkti kitą nuotrauką nei prie koordinatorių. Nepasirinkus rodoma įprasta. Kaip veikia [nario nuotraukos](/organizacija/nariai#nuotraukos).

Nario profilyje **Pridėti pareigybę** atveria tą patį langą su jau pasirinktu nariu.
Pareigybės paieškoje galima kartu įrašyti pareigybės ir institucijos ar padalinio žodžius,
pvz., „atstovas matematikos“ arba „pirmininkas MIF“. Sutapę žodžiai paryškinami, o prie pareigybės
rodomi ją šiuo metu einantys nariai. Jei rezultatų daugiau, paskutinė eilutė **Rodyti daugiau**
parodo, kiek jau rodoma ir kiek iš viso rasta; ją pasirinkus sąrašas papildomas.

<ChangelogNote date="2026-11-08" title="Pareigybės pasirinkimas">

Pareigybė randama pagal kartu įrašytus jos ir institucijos ar padalinio žodžius, o daugiau rezultatų parodoma tame pačiame sąraše.

</ChangelogNote>

To paties žmogaus rankiniu būdu priskirti laikotarpiai toje pačioje pareigybėje ir tame pačiame padalinyje negali persidengti.
Lange **Priskirti** toks narys paieškoje nepasirenkamas, kol datos persidengia. Kito padalinio
kvotai priskirtas arba _ex officio_ laikotarpis pasirinkimo neriboja.
Pasibaigęs laikotarpis neužima vietos, todėl jam padalinio kvota netaikoma.

<ChangelogNote date="2026-10-02" title="Buvusių narių priskyrimas">

Priskyrimo formoje atsirado kadencijos pasirinkimas, galimybė sukurti narį be el. pašto ir suskleisti
papildomi nustatymai.

</ChangelogNote>

Norint užbaigti nario pareigas:

- Narių sąraše spausk **Redaguoti** ir nustatyk pabaigos datą arba pasirinkite **Užbaigti pareigas šiandien**.
- Jei narys priskirtas ne prie tos pareigybės, atverk **Redaguoti**, prie pareigybės spausk **Keisti** ir pasirink kitą. Datos, studijų programos, nuotrauka ir aprašymas lieka. Reikia teisės tvarkyti abiejų pareigybių narius, o _ex officio_ laikotarpio taip perkelti negalima.
- **Ištrinti priskyrimą** naudok tik tuo atveju, jei narys buvo priskirtas per klaidą. Teisingai
  baigtos kadencijos turi turėti pabaigos datą, kad išliktų veiklos istorijoje.

### Kūrimas ir redagavimas {#kurimas}

Nauja pareigybė kuriama per **Veiksmai → Pareigybė** arba mygtuku **Nauja pareigybė** sąrašo
viršuje (`/mano/duties/create`):

- **Pavadinimas** (LT ir EN) – rašomas pagrindine forma (pvz., _Finansų koordinatorius_).
- **Institucija** – institucija, kuriai pareigybė priklauso.
- **Institucinis el. paštas** – dažniausiai `@vusa.lt` dėžutė. Šis el. paštas naudojamas ir prisijungimui
  prie Office 365.
- **Vietų skaičius** – numatytas narių skaičius, įrašomas skiltyje **Papildomi nustatymai**.
- **Tipai** – pažymimi tinkami tipai. Atsakomybės suteikiamos pareigybės puslapyje.
- **Kontaktų rikiavimas** – kaip pareigybės nariai išrikiuojami viešuose kontaktuose. Visi institucijos
  kontaktai rodomi viename sąraše, o pareigybė nurodoma žmogaus kortelėje. „Pagal padalinį“ narius
  rikiuoja pagal atstovaujamą padalinį ir nurodo jį šalia pareigybės (pvz., „Parlamento narė · VU SA MIF“),
  „Pagal studijų programą“ – pagal programą, kuri taip pat rodoma kortelėje. Padalinio kontaktuose
  pirmiausia rodomi vadovai, tada integracijos ir kiti koordinatoriai, kuratoriai, kiti nariai, o pabaigoje – tik
  angliškai kuruojantys.
  „Pagal padalinį“ siūloma tik tada, kai kitiems padaliniams leista skirti atstovus; pašalinus visus
  padalinius, rikiavimas grąžinamas į „Numatytasis“.

Redagavimas pasiekiamas pareigybės puslapyje per **⋯ → Redaguoti pareigybę** (`/mano/duties/{id}/edit`).
Redaguojant papildomai rodoma:

- **Ankstesni pavadinimai** – išskleidžiamas sąrašas po pavadinimo lauku, su data „Naudotas iki“. Pakeitus
  pavadinimą, senasis pridedamas automatiškai (galiojęs iki vakar) ir pažymimas „Naujas“; jei tai buvo tik rašybos
  klaida, eilutę galima ištrinti.
- **Pridėti ankstesnį pavadinimą** ir **Leisti kitiems padaliniams skirti atstovus** formos
  apačioje atveria atitinkamas skiltis.

### Pareigybių sujungimas {#sujungimas}

Pasikartojančias pareigybes sujungia superadministratorius. Žingsniai – [Pareigybių istorijoje](/organizacija/pareigybiu-istorija#sujungimas).

### Šiukšliadėžė {#trynimas}

- Pareigybės ištrynimas per **⋯ → Ištrinti pareigybę** perkelia ją į šiukšliadėžę.
- Ištrinti galima tik pareigybę, kurios niekas nėra ėjęs. Kitos [archyvuojamos](/organizacija/pareigybiu-istorija#istorija).
- Ištrintą pareigybę galima bet kada **atkurti** iš šiukšliadėžės sąrašo.
- **Galutinis ištrynimas visam laikui yra blokuojamas**, jei pareigybė kada nors
  turėjo bent vieną narį. Taip apsaugomas duomenų vientisumas ir studentų atstovavimo istorija.

## Kas ką gali {#teises}

| Veiksmas                                                            | Atstovauti studentams (-ėms) savo darinyje | Padalinio administratoriai | Matyti visas VU SA atstovavimo veiklas | Pilnai administruoti ir matyti vusa.lt | Superadministratorius |
| ------------------------------------------------------------------- | ------------------------------------------ | -------------------------- | -------------------------------------- | -------------------------------------- | --------------------- |
| Matyti savo pareigybę                                               | ✓                                          | ✓                          | ✓                                      | ✓                                      | ✓                     |
| Matyti padalinio pareigybes                                         | –                                          | ✓                          | ✓, visų padalinių                      | ✓, visų padalinių                      | ✓                     |
| Matyti bendras pareigybes, į kurias padalinys skiria narius         | –                                          | ✓                          | ✓                                      | ✓                                      | ✓                     |
| Sukurti ir redaguoti padalinio pareigybę                            | –                                          | ✓                          | –                                      | ✓, visų padalinių                      | ✓                     |
| Priskirti narius savo padalinyje                                    | –                                          | ✓                          | –                                      | ✓, visų padalinių                      | ✓                     |
| Priskirti narius pagal savo padalinio kvotą bendrose pareigybėse    | –                                          | ✓                          | –                                      | ✓                                      | ✓                     |
| Priskiriant sukurti naują narį                                      | –                                          | ✓                          | –                                      | ✓                                      | ✓                     |
| Archyvuoti pareigybę, tvarkyti ankstesnius pavadinimus ir pirmtakes | –                                          | ✓                          | –                                      | ✓, visų padalinių                      | ✓                     |
| Sujungti pareigybes                                                 | –                                          | –                          | –                                      | –                                      | ✓                     |
| Pridėti pareigybės atsakomybes                                      | –                                          | ✓, tik savo turimas        | –                                      | ✓, tik savo turimas                    | ✓                     |
| Ištrinti pareigybę į šiukšliadėžę (tik be istorijos) / atkurti      | –                                          | ✓                          | –                                      | ✓                                      | ✓                     |
| Ištrinti pareigybę visam laikui (tik be istorijos)                  | –                                          | –                          | –                                      | ✓                                      | ✓                     |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“, „Redaguoti savo iniciatyvų informaciją ir resursus“.

**Revizuoti VU SA veiklą** mato visų padalinių pareigybes ir gali redaguoti tik savo pareigybes.
Apimtis ribojama administruojamais padaliniais.

::: warning Savęs užsirakinimo apsauga
Jei administratorius bando iš savo paties pareigybės pašalinti administracines teises suteikiančią
atsakomybę arba užbaigti savo paties narystę, sistema operaciją sustabdo ir parodo įspėjimą
apie prieigos pokytį. Tai apsaugo administratorių nuo netyčinio prieigos praradimo. Pakeitimas
įrašomas tik tada, kai vartotojas aiškiai patvirtina veiksmą.
:::

## Pranešimai ir automatizavimas {#pranesimai}

| Kada                                                                       | Kas nutinka                                                                                                                                     | Kas gauna         |
| -------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- | ----------------- |
| Sukuriamas nario laikotarpis su pradžios data šiandien                     | Iškart suteikiamos pareigybės atsakomybių teisės                                                                                                | Paskirtas narys   |
| Baigiasi paskutinė pareigybės laikotarpio diena                            | Prieiga iš šio laikotarpio nustoja galioti                                                                                                      | Buvęs narys       |
| Paskirtas narys būsimai datai (ateityje)                                   | Iškart suteikiamos pareigybės teisės, kad narys galėtų pasiruošti. Dabartinių narių sąraše, kontaktuose ir laiškuose jis atsiras pradžios dieną | Būsimas narys     |
| Iki laikotarpio pabaigos liko 30 dienų ir narys toliau pareigų neina       | Išsiunčiamas priminimas apie pareigų pabaigą. Dėl kartu einamų _ex officio_ pareigų atskiras priminimas nesiunčiamas                            | Narys             |
| Pareigybei priskiriamas tipas su atsakomybėmis (pvz., „Studentų atstovai“) | Pareigybei automatiškai suteikiamos tipo atsakomybės                                                                                            | Pareigybės nariai |
| Pareigybei priskiriama atsakomybė                                          | Asmuo pradedamas laikyti srities koordinatoriumi                                                                                                | Koordinatorius    |
| Sukuriama nauja studentų atstovų registracija                              | Pranešimą gauna pareigybė, turinti to organo atsakomybę                                                                                         | Koordinatorius    |

::: details Dažni klausimai
**Ką daryti, jei koordinatorius atsistatydino viduryje kadencijos?**
Nario kortelėje per **Redaguoti** nustatoma šiandienos data kaip pabaigos data. Tada
prie tos pačios pareigybės priskiriamas naujas narys.

**Ar galima pareigybei priskirti kelis el. pašto adresus?**
Ne, pareigybė turi vieną pagrindinį institucinį el. paštą. Tačiau kiekvienas narys savo narystės
laikotarpyje gali turėti nurodytą papildomą kontaktinį el. paštą ar asmeninį paštą.
:::

## Savarankiški ir ex officio laikotarpiai

Automatinis ex officio priskyrimas nekeičia jau įvesto savarankiško laikotarpio. Prireikus jį galima aiškiai susieti su šaltiniu [laikotarpių tvarkyklėje](/visak/pareigybiu-laikotarpiai). Prieš patvirtinant rodomos susiejimo pasekmės. Visą pareigybės istoriją patikrinti ir sutvarkyti gali [Tikrinti ex officio](/visak/pareigybiu-laikotarpiai#ex-officio-tikrinimas) veiksmas pareigybės puslapyje.
