---
doc_status: reviewed
title: Komentarai
last_reviewed: 2026-12-28
tests:
  - tests/Feature/Admin/Discussions/CommentAuthorizationTest.php
  - tests/Feature/Api/Admin/CommentApiControllerTest.php
  - tests/Feature/Admin/Discussions/CommentModelTest.php
  - tests/Feature/Admin/Discussions/PollVoteApiTest.php
  - tests/Feature/Notifications/CommentNotificationTest.php
  - tests/Feature/Notifications/MailTemplateRenderTest.php
  - tests/Unit/Notifications/CommentPostedNotificationTest.php
  - resources/js/Components/Discussions/__tests__/DiscussionPanel.component.test.ts
  - resources/js/Components/ActivityLog/__tests__/RecordActivity.component.test.ts
  - resources/js/Components/Discussions/__tests__/CommentComposer.component.test.ts
  - resources/js/Components/Discussions/__tests__/PollBlock.component.test.ts
  - resources/js/Components/TipTap/__tests__/commentExtensions.test.ts
  - tests/Unit/Services/HtmlSanitizerServiceTest.php
  - tests/Browser/CommentFormattingTest.php
---

# Komentarai

Komentaruose galima aptarti įrašą su kolegomis, užduoti klausimą ar suderinti kitą veiksmą.
Komentarų skydelis rodomas posėdžiuose, darbotvarkės klausimuose, problemose, institucijose, pareigybėse,
formose, rezervacijose, pagalbos užklausose ir Wiki straipsniuose (ten jis vadinamas **Įžvalgos**).
Prie kitai institucijai perduoto klausimo yra atskiras [pokalbis tarp institucijų](/visak/darbotvarkes-klausimai#pokalbis):
jame nėra temų ir apklausų, o savo žinutę gali ištrinti jos autorius, bet ne kita institucija.

Komentaras priskiriamas jį parašiusiam asmeniui, jo pareigoms ir įrašui, prie kurio jis paliktas. Diskusijose galima
atsakyti į kitų komentarus, paminėti kolegas, pridėti nuotraukų, pradėti atskiras temas ir rengti greitas apklausas.

<DocScreenshot name="visak-comments" narrow alt="Komentarų skydelis su komentarais, temomis, reakcijomis ir rašymo laukeliu" caption="Komentarų skydelyje galima rašyti komentarus, pradėti temas ir kurti apklausas." />

## Kaip tai veikia

- **Prieiga**: komentarų matomumas priklauso nuo įrašo matomumo. Jei turi teisę matyti posėdį,
  problemą ar rezervaciją, gali skaityti to įrašo komentarus ir pats rašyti.
- **Diskusijų gijos**: į pagrindinį komentarą galima atsakyti. Atsakymai sugrupuojami į giją,
  todėl keli atskiri klausimai toje pačioje temoje nesusimaišo. Kai atsakymų daug, rodomi du naujausi,
  o ankstesni atveriami mygtuku **Rodyti ankstesnius atsakymus**.
- **Temos**: didesniam klausimui galima pradėti temą – su pavadinimu ir atskira atsakymų gija.
  Temos rodomos virš komentarų suskleistos: matyti pavadinimas, autorius, atsakymų skaičius ir paskutinio
  atsakymo laikas; paspaudus tema atsiveria.
- **Pareigos prie vardo**: prie kiekvieno komentaro rodomos autoriaus pareigos ir padalinys (visas institucijos pavadinimas matomas pareigų sąraše), kad būtų aišku,
  kas kalba (pvz., koordinatorius ar atstovas). Pareigos išsaugomos su komentaru, todėl seni komentarai rodo
  tas pareigas, kurias autorius ėjo rašydamas. Jei komentaras parašytas iš jau pasibaigusių pareigų, prie jų rodomas laikotarpis.
- **Nuotraukos**: prie komentaro galima pridėti iki keturių nuotraukų; paspaudus jos atveriamos visu dydžiu. Jas mato tik tie, kas mato patį įrašą.
- **Paminėjimai (`@vardas`)**: komentare įvedus `@`, sistema pasiūlo su šiuo įrašu susijusius asmenis
  (pvz., institucijos narius, posėdžio dalyvius). Paminėtas narys gauna pranešimą pagal savo pranešimų nustatymus.
- **Reakcijos**: prie komentaro gali paspausti **Patinka** arba per **Pridėti reakciją** pasirinkti
  kitą reakciją (paspaudus dar kartą ji atšaukiama).
- **Apklausos**: komentare galima sukurti vieno ar kelių atsakymų apklausą, leidžiančią greitai
  surinkti kolegų nuomonę be atskiro posėdžio.
- **Temos užbaigimas**: kai klausimas aptartas, temą galima užbaigti. Užbaigta tema pažymima žyma
  **Užbaigta**, į ją nebeatsakoma, o sąraše ji paslepiama po mygtuku **Rodyti užbaigtas temas**.
  Paprastų komentarų užbaigti nereikia.
- **Skydelis prisitaiko prie įrašo**: Mokymosi kelio žingsniuose pirmiausia rodomos temos, pagalbos
  užklausose rodomas paprastas susirašinėjimas be temų ir apklausų, kituose įrašuose – komentarai su temomis ir apklausomis.

<ChangelogNote date="2026-11-13" title="Temos, pareigos ir nuotraukos komentaruose">

Rašymo laukelis ramybės būsenoje užima vieną eilutę, formatavimas paslėptas po mygtuku. Atsirado temos,
pareigos prie vardo ir nuotraukos, o apklausa kuriama tiesiai laukelyje. Žymėjimas „Išspręsta“ pakeistas temų užbaigimu.

</ChangelogNote>

## Veiksmai

### Komentaro ir atsakymo rašymas

1. Atverk norimo įrašo puslapį (pvz., posėdžio ar problemos).
2. Skiltyje **Komentarai** (pagalbos užklausose – **Diskusija**, Wiki straipsniuose – **Įžvalgos**) paspausk
   komentaro laukelį. Jis išsiskleidžia: viršuje gali pasirinkti **Komentaras** (numatyta), **Tema** arba **Apklausa**.
3. Įrašyk tekstą. Jei nori atkreipti konkretaus asmens dėmesį, įvesk `@` arba spausk **@** mygtuką apačioje ir pasirink vardą iš sąrašo.
   Apatinėje laukelio juostoje matysi, kas gaus pranešimą apie paminėjimą (redaguojant komentarą pranešimai iš naujo nesiunčiami).
4. Nuotrauką pridėk paveikslėlio mygtuku arba įklijuok ją į laukelį.
5. Jei turi kelias pareigas, sąraše **Kaip …** pasirink, kurios bus rodomos prie tavo vardo (galima
   rinktis ir ankstesnes pareigas). Pagal nutylėjimą parenkamos su įrašu susijusios arba paskutinį
   kartą naudotos pareigos.
6. Spausk **Komentuoti** (arba **Ctrl/Cmd + Enter**).
7. Norėdamas atsakyti į giją, po pagrindiniu komentaru spausk **Atsakyti**.

### Teksto formatavimas {#formatavimas}

Paspaudus laukelį, virš teksto atsiranda įrankių juosta: ja galima paryškinti tekstą, rašyti kursyvu,
pabraukti, perbraukti, pridėti nuorodą (**Ctrl/Cmd + K**) ir kurti sąrašus (`- ` arba `1. `).
**Shift + Enter** įterpia eilutės lūžį. Lentelės, antraštės ir failų priedai komentaruose nesiūlomi.

### Temos pradėjimas {#temos}

1. Paspausk komentaro laukelį ir viršuje pasirink **Tema**.
2. Įrašyk temos pavadinimą ir pirmą žinutę.
3. Paspausk **Pradėti temą**. Tema atsiras sąraše **Temos** ir liks atverta.
4. Atsakyti į temą galima mygtuku **Atsakyti** atvertos temos apačioje.

Temos autorius arba įrašą redaguoti galintis narys atvertos temos apačioje gali paspausti **Užbaigti temą**.
Užbaigtą temą galima vėl atverti mygtuku **Atnaujinti temą**.

### Apklausos kūrimas komentare

1. Paspausk komentaro laukelį ir viršuje pasirink **Apklausa**.
2. Laukelyje įrašyk klausimą, o po juo – atsakymų variantus. **Taip / Ne** užpildo du variantus iš karto,
   **Enter** paskutiniame variante prideda naują.
3. Jei reikia, **Nustatymai** leidžia rinktis kelis atsakymus ir kalendoriuje su laiku nurodyti, kada apklausa baigiasi.
4. Paspausk **Paskelbti apklausą**. Ji atsiras diskusijoje, kur kolegos galės balsuoti.
   Prie variantų rodomi balsavusiųjų veidai, o visą sąrašą atveria **Kas balsavo**.

### Redagavimas ir trynimas

- **Redaguoti**: savo komentaro meniu pasirink **Redaguoti**. Pataisyk tekstą ir išsaugok.
  Redaguoti galima **tik savo paties** komentarą ir tik **per 15 minučių** nuo jo parašymo; ištrinti galima bet kada.
- **Ištrinti komentarą**:
  - Savo komentarą gali ištrinti pats autorius.
  - Kito asmens komentarą gali ištrinti pagrindinio įrašo redaktorius arba moderatorius, turintis komentarų trynimo teisę.
  - **Kas lieka ištrynus**: ištrinto komentaro tekstas, autorius, reakcijos ir paminėjimai panaikinami
    visam laikui, o jo vietoje gijoje lieka žyma **Komentaras ištrintas**, kad atsakymai neprarastų
    konteksto. Tokio komentaro atkurti negalima.

## Kas ką gali {#teises}

| Veiksmas                                                         | Bet kuris narys   | Galintis redaguoti įrašą | Narys su komentarų trynimo teise |
| ---------------------------------------------------------------- | ----------------- | ------------------------ | -------------------------------- |
| Skaityti ir rašyti komentarus, pradėti temas, reaguoti, balsuoti | ✓, jei mato įrašą | ✓                        | ✓, jei mato įrašą                |
| Užbaigti ir atnaujinti temą                                      | Tik savo temą     | ✓                        | ✓, savo padalinyje arba visur    |
| Redaguoti savo komentarą (per 15 min.)                           | ✓                 | ✓                        | ✓                                |
| Trinti savo komentarą                                            | ✓                 | ✓                        | ✓                                |
| Trinti kito asmens komentarą                                     | –                 | ✓                        | ✓, savo padalinyje arba visur    |

Komentarų rašymui atskirų teisių ar atsakomybių nereikia: tai yra [bazinė nario prieiga](/pagrindai/teises#bazine-prieiga),
kuri seka paties įrašo matomumą. Kito žmogaus komentaro redaguoti negali niekas. Padalinio
komentarų trynimo teisę turi atsakomybės **Vadovauti padaliniui** ir **Redaguoti vusa.lt padalinio
puslapio informaciją**.

Prie įrašų, kurie nepriklauso padaliniui (pagalbos užklausų), vien padalinio
komentarų trynimo teisės nepakanka. Savo komentarą gali trinti autorius, kitų komentarus – įrašą
redaguoti galintis narys arba visos platformos komentarų moderatorius.

## Pranešimai ir automatizavimas {#pranesimai}

Laiško antraštė nurodo aptariamą įrašą (apklausai – „Nauja apklausa: …“), o viena eilutė – kas paliko komentarą, paminėjo narį ar pradėjo apklausą.
Po ja rodoma trumpa komentaro citata be formatavimo; temos ir atsakymo į temą citata prasideda temos pavadinimu. Citata pateikiama ir el. pašto suvestinėje bei
pranešimų varpelyje, o pranešime į įrenginį rodoma trumpesnė ištrauka. Ilgą komentarą galima perskaityti atvėrus įrašą.

- **Kas gauna**: pranešimai siunčiami tik tiems, kas gali matyti įrašą. Ištrinto komentaro ištrauka pašalinama iš
  varpelio ir dar neišsiųstos suvestinės.
- **Paminėjimai**: paminėtas narys numatytai gauna laišką iškart ir pranešimą į įrenginį, jei jame suteikė leidimą.
  Šias parinktis galima pakeisti [pranešimų nustatymuose](/pagrindai/pranesimai).
- **Veikla temoje**: parašius komentarą ar atsakymą gijoje, apie kitų narių atsakymus toje pačioje temoje
  numatytai siunčiamas pranešimas el. pašto suvestinėje. Galima pakeisti siuntimo parinktis arba nutildyti temą.
- **Realaus laiko atnaujinimai**: diskusijų skydelis palaiko tiesioginį ryšį – nauji komentarai, atsakymai,
  reakcijos ir apklausų balsai ekrane atsinaujina iš karto, be puslapio perkrovimo.
