---
doc_status: reviewed
title: Atstovai
last_reviewed: 2026-11-13
tests:
  - tests/Feature/Admin/Dashboard/AtstovaiDashboardTest.php
  - tests/Feature/Api/Admin/AtstovavimasApiControllerTest.php
  - tests/Feature/Api/Admin/RepStatisticsTest.php
  - tests/Feature/Api/Admin/RepMetricCadenceTest.php
  - tests/Feature/Admin/Core/RepMetricsTest.php
  - tests/Feature/System/AdminNavigationCatalogTest.php
  - resources/js/Features/Admin/Representatives/__tests__/Representatives.component.test.ts
  - resources/js/Pages/Admin/Dashboard/Components/__tests__/TenantRepMetrics.component.test.ts
  - tests/Browser/VisakOverviewPagesTest.php
---

# Atstovai

**ViSAK → Atstovai** (`/mano/dashboard/atstovavimas/atstovai`) yra studentų atstovų suvestinė
koordinatoriams. Čia pateikiami bendri atstovų skaičiai, prisijungimų aktyvumas ir atstovavimo rodikliai.

<DocScreenshot name="visak-atstovai" alt="Atstovų skaičiai, aktyvumo juosta ir atstovavimo rodikliai" href="/mano/dashboard/atstovavimas/atstovai" />

<ChangelogNote date="2026-12-03" title="Bendra atstovų suvestinė">

Viename puslapyje pateikiami atstovų skaičiai, aktyvumas ir kadencijų rodiklių palyginimas.

</ChangelogNote>

## Kaip tai veikia

### Kurie atstovai rodomi {#kurie-atstovai}

Atstovas – narys, kurio dabartinės ar būsimos pareigos turi studentų atstovo atsakomybę. Puslapyje
rodomi:

- pasirinktų padalinių atstovai tose institucijose, kurios skaičiuojamos rodikliuose (pagal
  nutylėjimą – VU organai, žr. [Kurios institucijos skaičiuojamos](/visak/padaliniai#skaiciuojamos-institucijos));
- atstovai institucijų, už kurias esi atsakingas kaip studentų atstovų koordinatorius – jie rodomi visada.

Padalinius galima pasirinkti viršuje, jei matai daugiau nei vieno padalinio rodiklius. Pasirinkimas
taikomas visam puslapiui.

<span id="visi-atstovai"></span>

### Skaičiai ir aktyvumas {#aktyvumas}

Viršuje rodoma, kiek yra atstovų, kiek jų reikia dėmesio ir kiek pareigas pradės vėliau. Dėmesio
reikia, jei dabartinis atstovas dar neprisijungė, neprisijungė daugiau nei 30 dienų arba jo
institucija vėluoja fiksuoti veiklą.

**Aktyvumo** juosta parodo, kada dabartiniai atstovai paskutinį kartą naudojosi Mano VU SA: per 7
dienas, per 30 dienų, seniau ar niekada. Po juosta nurodoma, kiek atstovų per pastarąsias 90 dienų
patys užfiksavo bent vieną savo institucijos posėdį.

### Atstovavimo rodikliai {#atstovavimo-rodikliai}

Rodomi trys pasirinktų padalinių rodikliai:

| Rodiklis | Kas skaičiuojama |
|---|---|
| Posėdis užfiksuotas per 7 d. | Jau įvykusių, sistemoje užregistruotų posėdžių dalis, kurių įrašas sukurtas iki posėdžio arba per 7 dienas po jo pradžios. Darbotvarkės užpildymas šiuo rodikliu nematuojamas. Neužregistruotų posėdžių sistema nežino. |
| Užpildyti darbotvarkės klausimai | Nurodytas klausimo tipas; balsavimo klausimui užpildytas pagrindinis balsavimas, o jei jo nėra – visi balsavimai. VU valdymo organuose taip pat būtinas studentų atstovo balsas ir naudos studentams įvertinimas. Nebalsuojamiems klausimams balsų nereikia. |
| Įvykdytos užduotys | Laikotarpiu sukurtų institucijos ar posėdžio užduočių dalis, kurios dabar įvykdytos. Asmeninės ir rezervacijų užduotys neįtraukiamos. |

**Dabartinė kadencija** matuojama nuo bendros organizacijos kadencijos pradžios iki šiandien. **Palyginimo kadencija** matuojama visa, nuo pradžios iki pabaigos imtinai. Lentelės antraštėse pateikiami trumpi kadencijų metai (pvz., „2026–27“), o tikslios datos ir skaičiavimo taisyklės – išskleidus **Kaip skaičiuojama**. Prie procentų pateikiami skaitiklis ir vardiklis. Bendri kelių padalinių procentai skaičiuojami iš unikalių įrašų, ne vidurkinant padalinių procentus.

Numatytoji palyginimo kadencija – ankstesnė baigta bendra kadencija. Sistemos nustatymus tvarkantis administratorius ją gali pakeisti [atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas). Institucijų kadencijų išimtys šio bendro palyginimo nekeičia. Jei kadencijos nėra arba pasirinkta kadencija pašalinta, palyginimas neparenkamas tyliai; rodoma trūkstamo laikotarpio žinutė. Kai nėra ką skaičiuoti, procento vietoje rodoma „—“.

Tai **retrospektyvus** skaičiavimas pagal dabar išlikusius įrašus, ne tiksli anksčiau matyto ekrano kopija. Vėliau įvestas posėdis įtraukiamas į jo datos kadenciją; vėliau užpildytas darbotvarkės klausimas ar atlikta užduotis gali pakeisti ankstesnės kadencijos skaičius. Dabartinė kadencija dar nesibaigusi, todėl jos imtis ir metų dalis skiriasi nuo visos palyginimo kadencijos.

<DocScreenshot name="visak-atstovu-rodikliai" alt="Pasirinktų padalinių dabartinės ir palyginimo kadencijų rodikliai" />

### Atstovo puslapis {#atstovo-puslapis}

Atstovo įraše matyti, nuo kada jis eina pareigas, kada prisijungė, kiek posėdžių užfiksavo pats ir kiek turi atvirų užduočių.
Jei atstovui reikia dėmesio dėl prisijungimo ar institucijos veiklos, priežastis rodoma po faktais.
Žingsnių pažanga rodoma skirtuke **Mokymosi kelias**.

- **Apžvalga** – atstovo institucijos su jų būsena, paskutiniu ir kitu posėdžiu.
- **Mokymosi kelias** – atstovo kelias taip, kaip jį mato jis pats, tik be galimybės žymėti. Šis
  skirtukas rodomas tik atstovo koordinatoriui.

**Parašyti** atveria laišką atstovui, o **⋯** – nario puslapį, jei turi teisę jį matyti.

<DocScreenshot name="visak-atstovas" alt="Atstovo puslapis: faktai, dėmesio priežastis ir institucijos su būsenomis" />

## Kas ką gali {#teises}

Padalinio skaitymo teisė leidžia matyti savo padalinio suvestinę, o visuotinė skaitymo teisė – visų
padalinių suvestinę. Už konkrečias institucijas atsakingam koordinatoriui įtraukiami jo koordinuojami
atstovai. Puslapis pranešimų nesiunčia.
