---
doc_status: reviewed
last_reviewed: 2026-11-30
title: Apklausų sistema
tests:
  - tests/Feature/Admin/Surveys/SurveyControllerTest.php
  - tests/Feature/Admin/Surveys/SurveyApprovalTest.php
  - tests/Feature/Admin/Surveys/SurveyQuestionTemplateControllerTest.php
  - tests/Feature/Admin/Surveys/PublishSurveyToLimeSurveyJobTest.php
  - tests/Unit/Services/LimeSurveyClientTest.php
  - tests/Unit/Services/LimeSurveyLssBuilderTest.php
  - tests/Feature/StagingIsolationTest.php
  - resources/js/Components/Surveys/__tests__/SurveyQuestionsEditor.component.test.ts
  - resources/js/Pages/Admin/Surveys/__tests__/ShowSurvey.component.test.ts
---

# Apklausų sistema

Šis puslapis aprašo, kaip apklausos veikia viduje. Kaip jomis naudotis, aprašyta gide
[Apklausos](/organizacija/apklausos).

## Dvi sistemos {#dvi-sistemos}

| Mano VU SA | LimeSurvey 7 |
|---|---|
| Apklausos tekstai, klausimai, klausimų bankas | Respondento puslapiai |
| Kas gali kurti ir kas tvirtina | Atsakymai |
| Būsena ir atsakymų **skaičius** | Pradžios ir pabaigos laikas paskelbus |

Patys atsakymai į Mano VU SA niekada neperkeliami. LimeSurvey užrakina paskelbtos apklausos
klausimus, todėl tvirtinama prieš paskelbimą.

## Duomenys {#duomenys}

| Modelis | Kas tai |
|---|---|
| `Survey` | Apklausa: padalinys, tekstai (LT ir EN), laikas, anonimiškumas, viešas sąrašas, būsena |
| `SurveyQuestion` | Apklausos klausimas; visas sąrašas išsaugomas vienu kartu |
| `SurveyQuestionTemplate` | Banko klausimas. Tuščias `tenant_id` – bendras visiems padaliniams |
| `Approval` | Sprendimas; bendra lentelė su rezervacijomis |

Banko klausimas į apklausą **kopijuojamas**. `survey_question_template_id` tik rodo, iš kur jis
atsirado, todėl banko pakeitimai apklausos nekeičia.

## Kelias nuo juodraščio iki atsakymų {#kelias}

1. **Juodraštis.** Keisti galima tik juodraštį arba atmestą apklausą (`Survey::isEditable()`).
2. **Teikimas** (`RequestSurveyApproval`). Reikia bent vieno klausimo ir bent vieno tvirtintojo (administratoriui tvirtintojo nereikia).
   Padidinamas `submission` numeris, ankstesni sprendimai pažymimi atšauktais, tvirtintojai gauna
   užduotį ir pranešimą.
3. **Sprendimas** (`ApprovalService::approve()`). Apklausos eilutė užrakinama ir palyginamas
   `submission`: iš seno skirtuko negalima patvirtinti versijos, kurios tvirtintojas nematė.
   Masiškai apklausos netvirtinamos.
4. **Paskelbimas** (`PublishSurveyToLimeSurveyJob` → `PublishSurvey`). Žr. žemiau.
5. **Atsakymų skaičius** (`limesurvey:sync-stats`, kas valandą). Pasibaigus laikui apklausa tampa
   baigta, bet tik gavus galutinį skaičių.

## Kas tvirtina {#kas-tvirtina}

Tvirtintojus nustato atsakomybės paskirtis `ResponsibilityPurpose::SurveyApproval`, o ne leidimas.
`GetSurveyApprovers` paima šiandien tą atsakomybę einančius žmones apklausos padalinyje ir atmeta
autorių bei teikėją. Jie gauna užduotį ir pranešimą.

Platformos administratoriai gali patvirtinti bet kurią apklausą, įskaitant savo
(`Survey::canBeApprovedBy()`), bet niekada nėra kviečiami. Todėl apklausą be tvirtintojų gali pateikti
tik administratorius: kito žmogaus pateikta liktų nepastebėta.

Apklausos puslapyje **Gali tvirtinti** rodomas tas pats sąrašas. Juodraštyje jis skaičiuojamas taip,
lyg apklausą teiktų ją atsivertęs žmogus. Kai tvirtintojai pasikeičia, atviras užduotis perskirsto
`SurveyReviewTaskSynchronizer`.

Kurti, keisti ir trinti leidžia `surveys.*` teisės; klausimų bankas naudoja tas pačias.

## Istorija {#istorija}

`Survey` registruoja savo nuostatas, būseną ir teikėją (`LogsModelActivity`). Klausimai išsaugomi visas
sąrašas iš karto, todėl `SyncSurveyQuestions` įrašo jo tekstą prieš ir po (`Survey::questionOutline()`).
Eilės darbų pakeitimai neturi autoriaus ir rodomi kaip sistemos.

## Paskelbimas {#paskelbimas}

RemoteControl neturi komandos klausimui pridėti, todėl `LimeSurveyLssBuilder` sugeneruoja visą `.lss`
dokumentą ir jis importuojamas.

Kiekvieną žingsnį galima kartoti:

1. Numeris **rezervuojamas ir išsaugomas prieš importą**, todėl pakartojimas randa, ką sukūrė
   ankstesnis bandymas.
2. Lauke `admin` įrašomas mūsų ženklas (`vusa.lt` ir apklausos ID). Svetima apklausa niekada neperimama.
3. Po importo palyginami klausimai, variantai ir atsakymai, nes LimeSurvey netinkamus kodus tyliai
   pakeičia arba išmeta.
4. Nustatomos privatumo nuostatos ir laikas, apklausa aktyvuojama.
5. Dar kartą perskaitomi anonimiškumas, IP, laiko žymos ir kitos privatumo nuostatos. Nesutapus
   apklausa nelaikoma paskelbta.

LimeSurvey pusėje **niekas netrinama automatiškai**. Du procesai tos pačios apklausos vienu metu
neskelbia. Nepavykus apklausa lieka patvirtinta su klaida, o bandyti galima iš jos puslapio.

## LimeSurvey spąstai {#spastai}

- Klaida dažnai grąžinama kaip sėkmė (HTTP 200).
- Keli pasirinkimai yra `subquestions`, o ne `answers`.
- Tekstas yra HTML, o `{…}` vykdomas kaip išraiška, todėl viskas užkoduojama.
- Laikai lyginami UTC, be laiko juostos.

Visas sąrašas: `.ai/rules/limesurvey.md`.

## Išvaizda {#isvaizda}

Tema `docker/limesurvey/theme/vusa` paveldi LimeSurvey `vanilla` temą: vusa.lt spalvos ir šriftas, tik
šviesus režimas, LT ir EN kalbų meniu, savas pradinis ir klaidų puslapis. Spalvos nukopijuotos, todėl
pakeitus svetainės spalvas jas reikia pakeisti ir temoje.

## Vietinė aplinka {#vietine-aplinka}

```bash
COMPOSE_PROFILES=limesurvey ./vendor/bin/sail up -d
docker/limesurvey/seed.sh
./vendor/bin/sail artisan limesurvey:ping
```

`.env` reikšmės yra `.env.example`. Vietinė programa jungiasi tik prie vietinio LimeSurvey, o staging
aplinka – prie jokio, net jei `.env` nurodytas tikras serveris.

`limesurvey:build-lss {apklausa}` išsaugo dokumentą į failą: jį importavus per LimeSurvey langą matyti,
ar klaida dokumente, ar ryšyje.

## Ko sistema nedaro {#ribos}

- Lentelinių (matricos) klausimų ir asmeninių kvietimo kodų.
- Atsakymų eksporto ar analizės Mano VU SA: tam naudojamas LimeSurvey.
- Nepažymėta „Rodyti viešame apklausų sąraše“ apklausa tik nerodoma sąraše. Turintis nuorodą ją gali pildyti.
- Paskelbtos apklausos stabdymo iš Mano VU SA: tai daroma LimeSurvey.
- CI neturi LimeSurvey, todėl testai naudoja jo imitaciją. Pakeitus LimeSurvey versiją, kelią reikia
  patikrinti vietinėje aplinkoje.
