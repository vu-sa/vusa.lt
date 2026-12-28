---
doc_status: reviewed
title: Greitosios nuorodos
last_reviewed: 2026-12-27
tests:
  - tests/Browser/QuickLinkOrderingTest.php
  - tests/Feature/Admin/Content/QuickLinkControllerTest.php
  - tests/Browser/PublicInitialRenderTest.php
  - tests/Feature/Public/PublicAssetsTest.php
  - resources/js/Components/Public/Nav/__tests__/QuickLink.component.test.ts
  - resources/js/Utils/__tests__/mountTranslatedApp.test.ts
  - resources/js/Pages/Admin/Content/__tests__/IndexQuickLink.component.test.ts
  - resources/js/Features/Admin/QuickLinks/__tests__/QuickLinkForm.component.test.ts
---

# Greitosios nuorodos

Greitosios nuorodos – po pagrindiniu svetainės meniu rodoma horizontali nuorodų juosta su piktogramomis. Jos skirtos dažniausiai studentų ieškomiems puslapiams, registracijoms, kuratoriams ar kontaktams greitai pasiekti.

Skiltis pasiekiama adresu `/mano/quickLinks`.

<DocScreenshot name="svetaine-quick-links" alt="Greitųjų nuorodų sąrašas su kalbos ir padalinio filtrais bei rikiavimo mygtuku" caption="Greitųjų nuorodų sąrašas su padalinio ir kalbos filtrais." href="/mano/quickLinks" />

## Rekomendacijos {#rekomendacijos}

::: tip
- **Atranka:** pateikiamos dažniausiai reikalingos nuorodos. Verta patikrinti telefone, ar svarbiausius puslapius lengva rasti ir ar juosta nėra perkrauta.
- **Trumpi užrašai:** naudojami aiškūs pavadinimai, pvz., „Kuratoriai“, „DUK“, „Stipendijos“.
- **Piktogramos:** parenkama su turiniu susijusi piktograma, tačiau svarbu užtikrinti, kad nuorodos paskirtis būtų aiški ir iš teksto.
- **Aktualumas:** nuorodos peržiūrimos pasikeitus studentams aktualiai informacijai, pavyzdžiui, prieš mokslo metų pradžią ar sesiją.
:::

## Kaip tai veikia

Sukūrus greitąją nuorodą, atveriama jos redagavimo forma.

### Padalinių ir kalbų atskyrimas

- **Kiekvienas padalinys turi savo nuorodas:** pavyzdžiui, VU SA MIF greitosios nuorodos skiriasi nuo VU SA TSPMI ar bendrų VU SA nuorodų.
- **Atskiras kalbų valdymas:** lietuviškai ir angliškai svetainės versijai nuorodos nustatomos visiškai atskirai. Tai leidžia tarptautiniams studentams pateikti būtent jiems aktualią informaciją anglų kalba.
- **Svarbi nuoroda:** svarbios nuorodos svetainėje išskiriamos kaip pagrindinės.

<span id="rodymas"></span>

## Veiksmai

### Nuorodų sąrašas ir rikiavimas

Sąrašo puslapyje (`/mano/quickLinks`):

- **Bendras sąrašas:** lentelėje matai abiejų kalbų ir visų padalinių, kuriuos turi teisę peržiūrėti, nuorodas. Padalinys ir kalba rodomi atskiruose stulpeliuose; juos gali pasirinkti per **Filtrai**, o kalbą – ir greituoju filtru **LT** arba **EN**.
- **Eiliškumo keitimas:** spausk **Keisti tvarką** puslapio viršuje arba nuorodos meniu **⋯**. Šoniniame lange pasirinkti padalinys ir kalba; atvėrus iš nuorodos meniu, jie parenkami pagal tą nuorodą. Lange gali pasirinkti kitą padalinį ar kalbą. Visos šios grupės nuorodos rodomos net tada, kai sąraše taikoma paieška ar filtrai.
- **Tvarkos išsaugojimas:** vilk nuorodas arba naudok rodykles aukštyn ir žemyn, tada spausk **Išsaugoti tvarką**. Pakeičiama tik pasirinkto padalinio ir kalbos nuorodų tvarka.

### Naujos nuorodos kūrimas {#naujos-nuorodos-kurimas}

Puslapio viršuje spausk **Nauja nuoroda** (arba eik adresu `/mano/quickLinks/create`). Forma atsiveria su tuo padaliniu ir kalba, kuriuos buvai pasirinkęs sąraše – pvz., iš EN sąrašo kuriama angliška nuoroda.

1. **Nuoroda** – įrašyk adresą arba spausk **Pasirinkti iš svetainės**. Laukas veikia taip pat, kaip [navigacijos nuorodos formoje](/svetaine/navigacija#nuorodos-forma): po adresu matyti, ką jis atveria.
2. **Mygtuko tekstas** – įrašyk trumpą pavadinimą (pvz., „Kuratoriai“, „DUK“, „Stipendijos“). Jei laukas tuščias, įrašomas susieto įrašo pavadinimas.
3. **Ikona** – parink labiausiai tinkančią. Ieškoti gali ir lietuviškai.
4. **Padalinys** – kurio padalinio puslapyje rodyti nuorodą; gali rinktis tik tuos, kuriuose turi teisę kurti.
5. **Kalba** – pasirink, kuriai kalbos versijai (lietuvių ar anglų) skirta ši nuoroda.
6. **Svarbi nuoroda** – pažymėk varnelę, jei nori pabrėžti šią nuorodą. **Peržiūra** iš karto parodo, kaip nuoroda atrodys.
7. **Aktyvi** – nuimk varnelę, jei nuorodos svetainėje dar rodyti nereikia.
8. Spausk **Išsaugoti**.

### Redagavimas

Paspausk nuorodos pavadinimo sąraše arba veiksmų meniu pasirink **Redaguoti**. Gali pakeisti tekstą, adresą, kalbą, padalinį, priskirtą piktogramą ar svarbumo būseną.

### Laikinas išjungimas {#isjungimas}

<ChangelogNote date="2026-12-27" title="Greitųjų nuorodų išjungimas">

Nuorodą galima paslėpti svetainėje jos neištrinant.

</ChangelogNote>

Sąrašo stulpelyje **Būsena** pasirink **Neaktyvi** – nuoroda iškart dingsta iš svetainės. Tą patį gali padaryti formoje, nuėmęs varnelę **Aktyvi** ir išsaugojęs. Neaktyvi nuoroda išlaiko savo vietą eilėje, todėl vėl įjungta grįžta ten, kur buvo. Neaktyvias nuorodas rasi per **Filtrai** → **Būsena**.

### Šalinimas ir atkūrimas

- **Perkėlimas į šiukšliadėžę:** veiksmų meniu pasirink **Ištrinti**. Nuoroda iškart paslepiama viešoje svetainėje.
- **Šiukšliadėžė ir atkūrimas:** pažymėjęs **Šiukšliadėžė**, gali atkurti anksčiau pašalintą nuorodą (galutinai ištrinti gali **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius).

## Kas ką gali {#teises}

| Veiksmas                               | Narys be atsakomybės | Padalinio administratoriai | vusa.lt administratoriai |
| -------------------------------------- | -------------------- | -------------------------- | ------------------------ |
| Matyti sąrašą                          | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Kurti naują nuorodą                    | –                    | ✓ (savo padaliniui)        | ✓ (visiems)              |
| Keisti rikiavimo tvarką                | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Redaguoti, įjungti ar išjungti nuorodą | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Trinti į šiukšliadėžę / atkurti        | –                    | ✓ (savo padalinio)         | ✓ (visų)                 |
| Ištrinti visam laikui                  | –                    | –                          | ✓                        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

## Pranešimai ir automatizavimas {#pranesimai}

- Pakeitus greitąsias nuorodas pranešimai nesiunčiami.
- Pakeista nuorodų tvarka ar nauji įrašai viešame padalinio puslapyje pasirodo iš karto.
