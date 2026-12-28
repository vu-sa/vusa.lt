---
doc_status: reviewed
title: Studijų programos
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Management/StudyProgramControllerTest.php
  - tests/Feature/StudyPrograms/ProgramCommitteeLinksTest.php
  - resources/js/Components/AdminForms/__tests__/StudyProgramForm.component.test.ts
  - resources/js/Features/Admin/StudyPrograms/__tests__/ImportReview.component.test.ts
---

# Studijų programos

**Studijų programos** – tai Vilniaus universiteto bakalauro, magistro, vientisųjų, doktorantūros
ir profesinių studijų programų katalogas, suskirstytas pagal fakultetinius padalinius.

Studijų programos platformoje priskiriamos [narių pareigybėms](/organizacija/pareigybes#priskirti-nari)
(dabar naudojama tik kuratoriams).

Studijų programų skiltis pasiekiama adresu `/mano/studyPrograms`.

<DocScreenshot name="organizacija-study-programs" alt="Studijų programų sąrašas su paieška, laipsnio ir padalinio filtrais" caption="Studijų programų sąrašas Mano VU SA." href="/mano/studyPrograms" />

## Kaip tai veikia

Sukūrus studijų programą, atveriama jos redagavimo forma.

### Pakopos ir laipsniai {#laipsniai}

Kiekviena studijų programa turi nustatytą **studijų pakopą**: **Bakalauras (BA)**, **Magistras
(MA)**, **Doktorantūra (PhD)**, **Vientisosios studijos**, **Profesinės pedagogikos studijos**
arba **Kita**.

### Priklausomybė padaliniui ir pavadinimas {#padalinys-ir-pavadinimas}

- Kiekviena studijų programa priklauso konkrečiam **padaliniui**.
- Programos pavadinimas įrašomas dviem kalbomis: **lietuvių** ir **anglų**.
- Tame pačiame padalinyje negali būti dviejų tos pačios pakopos programų vienodu pavadinimu, nebent jų
  valstybiniai kodai skiriasi. Bakalauro ir magistro programos gali vadintis vienodai.

### Valstybinis kodas {#valstybinis-kodas}

Kiekviena oficiali programa turi valstybinį kodą, pvz., `6121BX004`. Pagal jį programa atpažįstama
[kasmet atnaujinant sąrašą](#metinis-atnaujinimas), net jei pasikeičia jos pavadinimas. Kodas neprivalomas,
bet dvi programos negali turėti to paties kodo.

### Archyvuotos programos {#nebesiulomos}

Nebevykdoma programa [archyvuojama](/pagrindai/platforma#archyvavimas) iš sąrašo meniu **⋯** arba formos apačioje. Ji lieka
pareigose, kurioms jau priskirta, bet nebesiūloma priskiriant narius ir nebekeičiama.

### Dėstymo kalba {#destymo-kalba}

<ChangelogNote date="2026-12-25" title="Studijų programų dėstymo kalba">

Programai nurodoma, kuria kalba ji dėstoma.

</ChangelogNote>

Programa gali būti dėstoma **lietuvių**, **anglų**, **kita kalba** arba keliomis iš jų. **Kita kalba** tinka
visoms likusioms, pvz., lenkų.

Pagal lietuvių ir anglų kalbas viešuose kontaktuose nustatoma, kuria kalba kuruoja šios programos kuratoriai.
Jei nenurodyta nė viena iš jų, laikoma, kad kuruojama lietuviškai. Kitokia kuravimo kalba nurodoma kuratoriaus
[pareigose](/organizacija/pareigybes#kuravimo-kalba).

### Studijų programos komitetai {#komitetai}

<ChangelogNote date="2026-12-25" title="Studijų programų komitetai">

Studijų programą galima susieti su ją kuruojančiais studijų programos komitetais.

</ChangelogNote>

Programa gali turėti kelis studijų programos komitetus (SPK), o komitetas – kelias programas. Ryšį galima
nurodyti iš abiejų pusių:

- programos formos skiltyje **Studijų programos komitetai**;
- [komiteto formoje](/visak/institucijos#studiju-programos), po institucijos tipu.

Siūlomi savo padalinio komitetai, taip pat tų padalinių, kurių institucijas gali redaguoti. Kurių tipų institucijos laikomos
komitetais, nustatoma [atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas). Sujungus ar išskaidžius
programas, jų komitetai išlieka.

### Apsauga nuo trynimo {#apsauga}

Studijų programa yra glaudžiai susijusi su studentų atstovavimo istorija:

- Jei programa yra priskirta bent vienam nariui (esamame ar buvusiame pareigybės laikotarpyje),
  jos **ištrinti negalima**.
- Paspaudus **Ištrinti**, parodomas susietų laikotarpių skaičius ir siūloma programą [archyvuoti](#nebesiulomos).
- Pasikartojančios programos **sujungiamos**.

## Veiksmai

### Programų sąrašas ir filtrai {#sarasas}

Programų sąraše (`/mano/studyPrograms`) pateikiamos visos pasiekiamos studijų programos:

- **Paieška**: galima ieškoti pagal programos pavadinimą, valstybinį kodą, laipsnį ar padalinio trumpinį.
- **Filtrai**:
  - _Laipsnis_ – atrenka programas pagal pakopą (Bakalauras, Magistras ir kt.).
  - _Dėstymo kalba_ – atrenka programas pagal kalbą; _Nenurodyta_ parodo, kur ją dar reikia įrašyti.
  - _Būsena_ – parodo ir archyvuotas programas; iš pradžių jos nerodomos.
  - _Komitetas_ ir _Kuratorius_ – parodo, kurios programos dar be komiteto arba be dabartinio kuratoriaus.
  - _Padalinys_ – atrenka konkretaus padalinio programas (aktualu Centrinio biuro koordinatoriams).
- **Stulpeliai**: lentelėje galima įjungti **Komitetas** ir **Kuratorius**. Prie kuratorių rodomi ir tie, kurie kuruoja visą programos pakopą tame padalinyje.
- **Rikiavimas**: pagal pavadinimą nuo A iki Z arba nuo Z iki A.
- **Šiukšliadėžė**: viršuje rodo ištrintų programų skaičių ir leidžia peržiūrėti bei atkurti pašalintus įrašus.

### Metinis atnaujinimas {#metinis-atnaujinimas}

<ChangelogNote date="2026-12-25" title="Studijų programų sąrašo atnaujinimas">

Studijų programų sąrašą galima palyginti su oficialiais VU ir registro duomenimis.

</ChangelogNote>

Sąrašą užtenka atnaujinti kartą per metus, pasibaigus priėmimui. Naudojami du šaltiniai:

- **VU priėmimo sąrašai** (PDF) – iš jų sužinomos naujos programos, jų padalinys ir dėstymo kalba. Tinka du
  dokumentai: magistro ir pedagogikos programų sąrašas bei bakalauro ir vientisųjų studijų priėmimo statistika.
  Tiesioginio priėmimo sąrašas netinka, nes jame tik kelios programos.
- **Studijų programų registras** (CSV) – iš jo sužinomi oficialūs pavadinimai, pakopa ir išregistruotos programos.

1. Studijų programų sąrašo viršuje spausk **Atnaujinti sąrašą**.
2. Atsisiųsk ir įkelk abu šaltinius; patikrintų failų nuorodos yra puslapyje. Jei jau paskelbti naujesni, juos rasi ten pat nurodytuose vu.lt puslapiuose. Registro failas kartais atsidaro tik po kelių minučių.
3. Spausk **Palyginti**. Kol nepatvirtinsi, niekas nepasikeis.
4. Skiltyje **Reikia tavo sprendimo** nurodyk, kuri tai oficiali programa, arba pasirink jos nebesiūlyti ar palikti kaip yra. Ko nenuspręsi, tas nepasikeis.
5. Jei viename įraše buvo kelios programos, pvz., _Medicina/Slauga_, arba visa pakopa, pvz., _Magistrantai_, jis rodomas skiltyje **Sudėtinės programos** ir bus išskaidytas. Jei atpažintos ne visos dalys, sprendime pasirink **Tai kelios programos arba visa pakopa** ir papildyk sąrašą. Kitos pakopos programa tuo pačiu pavadinimu savaime nesiūloma: jei įrašas yra magistrantūros, o sąraše tokia tik bakalauro, sprendimą priimk pats.
6. Peržiūrėk kitas skiltis ir nuimk varnelę nuo pakeitimų, kurių nereikia.
7. Skiltyje **Nepavyko susieti su registru** rodomos VU programos, kurių kodo registre nėra arba jis neaiškus. Jei kurios trūksta, [sukurk ją ranka](#kurimas).
8. Jei prie naujos programos sąraše nenurodytas padalinys, pasirink jį. Kitaip programa nebus pridėta.
9. Spausk **Atnaujinti sąrašą** ir patvirtink.

Atnaujinant nieko neištrinama visam laikui. Tos pačios programos įrašai [sujungiami](#sujungimas), o jų narių
pareigos perkeliamos. Išskaidžius sudėtinį įrašą, narių pareigoms priskiriama kiekviena jo programa ar pakopa. Programos, kurių nėra įkeltuose sąrašuose, lieka nepakeistos, nes jose dar gali būti studentų.
Medicinos rezidentūros programos neįtraukiamos, o doktorantūros programų šiuose šaltiniuose nėra.

### Naujos programos kūrimas {#kurimas}

Nauja studijų programa kuriama paspaudus **Nauja studijų programa** sąrašo viršuje (`/mano/studyPrograms/create`):

1. **Pavadinimas** – įrašyk programos pavadinimą lietuvių ir anglų kalbomis (pvz., _Programų sistemos_ / _Software Engineering_).
2. **Laipsnis** – dešinėje esančiame bloke _Priskyrimas_ pasirink studijų pakopą.
3. **Dėstymo kalba** – pasirink, kuria kalba ar kalbomis programa dėstoma.
4. **Padalinys** – pasirink padalinį, kuriam ši programa priklauso.
5. **Studijų programos komitetai** – jei reikia, pasirink programą kuruojančius komitetus.
6. Spausk **Išsaugoti**.

### Programos redagavimas {#redagavimas}

Norėdamas pakeisti esamos programos duomenis, sąraše paspausk jos pavadinimo arba per veiksmų meniu pasirink **Redaguoti** (`/mano/studyPrograms/{id}/edit`). Galima atnaujinti pavadinimus, pakopą arba pakeisti priskirtą padalinį.

### Programų sujungimas {#sujungimas}

Jei sistemoje atsirado dublikatų (pavyzdžiui, ta pati programa įvesta su nežymia rašybos klaida) arba
senoji programa buvo pervadinta:

1. Studijų programų sąraše viršuje spausk **Sujungti programas** (įsijungia pasirinkimo režimas).
2. Pažymėk bent dvi programas, kurias nori sujungti.
3. Apačioje paspausk mygtuką **Sujungti** – atsidarys sujungimo langas.
4. Pasirink, kurią programą **pasilikti kaip pagrindinę**.
5. Patvirtink sujungimą:
   - Visi narių laikotarpiai, kurie buvo priskirti naikinamoms programoms, automatiškai perkeliami į pagrindinę programą.
   - Jei prijungiamos programos dėstymo kalba kitokia, jos kuratoriams išsaugoma ankstesnė kalba.
   - Prijungiamos programos perkeliamos į šiukšliadėžę.
   - Narių veiklos istorija neprarandama.

### Kur programa naudojama {#kur-naudojama}

Programos redagavimo puslapio skiltyje **Kur naudojama** matyti, kam ir kokiose pareigose ji priskirta, įskaitant
buvusias. Paspaudus pareigybę, atsidaro jos puslapis, kur programą galima pakeisti. Jei dalies pareigų negali
peržiūrėti, rodomas tik jų skaičius.

### Šiukšliadėžė ir galutinis trynimas {#trynimas}

- Nenaudojamą programą, kuri neturi priskirtų narių, galima ištrinti formos apačioje paspaudus **Ištrinti** (perkeliama į šiukšliadėžę). Kol programa priskirta, mygtukas nerodomas.
- Ištrintą programą galima bet kada **atkurti** šiukšliadėžės rodinyje.
- **Galutinis trynimas visam laikui yra blokuojamas**, jei programa turi narystės istoriją.

## Kas ką gali {#teises}

| Veiksmas                                      | Atstovauti studentams (-ėms) savo darinyje | Padalinio administratoriai | Stebėtojai        | vusa.lt administratoriai |
| --------------------------------------------- | ------------------------------------------ | -------------------------- | ----------------- | ------------------------ |
| Matyti studijų programas                      | –                                          | ✓, savo padalinio          | ✓, visų padalinių | ✓                        |
| Sukurti naują programą                        | –                                          | ✓, savo padalinyje         | –                 | ✓                        |
| Redaguoti programą                            | –                                          | ✓, savo padalinyje         | –                 | ✓                        |
| Sujungti programas                            | –                                          | ✓, savo padalinyje         | –                 | ✓                        |
| Atnaujinti sąrašą pagal oficialius duomenis   | –                                          | –                          | –                 | ✓                        |
| Ištrinti programą (jei nenaudojama) / atkurti | –                                          | ✓, savo padalinyje         | –                 | ✓                        |
| Ištrinti programą visam laikui                | –                                          | –                          | –                 | ✓ (tik be istorijos)     |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“.
- **Stebėtojai**: „Matyti visas VU SA atstovavimo veiklas“, „Revizuoti VU SA veiklą“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

## Pranešimai ir automatizavimas {#pranesimai}

Studijų programų kūrimas, atnaujinimas ar trynimas **nesiunčia** automatinių pranešimų ar el. laiškų.

Pakeitus programos duomenis ar sujungus programas, pasikeitimai iš karto atsispindi:

- Narių profiliuose ir pareigybių valdymo languose.
- Viešosios svetainės kontaktų puslapiuose, kur kontaktai grupuojami pagal studijų programas.
