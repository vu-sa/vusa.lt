---
doc_status: reviewed
last_reviewed: 2026-12-25
title: Rezervacijos
---

# Rezervacijos

Darbo sritis **Rezervacijos** skirta VU SA įrangai ir daiktams skolinti: garso technikai, atributikai,
renginių inventoriui. Kiekvienas padalinys, taip pat VU SA CB ir studentų iniciatyvos, sistemoje
laiko savo **išteklius**. Kiti gali juos rezervuoti vienoje vietoje, nekurdami atskirų užklausų
kiekvienam padaliniui.

Sritį sudaro trys dalys:

- **Rezervacija** – kas, kam ir kuriam laikui skolinasi.
- **Išteklius** – konkretus daiktas su kiekiu ir padaliniu savininku.
- **Kategorija** – išteklių grupavimas.

Kiekvienas rezervacijoje pasirinktas išteklius turi **savo būseną**, todėl vienos rezervacijos
daiktus gali tvirtinti skirtingų padalinių valdytojai.

## Kas mato šią sritį

Rezervuoti gali **kiekvienas** prisijungęs narys, todėl sritis rodoma visiems. Ką joje gali daryti,
lemia tavo atsakomybės.

| Skiltis      | Adresas                        | Bet kuris narys                           | Administruoti padalinio rezervacijas ir resursus, Vadovauti padaliniui, Redaguoti savo iniciatyvų informaciją ir resursus |
| ------------ | ------------------------------ | ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Apžvalga     | `/mano/dashboard/reservations` | Savo rezervacijos                         | Taip pat laukiančios sprendimo                                                                                            |
| Rezervacijos | `/mano/reservations`           | Tik savo rezervacijos                     | Visos jo padalinio išteklių rezervacijos                                                                                  |
| Ištekliai    | `/mano/resources`              | Visų padalinių ištekliai, gali rezervuoti | Taip pat kuria ir redaguoja savo padalinio                                                                                |
| Kategorijos  | `/mano/resourceCategories`     | –                                         | Kuria ir redaguoja                                                                                                        |

Mygtukas **Veiksmai** šioje srityje siūlo veiksmą **Nauja rezervacija**.

## Padalinio išteklių administravimas {#istekliu-administratorius}

Pagrindinė padalinio išteklių atsakomybė – **Administruoti padalinio rezervacijas ir resursus**
(skiriama pareigybės tipui „Administratorius (-ė)“). Tokias pačias padalinio išteklių ir
rezervacijų teises turi ir **Vadovauti padaliniui** bei **Redaguoti savo iniciatyvų informaciją ir
resursus**. Šios atsakomybės galioja tik **savo padalinyje**: MIF administratorius tvarko MIF
daiktus, bet ne FSF.

Turintis šią atsakomybę narys:

- **kuria ir redaguoja** savo padalinio išteklius ir kategorijas;
- **gauna peržiūrą ir pranešimą**, jei jo pareigybė turi rezervacijų administravimo paskirtį tam padaliniui (ją turi **Administruoti padalinio rezervacijas ir resursus**);
- **tvirtina, atmeta, išduoda** ir pažymi **grąžintus** savo padalinio daiktus;
- **mato** visas rezervacijas, kuriose yra jo padalinio daiktų, net jei jas sukūrė kitų padalinių nariai;
- kaip ir visi, gali pats **rezervuoti** bet kurio padalinio daiktus.

### Valdyti VU SA rezervacijos sistemą {#centrinio-biuro}

Atsakomybė **Valdyti VU SA rezervacijos sistemą** (taip pat **Pilnai administruoti ir matyti
vusa.lt**) suteikia tas pačias išteklių ir rezervacijų teises **visuose** padaliniuose bei leidžia
išteklius ištrinti visam laikui. Pranešimų apimtį atskirai nustato rezervacijų administravimo
paskirtis; įprastai ji apima paties CB daiktus. Taip galima padėti bet kuriam padaliniui, bet
nebūti užverstam visos organizacijos užklausomis.

|                                     | Administruoti padalinio rezervacijas ir resursus, Vadovauti padaliniui, Redaguoti savo iniciatyvų informaciją ir resursus | Valdyti VU SA rezervacijos sistemą, Pilnai administruoti ir matyti vusa.lt  |
| ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------- |
| Kuria ir redaguoja išteklius        | Savo padalinio                                                                                                            | Visų padalinių                                                              |
| Ištrina išteklius visam laikui      | –                                                                                                                         | ✓                                                                           |
| Tvirtina, išduoda, pažymi grąžintus | Savo padalinio daiktus                                                                                                    | Bet kurio padalinio daiktus                                                 |
| Gauna peržiūrą ir pranešimą         | **Administruoti padalinio rezervacijas ir resursus** – pagal paskirties apimtį                                            | Tik jei pareigybei papildomai suteikta rezervacijų administravimo paskirtis |
| Mato apžvalgoje „Patvirtink“        | Savo padalinio daiktus                                                                                                    | Visų padalinių daiktus                                                      |

::: tip Kada kreiptis į CB
Jei padalinio administratorius ilgai nesprendžia užklausos (pvz., atostogauja), atsakomybę
**Valdyti VU SA rezervacijos sistemą** turintis narys gali ją patvirtinti ar atmesti vietoje jo.
:::

::: tip Kaip paskirti išteklių administratorių
Pareigybės skirtuke **Atsakomybės** suteik atsakomybę **Administruoti padalinio rezervacijas ir
resursus** (ji turi **Rezervacijų administravimo** paskirtį) ir nurodyk jos padalinio apimtį.
Pasikeitus žmogui, atsakomybė lieka pareigybei, o nebaigtos peržiūros perduodamos dabartiniams jos nariams.
:::

::: info Rezervacijos teikėjas
**Teikėjas** nėra atskira atsakomybė: tai rezervaciją sukūręs arba prie jos pridėtas narys. Jis
gali keisti ir atšaukti savo rezervaciją.
:::

## Apžvalga {#apzvalga}

<ChangelogNote date="2026-12-25" title="Aiškesnė rezervacijų apžvalga">

Rezervacijos sugrupuotos pagal tai, ką reikia padaryti: patvirtinti, išduoti, susigrąžinti ar užbaigti. Eilutėje pirmiausia matyti data ir ištekliai, o vėluojančiomis vadinamos tik tos rezervacijos, kurių ištekliai iš tiesų išduoti.

</ChangelogNote>

<DocScreenshot name="reservations-overview" alt="Rezervacijų apžvalga: skiltys Patvirtink, Išduok ir Susigrąžink, eilutėse – data, ištekliai ir veiksmo mygtukas" caption="Išteklių administratoriaus apžvalga – kiekvienoje eilutėje matyti, ką ir kada reikia padaryti." href="/mano/dashboard/reservations" />

Apžvalgos puslapis (`/mano/dashboard/reservations`) prisitaiko pagal tavo atsakomybes.

**Išteklių administratoriai** mato savo padalinio išteklius, suskirstytus pagal kitą veiksmą:

| Skiltis          | Kas joje                                                           | Data eilutėje |
| ---------------- | ------------------------------------------------------------------ | ------------- |
| **Patvirtink**   | Pateiktos užklausos, kurių laikas dar nepasibaigė                  | Atsiėmimas    |
| **Išduok**       | Patvirtinti, bet dar neatsiimti ištekliai                          | Atsiėmimas    |
| **Susigrąžink**  | Visi išduoti ištekliai, taip pat ir seniai vėluojantys             | Grąžinimas    |
| **Užbaik senas** | Rezervacijos, kurių laikas pasibaigė, bet ištekliai nebuvo išduoti | Pabaiga       |

- Kai bent vienas išteklius vėluoja, **Susigrąžink** rodoma pirma.
- Raudonai pažymėtas vėluojantis grąžinimas, oranžine spalva – atsiėmimas per artimiausias 48 val. arba jau praėjęs.
- Kiekvienas išteklius rodomas tik vienoje skiltyje, o mygtukas taikomas tik eilutėje rodomiems ištekliams. Telefone veiksmai yra meniu **⋯**.
- **Visos** atveria tos pačios skilties rezervacijas sąraše.

**Nariai** mato pradėtą juodraštį (jei yra), aktyvias **Mano rezervacijas** su artimiausiu žingsniu (laukia patvirtinimo, atsiimk ar grąžink), išteklių kategorijas ir trijų žingsnių atmintinę **Kaip veikia rezervacija?**.

## Skyriaus puslapiai

- [Rezervacijos](/rezervacijos/rezervacijos) – krepšelis, pateikimas, būsenos, tvirtinimas, užduotys ir pranešimai.
- [Ištekliai](/rezervacijos/istekliai) – išteklių kūrimas, kiekis ir užimtumas.
- [Kategorijos](/rezervacijos/kategorijos) – išteklių grupavimas.
