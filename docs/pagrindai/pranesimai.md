---
doc_status: reviewed
title: Pranešimai
last_reviewed: 2026-12-01
tests:
  - tests/Feature/Notifications/NotificationFiringTest.php
  - tests/Feature/Tasks/Subscribers/MeetingTaskSubscriberTest.php
  - tests/Feature/Notifications/DigestSystemTest.php
  - tests/Feature/Notifications/NotificationSettingsTest.php
  - tests/Feature/Notifications/PushDeliveryTest.php
  - tests/Feature/Notifications/MutingBehaviorTest.php
  - tests/Feature/Notifications/InstitutionActivityAnswerTest.php
  - tests/Feature/Notifications/MailTemplateRenderTest.php
---

# Pranešimai

Platforma praneša apie įvykius, reikalaujančius tavo dėmesio, sprendimo ar atsakymo: naujas užduotis,
artėjančius posėdžius, patvirtinimo laukiančias rezervacijas, komentarus ir paminėjimus.

Pranešimų nustatymuose galima pasirinkti, apie ką ir kokiu būdu norima būti informuojamam.

Rezervacijų peržiūrų gavėjus nustato **Rezervacijų administravimo** paskirtis. Pasikeitus
atsakingiems žmonėms, nebaigtų peržiūrų priminimai tenka dabartiniams nariams. Rezervacijos
dalyviai atskirai gauna būsenų pasikeitimus. Žr. [Kontaktai ir istorija](/rezervacijos/rezervacijos#kontaktai-ir-istorija).

## Pranešimų kanalai {#kanalai}

<ChangelogNote date="2026-10-02" title="Laiško pristatymą rinkis kiekvienai pranešimų rūšiai">

Laiškas iškart, suvestinė ir išjungimas yra atskiri pasirinkimai. Įrenginio pranešimai valdomi atskirai, o nutildymas nepašalina pranešimo iš varpelio. Ramybės valandos neatideda pavienių laiškų.

</ChangelogNote>

Pranešimai gali pasiekti tave trimis kanalais:

1. **Platformoje (varpelis)**: matomas viršutinėje juostoje (telefone – apatinėje). Skaičius rodo visus
   neperskaitytus pranešimus, o sąraše matai 20 naujausių; visus rasi paspaudęs **Rodyti visus pranešimus**. Šio kanalo **negalima išjungti ar nutildyti** – net išjungus el. paštą, pranešimus
   vis tiek rasi platformoje, kol jų neištrinsi.
2. **El. paštas**: kiekvienai pranešimų rūšiai gali pasirinkti pristatymo būdą:
   - **Laiškas iškart** – atskiras laiškas išsiunčiamas tuoj pat.
   - **Suvestinėje** – pranešimas įtraukiamas į periodinę neskaitytų pranešimų santrauką: kasdien pasirinktu laiku (numatytai 15.00) arba kas 4 valandas.
   - **Išjungta** – el. laiškai nesiunčiami. Pranešimai platformoje ir įrenginyje valdomi atskirai.
3. **Pranešimai į įrenginį („push“)**: siunčiami tiesiai į tavo naršyklę ar telefoną, jei įrenginyje
   suteikei leidimą. Atsijungus jie tame įrenginyje išjungiami.

Kiekvieno laiško apačioje yra nuorodos į pranešimų nustatymus ir **Mano VU SA**.

## Skubumo lygiai ir numatytosios parinktys {#skubumas}

Pranešimo skubumas lemia numatytąjį el. pašto siuntimo būdą. Jį gali pakeisti nustatymuose,
išskyrus žemiau aprašytus registracijų pranešimus. Visi pranešimai taip pat rodomi platformoje:

| Skubumas     | Numatytasis el. pašto siuntimas | Kam taikoma                                             | Pavyzdžiai                                                                                                                                            |
| ------------ | ------------------------------- | ------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Veiksmas** | Laiškas iškart                  | Reikalauja greito tavo žingsnio ar sprendimo            | Užduoties priminimas, vėlavimas, patvirtinimo prašymas, paminėjimas komentare, besibaigiantis pareigybės laikotarpis, klausimas dėl įvykusio posėdžio |
| **Žinoti**   | Suvestinė el. paštu             | Reikšminga informacija, nereikalaujanti skubaus veiksmo | Naujai paskirta užduotis, naujas posėdis, užpildyta posėdžio darbotvarkė, diskusija komentuotoje temoje                                               |
| **Įrašas**   | Nesiunčiama                     | Sistemos užfiksuotas faktas                             | Automatiškai sistemos užbaigta užduotis, pasikeitusios prieigos pradėjus ar baigus pareigas                                                           |
| **Įvadas**   | Nesiunčiama                     | Pirmieji sistemos žingsniai                             | Sveikinimo pranešimas                                                                                                                                 |

Pranešimai į įrenginį nustatomi atskirai. Jie numatytai įjungti užduočių ir posėdžių priminimams,
patvirtinimo prašymams, paminėjimams komentaruose ir sekamų institucijų veiklai. Kad juos gautum,
įrenginyje reikia suteikti leidimą.

::: tip Registracijų laiškų išjungti negalima
Pranešimai apie naujas narių ir studentų atstovų registracijas siunčiami tiesiai į pareigybės institucinę
pašto dėžutę. Kad organizacija nepraleistų naujų narių, šių pranešimų el. pašto siuntimo išjungti negalima.
:::

## Ramybės valandos ir nutildymas {#ramybe-ir-nutildymas}

- **Ramybės valandos (22:00–07:00)**: nakties metu pranešimai į telefoną („push“) ir el. pašto
  suvestinės laukia ryto. Pavieniai el. laiškai šiomis valandomis neatidedami, jei pranešimai nėra nutildyti.
  Posėdžio priminimas į telefoną nesiunčiamas, jei ryte posėdis jau būtų prasidėjęs.
- **Nutildymas**: pranešimų nustatymuose pranešimus galima nutildyti savaitei arba mėnesiui, pvz., per atostogas.
  Tuo metu pavieniai el. laiškai, pranešimai į įrenginį ir suvestinės praleidžiami ir vėliau nebesiunčiami,
  išskyrus privalomus registracijų laiškus. Varpelyje pranešimai kaupiasi įprastai.
- **Nustatymai tikrinami siuntimo metu**: jei pakeiti pranešimų nustatymus ar nutildai pranešimus, kol laiškas ar suvestinė dar laukia eilėje, taikomi nauji nustatymai. Išjungtoms paskyroms pranešimai nesiunčiami.

## Kas ir kada gauna pranešimus {#auditorija}

Gavėjai priklauso nuo įvykio: užduoties pranešimą gauna jos vykdytojas, rezervacijos pranešimą –
teikėjas ar tvirtintojas, paminėjimą – komentare pasirinktas narys. Institucijos pranešimų gavėjai
parenkami pagal jų pareigas ar institucijos sekimą. Todėl galiojančios pareigos nėra būtina sąlyga
visų rūšių pranešimams gauti.

Užduoties pranešimas siunčiamas tik tada, kai užduotį priskiria žmogus. Automatinės užduotys,
pvz., sukurti ar užpildyti posėdžio darbotvarkę, atsiranda [Užduotyse](/mano/uzduotys) be atskiro
pranešimo – apie jas primenama artėjant terminui. Apie naują posėdį atstovas, kuriam tenka
darbotvarkės užduotis, sužino vienu pranešimu **„Sukurtas naujas posėdis“**, kaip ir koordinatoriai.
Posėdį sukūręs narys šio pranešimo negauna.

Pagal institucijos posėdžių periodiškumą gali gauti **„VU SA · Ar vyko posėdis?“** arba
**„VU SA · Papildyk posėdžių įrašus“** (o kai klausiama apie abu – **„Institucijų veikla ir
posėdžių įrašai“**). Nuoroda galioja 14 dienų ir leidžia atsakyti neprisijungus; išsamiau –
[Veiklos užklausos ir atsakymas iš laiško](/visak/veiklos-uzklausos#atsakymas).

<ChangelogNote date="2026-12-01" title="Mišrios užklausos">

Bendrame laiške apie veiklą ir įrašus prie kiekvienos institucijos matyti, ko klausiama.

</ChangelogNote>

Šios užklausos laikosi tavo pranešimų nustatymų (**Laiškas iškart**, **Suvestinėje**, **Išjungta**)
ir nutildymo; suvestinėje kiekvienai institucijai pateikiamos tos pačios atsakymo nuorodos.
Pasenę klausimai nesiunčiami.

Komentarų laiškuose, suvestinėse ir įrenginio pranešimuose pateikiama trumpa komentaro ištrauka
(žr. [Komentarai](/visak/komentarai#pranesimai)).

## Kur rasti pranešimus ir nustatymus {#kur-rasti}

- **Tavo gauti pranešimai**: pasiekiami skiltyje [Mano → Pranešimai](/mano/pranesimai) (`/mano/notifications`). Rodomi visi pranešimai, o filtras **Neskaityti** palieka tik naujus.
- **Tavo pranešimų nustatymai**: pasiekiami profilio meniu viršuje dešinėje pasirinkus
  **Pranešimų nustatymai** (`/mano/profile/notifications`). Čia galima keisti kiekvienos skilties el. pašto ir
  pranešimų į įrenginį parinktis, suvestinės dažnumą bei valdyti susietus įrenginius.
  Skiltys išskleidžiamos paspaudus jų pavadinimą, o suskleistoje skiltyje trumpai parašyta, kas joje pasirinkta.
  Sekretoriaus pranešimų apie posėdžius parinktys rodomos pagal institucijoje šiandien taikomą kadenciją.
  Siunčiant pranešimus apie posėdį sekretorius parenkamas pagal posėdžio datą.

<DocScreenshot name="notification-preferences" alt="Pranešimų nustatymai: kiekvienam pranešimui pasirenkamas laiškas iškart, suvestinė arba be laiško ir push, šone laikinas išjungimas ir el. pašto adresai" caption="Pranešimų nustatymai: kiekvienai pranešimų rūšiai – laiškas, suvestinė ar išjungta; šone – nutildymas ir adresai." />
