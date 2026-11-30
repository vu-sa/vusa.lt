---
doc_status: reviewed
title: Kalendorius
last_reviewed: 2026-11-30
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
- **Pradinis puslapis:** artimiausi renginiai automatiškai atrenkami ir pateikiami pradinio puslapio bloke.

Atveriant kalendorių su `search` parametru nuorodoje, pirminis renginių sąrašas atrenkamas
pagal pavadinimą, aprašymą ir vietą puslapio kalba. Lietuviškame puslapyje ieškoma lietuviškų
tekstų, angliškame – angliškų; trūkstamas vertimas paieškoje nepakeičiamas kitos kalbos tekstu.
Interaktyvi paieška kalendoriaus puslapyje ir toliau ieško abiejų kalbų pavadinimų.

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

Lentelėje pavadinimai rodomi keliomis eilutėmis, o būseną galima keisti tiesiogiai jos stulpelyje, jei turi redagavimo teisę. Eilučių rodinyje būseną žymi piktograma be ženklelio; žalia akis reiškia paskelbtą turinį. Veiksmai ir piktograma centruojami eilutėje. Renginio tipas rodomas lentelėje ir peržiūroje; eilučių rodinyje jo nėra.

Sąraše (`/mano/calendar`) pateikiami visi tavo pasiekiami renginiai:

- **Filtravimas:** gali filtruoti pagal padalinį, renginio tipą, datą arba ieškoti renginio pagal pavadinimą.
- **Būsenos rodikliai:** matoma, ar renginys aktyvus, kokiam padaliniui priklauso ir kokia jo data.
- **Peržiūra:** paspaudęs renginio pavadinimo iškart atidarai jo redagavimo langą.

### Naujo renginio kūrimas {#naujo-renginio-kurimas}

Viršuje spausk **Naujas renginys** (arba eik adresu `/mano/calendar/create`):

1. **Pavadinimas** – įrašyk renginio pavadinimą lietuviškai ir, jei reikia, angliškai.
2. **Pagrindinė nuotrauka** – rodoma renginio kortelėje ir renginio puslapio viršuje.
3. **Data ir laikas** – nurodyk pradžią. Jei renginys turi aiškią pabaigą, spausk **Pridėti pabaigą**.
4. **Vieta** – pasirink **Vietoje** ir įrašyk adresą arba **Nuotoliniu**. Nuotolinio renginio prisijungimo nuorodą įrašyk kaip renginio nuorodą. Viešame puslapyje prie adreso rodoma nuoroda į „Google Maps“.
5. **Aprašymas** – pateik programą, registracijos reikalavimus ir kitą svarbią informaciją.
6. **Papildomi laukai** – formos apačioje atskirais mygtukais pridėk galerijos nuotraukų, renginio (registracijos) nuorodą ar Facebook nuorodą. Užpildyti laukai rodomi iškart.
7. **Paskelbimas** – pasirink būseną, padalinį ir renginio tipą. Rašant pavadinimą tipas parenkamas pagal raktinius žodžius (pvz., „posėdis“, „mokymai“, „stovykla“), kol pats jo nepakeiti; automatiškai parinktas tipas pažymimas. Patikrink ir, jei reikia, parink kitą tipą arba **Be tipo** (jei reikia naujo tipo, jį sukuria centrinis biuras skiltyje [Renginių tipai](/svetaine/renginiu-tipai)).
8. **Renginio nustatymai** ir **Papildomi nustatymai** – suskleistose skiltyse keičiamas organizatorius, auditorija, žymos ir renginio vaizdas. Dabartiniai pasirinkimai matomi skilties antraštėje. Jei renginys skirtas ir tarptautiniams studentams, pasirink auditoriją **Visi studentai**.
9. Spausk **Išsaugoti**.

Redaguojant renginį jo nuoroda rodoma viena eilute; spausk **Keisti**, kad ją pakeistum arba matytum ankstesnius viešus adresus.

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

- **Perkėlimas į šiukšlinę:** veiksmų meniu pasirink **Ištrinti**. Renginys pašalinamas iš viešo kalendoriaus ir perkeliamas į šiukšlinę.
- **Atkūrimas:** šiukšlinės rodinyje pasirink **Atkurti**.
- **Galutinis ištrynimas:** šiukšlinėje pasirink **Ištrinti visam laikui**. Kartu pašalinami visi susiję nuotraukų failai ir nuorodos (veiksmas prieinamas superadministratoriui).

## Kas ką gali {#teises}

| Veiksmas | Narys be rolės | Komunikacijos koordinatorius | Centrinio biuro komunikacijos koordinatorius | Superadministratorius |
|---|---|---|---|---|
| Matyti kalendoriaus sąrašą | – | ✓ (savo padalinio) | ✓ (visus padalinius) | ✓ |
| Sukurti naują renginį | – | ✓ (savo padaliniui) | ✓ (visai organizacijai) | ✓ |
| Redaguoti ir dubliuoti renginį | – | ✓ (savo padalinio) | ✓ (visų) | ✓ |
| Kurti renginį iš posėdžio puslapio | – | ✓ (jei administruoja posėdį) | ✓ | ✓ |
| Trinti į šiukšlinę / atkurti | – | ✓ (savo padalinio) | ✓ (visų) | ✓ |
| Ištrinti visam laikui | – | – | – | ✓ |

## Pranešimai ir automatizavimas {#pranesimai}

- **iCal srauto sinchronizavimas:** visi pakeitimai (datos korekcija, vietos pasikeitimas) akimirksniu atsinaujina viešame prenumeratos sraute `/kalendorius/ics`.
- **Automatinis filtravimas:** renginiui pasibaigus, jis automatiškai paslepiamas iš pagrindinio puslapio „Artimiausi renginiai“ sąrašo per 10 minučių.
- **Nuorodų istorija:** pakeitus renginio datą ar pavadinimą, senas viešas adresas išsaugomas `public_urls` lentelėje, todėl lankytojai su sena nuoroda automatiškai nukreipiami į naująjį adresą.

## Techninė informacija {#technine-informacija}

Šis skyrius skirtas administratoriams ir sistemos priežiūrai.

### Teisės

- Teises valdo `CalendarPolicy`.
- Leidimų išteklius vadinasi daugiskaita: `calendars` (ne `calendar`).
- Padalinio komunikacijos koordinatoriaus rolė apima `calendars.create.padalinys`, `calendars.read.padalinys`, `calendars.update.padalinys`, `calendars.delete.padalinys`.
- Centrinio biuro komunikacijos koordinatoriaus rolė apima `calendars.create.*`, `calendars.read.*`, `calendars.update.*`, `calendars.delete.*`.

### Kaip tai įgyvendinta

- Modelis: `App\Models\Calendar`, naudojantis Spatie translatable savybes (`title`, `description`, `location`), Spatie MediaLibrary nuotraukoms (`main_image`, `images`) ir `SoftDeletes`.
- Užklausų formavimas: `App\Actions\BuildCalendarIndexQuery` apdoroja filtrus, padalinių apribojimus ir TanStack lentelės parametrus.
- Dubliavimas: `App\Actions\DuplicateCalendarAction` nukopijuoja renginio duomenis, nuotraukas ir žymas į naują juodraštį be ryšio su posėdžiu. Nuorodos unikalumą užtikrina `App\Actions\Calendar\ResolveCalendarPermalink`.
- Posėdžių integracija: `App\Http\Controllers\Admin\MeetingCalendarController` sukuria kalendoriaus įrašą tiesiai iš `Meeting` modelio duomenų.
- Kanoninės nuorodos ir peradresavimai tikrinami per `App\Support\LocalizedRouteSlugs` ir `PublicPageController::calendarCanonical`.
