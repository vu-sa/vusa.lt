---
doc_status: reviewed
title: Apklausos
last_reviewed: 2026-12-31
tests:
  - tests/Feature/Admin/Surveys/SurveyControllerTest.php
  - tests/Feature/Admin/Surveys/SurveyApprovalTest.php
  - tests/Feature/Admin/Surveys/SurveyTemplateControllerTest.php
  - tests/Feature/Admin/Surveys/SurveyComparisonTest.php
  - tests/Unit/Support/SurveyComparisonTest.php
  - tests/Feature/Admin/Surveys/PublishSurveyToLimeSurveyJobTest.php
  - tests/Feature/Api/Admin/SurveyApiControllerTest.php
  - tests/Feature/Api/Admin/SurveyResultApiControllerTest.php
  - tests/Unit/Support/SurveyFlowTest.php
  - tests/Unit/Support/SurveyResultsTest.php
  - tests/Unit/Services/LimeSurveyLssBuilderTest.php
  - resources/js/Features/Admin/Surveys/__tests__/SurveyQuestionsEditor.component.test.ts
  - resources/js/Pages/Admin/Surveys/__tests__/ShowSurvey.component.test.ts
  - tests/Browser/SurveyPagesTest.php
---

# Apklausos

**Apklausos** skirtos studentų nuomonei rinkti. Apklausa parengiama platformoje, kitas žmogus ją
patvirtina, o atsakymai renkami LimeSurvey sistemoje. Platforma atsakymų nesaugo: rezultatai
parodomi gavus juos iš LimeSurvey tuo metu, kai jie atveriami.

Apklausų sąrašas pasiekiamas adresu `/mano/surveys`, o šablonai – `/mano/surveyTemplates`.

<ChangelogNote date="2026-12-31" title="Apklausos">

Naujos skiltys **Apklausos** ir **Šablonai** darbo srityje **Organizacija**.

</ChangelogNote>

<DocScreenshot name="survey-record" alt="Apklausos puslapis su būsena, laikotarpiu, anonimiškumo nuostata, klausimų skaičiumi ir tvirtintojais" caption="Apklausos puslapis Mano VU SA." />

## Kurį įrankį rinktis {#kuri-iranki-rinktis}

| Reikia                                                    | Įrankis                                        |
| --------------------------------------------------------- | ---------------------------------------------- |
| Anoniminės ar viešos studentų apklausos                   | Apklausa                                       |
| Registracijos į renginį ar prašymo su vardu ir kontaktais | [Forma](/organizacija/formos-ir-registracijos) |
| Greito balsavimo tarp kolegų prie įrašo                   | Apklausa [komentaruose](/visak/komentarai)     |

## Kaip tai veikia

### Būsenos {#busenos}

| Būsena              | Ką reiškia                                                    |
| ------------------- | ------------------------------------------------------------- |
| Juodraštis          | Apklausa rengiama, viską galima keisti                        |
| Laukia patvirtinimo | Pateikta tvirtinti, keisti nebegalima                         |
| Atmesta             | Grąžinta taisyti; ją galima pakeisti ir pateikti iš naujo     |
| Patvirtinta         | Ruošiama paskelbti                                            |
| Vykdoma             | Paskelbta; atsakymai priimami nuo pradžios iki pabaigos datos |
| Baigta              | Atsakymai nebepriimami                                        |

Jei paskelbti nepavyksta, apklausa lieka patvirtinta, o jos puslapyje rodoma klaida ir mygtukas
**Bandyti paskelbti dar kartą**. Pakartojus antra tos pačios apklausos kopija nesukuriama.

### Klausimai {#klausimai}

| Tipas                                       | Kam tinka                                                 |
| ------------------------------------------- | --------------------------------------------------------- |
| Trumpas, ilgas tekstas                      | Atsakymui savais žodžiais                                 |
| Vienas pasirinkimas, išskleidžiamas sąrašas | Vienam variantui; sąrašas – kai variantų daug             |
| Keli pasirinkimai                           | Keliems variantams                                        |
| Taip / Ne                                   | Trumpam atsakymui                                         |
| Vertinimas 1–5                              | Skaičiui be pavadinimų                                    |
| Likerto skalė                               | Vienam teiginiui su įvardytais taškais                    |
| Likerto skalė keliems teiginiams            | Lentelei: keli teiginiai, ta pati skalė                   |
| Skaičius                                    | Skaičiui; galima nurodyti ribas ir leisti tik sveikuosius |
| Data                                        | Datai                                                     |

Prie pasirinkimų galima leisti įrašyti savo atsakymą (**Kita**). Skalei yra paruošti sutikimo,
pasitenkinimo, dažnumo ir kokybės variantai; jų tekstai nukopijuojami į klausimą, todėl juos galima
keisti. **Neturiu nuomonės** į vidurkį neįskaičiuojama. Klausimų ir atsakymų kodai sukuriami automatiškai. Jei klausimas pridedamas iš šablono,
jis nukopijuojamas, todėl vėlesni šablono pakeitimai apklausos nekeičia.

Šalia LT ir EN jungiklio rodoma, kiek laukų ta kalba neužpildyta, o prie kiekvieno klausimo – kiek
trūksta jame. Skaičiuojami skilčių pavadinimai, klausimai, teiginiai ir atsakymų variantai, o skilties
įvadas ir pagalbos tekstas – tik jei įrašyti kita kalba. Po laukais rodomas tas pats tekstas kita
kalba, jei jis įrašytas. Privaloma tik lietuvių kalba.

Visi tekstai yra paprasti: HTML žymos ir `{…}` respondentui rodomi taip, kaip įrašyti.

### Šablonai {#sablonai}

<ChangelogNote date="2026-12-31" title="Šablonai">

Klausimus, skiltis ir visas apklausas galima kurti iš šablonų ir palyginti su jais.

</ChangelogNote>

Šablonas gali būti **klausimas**, **skiltis** arba **visa apklausa**. Jis priklauso padaliniui arba yra
bendras visiems. Šablono turinys keičiamas jo puslapyje, o kitiems tampa prieinamas paspaudus
**Paskelbti versiją**. Paskelbta versija nebesikeičia: pakeitus šabloną, skelbiama nauja.

Iš šablono turinys nukopijuojamas, ir viską galima keisti: tekstus, atsakymus, sąlygas, tvarką. Ryšys su
šablonu išlieka, kol klausimas ar skiltis neištrinami, net perkėlus juos į kitą skiltį ar pakeitus
apklausos padalinį. Apklausoje rodoma, iš kurio šablono ir versijos kas paimta, o šablono skirtuke
**Naudojama** – kur jis panaudotas. Panaudoto šablono visam laikui ištrinti negalima.

Paskelbus naujesnę versiją, apklausa lieka su sava, o jos puslapyje apie tai pranešama.

### Palyginimas su šablonu {#palyginimas}

Apklausos puslapyje rodoma, kiek klausimų ir skilčių pakeista, pridėta, pašalinta ar perkelta, o skirtuke
**Klausimai** galima įjungti **Palyginimas su šablonu**. Tą patį mato ir tvirtintojas, taip pat sprendimo
lange. Atskirai įspėjama, jei šablone apklausa anoniminė, o čia anonimiškumas išjungtas.

Lyginama su ta versija, iš kurios apklausa sukurta, todėl vėlesni šablono pakeitimai autoriui
nepriskiriami. Pavadinimas, datos, padalinys ir viešas sąrašas nelyginami. Nepakeista apklausa vis tiek
tvirtinama.

### Skiltys {#skiltys}

<ChangelogNote date="2026-12-31" title="Skiltys ir sąlygos">

Klausimai dedami į skiltis, o apklausos kelias gali priklausyti nuo atsakymų.

</ChangelogNote>

Kiekvienas klausimas yra skiltyje. Respondentui viena skiltis yra vienas puslapis su pavadinimu ir, jei
įrašytas, įvadu. Paprastai apklausai užtenka vienos skilties. Skilčių ir klausimų eiliškumas keičiamas
mygtuku **Keisti tvarką**; klausimą galima perkelti ir į kitą skiltį.

### Rodymo sąlygos ir keliai {#salygos}

Yra du būdai parodyti ne viską visiems:

- **Klausimo rodymo sąlyga** – klausimas rodomas tik tada, kai tinka ankstesnių klausimų atsakymai.
  Sąlygų gali būti kelios: turi tikti visos arba bent viena.
- **Skilties kelias** – po skilties galima eiti į kitą ar vėlesnę skiltį arba baigti apklausą. Kelias gali
  priklausyti nuo vieno tos skilties klausimo. Jis turi būti privalomas ir rodomas visada.

Kelias veda tik į priekį. Sąlyga „nėra“ ar „nepažymėta“ tinka tik atsakytam klausimui, todėl praleistas
klausimas jos neatitinka. Jei keičiant ar šalinant klausimą sugestų kitų klausimų sąlygos, platforma
parodo, kurios, ir paprašo patvirtinti.

Grįžęs atgal ir pakeitęs atsakymą, kuris lemia kelią, respondentas eina nauju keliu, o palikto kelio
atsakymai LimeSurvey ištrinami. Apklausos su skiltimi, į kurią niekas neveda, ar be klausimų pateikti
negalima.

### Rezultatai {#rezultatai}

<ChangelogNote date="2026-12-31" title="Apklausų rezultatai">

Paskelbtos apklausos puslapyje yra skirtukas **Rezultatai**.

</ChangelogNote>

Skirtuke **Rezultatai** rodoma kiekvieno klausimo statistika ir atskiri atsakymai. Skaičiuojami tik
užbaigti atsakymai, o procentai – nuo tų, kurie į klausimą atsakė. Prie klausimo parašyta, keliems
žmonėms jis rodytas.

Atsakymai kiekvieną kartą gaunami iš LimeSurvey ir platformoje neišsaugomi. Jei LimeSurvey nepasiekiama
arba apklausa ten pakeista, vietoj skaičių rodomas paaiškinimas.

Anoniminės apklausos rezultatai rodomi nuo 5 užbaigtų atsakymų. Atskiri atsakymai neturi laiko ir rodomi
atsitiktine tvarka. Vis dėlto žmogų kartais galima atpažinti iš to, ką jis parašė, todėl atsakymų
neplatink.

### Anonimiškumas {#anonimiskumas}

Anoniminėje apklausoje nesaugomas atsakymo laikas. IP adresas nesaugomas jokioje apklausoje, o
pradėto pildymo negalima pratęsti vėliau, nes tam reikėtų respondento el. pašto. Paskelbiant
patikrinama, ar LimeSurvey pritaikė anonimiškumo nuostatą.

### Viešas sąrašas {#viesas-sarasas}

Apklausa apklausų puslapyje rodoma tik pažymėjus **Rodyti viešame apklausų sąraše**. Nepažymėta
apklausa sąraše nerodoma, bet ją gali pildyti kiekvienas, turintis nuorodą. Pateikus tvirtinti, šios nuostatos keisti nebegalima.

## Veiksmai

1. Paspausk **Nauja apklausa**, jei nori, pasirink šabloną, ir įrašyk pavadinimą, padalinį, datas ir
   privatumo nuostatas.
2. Skirtuke **Klausimai** pridėk klausimų arba pasirink juos iš šablonų. Jei reikia, pridėk skilčių ir sąlygų.
   Paspausk **Išsaugoti klausimus**.
3. Paspausk **Teikti tvirtinti**.

Jei kolega pakeitė juodraštį, prieš išsaugant ar pateikiant reikia peržiūrėti naujausią versiją.
Klausimų redaktorius paprašys patvirtinti, jei įkeliant iš naujo būtų prarasti tavo pakeitimai. 4. Patvirtinus apklausą, jos puslapyje atsiranda **Atidaryti apklausą**, o ⋯ meniu – nuoroda dalytis. 5. Atsakymus žiūrėk skirtuke **Rezultatai**.

Atmestos apklausos puslapyje matoma tvirtintojo pastaba. Ankstesni sprendimai lieka skirtuke
**Patvirtinimas**.

## Kas ką gali {#teises}

| Veiksmas                                             | Kas gali                                                                                                      |
| ---------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| Kurti, keisti ir teikti apklausas                    | Turintys apklausų teises savo padalinyje                                                                      |
| Tvirtinti                                            | Einantys atsakomybę **Apklausų tvirtinimas** apklausos padalinyje                                             |
| Tvirtinti bet kurią apklausą, įskaitant savo         | Platformos administratorius (-ė)                                                                              |
| Matyti rezultatus                                    | Autorius (-ė), kol mato apklausą; turintys teisę keisti padalinio apklausas; platformos administratorius (-ė) |
| Kurti ir keisti padalinio šablonus                   | Turintys apklausų teises savo padalinyje                                                                      |
| Kurti ir keisti visiems padaliniams bendrus šablonus | Turintys apklausų teises visuose padaliniuose                                                                 |
| Ištrinti paskelbtą apklausą                          | Niekas: jos atsakymai lieka LimeSurvey                                                                        |

Apklausos puslapyje **Gali tvirtinti** rodo, kas gali priimti sprendimą. Sąraše nėra apklausos
autoriaus ir to, kas ją pateikia. Jei jame nieko nėra, apklausą pateikti gali tik platformos
administratorius (-ė). Administratoriams pranešimai ir užduotys apie apklausas nesiunčiami.

### Autorius ir istorija {#istorija}

Apklausos puslapyje ir sąraše rodoma, kas ją sukūrė, o filtras **Mano apklausos** palieka tik tavo.
⋯ meniu **Pakeitimų istorija** rodo, kas ir kada keitė nuostatas bei klausimus, pateikė, patvirtino ar
atmetė apklausą ir kas žiūrėjo rezultatus (kartą per dieną, be turinio). Paskelbimas ir užbaigimas pažymimi kaip sistemos veiksmai.

## Pranešimai ir automatizavimas

Tvirtintojai gauna pranešimą ir užduotį. Atsakymų skaičius atnaujinamas kas valandą, o prireikus –
⋯ meniu veiksmu **Atnaujinti atsakymų skaičių**.
