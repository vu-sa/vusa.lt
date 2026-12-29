---
doc_status: reviewed
title: Pareigybių atnaujinimas
last_reviewed: 2026-12-25
tests:
  - resources/js/Components/DutyUserWizard/__tests__/DutyReferenceCounts.component.test.ts
  - tests/Feature/Admin/Management/DutyUserWizardTest.php
  - tests/Feature/Admin/Management/DelegatedDutyTermsTest.php
  - tests/Feature/Admin/Management/DutyControllerTest.php
  - tests/Feature/Permissions/DutyBatchUsersSelfLockoutTest.php
  - resources/js/Pages/Admin/People/__tests__/DutyUserUpdateWizard.component.test.ts
  - resources/js/Components/DutyUserWizard/__tests__/Step3UserAssignment.component.test.ts
  - resources/js/Composables/__tests__/useDutyUserWizard.test.ts
  - resources/js/Components/DutyUserWizard/__tests__/useDutyWizardSteps.test.ts
---

# Pareigybių atnaujinimas

Vedlys vienu kartu atnaujina **vienos pareigybės narius**: užbaigia laikotarpius,
perduoda pareigas naujiems nariams, prideda esamus ar naujus narius ir leidžia suderinti jų datas. Kitai pareigybei vedlys paleidžiamas iš naujo.

Vedlys pasiekiamas per **Veiksmai → Pareigybių atnaujinimas** arba adresu `/mano/duties-update-users`.

<DocScreenshot name="organizacija-duty-wizard" alt="Pareigybių atnaujinimo vedlys: institucijos pasirinkimas ir keturių žingsnių juosta" caption="Pareigybių atnaujinimo vedlys: institucija → pareigybė → nariai → peržiūra." href="/mano/duties-update-users" />

## Rekomendacijos {#rekomendacijos}

::: tip
Po rinkimų rekomenduojama atnaujinti, kas eina pareigas, patikrinti tikras kadencijos datas ir atskirti asmeninį
nario el. paštą nuo pareigybės institucinio adreso. Renkamosioms pareigoms verta patikrinti, ar siūloma pabaigos data sutampa su tikra paskutine pareigų diena.
:::

## Kuratorių atnaujinimas {#kuratoriai}

<ChangelogNote date="2026-12-25" title="Kuratorių atnaujinimas">
Kuratorių pareigybės atveriamos iš karto, o pareigas galima perduoti su studijų programomis, kalba ir pastaba.
</ChangelogNote>

Kuratoriams skirtas trumpesnis kelias: **Veiksmai → Kuratorių atnaujinimas** arba mygtukas **Atnaujinti kuratorius** pirmame vedlio žingsnyje.
Institucijos ir pareigybės ieškoti nereikia:

- padalinys pasirenkamas tik tada, kai tvarkai kelių padalinių kuratorius;
- pareigybė pasirenkama tik tada, kai padalinys turi kelias kuratorių pareigybes;
- jei kuratorių pareigybė viena, iš karto rodomi jos kuratoriai.

Kai padalinys turi kelias kuratorių pareigybes, išsaugojus grįžtama į jų sąrašą ir galima tęsti su kita.
Prie kuratorių rodomos studijų programos arba pakopa, kalba ir pastaba; nenurodyta programa pažymima.

## Kaip tai veikia

Vedlį sudaro keturi žingsniai: **Institucija → Pareigybė → Nariai → Peržiūra**.
Pasirinkimas taikomas vienai pareigybei, o ne visai institucijai iš karto.
Naršyklės mygtukas „Atgal“ grąžina vienu žingsniu, o įvesti pakeitimai išlieka. Perkrovus puslapį atsidaro ta pati pareigybė,
bet neišsaugoti pakeitimai dingsta, todėl prieš tai paklausiama.

### 1 žingsnis. Institucijos pasirinkimas {#zingsnis-1}

Pirmame žingsnyje pasirenkama institucija. Sąraše pateikiamos administruojamų padalinių
institucijos ir bendros institucijos, kuriose padaliniui leista skirti narius pagal kvotą.
Galima naudotis paieška; jei institucijos nėra, ją galima sukurti turint kūrimo teisę.
Vedlio formoje laukų mažiau, bet institucija išsaugoma taip pat, kaip sukurta institucijų puslapyje.

### 2 žingsnis. Pareigybės pasirinkimas {#zingsnis-2}

Pasirenkama **viena** institucijos pareigybė. Prie jos rodomas dabartinių narių skaičius; aktyvi pareigybė be narių pažymėta kaip neužimta.
Jei pareigybės nėra, ją galima sukurti turint kūrimo teisę. Ji išsaugoma taip pat, kaip sukurta pareigybių puslapyje: tipai, ex officio pareigos, padalinių kvotos ir nariai, o tipų pakeitimai matomi pakeitimų istorijoje.

### 3 žingsnis. Nariai {#zingsnis-3}

Prie kiekvieno dabartinio nario galima rinktis:

- **Perduoti** – parenkamas arba sukuriamas narys, kuris perima pareigas. Jis gauna tas pačias studijų programas, kalbą ir pastabą, o dabartinis narys pareigas baigia dieną prieš jam pradedant. Datą galima pakeisti, o jei dabartinio nario laikotarpis baigiasi anksčiau, jis nekeičiamas. El. paštas, nuotrauka ir papildomas tekstas neperduodami.
- **Užbaigti** – nurodoma paskutinė pareigų diena. Paspaudus **Pažymėti kelis**, viena data užbaigiami keli nariai.

Perimantis narys rodomas toje pačioje eilutėje, po nariu, kurį keičia, o dabartinio nario paskutinė diena – prie jo paties. Paspaudus **Patikslinti**, galima pridėti studijų programų, pakeisti pastabą, datas ir nuotrauką. Perimtos programos lieka pasirinktos.

Tas pats narys gali perimti pareigas iš kelių narių. Prie kito nario paspausk **Perduoti** ir pasirink jį iš **Jau pridėti**.
Narys gauna vieną bendrą laikotarpį su visų jų studijų programomis. Pareigas gali perimti ir dabartinis narys: jo laikotarpio datos
nesikeičia, tik prisideda perimtos studijų programos ir pastaba.

Vedlys skirtas naujiems laikotarpiams pradėti ir seniems užbaigti. Dabartinio nario programa, pastaba ar kita informacija keičiama [pareigybės puslapyje](/organizacija/pareigybes).

Narys, kuris nieko nekeičia, pridedamas po sąrašu, paspaudus **Pridėti narį**:

- Narys pridedamas iš paieškos arba sukuriamas naujas nario įrašas.
- Viršuje rodomos datos taikomos visiems naujiems nariams. Jos keičiamos paspaudus **Keisti datas**, o prie kiekvieno nario galima įrašyti kitas.
- Galima pridėti nuotrauką. Naujam nariui ji tampa profilio nuotrauka, o esamam rodoma tik prie šių pareigų.
- Bendroje pareigybėje galima skirti savo padalinio narius pagal jam nustatytą kvotą.

Vedlio viršuje **Vietų skaičius** rodomas tik tada, kai jis įrašytas pareigybės formoje.
Nenustatytas skaičius nerodomas; dabartinių narių skaičius lieka narių skiltyje.
Padalinio kvota rodoma ir tikrinama atskirai nuo informacinio vietų skaičiaus. Kvota
skaičiuojama kiekvienai dienai, todėl kitą narį galima skirti iš anksto, jei jo laikotarpis prasideda
dabartiniam pasibaigus. Kai pasirinktomis datomis kvota užimta, naujo nario paieška paslepiama ir
parodoma, kada vieta atsilaisvina: mygtukas **Skirti nuo šios dienos** nustato tą pradžios datą.
Jei visi laikotarpiai be pabaigos datos, pirmiausia vieną jų užbaik arba perduok pareigas.

Dabartinį narį, kurio laikotarpis turi pabaigos datą, galima pridėti ir kitam laikotarpiui. Jis pažymimas
**Kitas laikotarpis** ir prasideda dieną po dabartinio pabaigos.

<ChangelogNote date="2026-12-25" title="Kitas narys skiriamas iš anksto">

Anksčiau pilna kvota neleido skirti naujo nario, kol nesibaigė dabartinio laikotarpis, net jei naujasis turėjo pradėti vėliau.

</ChangelogNote>

Narių sąraše matomi ir būsimi nariai, kurių laikotarpis dar neprasidėjo (prie jų – „Pradės …“): jie jau
užima vietą kvotoje. Užbaigus tokį narį iki jo pradžios, laikotarpis atšaukiamas ir vieta atlaisvinama.
Ex officio nariai pažymėti ženklu **Ex officio** ir veiksmų mygtukų neturi: tokia vieta baigiasi kartu su
šaltinio pareigybe.

**Pradžios ir pabaigos dienos įskaitomos.** Užbaigiant siūloma šiandienos data:
narys šiandien dar eina pareigas. Jei pabaigos data nepateikta, pradėtas laikotarpis baigiamas vakar,
o šiandien ar vėliau turėjęs prasidėti laikotarpis atšaukiamas. Įrašius datą iki laikotarpio
pradžios, laikotarpis taip pat atšaukiamas.
Nenurodžius pradžios datos, naujas laikotarpis pradedamas šiandien. Pakartotinai priskyrus buvusį narį,
sukuriamas naujas laikotarpis po ankstesnio pabaigos. Ankstesnis laikotarpis lieka istorijoje.
Plačiau – [Laikotarpio datos](/organizacija/pareigybes#laikotarpio-datos).

Vedlys kiekvienam naujam nariui siūlo kadencijos, į kurią patenka pradžios data, paskutinę dieną.
Jei pareigybės kadencija [prasideda konferencijoje](/visak/institucijos#kadenciju-pradzia), kaip pradžia pasiūloma jos diena, kitu atveju – šiandiena.
Jei pradžios data nepatenka į jokią kadenciją, pabaiga paliekama tuščia. Pakeitus pradžią,
siūloma pabaiga atnaujinama, kol nenurodai arba neišvalai pabaigos datos pats.

### 4 žingsnis. Peržiūra ir patvirtinimas {#zingsnis-4}

Šiame žingsnyje peržiūrima, kas kam perduoda pareigas, kas pridedamas ar baigia, ir jų datos.
Rodomas dabartinis ir po pakeitimų numatomas narių skaičius. Informacinis vietų skaičius čia nekeičiamas.
Jei kol pildei, kas nors pakeitė perduodamų pareigų studijų programas, kalbą ar pastabą, vedlys nieko neišsaugo ir parašo, kieno duomenys pasikeitė. Įkelk puslapį iš naujo ir perduok pareigas dar kartą.

Patvirtinus įrašomi pasirinktos pareigybės pakeitimai. Jei išsaugoti nepavyksta,
rodomos klaidos, kurias reikia ištaisyti.

## Veiksmai

### Metinis padalinio perdavimas

Organizacinė rekomendacija: rekomenduojama pradėti nuo vadovų, tada atnaujinti koordinatorius ir studentų atstovus.
Kiekvienai pareigybei atliekama atskira vedlio eiga. Prieš keičiant savo administravimo pareigas,
svarbu įsitikinti, kad perdavimą galės tęsti kitas administratorius.

### Perrinktas narys {#perrinktas-narys}

Jei narys tęsia tą patį laikotarpį, jo pabaigos data keičiama pareigybės puslapyje.
Jei reikia atskiro naujos kadencijos įrašo, užbaigiamas senas ir pridedamas naujas laikotarpis.
Pasirenkama pagal tai, ar narys iš tikrųjų perrinktas naujai kadencijai; vedlys savaime nenusprendžia, ar prasidėjo nauja kadencija.

## Kas ką gali {#teises}

Prieigą, narių tvarkymo apimtį ir bendrų pareigybių kvotas aprašo
[pareigybių teisių lentelė](/organizacija/pareigybes#teises).
Vedliu naudojasi pareigybių kūrimo teisę turintys nariai (**Vadovauti padaliniui**, **Redaguoti
vusa.lt padalinio puslapio informaciją**, **Koordinuoti studentų (-čių) atstovus (-es) padalinyje**,
**Redaguoti savo iniciatyvų informaciją ir resursus** savo padalinyje, o **Pilnai administruoti ir
matyti vusa.lt** bei superadministratorius – visuose padaliniuose).

::: warning Savęs užsirakinimo perspėjimas
Keisdamas savo paties administravimo laikotarpį gali gauti perspėjimą apie prieigos pokytį.
Perspėjimą patvirtinti reikėtų tik tada, kai perdavimas suderintas. Patvirtinimas nepakeičia
pabaigos datos taisyklės: įrašius šiandieną, ji dar įskaitoma.
:::

## Pranešimai ir automatizavimas {#pranesimai}

- Naujo nario pridėjimas keičia jo pareigybės laikotarpius ir iš jų gaunamą prieigą.
- Užbaigimas išsaugo laikotarpio istoriją; kitos nario pareigybės lieka galioti.
- **Naujo nario įrašo sukūrimas nesiunčia pakvietimo ir nesukuria prisijungimo instrukcijų.**
  Prisijungimo perdavimas suderinamas atskirai.
- Bendroms pareigybėms sistema tikrina atstovą skiriančio padalinio kvotą. Kiekvienas narys įskaičiuojamas
  vieną kartą, o vieta atsilaisvina po paskutinės jo pareigų dienos. Pareigybę redaguoti galintys
  administratoriai gali viršyti kvotą.
