---
doc_status: reviewed
title: Paskyra ir prieiga
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Auth/AuthControllerTest.php
  - resources/js/Components/Institutions/__tests__/UserActivityRequestHistory.component.test.ts
  - tests/Browser/UserActivityRequestsTest.php
  - tests/Feature/Admin/Management/UserActivityRequestsTest.php
  - tests/Feature/Profile/ProfileControllerTest.php
  - tests/Feature/Profile/PasswordTest.php
  - tests/Feature/Admin/Core/ProfileRolesTest.php
  - tests/Feature/Permissions/ScheduledDutyAuthorizationTest.php
  - resources/js/Pages/Admin/__tests__/ShowProfile.component.test.ts
  - resources/js/Pages/Admin/__tests__/ShowMyRoles.component.test.ts
  - resources/js/Components/Layouts/Shell/__tests__/ShellAccountMenu.component.test.ts
  - resources/js/Composables/__tests__/useAccessibilityPreferences.test.ts
  - tests/Browser/AdminAccessibilityTest.php
  - resources/js/Composables/__tests__/useMotionAwareAutoplay.test.ts
  - resources/js/Composables/__tests__/useMotionAwareSortable.test.ts
  - resources/js/Components/ui/carousel/__tests__/Carousel.component.test.ts
---

# Paskyra ir prieiga

Paskyros meniu atversi paspaudęs savo nuotrauką arba vardą viršutinėje juostoje.
Jame pasiekiami punktai **Paskyra**, **Pranešimų nustatymai**,
**Kalba**, **Išvaizda** ir **Pagalba**. Šiais puslapiais gali naudotis kiekvienas prisijungęs narys;
juose rodomi tavo duomenys.

## Kaip tai veikia

Paskyros duomenys ir pareigybių suteikiama prieiga tvarkomi atskirai.
Pakeitus kontaktus nauja atsakomybė nesuteikiama, o atsakomybių peržiūra nekeičia pareigų datų.

### Prisijungimas {#prisijungimas}

Į Mano VU SA (`/login`) pagrindinis prisijungimo būdas – **Prisijungti su Microsoft** (tavo VU SA
el. pašto paskyra). Jei paskyrai nustatytas vietinis slaptažodis, galima prisijungti ir el. paštu
bei slaptažodžiu.

<DocScreenshot name="login-page" narrow alt="Mano VU SA prisijungimo puslapis su Microsoft prisijungimu ir el. pašto bei slaptažodžio forma" caption="Pagrindinis prisijungimo būdas – per „Microsoft“ (VU SA paskyra)." href="/login" />

Po 5 nesėkmingų bandymų prisijungti el. paštu ir slaptažodžiu ta paskyra iš to paties tinklo
minutei užrakinama (rodoma, po kiek sekundžių galima bandyti vėl). Po 30 nesėkmingų bandymų per
minutę iš vieno tinklo prisijungimas slaptažodžiu iš to tinklo laikinai ribojamas. Prisijungimas
per „Microsoft“ neribojamas.

## Veiksmai

### Atnaujinti savo duomenis {#profilis}

Atverk **Paskyra** (`/mano/profile`), pakeisk telefono numerį ar Facebook nuorodą
ir spausk **Išsaugoti nustatymus**. Jei rodoma lauko klaida, pataisyk ją ir išsaugok dar kartą.
Skiltyje **Kreipinys ir įvardžiai** gali įrašyti įvardžius abiem kalbomis ir pasirinkti, ar juos rodyti viešai.

Vardas, pavardė ir prisijungimo el. paštas šioje formoje užrakinti. Jei vardas ar pavardė
neteisingi, kreipkis į administratorių. El. pašto adresų pranešimams pasirinkimas
yra atskiras nustatymas.
**Slaptažodžio keitimas** rodomas tik paskyrai, kuri jau turi vietinį slaptažodį.
Spausk **Keisti slaptažodį**, įrašyk dabartinį slaptažodį, naująjį ir jo patvirtinimą, tada patvirtink tuo pačiu mygtuku.
Tai nekeičia tavo „Microsoft“ paskyros slaptažodžio.

### Tvarkyti savo nuotraukas {#mano-nuotraukos}

Puslapio **Paskyra** (`/mano/profile`) dalyje **Nuotraukos** matai visas savo nuotraukas. Nuotraukos kampe pažymėta, ar ji
rodoma profilyje ir prie kiek pareigų. Naują nuotrauką įkelsi paspaudęs **Įkelti nuotrauką**.

Paspausk nuotrauką ir jos lange:

- pažymėk, kur ją rodyti: profilyje ir prie dabartinių ar būsimų pareigų. Jei vietoje jau rodoma kita nuotrauka, ją matysi šalia;
- nustatyk fokuso tašką arba nuotrauką apkirpk – apkirpta nuotrauka išsaugoma kaip nauja;
- ištrink nebereikalingą – prieš trinant parodoma, kur ji naudojama.

Pareigos be savo nuotraukos rodo profilio nuotrauką, todėl profilio nuotraukos lange jos jau pažymėtos. Norėdamas prie tokių pareigų rodyti kitą
nuotrauką, atverk ją ir pažymėk tas pareigas.

Lange paspaudus **Išsaugoti**, pakeitimai įsigalioja iš karto – **Išsaugoti nustatymus** spausti nereikia. Kas dar mato tavo nuotraukas, aprašyta
[Nariuose](/organizacija/nariai#nuotraukos).

### Patikrinti savo prieigą {#prieiga}

<ChangelogNote date="2026-10-02" title="Pareigos, rolės ir prieigos istorija atskirame puslapyje">

Pasikeitus pareigoms arba neberandant skilties, pirmiausia verta patikrinti **Atsakomybės ir pareigybės**.
Čia matai savo pareigas ir skiltis, kurias gali atverti.

</ChangelogNote>

Atverk **Atsakomybės ir pareigybės** (`/mano/profile/roles`). Čia rasi:

- dabartines, būsimas ir buvusias pareigas su institucijomis bei datomis;
- per pareigybes gautas ir tiesiogiai paskyrai suteiktas atsakomybes;
- prieinamas darbo sritis ir jų skiltis su nuorodomis;
- datuotą pareigų pradžios ir pabaigos istoriją;
- žymas apie iš kitos pareigybės kylančias (_ex-officio_) ar kito padalinio atstovavimo pareigas.

Dabartinės pareigybės rodomos pirmos ir iš karto atvertos: matyti kiekvienos atsakomybės ir jų
aprašymai. Būsimos ir pasibaigusios pareigybės suskleistos; rodyklė eilutės gale jas atveria.

<DocScreenshot name="my-roles" alt="Atsakomybės ir pareigybės: dabartinės pareigybės su datomis ir atsakomybėmis, žemiau – kokias darbo sritis ir skiltis gali atverti" caption="Atstovė mato savo tris pareigybes ir skiltis, kurias jos jai atveria." href="/mano/profile/roles" />

Jei tavo pareigos prasidės ateityje, prieigą gali gauti jau dabar, kad spėtum pasiruošti.
Narių sąrašuose narys vis tiek rodomas tik nuo pareigų pradžios. Pabaigos diena dar įskaitoma. Tikslios taisyklės aprašytos
skyriuje [Datos ir narystės taisyklės](/pagrindai/padaliniai-ir-pareigybes#datos),
o bazinės galimybės be papildomos atsakomybės – [Teisės](/pagrindai/teises#bazine-prieiga).

Jei skilties trūksta, verta patikrinti pareigų datas bei atsakomybes ir kreiptis į administratorių.
Šiame puslapyje atsakomybės ar pareigos nepriskiriamos.

### Nustatymai ir pagalba {#pagalba}

- **Pranešimų nustatymai**: čia pasirenkamos laiškų ir įrenginio pranešimų parinktys. Jų taisyklės
  aprašytos [Pranešimų pagrinduose](/pagrindai/pranesimai).
- **Kalba**: kalbą galima perjungti tiesiogiai paskyros meniu.
- **Išvaizda**: galima perjungti temą, atverti prieinamumo valdiklius arba
  [Išvaizdos puslapį](#isvaizda).
- **Pagalba**: čia galima atverti gidą, **Parodyk, kaip veikia** turą arba **Pranešti apie vusa.lt problemą**.
  Problemos pranešimui pridedamas dabartinis puslapio adresas ir naršyklės kontekstas.
  Savo pagalbos užklausas rasi srityje **Mano**, skiltyje **Užklausos → Pagalbos užklausos**, o jų matomumas bei sprendimo eiga aprašyti [Pagalbos užklausose](/sistema/pagalbos-uzklausos).

### Išvaizda {#isvaizda}

<ChangelogNote date="2026-12-25" title="Mano VU SA išvaizda">

Fonas, sniegas ir lietus, oras ir Pradžios nuotrauka pasirenkami viename puslapyje ir nebepriklauso nuo žiemos sezono.

</ChangelogNote>

Puslapyje **Išvaizda** (`/mano/profile/appearance`) pasirinkimai pritaikomi iš karto:

- **Tema**: šviesi, tamsi arba tokia kaip įrenginio.
- **Fonas**: **Automatinis** žiemos sezonu rodo žiemą, o kitu metu lieka paprastas. **Paprastas** ir
  **Žiema** galioja ištisus metus. Įjungus didelį kontrastą, fono piešinys nerodomas.
- **Sniegas ir lietus**: matomi tik su piešiniu fone. Jie gali kristi pagal tikrą orą, nesirodyti arba,
  pasirinkus žiemos foną, gali visada snigti. Formose, darbo lentose ir sumažinus judesį niekas nekrenta.
- **Animacijos**: įprastai **Taupios**. Pasirinkus **Sklandžios**, sniegas ir lietus, vėžliukas ir START FM
  garso stulpeliai juda sklandžiau, bet naudoja daugiau energijos. Sumažinus judesį, šio pasirinkimo nėra.
- **Oras**: ar rodyti orą Pradžioje ir kurio miesto – Vilniaus, Kauno ar Šiaulių. Duomenys iš meteo.lt.
- **Pradžios nuotrauka**: automatinė, bendruomenės arba bet kurio padalinio nuotrauka;
  ji gali būti žema, vidutinė arba aukšta.

Tema ir miestas įsimenami naršyklėje, todėl telefone ir kompiuteryje gali skirtis. Kiti pasirinkimai
išsaugomi paskyroje.

### Prieinamumo nustatymai {#prieinamumas}

Mano VU SA ir viešoji svetainė pritaikytos naudotis su ekrano skaitytuvais.

Paskyros skiltyje **Prieinamumas** atverk **Valdyti prieinamumo nustatymus**. Tie patys nustatymai
pasiekiami paskyros meniu per **Išvaizda → Prieinamumas** ir viešos svetainės prieinamumo meniu.

Telefone tuos pačius nustatymus rasi apatinės juostos **Meniu**.

Galima pakeisti teksto dydį, padidinti kontrastą, pabraukti nuorodas ir pasirinkti **Sumažinti judesį**.
Pasirinkimai išsaugomi šioje naršyklėje ir galioja Mano VU SA bei viešoje svetainėje tame pačiame
svetainės domene. Jie neperkeliami į kitą įrenginį. Jei naršyklė neleidžia jų išsaugoti, nustatymai
veikia iki puslapio įkėlimo iš naujo.

**Sumažinti judesį** išjungia automatinius skaidrių pasikeitimus ir sumažina animacijų kiekį.

Operacinės sistemos sumažinto judesio nuostata taip pat taikoma: jos negalima atšaukti
išjungus svetainės žymimąjį laukelį ar paspaudus **Atstatyti**. Kai ji įjungta, nustatymų lange rodomas paaiškinimas.

<DocScreenshot name="accessibility-settings" alt="Prieinamumo nustatymai: teksto dydis, kontrastas, nuorodų pabraukimas ir sumažintas judesys" caption="Tie patys prieinamumo nustatymai pasiekiami ir paskyroje, ir viešoje svetainėje." />

### Atsijungti {#atsijungimas}

**Atsijungti** užbaigia Mano VU SA sesiją. **Atsijungti nuo Microsoft** papildomai pradeda
„Microsoft“ atsijungimą. Bendrame kompiuteryje rekomenduojama rinktis ir „Microsoft“ atsijungimą;
vien naršyklės užvėrimas nėra patikimas atsijungimo veiksmas.

Atsijungus tame įrenginyje išjungiami ir pranešimai į įrenginį. Prisijungus iš naujo, juos galima vėl
įjungti [pranešimų nustatymuose](/pagrindai/pranesimai).

Jei sesija baigėsi, kol puslapis buvo atvertas, išsaugoti ar kitaip pakeisti duomenų nepavyks:
rodomas pranešimas „Sesija baigėsi“ su mygtuku **Perkrauti**. Perkrovus puslapį ir prireikus
prisijungus iš naujo, veiksmą galima pakartoti.

### Veiklos užklausos {#veiklos-uzklausos}

<ChangelogNote date="2026-10-26" title="Veiklos užklausos paskyros meniu ir Pradžioje">
Gautas veiklos užklausas ir jų būsenas galima peržiūrėti paskyros meniu, o laukiančias atsakymo – Pradžioje.
</ChangelogNote>

Skiltis **Mano → Veiklos užklausos** (`/mano/profile/activity-requests`) rodo tau gautas užklausas apie institucijų veiklą ir posėdžių įrašų papildymą. Matoma institucija, laikotarpis, siuntėjas arba automatinis šaltinis, žinutė ir būsena: **Laukiame atsakymo**, **Atsakyta**, **Veikla patvirtinta** arba **Galiojimas baigėsi**. Po institucijos pavadinimu matoma, ko klausta ir už kokį laikotarpį, o prie laukiančios įrašų užklausos – **Liko papildyti** su posėdžių skaičiumi arba **Paruošta patvirtinti**. Prie būsenos rasi atsakymo terminą arba atsakymo ar užbaigimo laiką ir susijusius įrašus, jei jų yra. Pirmos rodomos neatsakytos galiojančios užklausos, tada naujausia istorija; **Rodyti daugiau** įkelia kitus įrašus.

Prie galiojančios neatsakytos užklausos **Atsakyti** atveria tą patį atsakymo puslapį kaip laiško nuoroda. Atsakymas išsaugomas tik jį patvirtinus. Užklausų istorija išlieka ir pasibaigus pareigoms; papildomų administravimo teisių jai nereikia. Kolegų atsakymai gali užbaigti užklausą – rodoma užbaigimo priežastis ir užfiksuoti rezultatai.

## Kas ką gali {#teises}

Kiekvienas prisijungęs narys peržiūri savo paskyrą bei prieigą ir keičia savo leidžiamus
kontaktinius duomenis. Kitų narių pareigos ir atsakomybės tvarkomos per tam skirtus
[Organizacijos puslapius](/organizacija/), turint atitinkamą atsakomybę.
