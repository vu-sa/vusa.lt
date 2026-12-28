---
doc_status: reviewed
title: Padaliniai ir pareigybės
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Permissions/ScheduledDutyAuthorizationTest.php
  - tests/Feature/Permissions/BaselineAccessTest.php
  - tests/Feature/Admin/Management/DutyControllerTest.php
  - tests/Feature/CrossTenantDutyTest.php
  - tests/Feature/Responsibilities/ResponsibilityResolverTest.php
---

# Padaliniai ir pareigybės

Mano VU SA struktūros pagrindas yra padaliniai ir pareigybės. Iš jų ryšių sistema sprendžia,
kurio padalinio duomenis tu gali matyti ir tvarkyti, kas gauna pranešimus ir kas atstovauja
studentams universiteto organuose.

<DocScreenshot name="duty-record" alt="Pareigybės puslapis: institucija, padalinys, narių laikotarpiai ir atsakomybės" caption="Pareigybė jungia instituciją, jos padalinį, narių laikotarpius ir atsakomybes." />

## Pagrindinė grandinė {#pagrindine-grandine}

Platformos struktūra sudaryta iš keturių grandžių:

1. **Padalinys** – teritorinis ar administracinis VU SA vienetas: fakultetinis padalinys
   (pvz., VU SA MIF, VU SA FilF), Centrinis biuras (VU SA CB) arba iniciatyva (pvz., PKP).
2. **Institucija** – padaliniui priklausantis organas, komitetas, taryba, darbo grupė
   arba pati VU SA struktūrinė dalis.
3. **Pareigybė** – konkreti vieta institucijoje (pvz., padalinio pirmininkas, komunikacijos
   koordinatorius, kuratorius, studentų atstovas taryboje ar studijų programos komitete). Pareigybė turi
   tipus ir jai suteiktas atsakomybes.
4. **Pareigybės laikotarpis** – kas ir kada eina šias pareigas: konkretus žmogus su
   pradžios ir pabaigos datomis.

Kasdieniame administravimo darbe teisės sujungiamos į **atsakomybes**, o atsakomybės suteikiamos
**pareigybėms**. Narys šias teises gauna per savo **pareigybės laikotarpius**. Be šio kelio,
yra bazinė nario prieiga ir tiesiogiai paskyrai suteiktos teisės; jas paaiškina
[Teisės](/pagrindai/teises).

## Pareigybė ir pareigybės laikotarpis {#pareigybe-ir-laikotarpis}

- **Pareigybė** yra nuolatinis įrašas sistemoje. Kai keičiasi koordinatorius ar pirmininkas,
  nauja pareigybė nekuriama – išlieka ta pati pareigybė su savo instituciniais ryšiais, istorija ir
  instituciniu el. pašto adresu.
- **Pareigybės laikotarpis** nurodo, kas ir kada šias pareigas ėjo. Vienas žmogus tose pačiose pareigose
  gali turėti kelis laikotarpius (pvz., po pertraukos), o perrinktam nariui galima pratęsti esamą laikotarpį arba pradėti naują.
- [Pareigybių atnaujinimo vedlys](/organizacija/pareigybiu-atnaujinimas) **nesiunčia kvietimo
  prisijungti ir nesukuria slaptažodžio**. Pridėtas į pareigas narys pats kvietimo negauna.

## Datos ir narystės taisyklės {#datos}

### Abi datos įskaitomos {#iskaitomos-datos}

Pradžios ir pabaigos dienos įskaitomos: pabaigos data yra **paskutinė aktyvi pareigų diena**.
Užbaigus pareigas šiandien, narys lieka aktyvus iki šiandienos pabaigos. Išsamias taisykles ir
pavyzdžius rasi [pareigybių laikotarpių datų aprašyme](/organizacija/pareigybes#laikotarpio-datos).

### Dabartinė narystė ir prieiga prieš pareigų pradžią {#naryste-ir-autorizacija}

**Dabartinis narys** – žmogus, kurio pareigų pradžios diena jau atėjo, o paskutinė pareigų diena dar
nepasibaigė. Pagal dabartinę narystę sudaromi pareigas einančių narių sąrašai.

Jei pareigos prasidės ateityje, žmogus pareigybės atsakomybių prieigą gauna **jau dabar**, kad spėtų
pasiruošti. Tačiau iki pradžios dienos jis nerodomas tarp pareigas einančių narių.

## Dažnai painiojamos sąvokos {#savoku-skirtumai}

Kad administravimas būtų tikslus, svarbu atskirti šias sąvokas. Trumpai: **pareigybė turi
atsakomybes; atsakomybė lemia, ką darai, ką matai platformoje ir kas tave randa.**

| Sąvoka                     | Atsako į klausimą                                                                                                                     | Kur naudojama                                                                          |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| **Pareigybės tipas**       | Kaip pareigybė vadinama ir grupuojama (pvz., _Pirmininkas_, _Kuratorius_)                                                             | Viešuose kontaktuose; tipui galima suteikti atsakomybę                                 |
| **Atsakomybė**             | Ką pareigybė daro (pvz., _Redaguoti vusa.lt padalinio puslapio informaciją_, _Koordinuoti studentų (-čių) atstovus (-es) padalinyje_) | Suteikia teises platformoje; kelios turi sistemos paskirtį                             |
| **Pareigybės laikotarpis** | Kas eina pareigas ir nuo kada iki kada                                                                                                | Nustato, ar žmogus dabar eina pareigas ir kokias teises turi                           |
| **Institucijos kadencija** | Visos institucijos veiklos ciklas (dažniausiai liepos 1 d. – birželio 30 d.)                                                          | Posėdžiams ir protokolams priskirti veiklos laikotarpiui bei pareigybių datoms derinti |
| **Sekretorius**            | Kas tvarko konkrečios institucijos kadencijos posėdžius                                                                               | Gauna posėdžių protokolavimo ir darbotvarkės užduotis                                  |
| **Koordinatorius**         | Žmogus, einantis pareigas su koordinavimo atsakomybe                                                                                  | Padeda atstovams; koordinatorius savaime nėra sekretorius                              |

::: info Paskirtis ir prieiga – skirtingi dalykai
Plati prieiga (pvz., _Vadovauti padaliniui_ ar _Pilnai administruoti ir matyti vusa.lt_) nepadaro nario koordinatoriumi ar registracijų
gavėju. Tai nustato tik [sistemos paskirtį](/pagrindai/atsakomybes#paskirtys) turinti atsakomybė.
:::

## Kur tai tvarkoma {#nuorodos}

- **Padalinių duomenys**: tvarkomi skiltyje [Organizacija → Padaliniai](/organizacija/padaliniai).
- **Padalinių atstovavimo rodikliai**: pateikiami skiltyje [ViSAK → Stebėsena → Padalinių apžvalga](/visak/padaliniai).
- **Pareigybės**: kuriamos ir redaguojamos skiltyje [Organizacija → Pareigybės](/organizacija/pareigybes).
- **Metinis narių keitimas**: atliekamas per [Pareigybių atnaujinimo vedlį](/organizacija/pareigybiu-atnaujinimas).
- **Masinis datų derinimas**: atliekamas per [Organizacija → Pareigybės → Laikotarpių tvarkyklę](/visak/pareigybiu-laikotarpiai).
- **Teisės**: išsamus prieigos modelio paaiškinimas pateiktas skiltyje [Pagrindai → Teisės](/pagrindai/teises).
- **Atsakomybės**: koordinavimo taisyklės aprašytos skiltyje [Pagrindai → Atsakomybės](/pagrindai/atsakomybes).
- **Kadencijos**: institucijų ciklai tvarkomi skiltyje [Sistema → Nustatymai (Kadencijos)](/sistema/nustatymai#kadencijos).
