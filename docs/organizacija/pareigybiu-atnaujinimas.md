---
doc_status: reviewed
title: Pareigybių atnaujinimas
last_reviewed: 2026-12-02
tests:
  - resources/js/Components/DutyUserWizard/__tests__/DutyReferenceCounts.component.test.ts
  - tests/Feature/Admin/Management/DutyUserWizardTest.php
  - tests/Feature/Admin/Management/DelegatedDutyTermsTest.php
  - tests/Feature/Admin/Management/DutyControllerTest.php
  - tests/Feature/Permissions/DutyBatchUsersSelfLockoutTest.php
  - resources/js/Pages/Admin/People/__tests__/DutyUserUpdateWizard.component.test.ts
  - resources/js/Components/DutyUserWizard/__tests__/Step3UserAssignment.component.test.ts
  - resources/js/Composables/__tests__/useDutyUserWizard.test.ts
---

# Pareigybių atnaujinimas

Vedlys vienu kartu atnaujina **vienos pareigybės narius**: užbaigia laikotarpius,
prideda esamus ar naujus narius ir leidžia suderinti jų datas. Kitai pareigybei vedlys paleidžiamas iš naujo.

Vedlys pasiekiamas per **Veiksmai → Pareigybių atnaujinimas** arba adresu `/mano/duties-update-users`.

## Rekomendacijos {#rekomendacijos}

::: tip
Po rinkimų rekomenduojama atnaujinti, kas eina pareigas, patikrinti tikras kadencijos datas ir atskirti asmeninį
nario el. paštą nuo pareigybės institucinio adreso. Renkamosioms pareigoms verta patikrinti, ar siūloma pabaigos data sutampa su tikra paskutine pareigų diena.
:::

## Kaip tai veikia

Vedlį sudaro keturi žingsniai: **Institucija → Pareigybė → Narių priskyrimas → Peržiūra**.
Pasirinkimas taikomas vienai pareigybei, o ne visai institucijai iš karto.

### 1 žingsnis. Institucijos pasirinkimas {#zingsnis-1}

Pirmame žingsnyje pasirenkama institucija. Sąraše pateikiamos administruojamų padalinių
institucijos ir bendros institucijos, kuriose padaliniui leista skirti narius pagal kvotą.
Galima naudotis paieška; jei institucijos nėra, ją galima sukurti turint kūrimo teisę.
Vedlio formoje laukų mažiau, bet institucija išsaugoma taip pat, kaip sukurta institucijų puslapyje.

### 2 žingsnis. Pareigybės pasirinkimas {#zingsnis-2}

Pasirenkama **viena** institucijos pareigybė. Prie jos rodomas dabartinių narių skaičius; aktyvi pareigybė be narių pažymėta kaip neužimta.
Jei pareigybės nėra, ją galima sukurti turint kūrimo teisę. Ji išsaugoma taip pat, kaip sukurta pareigybių puslapyje: tipai, ex officio pareigos, padalinių kvotos ir nariai, o tipų pakeitimai matomi pakeitimų istorijoje.

### 3 žingsnis. Narių priskyrimas {#zingsnis-3}

- Pažymima, kurių esamų narių laikotarpiai užbaigiami, ir patikrinamos pabaigos datos.
- Narys pridedamas iš paieškos arba sukuriamas naujas nario įrašas, įvedant prašomus kontaktinius duomenis.
- Patikrinama naujų laikotarpių pradžia ir pabaiga. Jei reikia, pasirenkama studijų programa.
- Bendroje pareigybėje galima skirti savo padalinio narius pagal jam nustatytą kvotą.

Vedlio viršuje **Vietų skaičius** rodomas tik tada, kai jis įrašytas pareigybės formoje.
Nenustatytas skaičius nerodomas; dabartinių narių skaičius lieka narių skiltyje.
Padalinio kvota rodoma ir tikrinama atskirai nuo informacinio vietų skaičiaus. Pasiekus kvotą,
naujo nario paieška ir kūrimas paslepiami. Jau paruoštų priskyrimų datas vis dar galima keisti.

Narių sąraše matomi ir būsimi nariai, kurių laikotarpis dar neprasidėjo (prie jų – „Pradės …“): jie jau
užima vietą kvotoje. Užbaigus tokį narį iki jo pradžios, laikotarpis atšaukiamas ir vieta atlaisvinama.
Ex officio nariai pažymėti ženklu **Ex officio** ir šalinimo mygtuko neturi: tokia vieta baigiasi kartu su
šaltinio pareigybe.

**Pradžios ir pabaigos dienos įskaitomos.** Užbaigiant siūloma šiandienos data:
narys šiandien dar eina pareigas. Jei pabaigos data nepateikta, pradėtas laikotarpis baigiamas vakar,
o šiandien ar vėliau turėjęs prasidėti laikotarpis atšaukiamas. Įrašius datą iki laikotarpio
pradžios, laikotarpis taip pat atšaukiamas.
Nenurodžius pradžios datos, naujas laikotarpis pradedamas šiandien. Pakartotinai priskyrus buvusį narį,
sukuriamas naujas laikotarpis po ankstesnio pabaigos. Ankstesnis laikotarpis lieka istorijoje.
Plačiau – [Laikotarpio datos](/organizacija/pareigybes#laikotarpio-datos).

Vedlys kiekvienam naujam nariui siūlo kadencijos, į kurią patenka pradžios data, paskutinę dieną.
Jei institucija turi savo kadencijas, naudojamos jos, kitu atveju naudojamos bendrosios kadencijos.
Jei pradžios data nepatenka į jokią kadenciją, pabaiga paliekama tuščia. Pakeitus pradžią,
siūloma pabaiga atnaujinama, kol nenurodai arba neišvalai pabaigos datos pats.

### 4 žingsnis. Peržiūra ir patvirtinimas {#zingsnis-4}

Šiame žingsnyje peržiūrima, kas baigia pareigas, kas paskiriamas, jų datos ir naujų narių kontaktai.
Rodomas dabartinis ir po pakeitimų numatomas narių skaičius. Informacinis vietų skaičius čia nekeičiamas.
Patvirtinus įrašomi pasirinktos pareigybės pakeitimai. Jei išsaugoti nepavyksta,
rodomos klaidos, kurias reikia ištaisyti.

## Veiksmai

### Metinis padalinio perdavimas

Organizacinė rekomendacija: rekomenduojama pradėti nuo vadovų, tada atnaujinti koordinatorius ir studentų atstovus.
Kiekvienai pareigybei atliekama atskira vedlio eiga. Prieš keičiant savo administravimo pareigas,
svarbu įsitikinti, kad perdavimą galės tęsti kitas administratorius.

### Perrinktas narys

Jei narys tęsia tą patį laikotarpį, jo pabaigos data keičiama pareigybės puslapyje.
Jei reikia atskiro naujos kadencijos įrašo, užbaigiamas senas ir pridedamas naujas laikotarpis.
Pasirenkama pagal tai, ar narys iš tikrųjų perrinktas naujai kadencijai; vedlys savaime nenusprendžia, ar prasidėjo nauja kadencija.

## Kas ką gali {#teises}

Prieigą, narių tvarkymo apimtį ir bendrų pareigybių kvotas aprašo
[pareigybių teisių lentelė](/organizacija/pareigybes#teises).
Vedliu naudojasi komunikacijos ir studentų atstovų koordinatoriai savo administruojamoje apimtyje.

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

## Techninė informacija {#technine-informacija}

- `useDutyUserWizard` saugo vieną `duty`; `Step2DutySelect` ją pasirinkęs pereina į kitą žingsnį.
- `duties.batchUpdateUsers` siunčia vienos pareigybės pakeitimus į `DutyController::batchUpdateUsers`.
  Viena transakcija apima šio prašymo pakeitimus, ne visos institucijos perdavimą.
- Vietinėms pareigybėms tikrinamas `DutyPolicy::update`, delegavimui – `DutyPolicy::managePeople` ir kvota.
- `User::create` sukuria įrašą; šiame sraute pakvietimo siuntimo nėra.
- Vedlys kadencijas gauna iš `api.v1.admin.duties.cadences`. Pabaigos data siūloma pagal kiekvieno nario pradžios datą.
- `guardSelfLockout` grąžina `access_change_warning`; pakartotiniam patvirtinimui siunčiamas
  `acknowledge_access_change`. Duomenų užkrovimo ir savęs užsirakinimo sutartis tikrina nurodyti testai.
