---
doc_status: reviewed
title: ViSAK
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Core/CoordinatorOnRepScreensTest.php
  - tests/Feature/Responsibilities/ResponsibilityResolverTest.php
  - tests/Feature/Institutions/InstitutionScopeTest.php
  - tests/Feature/Notifications/MailTemplateRenderTest.php
  - tests/Feature/System/AdminNavigationCatalogTest.php
---

# ViSAK

**ViSAK** – studentų atstovavimo darbo sritis: posėdžiai, institucijos, darbotvarkės, problemos ir
dokumentai. Čia studentų atstovai fiksuoja, kas vyksta institucijose, kuriose jie atstovauja
studentams, o koordinatoriai seka, kaip sekasi jų padaliniui.

<DocScreenshot name="visak-overview" alt="ViSAK apžvalga: institucijų būklė, artimiausi posėdžiai ir posėdžių laiko juosta" caption="ViSAK apžvalga: tavo institucijos, artimiausi posėdžiai ir laiko juosta." href="/mano/dashboard/atstovavimas" />

## Pagrindinės sąvokos {#savokos}

### Institucijos rūšis {#institucijos-rusis}

Kiekviena institucija priklauso vienai iš keturių rūšių. Rūšis nustatoma institucijos
[tipe](/sistema/tipai) (laukas **Valdysenos sritis**) ir paveldima iš aukštesnio tipo:

| Rūšis                    | Pavyzdžiai                                             | Kas joje veikia                   |
| ------------------------ | ------------------------------------------------------ | --------------------------------- |
| **VU organas**           | Senatas, fakulteto taryba, studijų programos komitetas | VU SA deleguoti studentų atstovai |
| **VU SA darinys**        | Parlamentas, taryba, valdybos, padaliniai, PKP         | Pati VU SA                        |
| **Nacionalinis organas** | Nacionalinės institucijos                              | VU SA deleguoti atstovai          |
| **Tarptautinis organas** | Tarptautinės institucijos                              | VU SA deleguoti atstovai          |

Jei nei tipas, nei aukštesni tipai rūšies nenurodo, institucija laikoma **VU organu**. Jei
institucija turi kelis tipus ir bent vienas jų – išorinis organas, ji laikoma išorine.

### Koordinatorius {#koordinatorius}

**Koordinatorius** – žmogus, į kurį padalinio studentų atstovai kreipiasi, kai reikia pagalbos
atstovaujant. Koordinatorius priskiriamas tik **VU organams**: VU SA darinių, nacionalinių ir
tarptautinių organų atstovams koordinatorius nerodomas.

- Koordinatoriumi laikomas žmogus, einantis pareigybę su [studentų atstovų koordinavimo
  atsakomybe](/pagrindai/atsakomybes). Atsakomybė gali būti skirta konkrečiam VU organui, jo
  tipui arba visam padaliniui. Jei tokios pareigybės dabar niekas neina, koordinatorius nerodomas.
- Atstovas mato savo koordinatorių [Apžvalgoje](/visak/apzvalga#tavo-koordinatorius) ir pradžios
  puslapyje. Jei jo VU organai yra keliuose padaliniuose, Apžvalgoje rodomas kiekvieno padalinio
  koordinatorius ir kurias institucijas jis kuruoja.
- Laiškas koordinatoriui rašomas jo pareigybės el. paštu, todėl pasikeitus žmogui adresas lieka
  tas pats. Tuo pačiu adresu pasirašomi ir sistemos laiškai apie VU organus.
- Koordinatorius sau pačiam nerodomas. Apie VU SA darinių posėdžius padalinio koordinatorius
  pranešimų negauna.

::: info Koordinatorius ir sekretorius – ne tas pats
**Sekretorius** paskiriamas konkrečios institucijos kadencijai ir tvarko jos posėdžius: jam tenka
posėdžių užduotys. **Koordinatorius** padeda visiems padalinio atstovams, bet jų užduočių negauna.
:::

### Problema {#problema}

**Problema** – studentams aktualus trukdis, užregistruotas bendroje visų padalinių žinių bazėje. Ją
galima susieti su institucijomis ir darbotvarkės klausimais, kuriuose ji svarstyta, o išsprendus –
aprašyti sprendimą. Plačiau – [Problemos](/visak/problemos).

## Kas mato šią sritį

Sritis rodoma, jei matai bent vieną jos skiltį. Abi apžvalgos atsiveria **visiems** nariams, o
kitos skiltys – pagal atsakomybę.

| Skiltis                | Adresas                                   | Kas mato                                                                                                                                                                                                                                    |
| ---------------------- | ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Apžvalga               | `/mano/dashboard/atstovavimas`            | Visi – savo institucijas                                                                                                                                                                                                                    |
| Padalinių apžvalga     | `/mano/dashboard/atstovavimas/padaliniai` | Visi – laiko juostą; rodiklius – tik savo padalinių                                                                                                                                                                                         |
| Padalinių užduotys     | `/mano/tasks/summary`                     | Turintys užduočių peržiūros teisę (**Vadovauti padaliniui**, **Koordinuoti studentų (-čių) atstovus (-es) padalinyje**, **Matyti visas VU SA atstovavimo veiklas**, **Revizuoti VU SA veiklą**, **Pilnai administruoti ir matyti vusa.lt**) |
| Institucijos           | `/mano/institutions`                      | Visi – aktyvių institucijų viešą pusę; visą – pagal atsakomybę                                                                                                                                                                              |
| Posėdžiai              | `/mano/meetings`                          | Visi – viešus ir savo institucijų posėdžius; kitus – pagal atsakomybę                                                                                                                                                                       |
| Darbotvarkės klausimai | `/mano/agendaItems`                       | Kaip posėdžius                                                                                                                                                                                                                              |
| Dokumentai             | `/mano/documents`                         | Visi – paskelbtus dokumentus; laukiančius ir paslėptus – dokumentus tvarkantys                                                                                                                                                              |
| Problemos              | `/mano/problems`                          | Visi                                                                                                                                                                                                                                        |
| Institucijų grafas     | `/mano/institutionGraph`                  | Turintys teisę matyti padalinio institucijas                                                                                                                                                                                                |
| Problemų kategorijos   | `/mano/problemCategories`                 | **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius                                                                                                                                                                         |
| Tikslai _(bandomoji)_  | `/mano/goals`                             | Tik bandomųjų padalinių nariai                                                                                                                                                                                                              |

Mygtukas **Veiksmai** šioje srityje siūlo: **Fiksuoti posėdį**, **Posėdžio nebuvo**, **Užbaigti
posėdį** (reikia teisės kurti posėdžius) ir **Nauja problema** (reikia teisės kurti problemas).

## Skyriaus puslapiai

- [Apžvalga](/visak/apzvalga) – tavo institucijos, jų būsenos, artimiausi posėdžiai ir koordinatorius.
- [Padaliniai](/visak/padaliniai) – padalinio rodikliai, atstovų aktyvumas ir posėdžių laiko juosta.
- [Užduotys](/visak/uzduociu-suvestine) – visų padalinio atstovų užduotys.
- [Posėdžiai](/visak/posedziai), [Darbotvarkės klausimai](/visak/darbotvarkes-klausimai),
  [Institucijos](/visak/institucijos), [Problemos](/visak/problemos), [Dokumentai](/visak/dokumentai).
- [Tikslai](/visak/tikslai) – _bandomoji funkcija_: padalinio kadencijos tikslai ir kas jiems padaryta.
