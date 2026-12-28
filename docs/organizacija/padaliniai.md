---
doc_status: reviewed
title: Padaliniai
last_reviewed: 2026-12-25
tests:
  - tests/Unit/Models/TenantTimestampTest.php
  - tests/Feature/Admin/Management/TenantControllerTest.php
  - resources/js/Components/AdminForms/__tests__/TenantForm.component.test.ts
  - resources/js/Pages/Admin/People/__tests__/IndexTenant.component.test.ts
  - tests/Browser/TenantPrimaryInstitutionTest.php
  - tests/Feature/CrossTenantDutyTest.php
  - tests/Feature/System/TenantDataIsolationTest.php
  - tests/Unit/Models/TenantHostnameTest.php
---

# Padaliniai

**Padalinys** – tai organizacinis VU SA vienetas: fakultetinis padalinys (pvz., VU SA MIF),
programos, klubai ir projektai (PKP) arba bendrasis Centrinis biuras.

Platformoje padalinių duomenys ir prieigos teisės atskiriami: beveik kiekvienas sistemos
įrašas (naujienos, puslapiai, pareigybės, institucijos, ištekliai, studijų programos) priklauso konkrečiam
padaliniui, o naudotojų teisės ir matomumas yra ribojami jų atstovaujamais padaliniais.

Padalinių valdymo skiltis pasiekiama adresu `/mano/tenants`.

<DocScreenshot name="organizacija-tenants" alt="Padalinių sąrašas su padalinių tipais, subdomenais ir pagrindinėmis institucijomis" caption="Padalinių sąrašas: tipai, subdomenai ir pagrindinės institucijos." href="/mano/tenants" />

## Kaip tai veikia

### Padalinių tipai {#tipai}

Sistemoje kiekvienas padalinys turi nustatytą **tipą**:

| Tipas           | Reikšmė                      | Paskirtis                                                                                                                                        |
| --------------- | ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Padalinys**   | Fakultetinis padalinys       | Studentų atstovybės padalinys (MIF, TF, TSPMI, FF ir kt.). Dalyvauja studentų atstovavime, turi koordinatorius ir kuratorius.                    |
| **PKP**         | Programos, klubai, projektai | Studentų iniciatyvos ir organizacijos (pvz., VU debatų klubas, Teisės klinika ir kt.). Neturi formalaus fakultetinio atstovavimo valdymo organų. |
| **Pagrindinis** | Centrinis biuras             | Visos organizacijos lygmens padalinys (VU SA bendrai). Sistemoje yra tik vienas toks padalinys.                                                  |

Atstovavimo rodikliai, posėdžių ataskaitos ir valdymo suvestinės apima tik Centrinį biurą ir
fakultetinius padalinius (be PKP).

### Subdomenas ir svetainės adresas {#alias}

Kiekvienas padalinys turi unikalų **subdomeną** (pvz., `mif` → `mif.vusa.lt`), pagal kurį viešoje
svetainėje rodomos to padalinio naujienos, renginiai, kontaktai ir puslapiai.

### Pagrindinė institucija {#pagrindine-institucija}

Redaguojant padalinį galima paieškoje rasti ir priskirti **pagrindinę instituciją**. Ji rodoma ir padalinių sąraše.

- Pasirenkama tik tam padaliniui priklausanti, neištrinta institucija.
- Jos nuotrauka ir trumpas pavadinimas rodomi viešame padalinio pasirinkime; nuotrauka gali būti rodoma ir Mano VU SA pradžioje.
- Pagrindinė institucija iškeliama viešos kontaktų paieškos sąraše ir naudojama [narių registracijos](/organizacija/formos-ir-registracijos) patvirtinimo laiškuose.

Padalinio koordinatorių ir kuratorių kontaktų puslapis instituciją randa pagal sutampančius padalinio ir institucijos trumpinius, o ne šį pasirinkimą.

<ChangelogNote date="2026-10-27" title="Pagrindinės institucijos pasirinkimas">
Instituciją gali rasti paieškoje redaguodamas padalinį. Pasirinkta institucija taip pat rodoma padalinių sąraše.
</ChangelogNote>

## Veiksmai

### Padalinių sąrašas ir paieška {#sarasas}

Padalinių sąraše (`/mano/tenants`) pateikiami visi sistemos padaliniai:

- **Paieška**: galima ieškoti pagal padalinio pavadinimą, trumpinį ar subdomeną (`alias`).
- **Filtravimas pagal tipą**: šoninėje juostoje galima vienu paspaudimu atsirinkti fakultetinius padalinius, PKP ar pagrindinį biurą.
- **Rikiavimas**: pagal pavadinimą nuo A iki Z arba nuo Z iki A.
- **Pagrindinė institucija**: rodoma sąraše; jei nepasirinkta, rodoma „Nepriskirta“.

### Kūrimas ir redagavimas {#kurimas}

Naujas padalinys kuriamas paspaudus **Naujas padalinys**, o esamas redaguojamas paspaudus jo
pavadinimą arba **Redaguoti**. Forma atsiveria atskirame puslapyje:

| Laukas                                   | Kur naudojamas                                                                                                                                  |
| ---------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| **Pavadinimas**                          | Padalinių sąrašuose ir lietuviško viešo pradžios puslapio antraštėje.                                                                           |
| **Trumpas pavadinimas**, pvz., VU SA MIF | Navigacijoje, filtruose ir kontaktų kortelėse.                                                                                                  |
| **Tipas**                                | Atskiriami fakultetiniai padaliniai, PKP ir Centrinis biuras.                                                                                   |
| **Subdomenas**, pvz., `mif`              | Viešos svetainės adresui ir padalinio turinio parinkimui.                                                                                       |
| **Trumpinys VU**, pvz., MIF              | Fakulteto pavadinimui studijų medžiagos puslapyje ir padalinių pasirinkimų rikiavimui.                                                          |
| **Pagrindinė institucija**               | Viešam padalinio pasirinkimui, pradžios nuotraukai, kontaktų paieškai ir narių registracijos laiškams; žr. [paskirtį](#pagrindine-institucija). |
| **Įjungti tikslus**                      | Įjungia tikslus padalinio nariams ir viešą padalinio tikslų puslapį.                                                                            |

Pagrindinės institucijos laukas atveria paieškos langą. **Pasirinkti** patvirtina pasirinkimą,
**Išvalyti** jį pašalina, o **Atšaukti** uždaro paiešką nieko nepakeitus.
Padalinio duomenys išsaugomi tik paspaudus **Išsaugoti**.

Kuriant padalinį pažymėta **Sukurti ir pagrindinę instituciją**: kartu sukuriama institucija tuo pačiu pavadinimu, trumpiniu
ir technine žyme ir iš karto priskiriama kaip pagrindinė. Jei tinkama institucija jau yra ar jos dar nereikia, žymėjimą nuimk.
Išsaugojus atsiveria padalinio redagavimo puslapis, kuriame pagrindinę instituciją galima pakeisti.
Jei anksčiau priskirta institucija priklauso kitam padaliniui, prieš išsaugant ją reikia pakeisti arba išvalyti.

<ChangelogNote date="2026-12-25" title="Padalinio forma visame puslapyje">
Padalinys kuriamas ir redaguojamas atskirame puslapyje, o ne šoniniame lange. Kartu galima sukurti ir jo pagrindinę instituciją.
</ChangelogNote>

### Padalinio pagrindinio puslapio redagavimas {#pagrindinis-puslapis}

Kiekvieno padalinio subdomenas turi savo pagrindinį reprezentacinį puslapį. Jo turinį redaguoja
padalinio puslapius tvarkantys nariai (**Vadovauti padaliniui**, **Redaguoti vusa.lt padalinio
puslapio informaciją**, **Koordinuoti studentų (-čių) atstovus (-es) padalinyje**):

1. Atverk adresą `/mano/tenants/{tenant}/main-page/edit` (arba per svetainės valdymo meniu).
2. Pasirink redaguojamą kalbą (**LT** arba **EN**).
3. Naudok blokinį turinio redaktorių: dėliok reprezentacines karuseles, teksto blokus, mygtukus ir nuorodas.
4. Išsaugok pakeitimus. Sistema automatiškai išvalo atitinkamos kalbos pradinio puslapio talpyklą, todėl atnaujinimai viešoje svetainėje matomi iš karto.

### Padalinio šalinimas {#trynimas}

- **Ištrinti** mato tik superadministratorius: padalinių sąrašo veiksmų meniu ir padalinio puslapio apačioje.
- Ištrinti galima bet kurio tipo padalinį, jei jis tuščias.
- Padalinio, kuriam dar priklauso institucijų, naujienų, puslapių, formų, problemų ar kitų įrašų, ištrinti negalima, net jei jie šiukšliadėžėje. Pirmiausia juos perkelk kitam padaliniui arba ištrink visam laikui.

## Kas ką gali {#teises}

| Veiksmas                               | Bet kuris narys | Padalinio administratoriai | Pilnai administruoti ir matyti vusa.lt | Superadministratorius |
| -------------------------------------- | --------------- | -------------------------- | -------------------------------------- | --------------------- |
| Matyti padalinių sąrašą                | –               | –                          | –                                      | ✓                     |
| Sukurti naują padalinį                 | –               | –                          | –                                      | ✓                     |
| Redaguoti padalinio nustatymus         | –               | –                          | –                                      | ✓                     |
| Redaguoti padalinio pagrindinį puslapį | –               | ✓, tik savo padalinio      | ✓, visų padalinių                      | ✓                     |
| Ištrinti tuščią padalinį               | –               | –                          | –                                      | ✓                     |
| Ištrinti VU SA padalinį                | –               | –                          | –                                      | – (blokuojama)        |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“.

::: warning Padalinių administravimas yra centralizuotas
Padalinių kūrimas, jų pavadinimų ar subdomenų keitimas yra centralizuota superadministratoriaus
funkcija. Padalinių koordinatoriai kasdieniame darbe administruoja savo padalinio turinį, pareigybes
ir narius, tačiau pačios padalinio struktūros nekeičia.
:::

## Pranešimai ir automatizavimas {#pranesimai}

| Kada                                           | Kas nutinka                                                                                  | Kas gauna                                                                    |
| ---------------------------------------------- | -------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| Išsaugomas padalinys ar pakeičiami jo duomenys | Pakeitimai iškart atsinaujina paieškoje ir sąrašuose                                         | –                                                                            |
| Atnaujinamas padalinio pagrindinis puslapis    | Atnaujintas pagrindinis puslapis viešoje svetainėje matomas iš karto                         | –                                                                            |
| Pateikiama nario registracija                  | Pagrindinė institucija naudojama patvirtinimo laiške ir pranešimuose; ji turi būti priskirta | Registruojantis asmuo ir narių registracijos atsakomybę turinčios pareigybės |

Padalinių kūrimas ar redagavimas **nesiunčia** el. laiškų ar automatinių pranešimų nariams.
