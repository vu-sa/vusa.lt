---
doc_status: reviewed
title: Renginių tipai
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Calendar/EventTypeControllerTest.php
  - tests/Feature/Seeders/EventTypeSeederTest.php
  - resources/js/Features/Admin/EventTypes/__tests__/EventTypeSheetForm.component.test.ts
  - resources/js/Features/Admin/EventTypes/__tests__/EventTypeReorderSheet.component.test.ts
---

# Renginių tipai

Renginių tipai skirti viešo kalendoriaus renginiams grupuoti ir lankytojams patogiai filtruoti (pvz., „Mokymai“, „Posėdžiai“, „Šventės“, „Integracija“). Tai bendra visos organizacijos klasifikacija.

Skiltis pasiekiama adresu `/mano/eventTypes`.

<DocScreenshot name="svetaine-event-types" alt="Renginių tipų sąrašas su pavadinimais, nuorodos trumpiniais ir rikiavimo mygtuku" caption="Renginių tipų sąrašas: tvarka keičiama mygtuku „Keisti tvarką“." href="/mano/eventTypes" />

## Rekomendacijos {#rekomendacijos}

::: tip
- **Aiški paskirtis:** tipas pasirenkamas renginių grupei, pvz., „Mokymai“, o konkretaus renginio pavadinimas nurodomas pačiame renginyje.
- **Esami tipai:** prieš kuriant naują tipą verta patikrinti, ar tinka jau esantis. Atskirą renginio temą galima nurodyti [žyma](/svetaine/zymos).
- **Nuorodos stabilumas:** rekomenduojama nekeisti tipo nuorodos trumpinio, kad nereikėtų atnaujinti jau pasidalytų kalendoriaus filtravimo nuorodų.
:::

## Kaip tai veikia

- **Bendra klasifikacija:** renginių tipai yra bendri visiems VU SA padaliniams ir rodomi viešo kalendoriaus filtro pasirinkimuose.
- **Dvikalbiškumas:** kiekvienas renginio tipas turi lietuvišką ir anglišką pavadinimą bei aprašymą, todėl kalendoriaus filtrai automatiškai prisitaiko prie lankytojo pasirinktos kalbos.
- **Rikiavimas:** nustato eiliškumą, kuria tvarka tipai pateikiami viešuose filtruose ir renginio kūrimo formoje.
- **Aktyvumas:** leidžia laikinai paslėpti nebeaktualius tipus iš pasirinkimų sąrašo, neištrinant jų iš ankstesnių renginių istorijos.

## Veiksmai

Renginių tipai tvarkomi sąrašo puslapyje, atvėrus šoninį langą.

### Naujo tipo kūrimas

1. Sąrašo viršuje spausk **Naujas renginio tipas**.
2. Dešinėje atsidariusiame lange užpildyk laukus:
   - **Pavadinimas** – įvesk pavadinimą lietuvių ir anglų kalbomis (pvz., LT: „Mokymai“, EN: „Training“).
   - **Slug** – įrašyk unikalų trumpinį mažosiomis raidėmis be tarpų ir lietuviškų simbolių (pvz., `mokymai`).
   - **Aprašymas** – neprivalomas trumpas paaiškinimas abiem kalbomis apie tai, kokie renginiai čia priskiriami.
   - **Aktyvumas** – pažymėk varnelę, kad tipas iškart būtų pasiekiamas kalendoriuje.
3. Spausk **Išsaugoti**. Naujas tipas automatiškai pridedamas sąrašo pabaigoje.

### Tvarkos keitimas {#tvarka}

<ChangelogNote date="2026-12-03" title="Renginių tipų rikiavimas">

Renginių tipų tvarka keičiama šoniniame lange tempiant eilutes arba rodyklėmis, kaip ir Wiki skyriuose – skaičiaus įvesti nebereikia.

</ChangelogNote>

1. Sąrašo viršuje spausk **Keisti tvarką**.
2. Šoniniame lange vilk tipus už rankenėlės arba perkelk rodyklėmis aukštyn ir žemyn.
3. Spausk **Išsaugoti tvarką**. Pasirinkta tvarka iš karto taikoma renginio kūrimo formoje ir viešo kalendoriaus filtruose.

### Redagavimas

Paspausk tipo pavadinimo sąraše arba veiksmų meniu pasirink **Redaguoti**. Atsidarys šoninis langas su esamais duomenimis. Pakeitęs reikšmes spausk **Išsaugoti**.

### Šalinimas ir galutinis ištrynimas

- **Perkėlimas į šiukšliadėžę:** veiksmų meniu pasirink **Ištrinti**. Renginio tipas paslepiamas iš aktyvių pasirinkimų sąrašo.
- **Atkūrimas:** šiukšliadėžės rodinyje pasirink **Atkurti**.
- **Apsauga nuo ištrynimo:** jei renginio tipas turi bent vieną priskirtą kalendoriaus renginį (įskaitant esančius šiukšliadėžėje), sistema **blokuoja galutinį ištrynimą**. Norint tipą ištrinti visam laikui, pirmiausia tuos renginius reikia perkelti į kitą tipą (galutinį ištrynimą atlieka **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius).

## Kas ką gali {#teises}

Kadangi renginių tipai yra bendri visai organizacijai ir veikia visų padalinių kalendorius, juos tvarko tik **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius:

| Veiksmas                            | Padalinio administratoriai | vusa.lt administratoriai            |
| ----------------------------------- | -------------------------- | ----------------------------------- |
| Priskirti tipą renginiui            | ✓ (kuriant renginį)        | ✓                                   |
| Matyti tipų administravimo sąrašą   | –                          | ✓                                   |
| Sukurti naują tipą                  | –                          | ✓                                   |
| Redaguoti tipus ir rikiavimo tvarką | –                          | ✓                                   |
| Ištrinti į šiukšliadėžę / atkurti   | –                          | ✓                                   |
| Ištrinti visam laikui               | –                          | ✓ (tik jei nėra priskirtų renginių) |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“.
- **vusa.lt administratoriai**: „Pilnai administruoti ir matyti vusa.lt“, superadministratorius.

Priskirti esamą tipą kuriant renginį gali ir kitos kalendoriaus kūrimo teisę turinčios atsakomybės (žr. [Kalendorius](/svetaine/kalendorius#teises)).

## Pranešimai ir automatizavimas {#pranesimai}

- Sukūrus, pakeitus ar pašalinus tipą jokie el. laiškai nesiunčiami.
- Renginių tipų pasikeitimas viešame kalendoriuje įsigalioja iš karto.
