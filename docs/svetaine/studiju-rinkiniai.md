---
doc_status: reviewed
title: Studijų rinkiniai
last_reviewed: 2026-12-25
tests:
  - resources/js/Pages/Public/__tests__/ShowStudySets.component.test.ts
  - tests/Browser/StudySetReviewsTest.php
  - tests/Feature/Admin/StudySets/StudySetControllerTest.php
  - resources/js/Components/AdminForms/__tests__/StudySetForm.component.test.ts
---

# Studijų rinkiniai

Studijų rinkiniai skirti individualiųjų studijų (arba gretutinių / pasirenkamųjų dalykų) komplektams skelbti viešoje svetainėje adresu `/ind-komplektai`. Čia studentai gali rasti rekomenduojamus studijų dalykų paketus su aprašymais, kreditais ir studentų atsiliepimais.

Skiltis pasiekiama adresu `/mano/studySets`.

<DocScreenshot name="svetaine-study-sets" alt="Studijų rinkinių sąrašas su pavadinimais, padaliniais ir matomumo būsena" caption="Studijų rinkinių sąrašas Mano VU SA." href="/mano/studySets" />

## Kaip tai veikia

Sukūrus studijų rinkinį, atveriama jo redagavimo forma su dalykais ir atsiliepimais.

- **Viešas puslapis:** paskelbti ir matomi rinkiniai rodomi viešoje svetainėje adresu `/ind-komplektai`, taip pat atitinkamo padalinio subdomene (pvz., `mif.vusa.lt/ind-komplektai`).
  - Rinkiniai sugrupuoti pagal padalinį. Paspaudus rinkinį atsiveria jo dalykai, o prie dalyko – atsiliepimai.
  - Ieškoti galima pagal rinkinio arba dalyko pavadinimą, atsirinkti – pagal padalinį ir semestrą. Radus, rinkiniai atsiveria iš karto.
  - Padalinio subdomene iš pradžių rodomi tik to padalinio rinkiniai. Nuoroda su pasirinktais padaliniais galima pasidalyti.
- **Rinkinio struktūra:** kiekvienas studijų rinkinys susideda iš:
  - **Bendrosios informacijos:** pavadinimo, aprašymo, rodymo eiliškumo ir matomumo jungiklio.
  - **Studijų dalykų sąrašo:** komplektui priklausančių dalykų pavadinimų, studijų kodų ir rikiavimo tvarkos.
  - **Dalykų atsiliepimų:** prie konkrečių dalykų pridedamų studentų atsiliepimų apie dėstytojus, atsiskaitymų tvarką ar studijų eigą.

## Veiksmai

### Rinkinių sąrašas

Sąraše (`/mano/studySets`) matomi visi pasiekiami komplektai:

- Pateikiamas komplekto pavadinimas, padalinys, priskirtų dalykų skaičius, rikiavimo numeris ir matomumo būsena.
- Galima ieškoti pagal pavadinimą arba peržiūrėti ištrintus rinkinius paspaudus **Šiukšliadėžė**.

### Naujo rinkinio kūrimas

Puslapio viršuje spausk **Naujas studijų rinkinys** (arba eik adresu `/mano/studySets/create`):

1. **Padalinys** – pasirink, kuriam padaliniui priklauso šis rinkinys.
2. **Pavadinimas** – įrašyk komplekto pavadinimą lietuviškai ir angliškai (pvz., „Duomenų mokslo pagrindai“).
3. **Aprašymas** – pateik trumpą paaiškinimą apie komplekto tikslą ir kam jis rekomenduojamas.
4. **Rikiavimas** – įvesk eilės numerį (mažesnis skaičius rodomas anksčiau).
5. **Matomumas** – pažymėk, ar rinkinys iškart matomas viešoje svetainėje.
6. **Dalykų pridėjimas:**
   - Spausk **Pridėti dalyką**.
   - Įvesk dalyko pavadinimą, semestrą ir kreditų skaičių.
   - Dalykų tvarka keičiama velkant jų korteles.
7. Spausk **Išsaugoti**. Išsaugomi rinkinys ir jo dalykai.
8. Atverk išsaugotą rinkinį redaguoti ir pridėk atsiliepimus prie išsaugotų dalykų.

### Redagavimas

Paspausk rinkinio pavadinimo sąraše arba veiksmų meniu pasirink **Redaguoti**. Redagavimo formoje gali:

- Keisti bendruosius rinkinio duomenis.
- Pridėti naujų dalykų ar pašalinti esamus.
- Koreguoti dalykų eiliškumą.
- Pridėti ar atnaujinti studentų atsiliepimus.

Atsiliepimą galima susieti tik su išsaugotu šio rinkinio dalyku. Naują dalyką pirmiausia išsaugok,
tada pridėk jo atsiliepimą. Pašalinus dalyką, pašalinami ir jo atsiliepimai.

Atlikęs pakeitimus spausk **Išsaugoti**.

### Šalinimas ir atkūrimas

- **Perkėlimas į šiukšliadėžę:** veiksmų meniu pasirink **Ištrinti**. Rinkinys paslepiamas iš viešo puslapio ir perkeliamas į šiukšliadėžę.
- **Atkūrimas:** šiukšliadėžės sąraše pasirink **Atkurti**.
- **Galutinis ištrynimas:** šiukšliadėžėje pasirink **Ištrinti visam laikui**. Kartu pašalinami ir su šiuo rinkiniu susieti dalykai bei atsiliepimai (veiksmas prieinamas su atsakomybe **Pilnai administruoti ir matyti vusa.lt** ir superadministratoriui).

## Kas ką gali {#teises}

| Veiksmas                        | Narys be atsakomybės | Padalinio administratoriai | vusa.lt administratoriai |
| ------------------------------- | -------------------- | -------------------------- | ------------------------ |
| Matyti sąrašą                   | –                    | ✓ (savo padalinio)         | ✓ (visus)                |
| Sukurti rinkinį                 | –                    | ✓ (savo padaliniui)        | ✓ (visiems)              |
| Redaguoti rinkinį ir dalykus    | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Trinti į šiukšliadėžę / atkurti | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Ištrinti visam laikui           | –                    | –                          | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

**Revizuoti VU SA veiklą** leidžia peržiūrėti visų padalinių studijų rinkinius (be redagavimo).

## Pranešimai ir automatizavimas {#pranesimai}

- Sukūrus, atnaujinus ar ištrynus studijų rinkinį jokie automatiniai pranešimai ar laiškai nesiunčiami.
- Pakeitimai viešame puslapyje `/ind-komplektai` atsiranda iš karto po formos išsaugojimo.
