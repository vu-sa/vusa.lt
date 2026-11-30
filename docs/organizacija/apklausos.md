---
doc_status: reviewed
title: Apklausos
last_reviewed: 2026-11-30
tests:
  - tests/Feature/Admin/Surveys/SurveyControllerTest.php
  - tests/Feature/Admin/Surveys/SurveyApprovalTest.php
  - tests/Feature/Admin/Surveys/SurveyQuestionTemplateControllerTest.php
  - tests/Feature/Admin/Surveys/PublishSurveyToLimeSurveyJobTest.php
  - tests/Feature/Api/Admin/SurveyApiControllerTest.php
  - tests/Unit/Services/LimeSurveyLssBuilderTest.php
  - resources/js/Components/Surveys/__tests__/SurveyQuestionsEditor.component.test.ts
  - resources/js/Pages/Admin/Surveys/__tests__/ShowSurvey.component.test.ts
---

# Apklausos

**Apklausos** skirtos studentų nuomonei rinkti. Apklausa parengiama platformoje, kitas žmogus ją
patvirtina, o atsakymai renkami LimeSurvey sistemoje. Platformoje matomas tik atsakymų skaičius.

Apklausų sąrašas pasiekiamas adresu `/mano/surveys`, o klausimų bankas – `/mano/surveyQuestionTemplates`.

<ChangelogNote date="2026-11-30" title="Apklausos">

Naujos skiltys **Apklausos** ir **Klausimų bankas** darbo srityje **Organizacija**.

</ChangelogNote>

## Kurį įrankį rinktis {#kuri-iranki-rinktis}

| Reikia | Įrankis |
|---|---|
| Anoniminės ar viešos studentų apklausos | Apklausa |
| Registracijos į renginį ar prašymo su vardu ir kontaktais | [Forma](/organizacija/formos-ir-registracijos) |
| Greito balsavimo tarp kolegų prie įrašo | Apklausa [komentaruose](/visak/komentarai) |

## Kaip tai veikia

### Būsenos {#busenos}

| Būsena | Ką reiškia |
|---|---|
| Juodraštis | Apklausa rengiama, viską galima keisti |
| Laukia patvirtinimo | Pateikta tvirtinti, keisti nebegalima |
| Atmesta | Grąžinta taisyti; ją galima pakeisti ir pateikti iš naujo |
| Patvirtinta | Ruošiama paskelbti |
| Vykdoma | Paskelbta; atsakymai priimami nuo pradžios iki pabaigos datos |
| Baigta | Atsakymai nebepriimami |

Jei paskelbti nepavyksta, apklausa lieka patvirtinta, o jos puslapyje rodoma klaida ir mygtukas
**Bandyti paskelbti dar kartą**. Pakartojus antra tos pačios apklausos kopija nesukuriama.

### Klausimai {#klausimai}

Galimi penki tipai: trumpas tekstas, ilgas tekstas, vienas pasirinkimas, keli pasirinkimai ir
vertinimas 1–5. Klausimų ir atsakymų kodai sukuriami automatiškai. Jei klausimas pridedamas iš banko,
į apklausą nukopijuojamas jo tekstas, todėl vėlesni banko pakeitimai apklausos nekeičia.

Šalia LT ir EN jungiklio rodoma, kiek laukų ta kalba neužpildyta, o prie kiekvieno klausimo – kiek
trūksta jame. Skaičiuojami klausimai, atsakymų variantai ir grupės pavadinimas, o pagalbos tekstas – tik
jei įrašytas kita kalba. Po laukais rodomas tas pats tekstas kita
kalba, jei jis įrašytas. Privaloma tik lietuvių kalba.

Visi tekstai yra paprasti: HTML žymos ir `{…}` respondentui rodomi taip, kaip įrašyti.

### Anonimiškumas {#anonimiskumas}

Anoniminėje apklausoje nesaugomas atsakymo laikas. IP adresas nesaugomas jokioje apklausoje, o
pradėto pildymo negalima pratęsti vėliau, nes tam reikėtų respondento el. pašto. Paskelbiant
patikrinama, ar LimeSurvey pritaikė anonimiškumo nuostatą.

### Viešas sąrašas {#viesas-sarasas}

Apklausa apklausų puslapyje rodoma tik pažymėjus **Rodyti viešame apklausų sąraše**. Nepažymėta
apklausa sąraše nerodoma, bet ją gali pildyti kiekvienas, turintis nuorodą. Pateikus tvirtinti, šios nuostatos keisti nebegalima.

## Veiksmai

1. Paspausk **Nauja apklausa** ir įrašyk pavadinimą, padalinį, datas ir privatumo nuostatas.
2. Skirtuke **Klausimai** pridėk klausimų arba pasirink juos iš banko. Paspausk **Išsaugoti klausimus**.
3. Paspausk **Teikti tvirtinti**.
4. Patvirtinus apklausą, jos puslapyje atsiranda **Atidaryti apklausą**, o ⋯ meniu – nuoroda dalytis.

Atmestos apklausos puslapyje matoma tvirtintojo pastaba. Ankstesni sprendimai lieka skirtuke
**Patvirtinimas**.

## Kas ką gali {#teises}

| Veiksmas | Kas gali |
|---|---|
| Kurti, keisti ir teikti apklausas | Turintys apklausų teises savo padalinyje |
| Tvirtinti | Einantys atsakomybę **Apklausų tvirtinimas** apklausos padalinyje |
| Tvirtinti bet kurią apklausą, įskaitant savo | Platformos administratorius (-ė) |
| Kurti visiems padaliniams bendrus banko klausimus | Turintys apklausų teises visuose padaliniuose |
| Ištrinti paskelbtą apklausą | Niekas: jos atsakymai lieka LimeSurvey |

Apklausos puslapyje **Gali tvirtinti** rodo, kas gali priimti sprendimą. Sąraše nėra apklausos
autoriaus ir to, kas ją pateikia. Jei jame nieko nėra, apklausą pateikti gali tik platformos
administratorius (-ė). Administratoriams pranešimai ir užduotys apie apklausas nesiunčiami.

### Autorius ir istorija {#istorija}

Apklausos puslapyje ir sąraše rodoma, kas ją sukūrė, o filtras **Mano apklausos** palieka tik tavo.
⋯ meniu **Pakeitimų istorija** rodo, kas ir kada keitė nuostatas bei klausimus, pateikė, patvirtino ar
atmetė apklausą. Paskelbimas ir užbaigimas pažymimi kaip sistemos veiksmai.

## Pranešimai ir automatizavimas

Tvirtintojai gauna pranešimą ir užduotį. Atsakymų skaičius atnaujinamas kas valandą, o prireikus –
⋯ meniu veiksmu **Atnaujinti atsakymų skaičių**.

## Techninė informacija

Visa sandara aprašyta kūrėjų puslapyje `/kurejams/apklausu-sistema`.

Ryšys su LimeSurvey 7 veikia per „RemoteControl 2“ (JSON-RPC) ir įjungiamas `LIMESURVEY_ENABLED`.
Vietinė aplinka paleidžiama `COMPOSE_PROFILES=limesurvey`, po to – `docker/limesurvey/seed.sh`.
Tvirtintojus nustato `ResponsibilityPurpose::SurveyApproval`.
