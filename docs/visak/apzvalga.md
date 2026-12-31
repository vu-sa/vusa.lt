---
doc_status: reviewed
title: Apžvalga
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Dashboard/AtstovavimasDashboardTest.php
  - tests/Feature/Admin/Core/CoordinatorOnRepScreensTest.php
  - tests/Feature/Admin/Core/AtstovavimasSettingsTest.php
  - tests/Feature/Responsibilities/ResponsibilityResolverTest.php
  - tests/Feature/InstitutionSubscriptionTest.php
  - tests/Unit/Services/InstitutionActivityStatusServiceTest.php
  - tests/Feature/Api/Admin/AtstovavimasApiControllerTest.php
  - tests/Unit/Enums/InstitutionActivityStatusTest.php
  - tests/Unit/Services/AcademicCalendarServiceTest.php
  - tests/Unit/Services/MeetingCompletionServiceTest.php
  - resources/js/Pages/Admin/Dashboard/__tests__/ShowAtstovavimas.component.test.ts
  - resources/js/Components/Home/__tests__/HomeSections.component.test.ts
  - resources/js/Pages/Admin/Dashboard/Composables/__tests__/useTimelineFilters.test.ts
  - resources/js/Pages/Admin/Dashboard/Composables/__tests__/useAtstovavimasData.test.ts
  - resources/js/Pages/Admin/Dashboard/Components/__tests__/TenantScopeSelector.component.test.ts
  - resources/js/Pages/Admin/Dashboard/Components/__tests__/UserTimelineSection.component.test.ts
  - resources/js/Pages/Admin/Dashboard/utils/__tests__/ganttHelpers.test.ts
  - tests/Browser/VisakOverviewPagesTest.php
  - tests/Browser/GanttDateStackingTest.php
---

# Apžvalga

**ViSAK → Apžvalga** (`/mano/dashboard/atstovavimas`) yra studento atstovo darbo pradžia. Ji
atsako į klausimą: _kurioms mano institucijoms reikia dėmesio ir kada kitas posėdis?_ Puslapis
**asmeninis**: kiekvienas mato savo institucijas, savo posėdžius ir savo užduotis, nepriklausomai
nuo atsakomybių. Viso padalinio vaizdas yra [Padalinių apžvalgoje](/visak/padaliniai).

<DocScreenshot name="visak-overview-annotated" alt="ViSAK apžvalga su pažymėtomis dalimis: tavo institucijos, artimiausi posėdžiai, tavo koordinatorius ir posėdžių laiko juosta" caption="(1) Tavo institucijos, (2) Artimiausi posėdžiai, (3) Tavo koordinatorius, (4) Posėdžių laiko juosta." href="/mano/dashboard/atstovavimas" />

## Kaip tai veikia

<ChangelogNote date="2026-10-02" title="Tavo institucijos ir padalinių rodikliai atskirti">

Ši apžvalga skirta tavo institucijoms ir toms, kurių sekretorius esi. Viso padalinio rodikliai bei laiko juosta pateikiami skiltyje **Padaliniai**; apžvalgoje seno „Mano institucijos / Padalinys“ jungiklio nėra.

</ChangelogNote>

**Tavo institucijos** yra institucijos, kuriose eini pareigas, ir institucijos, kurių
**sekretorius** esi, nors nesi jų narys. Pastarosios pažymėtos ženklu **Sekretorius**. Viso padalinio
rodikliai yra [Padalinių apžvalgoje](/visak/padaliniai). Institucijoms,
kurių organo rūšis pažymėta [atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas) (pagal
nutylėjimą – VU organai), rodoma **veiklos būsena**, kuri parodo, ar apie jų veiklą laiku pranešama.
Kitiems organams (pvz., VU SA organams) atskaitomybės būsenos sąrašuose nerodomos – jų paskutinio ar
suplanuoto posėdžio data matoma pačiame [institucijos puslapyje](/visak/institucijos#bukles-kortele).

### Institucijos būsena {#busenos}

[Periodiškumas](/visak/institucijos#periodiskumas) nustato, kas kiek dienų tikimasi posėdžio ar
pranešimo apie veiklą.

Būsena nustatoma taip (tikrinama iš eilės, galioja pirmoji tinkanti):

| Būsena                            | Kada                                                                                                           |
| --------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| **Suplanuotas posėdis**           | Institucija turi būsimą posėdį                                                                                 |
| **Apie veiklą pranešta**          | Šiandien galioja pranešimas apie veiklą (pvz., kad posėdžių nebus per sesiją)                                  |
| **Aktyvi**                        | Nuo paskutinio posėdžio praėjo mažiau nei 80 % periodiškumo                                                    |
| **Artėja terminas**               | Nuo paskutinio posėdžio praėjo bent 80 %, bet ne daugiau nei visas periodiškumas                               |
| **Pranešimo laikotarpis baigėsi** | Posėdis jau per senas arba jo nėra, o nuo dienos po pranešimo pabaigos praėjo ne daugiau nei pusė periodiškumo |
| **Vėluoja**                       | Yra ankstesnių posėdžių ar pasibaigusių pranešimų, bet nei posėdis, nei pranešimas jau nepadengia šiandienos   |
| **Nėra veiklos**                  | Institucija neturi nė vieno praėjusio posėdžio ar pasibaigusio pranešimo                                       |

Dar galiojantis posėdžio terminas turi pirmenybę prieš pasibaigusį pranešimą. Pasibaigęs
pranešimas nesuteikia būklės **Aktyvi**: jo laikotarpis yra pusė periodiškumo, suapvalinta į didesnę
pusę. Dienos skaičiuojamos nuo kitos dienos po pabaigos. Esant 30 dienų periodiškumui, 15-ą
skaičiuojamą dieną dar rodoma **Pranešimo laikotarpis baigėsi**, 16-ą – **Vėluoja**.

Institucijos, kurių **pranešimo laikotarpis baigėsi**, skaičiuojamos atskirai: jos nei tvarkingos, nei
reikalauja dėmesio. Koordinatorius jau gali siųsti **Ar vyko posėdis?**, o automatinis klausimas laukia,
kol institucija vėluos.

Dienos skaičiuojamos **be akademinių atostogų**: liepos 1 – rugpjūčio 31 d., gruodžio 24 – sausio 1 d.,
nuo paskutinio sausio pirmadienio iki vasario 4 d. ir Velykų atostogų (savaitė prieš Velykas ir dvi
dienos po jų). Todėl po vasaros institucija iš karto „nevėluoja“.

**Dėmesio reikia** institucijoms, kurių būsena yra **Vėluoja**, **Nėra veiklos** arba **Artėja
terminas**. Jos rikiuojamos būtent tokia tvarka.

## Veiksmai

<span id="skaiciai"></span>

### Tavo institucijos

<DocScreenshot name="visak-overview-institutions" narrow alt="Skiltis „Tavo institucijos“ su institucijų būsenomis ir mygtuku „Ar vyko posėdis?“" caption="Iki trijų svarbiausių tavo institucijų ir nuoroda „Visos institucijos“." />

Čia visada rodomos iki **trijų** tavo institucijų, surikiuotų pagal svarbą: pirmiausia atskaitomos
institucijos, kurioms reikia dėmesio (**Vėluoja**, **Nėra veiklos**, **Artėja terminas**), tada kitos
atskaitomos institucijos ir galiausiai institucijos, kurių posėdžių periodiškumas nestebimas (be veiklos
būsenos žymos). Jų posėdžius vis tiek galima fiksuoti ViSAK – tik jiems nekuriamos užduotys ir
nesiunčiami priminimai. Skiltyje rodomos institucijos, kuriose pareigas eini jau dabar (prasidėjusio
laikotarpio), ir tos, kurių sekretorius esi šią kadenciją; būsimų pareigų institucijos matomos laiko
juostoje. Mygtukas **Ar vyko posėdis?** rodomas prie institucijų, kuriose gali užregistruoti posėdį ar
pranešti, kad jo nebuvo, o skilties antraštėje – nuoroda **Visos institucijos**, kuri atveria
[institucijų sąrašą](/visak/institucijos#sarasas), jau išfiltruotą pagal tavo institucijas visuose
padaliniuose. Skiltis suskleidžiama tik tada, kai pasirinktuose padaliniuose neturi nė vienos
priskirtos institucijos.

<ChangelogNote date="2026-12-03" title="Tavo institucijos apžvalgoje rodomos visada">

Apžvalga nebepaslepia tvarkingų ar neatskaitomų tavo institucijų: rodomos iki trijų svarbiausių, o
**Visos institucijos** atveria tavo institucijų sąrašą.

</ChangelogNote>

### Artimiausi posėdžiai

<DocScreenshot name="visak-overview-meetings" narrow alt="Skiltis „Artimiausi posėdžiai“ su artėjančiais posėdžiais ir nuoroda „Rodyti visus“" caption="Artimiausi tavo ir sekamų institucijų posėdžiai." />

Tavo institucijų ir sekamų institucijų posėdžiai **nuo šiandienos pradžios
iki dviejų mėnesių į priekį**, artimiausi pirmiausia. Rodomi trys, o kitus atveria **Rodyti visus**.
Sekamos institucijos posėdis pažymėtas **Seki**.

### Tavo koordinatorius {#tavo-koordinatorius}

<DocScreenshot name="visak-overview-coordinator" narrow alt="Skiltis „Tavo koordinatorius“ su koordinatoriaus kontaktais ir mygtuku parašyti laišką" caption="Koordinatorius rodomas, jei eini pareigas bent viename VU organe." />

Čia rodomas tavo [koordinatorius](/visak/#koordinatorius) ir mygtukas parašyti jam laišką. Jis
rodomas tik jei eini pareigas bent viename **VU organe**. Jei tavo VU organai yra keliuose
padaliniuose, rodomas kiekvieno padalinio koordinatorius ir kurias tavo institucijas jis kuruoja
(VU SA dariniai į šį sąrašą neįtraukiami). Laiškas rašomas koordinatoriaus pareigybės el. paštu, o
jei jos nėra – jo paties el. paštu. Jei institucijai nėra dabar pareigas einančio [atsakingo
koordinatoriaus](/pagrindai/atsakomybes), kortelė nerodoma. Pats sau
koordinatoriumi niekas nerodomas.

### Posėdžių laiko juosta

<DocScreenshot name="visak-overview-timeline" alt="Tavo institucijų posėdžių laiko juosta su filtrais, grupavimu ir posėdžių taškais" caption="Posėdžių laiko juosta didesniame ekrane; telefone siūloma nuoroda į posėdžių sąrašą." />

Didesniame ekrane rodoma tavo institucijų posėdžių laiko juosta. Telefone vietoj jos siūloma nuoroda
į posėdžių sąrašą. **Filtruose** galima, pavyzdžiui, parodyti **susijusias institucijas**.
Susijusios institucijos, kurių duomenų negalima matyti, rodomos be darbotvarkių. Neatskaitomų organų
institucijos rodomos laiko juostoje su visais savo posėdžiais, bet be periodiškumo juostelių aplink
posėdžius. Institucijas galima
rikiuoti (pvz., pagal paskutinę veiklą) ir grupuoti pagal padalinius, tipus ar artimiausią posėdį, o tau išsiųstos neatsakytos užklausos atstovams pažymimos
laiko juostoje – kaip ir [padalinių laiko juostoje](/visak/padaliniai#posedziu-laiko-juosta). Laiko
juostą galima atidaryti per visą ekraną.

### Sekamos institucijos

Institucijos, kurias seki (sekti galima institucijų sąraše arba institucijos puslapyje), su veiklos būsena atskaitomoms institucijoms ir nuoroda į visų sekamų sąrašą.

### Viskas tvarkoje

Tuščios skiltys (pvz., jokia institucija nereikalauja dėmesio) neužima vietos. Jos surašomos
puslapio apačioje po vieną eilutę.

### Padalinių pasirinkimas

Jei tavo institucijos yra keliuose padaliniuose, viršuje galima pasirinkti, kurių padalinių
institucijas rodyti. Bent vienas padalinys lieka pasirinktas. Pasirinkimas įsimenamas.

::: tip Pirmas apsilankymas
Pirmą kartą atsidarius puslapį, trumpas turas parodo pagrindines jo dalis.
:::

## Kas ką gali {#teises}

Apžvalgą atidaryti gali **kiekvienas** prisijungęs narys. Rodomą informaciją lemia ne atsakomybė, o tai, kokias
pareigas eini:

|                                 | Studentų atstovas             | Koordinatorius               | Narys be institucijų |
| ------------------------------- | ----------------------------- | ---------------------------- | -------------------- |
| Tavo institucijos ir jų būsenos | Savo institucijų              | Savo institucijų             | Tuščia               |
| Artimiausi posėdžiai            | Savo ir sekamų institucijų    | Savo ir sekamų institucijų   | Tik sekamų           |
| Tavo koordinatorius             | Savo padalinio koordinatorius | Kiti koordinatoriai, jei yra | –                    |

Viso padalinio duomenys (visų institucijų būsenos, atstovų aktyvumas) yra
[Padalinių apžvalgoje](/visak/padaliniai).

### Periodiškumo ir pranešimo pavyzdys {#periodiskumo-ir-pranesimo-pavyzdys}

Periodiškumo laiką stabdo tik akademinės atostogos. Pranešimas apie tai, kad posėdžio nebus, dengia jo nurodytą laikotarpį, o jam pasibaigus suteikiamas atskiras pusės periodiškumo laikotarpis. Posėdžio laikas dėl pranešimo nesustabdomas ir nepradedamas iš naujo.

Pavyzdžiui, po spalio 1 d. posėdžio, kai periodiškumas 30 dienų, veiklos tikimasi lapkričio 1 d. Jei pranešta, kad iki spalio 30 d. posėdžio nebus, pusės periodiškumo laikotarpis galioja iki lapkričio 14 d. imtinai; nuo lapkričio 15 d. institucija vėluoja. Pavyzdyje nėra atostogų. Šio papildomo laikotarpio dienomis automatinis priminimas nesiunčiamas.
