---
doc_status: reviewed
title: Pareigybių istorija
last_reviewed: 2026-12-30
tests:
  - tests/Feature/Admin/People/DutyLifecycleTest.php
  - tests/Feature/Admin/DutyMergeTest.php
  - tests/Feature/Admin/People/SplitDutyHistoryTest.php
---

# Pareigybių istorija

Pareigybės pervadinamos, sujungiamos ir padalinamos, o jų nariai turi likti istorijoje. Pasirink pagal tai, kas nutiko:

| Kas nutiko                                               | Ką daryti                                               |
| -------------------------------------------------------- | ------------------------------------------------------- |
| Pareigybės niekas nebeina                                | Archyvuok                                               |
| Pasikeitė tik pavadinimas                                | Pridėk ankstesnį pavadinimą                             |
| Kelios pareigybės sujungtos į naują arba viena padalinta | Nurodyk ankstesnę pareigybę                             |
| Pertvarkyta visa institucija                             | [Atskirk ankstesnę istoriją](#atskyrimas)               |
| Ta pati pareigybė sukurta du kartus                      | Paprašyk superadministratoriaus [sujungti](#sujungimas) |

Kas gali tai daryti, nurodyta [pareigybių teisėse](/organizacija/pareigybes#teises).

## Archyvuota, pervadinta ar perimta {#istorija}

Pareigybė [archyvuojama](/pagrindai/platforma#archyvavimas) iš meniu **⋯** arba formos apačioje, o randama filtru
**Būsena**. Pirmiau reikia užbaigti dabartinius ir atšaukti būsimus jos laikotarpius. Archyvuotos institucijos
pareigybės taip pat neredaguojamos ir vėl veikia, kai institucija grąžinama iš archyvo.

Pareigybės istorija neturėtų trūkinėti, net jei pareigybė keitėsi:

- **Archyvuota pareigybė** – tokia, kurios nebeinama (pvz., projektų koordinatoriaus vieta vienais metais
  nebuvo užpildyta arba pareigybė buvo padalinta į dvi). Ji lieka su visais buvusiais nariais, tačiau
  nebesiūloma [Pareigybių atnaujinimo vedlyje](/organizacija/pareigybiu-atnaujinimas) ir pareigybių
  paieškoje priskiriant narį. Jos sujungti ar paversti ankstesniu pavadinimu negalima, kol ji negrąžinta iš archyvo.
- **Ankstesni pavadinimai** – kai pareigybė **tik pervadinama**, tai ta pati pareigybė: senasis pavadinimas
  išsaugomas su data, iki kada jis galiojo. Seni laikotarpiai pareigybės ir nario puslapiuose rodomi su tuo metu
  galiojusiu pavadinimu („Kaip: …“). Viešuose kontaktuose rodomi tik dabartiniai nariai, todėl ten matomas
  dabartinis pavadinimas.
- **Ankstesnė pareigybė (pirmtakė)** – kai pareigybės **sujungiamos arba padalinamos**, kiekviena lieka
  atskira pareigybe su savo nariais, o naujojoje nurodoma pirmtakė ir data **Nuo** – pirmą dieną,
  kai darbą dirbo naujoji. Data pasiūloma pagal pirmąjį pareigybės laikotarpį arba kadencijos pradžią.
  Pirmtakės nariai rodomi naujosios laikotarpių istorijoje, bet tik tie, kurių laikotarpiai prasidėjo iki tos datos;
  istorija sekama ir per kelias pirmtakes atgal.

Pavyzdys: _Socialinis koordinatorius_ ir _Akademinis koordinatorius_ 2019 m. sujungti į _Socialinis-akademinis
koordinatorius_, o 2022 m. vėl atskirti. Bendrajai pareigybei nurodomos abi pirmtakės nuo 2019-07-01, o
abiem senosioms pareigybėms – bendroji nuo 2022-07-01 – naujų įrašų kurti nereikia. _Socialinio
koordinatoriaus_ istorijoje tada matomi jo paties nariai ir bendrosios pareigybės nariai, bet ne _Akademinio
koordinatoriaus_ nariai iki sujungimo.

Skiltyje **Apie pareigybę → Pareigybės istorija** visi pokyčiai rodomi vienoje datuotoje laiko juostoje:
pervadinimai, iš kurių pareigybių darbas perimtas („Perėmė darbą iš“ arba „Sujungta iš“) ir kam perduotas
(„Darbą perėmė“ arba „Padalinta į“).

**Tai buvo tik pervadinimas.** Jei pervadinimas anksčiau buvo įrašytas kaip nauja pareigybė su pirmtake, ryšio
eilutėje rodomas mygtukas **Tai buvo tik pervadinimas**. Jis siūlomas, kai ryšys yra vienas su vienu (tą dieną
pirmtakė perdavė darbą tik šiai pareigybei, o ši perėmė tik iš jos), abi pareigybės yra toje pačioje institucijoje ir
gali redaguoti abi. Patvirtinus pirmtakės laikotarpiai perkeliami į šią pareigybę, jos pavadinimas išsaugomas kaip
ankstesnis (galiojęs iki dienos prieš **Nuo**), o pati pirmtakė ištrinama.

Jei dėl to pasikeistų kieno nors teisės, pvz., pirmtakė turi kitokias atsakomybes, mygtukas neaktyvus, o po juo parašyta
priežastis. Tokį ryšį pervadinimu gali paversti superadministratorius.

<ChangelogNote date="2026-10-02" title="Pareigybės istorija">

Galima išsaugoti ankstesnius pareigybės pavadinimus ir susieti su pareigybe,
kurios darbą ji perėmė.

</ChangelogNote>

<ChangelogNote date="2026-10-27" title="Datuota pareigybės istorija">

Pirmtakės susiejamos su data, todėl sujungtas ir vėl atskirtas pareigybes galima susieti iš naujo. Pervadinimą, įrašytą
kaip naują pareigybę, galima paversti ankstesniu pavadinimu.

</ChangelogNote>

## Pareigybė pereina į kitą instituciją {#atskyrimas}

Visi pertvarkymo žingsniai: [Institucijos pertvarkymas](/visak/institucijos#pertvarkymas).

Pareigybė priklauso vienai institucijai, todėl kartu su ja persikelia ir visi buvę nariai. Jei pareigybę kas nors jau
ėjo, keičiant instituciją formoje reikia nurodyti priežastį:

- **Taisau klaidą** – pareigybė nuo pradžių turėjo būti kitoje institucijoje. Persikelia visa istorija.
- **Institucija pertvarkyta** – ankstesnė institucija veikė iki datos **Nuo**, o paskui darbą perėmė naujoji. Buvę
  nariai lieka ankstesnėje institucijoje.

Pasirinkus **Institucija pertvarkyta**, ankstesnėje institucijoje sukuriama archyvuota pareigybė:

- Iki datos **Nuo** pasibaigę laikotarpiai perkeliami į ją.
- Laikotarpis, kuris tą dieną tęsėsi, padalijamas: ankstesnėje pareigybėje jis baigiasi dieną prieš, naujojoje prasideda
  datą **Nuo**. Dabartinių narių teisės nesikeičia.
- Kartu lieka tuo metu galioję pavadinimai ir ankstesnės pirmtakės, o abiejų pareigybių istorijoje nurodoma, kuri kurios darbą perėmė.
- Senuose posėdžiuose toliau rodomi tuo metu juose dalyvavę studentų atstovai.

Jei pareigybė jau perkelta anksčiau, jos puslapyje, skiltyje **Apie pareigybę → Pareigybės istorija**, rodomas mygtukas
**Atskirti ankstesnę istoriją**. Institucija ir data pasiūlomos pagal pakeitimų istoriją; datą pataisyk, jei
pertvarkyta kitą dieną.

Reikia galėti redaguoti ir pareigybę, ir ankstesnę instituciją. Ankstesnė institucija turi būti nearchyvuota ir
neištrinta: jei reikia, pirmiau ją grąžink, o archyvuok atskyręs istoriją. Jei tą dieną tęsėsi ex officio laikotarpis,
pirmiau sutvarkyk jį.

Grąžinant iš archyvo pareigybę, kurios darbą perėmė kita, paprašoma patvirtinti ir parodoma, kas ir nuo kada ją perėmė.

<ChangelogNote date="2026-12-28" title="Ankstesnės istorijos atskyrimas">

Pertvarkius instituciją, buvę nariai lieka ten, kur ėjo pareigas.

</ChangelogNote>

## Pareigybių sujungimas {#sujungimas}

<ChangelogNote date="2026-10-18" title="Sujungia tik superadministratorius, dublikatai ištrinami visam laikui">

Į paliekamą pareigybę nuo šiol perkeliamos ir atsakomybės, tikslai, komentarai, failai, užduotys
bei tiesiogiai suteiktos teisės.

</ChangelogNote>

Jei istorijoje buvo sukurtos kelios tos pačios pareigybės versijos (pavyzdžiui, „Atstovas taryboje“
ir „Atstovė taryboje“, arba dublikatas dėl rašybos klaidos), superadministratorius gali jas **sujungti į vieną**:

1. Pareigybių sąraše arba institucijos puslapio skiltyje **Pareigybės** spausk **Sujungti pareigybes** (įsijungia pasirinkimo režimas).
2. Pažymėk bent dvi pareigybes, kurias nori sujungti.
3. Spausk **Sujungti** (sąraše – apačioje, institucijos puslapyje – virš pareigybių) – atsidarys sujungimo langas.
4. Pasirink, kurią pareigybę **pasilikti kaip pagrindinę**.
5. Patvirtink sujungimą:
   - Visi narių laikotarpiai iš sujungiamų pareigybių perkeliami į pagrindinę.
   - Jei pašto konferencijos nariai buvo parenkami pagal sujungiamą pareigybę, toliau jie parenkami pagal pagrindinę.
   - Jei tas pats žmogus abiejose pareigybėse turėjo persidengiančius laikotarpius, jie sujungiami
     į vieną ištisinį laikotarpį. Ex officio laikotarpiai lieka atskiri – jie seka pareigybę, iš kurios kyla.
   - Tipai, atsakomybės, tiesiogiai suteiktos teisės, padalinių kvotos, ankstesni pavadinimai,
     pirmtakių ryšiai, tikslai, komentarai, failai ir užduotys perkeliami į pagrindinę pareigybę (be dubliavimo).
   - Pagrindinės pareigybės nariai iškart gauna perkeltų atsakomybių prieigą.
   - Sujungtos pareigybės **ištrinamos visam laikui** – į šiukšliadėžę jos nepatenka, o sujungimas
     įrašomas pagrindinės pareigybės pakeitimų istorijoje.
