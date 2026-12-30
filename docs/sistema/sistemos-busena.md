---
doc_status: reviewed
title: Sistemos būsena
last_reviewed: 2026-12-27
tests:
  - tests/Feature/System/SystemStatusTest.php
  - tests/Unit/Services/SystemMonitorServiceTest.php
  - tests/Feature/Services/KeyExpiryServiceTest.php
  - tests/Feature/Notifications/SendKeyExpiryRemindersCommandTest.php
  - tests/Feature/Admin/ListMetricTest.php
  - tests/Feature/SystemMonitorStatusTest.php
  - tests/Feature/System/HealthUpTest.php
  - tests/Feature/System/RecordTaskRunsTest.php
  - resources/js/Pages/Admin/__tests__/SystemStatus.component.test.ts
---

# Sistemos būsena

Skiltis **Sistemos būsena** (`/mano/system-status`) skirta platformos techninių paslaugų ir integracijų veikimo būklei stebėti, prisijungimų statistikai peržiūrėti ir priežiūros veiksmams vykdyti.

<DocScreenshot name="sistema-status" alt="Sistemos būsena: paslaugų patikros, priežiūros veiksmai ir prisijungimų statistika" caption="Sistemos būsenos puslapis su paslaugų patikromis ir priežiūros veiksmais." href="/mano/system-status" />

## Rekomendacijos {#rekomendacijos}

::: tip
- Priežiūros veiksmus, kurie gali laikinai sulėtinti sistemą ar išvalyti talpyklą, rekomenduojama vykdyti tik esant būtinybei arba ne piko metu.
- Jei paslauga rodo būseną „Neveikia“, pirmiausia verta paspausti **Atnaujinti** ir patikrinti, ar tai nebuvo trumpalaikis tinklo trukdis.
:::

## Kaip tai veikia

Puslapyje pateikiama penkių rūšių informacija: paslaugų sveikatos patikros, nepavykę fono darbai, priežiūros veiksmai, prisijungimų pagal įrenginius ir sąrašų naudojimo statistika.

### Paslaugų stebėsena

Atvėrus puslapį arba paspaudus **Atnaujinti**, pateikiamas pagrindinių komponentų būsenos pjūvis. Paslaugų patikros atnaujinamos rankiniu būdu:

- **Redis** – greitoji atmintis ir sesijų saugykla;
- **Duomenų bazė** – ryšys su MySQL duomenų baze ir lentelių būklė. Jei patikra nepavyksta, rodoma trumpa klaidos žinutė;
- **Talpykla** – programos duomenų talpykla;
- **Typesense** – greitosios paieškos variklis;
- **Planuoklė** – periodinių fono užduočių planuoklė;
- **Užduočių eilė** – ar foninės užduotys (laiškai, sinchronizacijos) iš tikrųjų vykdomos;
- **Ilgų užduočių eilė** – ar vykdomos ilgai trunkančios užduotys: SharePoint, konferencijų ir dokumentų teksto apdorojimas;
- **Fono darbai** – ar pavyko naujausi suplanuoti ir foniniai darbai, kiek užduočių nepavyko ir kada padaryta paskutinė duomenų bazės kopija;
- **Reverb** – tiesioginių atnaujinimų (pranešimų realiuoju laiku) serveris;
- **Laiškų eilė** – laukiančių išsiųsti pranešimų santraukų eilė;
- **El. paštas** – SMTP pašto siuntimo integracija;
- **Konferencijos (Mailman)** – ar veikia ryšys su `konf.vusa.lt` Mailman ir jo archyvu, kiek konferencijų valdoma automatiškai ir ar kurios nors sinchronizacija nepavyko ar laukia peržiūros (žr. [Konferencijos](/organizacija/konferencijos)). Kur Mailman neįjungtas, rodoma „Išjungta“;
- **Sistema** – serverio PHP versija, atminties limitas ir aplinkos nustatymai;
- **Integracijos** – išorinių paslaugų (Microsoft 365, SharePoint, el. pašto ir paieškos) konfigūracija. Ši patikra nustato, ar užpildyti nustatymai, bet ryšio su paslaugomis netikrina.

Kiekviena paslauga turi būseną:

- **Veikia** – konkreti patikra sėkminga; tai nėra visų paslaugos funkcijų patvirtinimas.
- **Reikia dėmesio** – paslauga veikia, tačiau pastebėtas vėlinimas arba išnaudotas išteklių limitas.
- **Neveikia** – sutriko ryšys arba įvyko klaida.
- **Išjungta** – paslauga šioje aplinkoje nenaudojama.
- **Nežinoma** – būsenos nepavyko nustatyti.

### Fono darbai {#fono-darbai}

<ChangelogNote date="2026-12-27" title="Nepavykę fono darbai">

Sistema parodo, kurie fono darbai nepavyko, praleisti ar vėluoja.

</ChangelogNote>

Kai kuris nors fono darbas reikalauja dėmesio, po patikromis rodoma skiltis **Fono darbai**. Joje matyti
darbo pavadinimas, kada jis paskutinį kartą pavyko ir kas nutiko:

- **Nepavyko** – darbas baigėsi klaida;
- **Praleista** – darbas nepaleistas, nes ankstesnis dar nebuvo pasibaigęs;
- **Vėluoja** – darbas nebuvo paleistas laiku.

Darbas, kartojamas dažniau nei kas valandą, parodomas tik po trijų nesėkmių iš eilės arba kai praleidžiamas bent valandą. Kai suplanuotas darbas
vėl pavyksta, jis iš sąrašo dingsta pats, o nepavykusi eilės užduotis rodoma savaitę. Klaidos tekstą mato tik
superadministratorius, paspaudęs **Rodyti klaidą**.

### Raktų galiojimas {#raktu-galiojimas}

Superadministratorius tarp patikrų mato ir **Raktų galiojimą**: iki kada galioja Microsoft ir kiti
[nustatymuose nurodyti raktai](/sistema/nustatymai#raktai). Tas pats įspėjimas rodomas ir Sistemos apžvalgoje.

- **Veikia** – visi raktai galioja ilgiau nei 30 dienų.
- **Reikia dėmesio** – bent vienam raktui liko 30 ar mažiau dienų arba nenurodyta naudojamo Microsoft rakto data.
- **Neveikia** – atėjo arba praėjo rakto galiojimo pabaigos diena.

Sistema remiasi nustatymuose įrašyta data, o paties rakto netikrina, todėl pakeitus raktą datą reikia atnaujinti.

### Priežiūros veiksmai

Kiekvienas paleidimas įrašomas į veiklos žurnalą.

Superadministratoriui pateikiamas priežiūros veiksmų sąrašas:

- **Viešo turinio atnaujinimas** – išvalo viešųjų puslapių talpyklą;
- **Išvalyti visą talpyklą** – išvalo visos programos talpyklą (gali laikinai sulėtinti užklausas);
- **Perkrauti laiškų darbuotojus** – siunčia signalą foniniams procesams persikrauti po atnaujinimų;
- **Išsiųsti bandomąjį laišką** – patikrina el. pašto siuntimą išsiunčiant testinį laišką;
- **Sinchronizuoti viešąją paiešką** – fone atnaujina viešosios paieškos indeksus;
- **Atnaujinti institucijų aktyvumą** – fone perskaičiuoja institucijų veiklos rodiklius;
- **Sinchronizuoti Sharepoint dokumentus** – fone atnaujina susietus SharePoint failų įrašus;
- **Perindeksuoti paiešką** – fone perkuria visus paieškos indeksus (gali laikinai sutrikdyti paieškos rezultatus).

Veiksmai su žyma **Vykdoma eilėje** perduodami foninei užduočių eilei; veiksmai su perspėjimu
**Gali laikinai sutrikdyti naudotojų darbą** reikalauja papildomo dėmesio.

### Priežiūros darbų eiga {#prieziuros-darbu-eiga}

<ChangelogNote date="2026-12-30" title="Priežiūros darbų eiga">

Sistemos būsenoje gali stebėti paleistų paieškos ir SharePoint darbų eigą.

</ChangelogNote>

Paleidęs foninį veiksmą, jo eigą matysi skiltyje **Priežiūros darbai**. Vykdomų darbų sąrašas
atsinaujina automatiškai. Paieškos darbai rodo dabartinį etapą arba atnaujintų įrašų skaičių.
SharePoint rodo, kiek dokumentų patikrinta ir kiek patikrų nepavyko.

Grįžęs į puslapį matysi vykdomus ir iki 10 paskutinių per 30 dienų pasibaigusių darbų.
Jei toks pats darbas jau vyksta, matysi jo eigą.

### Prisijungimai pagal įrenginį (30 d.)

Rodo bendrą prisijungimų skaičių per pastarąjį mėnesį ir jų pasiskirstymą procentais:

- **Kompiuteriai** – prisijungimai iš stacionarių ar nešiojamųjų kompiuterių;
- **Telefonai** – prisijungimai iš išmaniųjų telefonų;
- **Planšetės** – prisijungimai iš planšetinių kompiuterių;
- **PWA paleidimai** – Mano VU SA paleidimai kaip įdiegtos mobiliosios programėlės.

Žemiau esančioje lentelėje rodomas kiekvienos dienos prisijungimų skaičius.

### Sąrašų naudojimas (30 d.) {#sarasu-naudojimas}

<ChangelogNote date="2026-12-26" title="Sąrašų naudojimas">

Matyti, kurie sąrašai ir rodiniai naudojami dažniausiai.

</ChangelogNote>

Rodo, kiek kartų per pastarąjį mėnesį atverti platformos sąrašai ir kuriuo rodiniu: eilutėmis, lentele, su
peržiūra ar kortelėmis. Saugomas tik bendras dienos skaičius, todėl nematyti, kas sąrašą atvėrė.
Šiukšliadėžės ir peržiūra kito nario vardu neskaičiuojamos.

## Veiksmai

### Duomenų atnaujinimas

Norėdamas atnaujinti paslaugų būseną ir metrikas, puslapio viršuje paspausk **Atnaujinti**. Duomenys įkeliami iš naujo neperkraunant viso puslapio.

### Priežiūros veiksmo paleidimas

1. Rask reikiamą veiksmą skiltyje **Priežiūros veiksmai**.
2. Paspausk **Vykdyti**.
3. Atvertame patvirtinimo lange perskaityk perspėjimą apie veiksmo pobūdį.
4. Paspausk **Vykdyti** – pasirodys pranešimas apie sėkmingą veiksmo atlikimą arba jo perdavimą eilei.

## Kas ką gali {#teises}

| Veiksmas                                       | Padalinio atsakomybės | Revizoriai ir vusa.lt administratoriai | Superadministratorius |
| ---------------------------------------------- | --------------------- | -------------------------------------- | --------------------- |
| Matyti sistemos būsenos puslapį                | –                     | ✓                                      | ✓                     |
| Matyti paslaugų būseną ir įrenginių statistiką | –                     | ✓                                      | ✓                     |
| Matyti raktų galiojimą                         | –                     | –                                      | ✓                     |
| Matyti fono darbų klaidų tekstą                | –                     | –                                      | ✓                     |
| Matyti ir vykdyti priežiūros veiksmus          | –                     | –                                      | ✓                     |

Šias atsakomybes turi:

- **Revizoriai ir vusa.lt administratoriai**: „Revizuoti VU SA veiklą“, „Pilnai administruoti ir matyti vusa.lt“.

Skiltis matoma tik nariams, turintiems atsakomybių peržiūros teisę (**Revizuoti VU SA veiklą**,
**Pilnai administruoti ir matyti vusa.lt** ir superadministratoriui). Priežiūros veiksmų vykdymas
prieinamas tik superadministratoriui.

## Pranešimai ir automatizavimas {#pranesimai}

- **Foninės užduotys**: ilgiau trunkančios komandos (paieškos perindeksavimas, failų sinchronizavimas) automatiškai siunčiamos į foninę eilę, kad neužblokuotų sistemos.
- **Nepavykę fono darbai**: superadministratoriai gauna laišką ir pranešimą varpelyje, ne dažniau kaip kartą per dieną dėl kiekvieno darbo. Laiške nurodomas tik darbo pavadinimas. Tai galima pakeisti [pranešimų nustatymuose](app:/mano/profile/notifications).
- **Raktų galiojimas**: likus 30 ir 7 dienoms iki rakto galiojimo pabaigos ir pabaigos dieną superadministratoriai gauna laišką ir pranešimą varpelyje. Tai galima pakeisti [pranešimų nustatymuose](app:/mano/profile/notifications).
- **Laiko žyma**: po paslaugų kortelėmis nurodomas tikslus paskutinio duomenų patikrinimo laikas.
- **Išorinė stebėsena**: adresas `/up` praneša, kad svetainė neveikia, jei sutriko bent viena jai būtina paslauga (duomenų bazė, Redis, paieška, Reverb, planuoklė, užduočių eilė ar vieta diske). Šį adresą reguliariai tikrina išorinė stebėsenos paslauga, kuri įspėja IT administratorius. El. paštas ir analitika į šią patikrą neįeina.
