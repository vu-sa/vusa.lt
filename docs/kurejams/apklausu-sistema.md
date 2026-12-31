---
doc_status: reviewed
last_reviewed: 2026-12-31
title: Apklausų sistema
tests:
  - tests/Feature/Admin/Surveys/SurveyControllerTest.php
  - tests/Feature/Admin/Surveys/SurveyApprovalTest.php
  - tests/Feature/Admin/Surveys/SurveyTemplateControllerTest.php
  - tests/Feature/Admin/Surveys/SurveyComparisonTest.php
  - tests/Unit/Support/SurveyComparisonTest.php
  - tests/Feature/Admin/Surveys/PublishSurveyToLimeSurveyJobTest.php
  - tests/Feature/Api/Admin/SurveyResultApiControllerTest.php
  - tests/Unit/Support/SurveyFlowTest.php
  - tests/Unit/Support/SurveyResultsTest.php
  - tests/Unit/Services/LimeSurveyClientTest.php
  - tests/Unit/Services/LimeSurveyLssBuilderTest.php
  - tests/Feature/StagingIsolationTest.php
  - resources/js/Features/Admin/Surveys/__tests__/SurveyQuestionsEditor.component.test.ts
  - resources/js/Pages/Admin/Surveys/__tests__/ShowSurvey.component.test.ts
---

# Apklausų sistema

Šis puslapis aprašo, kaip apklausos veikia viduje. Kaip jomis naudotis, aprašyta gide
[Apklausos](/organizacija/apklausos).

## Dvi sistemos {#dvi-sistemos}

| Mano VU SA                             | LimeSurvey 7                          |
| -------------------------------------- | ------------------------------------- |
| Apklausos tekstai, klausimai, šablonai | Respondento puslapiai                 |
| Kas gali kurti ir kas tvirtina         | Atsakymai                             |
| Būsena ir atsakymų **skaičius**        | Pradžios ir pabaigos laikas paskelbus |

Atsakymai gaunami tik juos žiūrint ir niekur neišsaugomi (žr. [Rezultatai](#rezultatai)). LimeSurvey užrakina paskelbtos apklausos
klausimus, todėl tvirtinama prieš paskelbimą.

## Duomenys {#duomenys}

| Modelis                 | Kas tai                                                                                     |
| ----------------------- | ------------------------------------------------------------------------------------------- |
| `Survey`                | Apklausa: padalinys, tekstai (LT ir EN), laikas, anonimiškumas, viešas sąrašas, būsena      |
| `SurveySection`         | Skiltis: pavadinimas, įvadas ir kas po jos. Apklausa visada turi bent vieną                 |
| `SurveyQuestion`        | Skilties klausimas. Visas medis išsaugomas vienu kartu, o ID išlieka                        |
| `SurveyTemplate`        | Klausimo, skilties ar apklausos šablonas. Tuščias `tenant_id` – bendras visiems padaliniams |
| `SurveyTemplateVersion` | Paskelbta versija: visas medis JSON. Niekada nekeičiama                                     |
| `Approval`              | Sprendimas; bendra lentelė su rezervacijomis                                                |

Šablonas į apklausą **kopijuojamas**. Apklausa, skiltis ir klausimas turi `survey_template_version_id`, o
skiltis ir klausimas – dar ir `template_key`, nuolatinį mazgo raktą, vienodą visose versijose.

## Šablonai ir ryšys {#sablonai}

Redaguojamas `draft` (su `revision`, kad du žmonės neperrašytų vienas kito), o `PublishSurveyTemplate` iš jo
padaro versiją po tų pačių patikrų kaip teikiant apklausą. Naudoti galima tik versijas. Versijos saugomos
JSON, nes turi likti tokios, kokios buvo nukopijuotos, ir niekada nepatekti į apklausų sąrašus, tvirtinimą ar
statistiką.

Ryšį nustato serveris: esamai eilutei paliekamas turimas, naujai tikrinama, ar versija prieinama ir turi tokį
raktą (`SurveyTemplateLinks`). Panaudotos versijos saugo išorinis raktas ir `SurveyTemplateUsage`.

`SurveyComparison` lygina du `SurveyTree`: apklausos ir versijos. Kiekviena eilutė lyginama su savo šaltiniu,
niekas nesaugoma. ID nelyginami: sąlygos ir keliai prieš lyginant perrašomi šablono raktais.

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

## Sąlygos ir keliai {#salygos}

Taisyklės saugomos kaip duomenys, niekada kaip formulės.

| Kur       | Laukas                                                                                          |
| --------- | ----------------------------------------------------------------------------------------------- |
| Klausimas | `visible_if`: `{match, rules: [{question_id, row?, operator, value}]}`, tik ankstesni klausimai |
| Skiltis   | `next_section_id`, `ends_survey`, `decides_by_question_id`, `branches`                          |

`SurveyFlow` iš skilčių sudaro grafą, `RelevanceCompiler` paverčia jį LimeSurvey sąlygomis, o
`RuleEvaluator` tas pačias taisykles pritaiko gautam atsakymui. Skilties sąlyga yra visų kelių į ją
„arba“; kur keliai vėl susieina, imama išsiskyrimo vietos sąlyga. Ilgesnė nei 4000 ženklų neleidžiama.

Naršyklėje tas pačias taisykles kartoja `surveyFlow.ts`; ką nors keičiant reikia keisti abi puses.

## Klausimų tipai {#tipai}

`SurveyQuestionType` turi savo reikšmes, o LimeSurvey kodą grąžina `limeSurveyType()`, nes vienas
pasirinkimas ir Likerto skalė ten yra tas pats `L`. `SurveyScale` yra tik pradiniai tekstai: jie
nukopijuojami į klausimą.

## Rezultatai {#rezultatai}

`SurveyResultsService` patikrina ženklą `admin` lauke, gauna užbaigtus atsakymus (`export_responses`) ir
palygina stulpelius. `SurveyResults` viską suskaičiuoja atmintyje. Rezultatai grąžinami atskira užklausa,
todėl nepatenka ir į naršyklės istoriją; atsakymas pažymėtas `no-store`, Telescope įrašymas sustabdomas.
Nieko nerašoma į duomenų bazę, talpyklą, sesiją, eilę ar žurnalą (`SurveyResultApiControllerTest`).

„Nerodyta“ nustatoma pagal mūsų taisykles, nes skaičiaus ir datos LimeSurvey neatskiria nuo neatsakytų.
Mažiausias anoniminės apklausos atsakymų skaičius yra `services.limesurvey.minimum_responses`.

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

Kurti, keisti ir trinti leidžia `surveys.*` teisės. Apklausų autoriai gali pasirinkti padalinio
ir bendruosius paskelbtus šablonus. Šablonų bibliotekai atverti reikia skaitymo teisės.

Diegiant esamoje duomenų bazėje `permissions:sync` prideda leidimų pavadinimus.
Teisių matricoje pasirinktoms rolėms suteik tik jų darbui reikalingas `surveys.*` teises ir paskirk
apklausų tvirtinimo atsakomybę tinkamoms pareigybėms. `ResponsibilitySeeder` yra pradinis pavyzdys,
nes visas jo paleidimas perrašo atitinkamų rolių leidimų rinkinius.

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
3. Po importo palyginama skilčių ir klausimų tvarka, sąlygos, privalomumas, ribos, variantai ir atsakymai,
   nes LimeSurvey netinkamus kodus tyliai pakeičia arba išmeta.
4. Nustatomos privatumo nuostatos ir laikas, apklausa aktyvuojama.
5. Dar kartą perskaitomi anonimiškumas, IP, laiko žymos ir kitos privatumo nuostatos. Nesutapus
   apklausa nelaikoma paskelbta.

LimeSurvey pusėje **niekas netrinama automatiškai**. Du procesai tos pačios apklausos vienu metu
neskelbia. Nepavykus apklausa lieka patvirtinta su klaida, o bandyti galima iš jos puslapio.

## LimeSurvey spąstai {#spastai}

- Klaida dažnai grąžinama kaip sėkmė (HTTP 200).
- Keli pasirinkimai ir lentelės teiginiai yra `subquestions`, o ne `answers`.
- Kodą `Q1` sąlygoje LimeSurvey laiko savo stulpeliu ir pakeičia numerį, todėl `Q` su skaičiumi draudžiamas.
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

- Asmeninių kvietimo kodų.
- Atsakymų eksporto, grupių palyginimo ir viešų rezultatų: tam naudojamas LimeSurvey.
- Nepažymėta „Rodyti viešame apklausų sąraše“ apklausa tik nerodoma sąraše. Turintis nuorodą ją gali pildyti.
- Paskelbtos apklausos stabdymo iš Mano VU SA: tai daroma LimeSurvey.
- CI neturi LimeSurvey, todėl testai naudoja jo imitaciją. Pakeitus LimeSurvey versiją, kelią reikia
  patikrinti vietinėje aplinkoje.
