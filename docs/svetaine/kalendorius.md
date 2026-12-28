---
doc_status: reviewed
title: Kalendorius
last_reviewed: 2026-12-25
tests:
  - resources/js/Pages/Admin/__tests__/ContentCollectionPublishing.component.test.ts
  - resources/js/Components/Collection/__tests__/CollectionStatusIcon.component.test.ts
  - tests/Feature/Public/CalendarEventListTest.php
  - tests/Feature/Admin/Calendar/CalendarControllerTest.php
  - tests/Feature/Public/CalendarCanonicalUrlTest.php
  - tests/Feature/Public/CalendarEventPageTest.php
  - tests/Feature/Meetings/MeetingCalendarEventTest.php
  - tests/Unit/Actions/DuplicateCalendarActionTest.php
  - resources/js/Components/AdminForms/__tests__/CalendarForm.component.test.ts
  - resources/js/Components/Patterns/__tests__/FormPanel.component.test.ts
  - resources/js/Utils/__tests__/eventTypeFromTitle.test.ts
  - resources/js/Pages/Public/__tests__/CalendarEvent.component.test.ts
---

# Kalendorius

Kalendorius skirtas VU SA, padalinių ir studentų programų, klubų bei projektų (PKP) renginiams, posėdžiams, mokymams ir kitoms studentams svarbioms datoms skelbti. Renginiai rodomi VU SA pradiniame puslapyje, viešame kalendoriuje ir atskiruose kiekvieno renginio puslapiuose.

Skiltis pasiekiama adresu `/mano/calendar`.

<DocScreenshot name="svetaine-calendar" alt="Kalendoriaus renginių sąrašas su paieška, filtrais pagal padalinį ir tipą bei renginių datomis" caption="Kalendoriaus renginių sąrašas Mano VU SA." href="/mano/calendar" />

## Rekomendacijos {#rekomendacijos}

::: tip
- **Kalendorius ar naujiena:** konkrečiu laiku vykstančią veiklą rekomenduojama skelbti kalendoriuje, o bendro pobūdžio pranešimus – [naujienose](/svetaine/naujienos).
- **Kalbos:** jei renginys skirtas ir tarptautiniams studentams, pavadinimas, vieta bei aprašymas pateikiami ir anglų kalba.
- **Tiksli vieta:** nurodomas adresas ir auditorija, o nuotoliniam renginiui pridedama prisijungimo nuoroda.
- **Įskaitomas viršelis:** verta patikrinti, kaip paveikslėlis atrodo telefone. Svarbią informaciją rekomenduojama pateikti ir aprašyme, kad jos nereikėtų skaityti vien iš plakato.
:::

## Kaip tai veikia

Atskiroje formoje sukūrus renginį, atveriama jo redagavimo forma. Renginio kūrimas iš posėdžio puslapio palieka posėdyje.

### Viešas kalendorius ir iCal prenumerata

- **Svetainės kalendorius:** visi paskelbti renginiai pasiekiami adresu `/lt/kalendorius` (arba anglų k. `/en/calendar`), o padalinio lankytojams – atitinkamame padalinio polapyje (pvz., `mif.vusa.lt/lt/kalendorius`). Kiekvienas renginys turi kanoninį puslapį su nuoroda pavidalu `/kalendorius/{metai}/{permalink}`.
- **iCal kalendoriaus prenumerata:** adresu `/kalendorius/ics` veikia atviras iCal srautas. Studentai ir organizatoriai gali įsikelti šią nuorodą į savo asmeninius kalendorius („Google Calendar“, „Apple Calendar“, „Outlook“), ir renginiai sinchronizuosis automatiškai.
- **Pradinis puslapis:** artimiausi renginiai automatiškai pateikiami pradinio puslapio bloke.

### Renginio duomenys ir ryšiai

Kiekvienas kalendoriaus įrašas susideda iš:

- **Dvikalbių tekstų:** pavadinimo, aprašymo ir vietos lietuvių bei anglų kalbomis.
- **Laiko ribų:** pradžios datos bei laiko ir neprivalomo pabaigos laiko.
- **Renginio tipo:** kategorijos (pvz., „Mokymai“, „Šventė“, „Posėdis“), leidžiančios lankytojams filtruoti kalendorių.
- **Žymų:** teminių etikečių, siejančių renginį su kitomis naujienomis ir puslapiais.
- **Vaizdų:** pagrindinio viršelio paveikslėlio ir papildomų nuotraukų galerijos.
- **Priklausomybės padaliniui:** renginį skelbiančio VU SA padalinio arba centrinio biuro.

## Veiksmai

### Renginių sąrašas ir paieška

Turint redagavimo teisę, būseną galima keisti tiesiogiai lentelėje. Renginio tipas rodomas lentelėje ir peržiūroje; eilučių rodinyje jo nėra.

Sąraše (`/mano/calendar`) pateikiami visi tavo pasiekiami renginiai:

- **Filtravimas:** gali filtruoti pagal padalinį, renginio tipą, datą arba ieškoti renginio pagal pavadinimą.
- **Būsenos rodikliai:** matoma, ar renginys aktyvus, kokiam padaliniui priklauso ir kokia jo data.
- **Peržiūra:** paspaudęs renginio pavadinimo iškart atidarai jo redagavimo langą.

### Naujo renginio kūrimas {#naujo-renginio-kurimas}

Viršuje spausk **Naujas renginys** (arba eik adresu `/mano/calendar/create`):

1. **Pavadinimas** – įrašyk renginio pavadinimą lietuviškai. Kai renginys skirtas visiems studentams, pavadinimas būtinas ir anglų kalba.
2. **Renginio laikas** – nurodyk pradžią. Jei renginys turi aiškią pabaigą, spausk **Pridėti pabaigą**: pasiūloma valanda po pradžios, o laiką gali pakeisti. Jei tikslaus laiko nėra, pažymėk, kad renginys vyksta visą dieną: tada kalendoriuose rodomos tik dienos, be valandų. Kai ir pradžia, ir pabaiga yra 00:00, tai pažymima automatiškai.
3. **Pagrindinė nuotrauka** – rodoma renginio kortelėje ir renginio puslapio viršuje.
4. **Vieta** – pasirink **Vietoje** ir įrašyk adresą arba **Nuotoliniu**. Po vieta esančiame lauke **Renginio nuoroda** gali įrašyti registracijos formos, renginio puslapio arba nuotolinio prisijungimo nuorodą. Viešame puslapyje prie adreso rodoma nuoroda į „Google Maps“.
5. **Aprašymas** – pateik programą, registracijos reikalavimus ir kitą svarbią informaciją. Jei renginys skirtas visiems studentams ir turi lietuvišką aprašymą, reikia ir angliško.
6. **Papildomi laukai** – formos apačioje atskirais mygtukais pridėk galerijos nuotraukų (gali pasirinkti kelias iš karto) ar Facebook nuorodą. Užpildyti laukai rodomi iškart. Jei gali kurti posėdžius, mygtuku **Susieti su posėdžiu** pasirink VU SA darinio posėdį: renginys perims jo laiką, o paskelbus renginį jo puslapyje bus rodomi posėdžio darbotvarkės klausimai, dokumentai ir nuoroda į posėdžio puslapį. Kiek klausimų ir viešų dokumentų turi posėdis, matyti išsaugoto renginio skiltyje **Susietas posėdis**.
7. **Paskelbimas** – pasirink būseną, padalinį, renginio tipą ir auditoriją. Pasirinkus **Visi studentai**, renginys rodomas lietuviškos ir angliškos svetainės kalendoriuose, o pasirinkus **Tik LT** – tik lietuviškos. Kur renginys bus matomas, parašyta skilties apačioje. Pasirinkus **Visi studentai**, būtinas pavadinimas anglų kalba, o jei yra lietuviškas aprašymas – ir angliškas aprašymas: be jų renginio išsaugoti nepavyks, net ir kaip juodraščio. Rašant pavadinimą tipas parenkamas pagal raktinius žodžius (pvz., „posėdis“, „mokymai“, „stovykla“), kol pats jo nepakeiti; automatiškai parinktas tipas pažymimas. Patikrink ir, jei reikia, parink kitą tipą arba **Be tipo** (jei reikia naujo tipo, jį sukuria centrinis biuras skiltyje [Renginių tipai](/svetaine/renginiu-tipai)).
8. **Renginio nustatymai** ir **Papildomi nustatymai** – suskleistose skiltyse keičiamas organizatorius, žymos ir renginio vaizdas. Dabartiniai pasirinkimai matomi skilties antraštėje.
9. Spausk **Išsaugoti**.

Redaguojant renginį jo nuorodą gali pakeisti lauke **Nuoroda**; po juo matomi ankstesni vieši adresai. Prie jau išsaugoto renginio įrašius pavadinimą anglų kalba, angliška nuoroda sukuriama automatiškai.

<ChangelogNote date="2026-12-01" title="Trumpesnė renginio forma">

Retesni laukai pridedami mygtukais, o rečiau keičiami nustatymai suskleisti. Viešame renginio puslapyje žemėlapis neberodomas.

</ChangelogNote>

### Panašūs ir pasikartojantys renginiai {#dubliavimas}

Renginių sąraše pasirink **Dubliuoti**. Sukuriamas juodraštis su prierašu „(kopija)“, tomis pačiomis nuotraukomis ir žymomis, o sąrašas išrikiuojamas taip, kad kopija būtų pirma. Kopijos nuoroda gauna kitą laisvą numerį (pvz., `renginys-2`), ryšys su posėdžiu nekopijuojamas.

Kopijos data lieka tokia pati kaip originalo, tad prieš skelbdamas pakeisk datą, pavadinimą ir patikrink vietą, registracijos nuorodą bei kalbų versijas. Periodinių renginių tvarkyklės nėra – kiekvienam kartui sukurk atskirą įrašą.

### Posėdžių susiejimas su kalendoriaus renginiais

Posėdžių skiltyje (`/mano/meetings/{id}`) organizatoriai gali vienu mygtuko paspaudimu sukurti viešą kalendoriaus renginį. Sistema automatiškai perkelia posėdžio pavadinimą, laiką, vietą ir darbotvarkę į kalendoriaus įrašą. Ištrynus kalendoriaus įrašą iš posėdžio puslapio, pašalinamas ir susietas kalendoriaus renginys.

Galima ir atvirkščiai: renginio formoje paspaudus **Sukurti posėdį iš renginio**, posėdis sukuriamas su renginio data ir susiejamas su juo. Kalendoriuje skelbiami tik VU SA darinių posėdžiai, todėl šiuo atveju galima pasirinkti tik VU SA darinį.

### Šalinimas ir atkūrimas

- **Perkėlimas į šiukšliadėžę:** veiksmų meniu pasirink **Ištrinti**. Renginys pašalinamas iš viešo kalendoriaus ir perkeliamas į šiukšliadėžę.
- **Atkūrimas:** šiukšliadėžės rodinyje pasirink **Atkurti**.
- **Galutinis ištrynimas:** šiukšliadėžėje pasirink **Ištrinti visam laikui**. Kartu pašalinami visi susiję nuotraukų failai ir nuorodos (veiksmas prieinamas su atsakomybe **Pilnai administruoti ir matyti vusa.lt** ir superadministratoriui).

## Kas ką gali {#teises}

| Veiksmas                           | Narys be atsakomybės | Padalinio administratoriai    | vusa.lt administratoriai |
| ---------------------------------- | -------------------- | ----------------------------- | ------------------------ |
| Matyti kalendoriaus sąrašą         | –                    | ✓ (savo padalinio)            | ✓ (visus padalinius)     |
| Sukurti naują renginį              | –                    | ✓ (savo padaliniui)           | ✓ (visai organizacijai)  |
| Redaguoti ir dubliuoti renginį     | –                    | ✓ (savo padalinio)            | ✓ (visų)                 |
| Kurti renginį iš posėdžio puslapio | –                    | ✓ (jei gali redaguoti posėdį) | ✓                        |
| Trinti į šiukšliadėžę / atkurti    | –                    | ✓ (savo padalinio)            | ✓ (visų)                 |
| Ištrinti visam laikui              | –                    | –                             | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Registruoti padalinio susirinkimus ir dokumentus“, „Redaguoti savo iniciatyvų informaciją ir resursus“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

**Revizuoti VU SA veiklą** mato visų padalinių renginius, o kuria, redaguoja ir trina savo padalinio renginius.

## Pranešimai ir automatizavimas {#pranesimai}

- **iCal srauto sinchronizavimas:** visi pakeitimai (datos korekcija, vietos pasikeitimas) akimirksniu atsinaujina viešame prenumeratos sraute `/kalendorius/ics`.
- **Automatinis filtravimas:** renginiui pasibaigus, jis automatiškai paslepiamas iš pagrindinio puslapio „Artimiausi renginiai“ sąrašo per 10 minučių.
- **Nuorodų istorija:** pakeitus renginio datą ar pavadinimą, senas viešas adresas išsaugomas ir automatiškai nukreipia į naująjį adresą. Keičiant nuorodą, tai galima išjungti nuėmus varnelę **Sena nuoroda ir toliau nukreips į šį renginį**.
