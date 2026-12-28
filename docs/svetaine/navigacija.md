---
doc_status: reviewed
title: Navigacija
last_reviewed: 2026-12-25
tests:
  - resources/js/Features/Admin/NavigationBuilder/__tests__/NavigationBuilder.component.test.ts
  - resources/js/Features/Admin/NavigationBuilder/__tests__/NavigationForm.component.test.ts
  - resources/js/Components/AdminForms/__tests__/LinkField.component.test.ts
  - tests/Feature/Admin/Navigation/NavigationControllerTest.php
  - tests/Feature/Api/Admin/NavigationLinkApiControllerTest.php
  - tests/Feature/SoftDelete/NavigationCascadeTest.php
  - tests/Unit/Services/NavigationServiceTest.php
  - tests/Browser/PublicNavigationHeadTest.php
---

# Navigacija

Navigacija – pagrindinis svetainės viršutinis meniu (antraštė) ir svetainės poraštės nuorodų stulpeliai, vienodi visame viešame portale. Pagrindinė navigacija užtikrina patogų studentų ir svečių judėjimą tarp svarbiausių VU SA sričių, padalinių ir paslaugų.

Skiltis pasiekiama adresu `/mano/navigation`.

<DocScreenshot name="svetaine-navigation" alt="Svetainės navigacijos tvarkyklė: viršutinio meniu kategorijos, nuorodos ir poraštės skirtukas" caption="Viršutinio meniu ir poraštės tvarkyklė." href="/mano/navigation" />

## Rekomendacijos {#rekomendacijos}

::: tip
- **Aiški struktūra:** susijusias nuorodas rekomenduojama grupuoti po jas apibūdinančia skiltimi. Verta patikrinti, ar reikiamą puslapį lengva rasti ir telefone.
- **Trumpi pavadinimai:** pasirenkami lankytojui suprantami užrašai, pvz., „Kontaktai“, „Naujienos“, „DUK“.
- **Poraštė:** nuorodos grupuojamos pagal paskirtį, pvz., informacija apie VU SA, informacija studentams, dokumentai ir kontaktai. Nebūtina užpildyti visų keturių galimų stulpelių.
:::

## Kaip tai veikia

Nepavykus pakeisti nuorodos matomumo, grąžinama tik tos nuorodos būsena, išlaikant tuo metu keičiamą išdėstymą. Nepavykus pašalinti nuorodos ar kategorijos, ji grąžinama į meniu.

Sukūrus meniu punktą ar poraštės nuorodą, atveriama jo redagavimo forma. Pagrindinės skiltys kuriamos ir redaguojamos šoniniame lange, neišeinant iš meniu puslapio.

Svetainės navigaciją sudaro dvi atskiros zonos, valdomos toje pačioje sistemoje: **Antraštė (Header)** ir **Poraštė (Footer)**.

### Viršutinis meniu (Antraštė)

- **Medžio tipo struktūra:** meniu sudarytas iš pagrindinių šakninių skilčių (pvz., „Apie mus“, „Studentams“, „Atstovavimas“) ir po jomis esančių polapių ar nuorodų.
- **Šakniniai elementai:** atlieka išskleidžiamųjų kategorijų vaidmenį. Jie neturi atskiro internetinio adreso – paspaudus atveriamas jų polapių sąrašas.
- **Pavaldūs meniu punktai:** konkrečios nuorodos į vidinius puslapius, naujienas, kalendorių, dokumentus ar išorinius šaltinius.
- **Vilkimas:** meniu punktų išdėstymą ir hierarchiją galima patogiai keisti pele arba lietimu.

### Poraštės meniu (Poraštė)

- **Stulpelių sistema:** poraštėje rodomi iki **4 stulpelių** su nuorodomis.
- **Stulpelio antraštė:** kiekvienas stulpelis turi savo pavadinimą. Jei nurodomas adresas, antraštė veikia kaip nuoroda; jei laukas tuščias arba įrašyta `#`, ji pateikiama kaip paprastas antraštinis tekstas.
- **Nuorodos stulpelyje:** po kiekviena antrašte pateikiamas plokščias nuorodų sąrašas (pvz., kontaktai, teisinė informacija, svarbios nuorodos).

## Veiksmai

Navigacijos valdymo lange (`/mano/navigation`) viršuje rasi du skirtukus: **Antraštė** ir **Poraštė**.

### Viršutinio meniu tvarkymas

1. **Pridėti šakninę skiltį:** spausk **Pridėti pagrindinį navigacijos elementą**, įrašyk pavadinimą ir pasirink, ar rodyti ją viešai. Lietuviškas ir angliškas meniu tvarkomi atskirai, todėl pavadinimas rašomas ta kalba, kurios meniu atidarytas.
2. **Pridėti nuorodą į kategoriją:** prie norimos skilties spausk **Pridėti elementą** ir užpildyk [nuorodos formą](#nuorodos-forma).
3. **Meniu pertvarkymas:**
   - Nutempk meniu punktą aukštyn arba žemyn, kad pakeistum jo rodymo eilę.
   - Pakeitęs išdėstymą spausk **Išsaugoti tvarką**.
4. **Meniu punkto šalinimas:** punkto meniu pasirink **Ištrinti**. Ištrynus šakninę kategoriją, į šiukšliadėžę perkeliami ir visi po ja buvę punktai.

### Nuorodos forma {#nuorodos-forma}

<ChangelogNote date="2026-12-25" title="Nuorodos forma su peržiūra">

Po adresu matyti, kokį įrašą jis atveria, o peržiūra rodo nuorodą tarp kitų jos stulpelio nuorodų.

</ChangelogNote>

1. **Elemento tipas** – nuo jo priklauso, kokius laukus matai:
   - **Nuoroda** – su aprašymu, ikona ir ženkliuku, jei jų reikia.
   - **Kortelė su paveikslėliu** – paveikslėlis per visą plotį su tekstu ant jo.
   - **Antraštė** – pavadina po ja esančias nuorodas; adresas neprivalomas.
   - **Skirtukas** – linija, kuriai nieko pildyti nereikia.

   Tipą gali pakeisti bet kada. Kol neišsaugai, kitų tipų laukų reikšmės lieka, o išsaugojus lieka tik tos, kurias tipas rodo.

2. **Nuoroda** – įrašyk adresą arba spausk **Pasirinkti iš svetainės** ir surask puslapį, naujieną, renginį, instituciją, dokumentą ar temą; rezultatus gali susiaurinti pagal rūšį. Po adresu matyti, ką jis atveria, pvz., „Puslapis · Stipendijos“, taip pat ar įrašas nepaskelbtas arba neberandamas. **Pakeisti** leidžia pasirinkti kitą. Jei pavadinimas dar tuščias, įrašomas susieto įrašo pavadinimas.
3. **Paveikslėlis** (tik kortelei) – įkelk, apkirpk ir nustatyk fokuso tašką arba spausk **Rinktis iš failų**. Patamsinimą ir suliejimą keisk slankikliais, o gradientą ir aukštį rinkis iš savo paveikslėlio pavyzdžių.
4. **Pabrėžimas** – ženkliuko tekstas ir spalva, o paprastai nuorodai ir išskyrimas raudona linija. Ikoną rinkis prie nuorodos ar antraštės; jos gali ieškoti ir lietuviškai, pvz., „kalendorius“.
5. **Vieta ir rodymas** – kurioje skiltyje ir stulpelyje nuoroda rodoma ir ar ji matoma viešai.

**Peržiūra** rodo nuorodą tarp kitų to paties stulpelio nuorodų dar prieš išsaugant, kompiuteryje arba telefone. Joje gali pakeisti ir redaguojamos nuorodos vietą: nutempk ją arba spausk rodykles, tada išsaugok formą. Kelių nuorodų tvarką patogiau keisti meniu puslapyje.

### Poraštės meniu tvarkymas

1. Pasirink skirtuką **Poraštė**.
2. **Naujas stulpelis:** spausk **Naujas poraštės stulpelis** (jei jau sukurti 4 stulpeliai, mygtukas tampa neaktyvus, nes pasiektas keturių stulpelių limitas). Nurodyk pavadinimą ir neprivalomą adresą.
3. **Nuorodų pridėjimas:** prie atitinkamo stulpelio spausk **Pridėti nuorodą**, įvesk pavadinimą ir tikslų adresą.
4. **Rikiavimas ir redagavimas:** redaguok stulpelių pavadinimus arba pašalink nebereikalingas nuorodas.

### Šalinimas ir atkūrimas

- Pašalinti navigacijos elementai perkeliami į šiukšliadėžę.
- Šiukšliadėžėje galima atkurti netyčia ištrintą punktą arba ištrinti jį visam laikui (**Pilnai administruoti ir matyti vusa.lt** ir superadministratoriui).

## Kas ką gali {#teises}

Navigacija daro įtaką visos organizacijos reprezentaciniam įvaizdžiui, todėl jos valdymas yra centralizuotas:

| Veiksmas                         | Padalinio administratoriai | vusa.lt administratoriai |
| -------------------------------- | -------------------------- | ------------------------ |
| Matyti navigacijos sąrašą        | –                          | ✓                        |
| Kurti ir redaguoti meniu punktus | –                          | ✓                        |
| Keisti rikiavimo tvarką          | –                          | ✓                        |
| Tvarkyti poraštės stulpelius     | –                          | ✓                        |
| Šalinti ir atkurti elementus     | –                          | ✓                        |
| Ištrinti visam laikui            | –                          | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

::: warning Padalinio teisės
Padalinio atsakomybės (**Vadovauti padaliniui**, **Redaguoti vusa.lt padalinio puslapio informaciją**) neleidžia tiesiogiai redaguoti bendros svetainės navigacijos. Jei padaliniui reikia naujo meniu punkto viršutinėje navigacijoje, galima kreiptis į Centrinio biuro administratorių (turintį atsakomybę **Pilnai administruoti ir matyti vusa.lt**). Konkretaus padalinio nuorodoms skirtos [Greitosios nuorodos](/svetaine/greitosios-nuorodos).
:::

## Pranešimai ir automatizavimas {#pranesimai}

- **Atnaujinimas iškart:** pakeitus navigaciją ar poraštę, atnaujintas meniu viešoje svetainėje pasirodo iš karto.
- **Kaskadinis trynimas:** pašalinus tėvinį meniu elementą, visi po juo esantys elementai automatiškai perkeliami į šiukšliadėžę kartu su tėviniu įrašu.
