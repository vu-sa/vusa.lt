---
doc_status: reviewed
last_reviewed: 2026-11-29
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
lemia tai, ar esi išteklių administratorius.

| Skiltis | Adresas | Narys | Išteklių administratorius |
|---|---|---|---|
| Apžvalga | `/mano/dashboard/reservations` | Savo rezervacijos | Taip pat laukiančios sprendimo |
| Rezervacijos | `/mano/reservations` | Tik savo rezervacijos | Visos jo padalinio išteklių rezervacijos |
| Ištekliai | `/mano/resources` | Visų padalinių ištekliai, gali rezervuoti | Taip pat kuria ir redaguoja savo padalinio |
| Kategorijos | `/mano/resourceCategories` | – | Kuria ir redaguoja |

Mygtukas **Veiksmai** šioje srityje siūlo veiksmą **Nauja rezervacija**.

## Išteklių administratorius {#istekliu-administratorius}

Visa sritis sukasi apie vieną rolę – **Išteklių administratorius**. Ją paprastai turi padalinio
**pirmininko** ir **administratoriaus** pareigybės. Rolė galioja tik **savo padalinyje**: MIF
administratorius tvarko MIF daiktus, bet ne FSF.

Išteklių administratorius:

- **kuria ir redaguoja** savo padalinio išteklius ir kategorijas;
- **gauna peržiūrą ir pranešimą**, jei jo pareigybė turi rezervacijų administravimo paskirtį tam padaliniui;
- **tvirtina, atmeta, išduoda** ir pažymi **grąžintus** savo padalinio daiktus;
- **mato** visas rezervacijas, kuriose yra jo padalinio daiktų, net jei jas sukūrė kitų padalinių nariai;
- kaip ir visi, gali pats **rezervuoti** bet kurio padalinio daiktus.

### Centrinio biuro išteklių administratorius {#centrinio-biuro}

Centrinio biuro išteklių administratorius (VU SA CB) gali tas pačias teises naudoti **visuose**
padaliniuose. Pranešimų apimtį atskirai nustato rezervacijų administravimo paskirtis;
įprastai ji apima paties CB daiktus. Taip jis gali padėti bet
kuriam padaliniui, bet nėra užverčiamas visos organizacijos užklausomis.

| | Išteklių administratorius | Centrinio biuro išteklių administratorius |
|---|---|---|
| Kuria ir redaguoja išteklius | Savo padalinio | Visų padalinių |
| Tvirtina, išduoda, pažymi grąžintus | Savo padalinio daiktus | Bet kurio padalinio daiktus |
| Gauna peržiūrą ir pranešimą | Pagal rezervacijų administravimo paskirties apimtį | Pagal paskirties apimtį, įprastai apie CB daiktus |
| Mato apžvalgoje „Laukia tavo sprendimo“ | Savo padalinio daiktus | Visų padalinių daiktus |

::: tip Kada kreiptis į CB
Jei padalinio administratorius ilgai nesprendžia užklausos (pvz., atostogauja), CB išteklių
administratorius gali ją patvirtinti ar atmesti vietoje jo.
:::

::: tip Kaip paskirti išteklių administratorių
Pareigybės skirtuke **Atsakomybės** suteik išteklių administravimo teises ir atsakomybę, kuri
atlieka **Rezervacijų administravimo** paskirtį. Nurodyk jos padalinio apimtį. Pasikeitus žmogui,
atsakomybė lieka pareigybei, o nebaigtos peržiūros perduodamos dabartiniams jos nariams.
:::

::: info Rezervacijos teikėjas
Antra šiame skyriuje minima rolė nėra sistemos rolė: **teikėjas** yra rezervaciją sukūręs arba
prie jos pridėtas narys. Jis gali keisti ir atšaukti savo rezervaciją.
:::

## Apžvalga {#apzvalga}

<ChangelogNote date="2026-12-01" title="Atnaujinta rezervacijų apžvalga">

Išteklių administratoriams apžvalgoje rodomos darbų eilės pagal skubumą (artėjančios ir nesenos rezervacijos viršuje, senesnės nei 14 d. – atskirtoje skiltyje **Reikia sutvarkyti**). Nariams rodomas pradėtas juodraštis, aktyvios rezervacijos, išteklių kategorijos ir trumpa rezervacijos eiga.

</ChangelogNote>

<DocScreenshot name="reservations-overview" alt="Rezervacijų apžvalga: skaičiai, tavo rezervacijos ir laukiančios tavo sprendimo" caption="Išteklių administratoriaus apžvalga – laukiančias užklausas galima patvirtinti iš karto." href="/mano/dashboard/reservations" />

Apžvalgos puslapis (`/mano/dashboard/reservations`) prisitaiko pagal tavo rolę:

- **Išteklių administratoriams** viršuje rodomi suvestinės skaičiai (**Laukia sprendimo**, **Paruošta išdavimui**, **Šiuo metu išduota**, **Vėluoja grąžinti**) ir suskirstytos darbo eilės su greitaisiais veiksmais:
  - **Vėluoja grąžinti** – per pastarąsias 14 dienų pasibaigusios, bet dar neuždarytos rezervacijos;
  - **Laukia tavo sprendimo** – pateiktos užklausos, kurių terminas dar nepasibaigė (prasidedančios per 48 val. pažymėtos „Prasideda greitai“);
  - **Išdavimas ir paskolinta įranga** – paruošti atsiėmimui ir šiuo metu išduoti daiktai;
  - **Reikia sutvarkyti** – rezervacijos, pasibaigusios daugiau nei prieš 14 dienų, kad seni neuždaryti įrašai neužgožtų aktualių darbų; jas galima užbaigti vienu paspaudimu (**Užbaigti**).
  Kiekvienas daiktas rodomas tik vienoje eilėje, o eilės veiksmai taikomi tik joje rodomiems daiktams. Skaičius ir nuoroda **Visos** atveria tą patį sąrašą, kurį galima filtruoti pagal **Neužbaigtos pagal terminą**.
- **Nariams** rodomas pradėtas rezervacijos juodraštis (jei yra), aktyvios **Mano rezervacijos**, skyrius **Ką gali pasiskolinti?** su išteklių kategorijomis ir trijų žingsnių atmintinė **Kaip veikia rezervacija?**.

Vėluojanti rezervacija yra ta, kurios numatytas pabaigos laikas praėjo, o bent vienas išteklius vis
dar yra būsenos „pateikta“, „rezervuota“ arba „paskolinta“.

## Skyriaus puslapiai

- [Rezervacijos](/rezervacijos/rezervacijos) – krepšelis, pateikimas, būsenos, tvirtinimas, užduotys ir pranešimai.
- [Ištekliai](/rezervacijos/istekliai) – išteklių kūrimas, kiekis ir užimtumas.
- [Kategorijos](/rezervacijos/kategorijos) – išteklių grupavimas.
