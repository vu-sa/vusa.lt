---
doc_status: reviewed
title: Teisės ir atsakomybės
last_reviewed: 2026-11-08
tests:
  - tests/Feature/Permissions/MeetingPermissionsTest.php
  - tests/Feature/Admin/Search/SearchVisibilityParityTest.php
  - tests/Feature/Permissions/BaselineAccessTest.php
  - resources/js/Features/Admin/PermissionMatrix/__tests__/PermissionMatrix.component.test.ts
  - tests/Feature/Admin/Permissions/ResponsibilityControllerTest.php
  - tests/Feature/System/PermissionCatalogTest.php
  - tests/Feature/Permissions/RoleChangeRevokesAccessTest.php
  - tests/Feature/System/ModelPermissionSeederTest.php
---

# Teisės ir atsakomybės

Teisės nustato, kokius įrašus gali matyti ir tvarkyti. Kasdieniame darbe teisės sudedamos į
[atsakomybes](/pagrindai/atsakomybes), atsakomybės suteikiamos **pareigybėms**, o narys teises
gauna eidamas pareigybę. Savo prieigą gali pasitikrinti puslapyje
[Atsakomybės ir pareigybės](/mano/paskyra-ir-prieiga#prieiga).

<DocScreenshot name="my-roles" alt="Atsakomybės ir pareigybės: dabartinės pareigybės su datomis ir atsakomybėmis bei prieinamos darbo sritys" caption="Puslapyje „Atsakomybės ir pareigybės“ matai savo pareigas ir skiltis, kurias jos atveria." href="/mano/profile/roles" />

## Ką gali kiekvienas narys {#bazine-prieiga}

<ChangelogNote date="2026-10-02" title="Rolė prideda prieigą prie bendro pagrindo">

Vieša institucijų ir posėdžių informacija, problemos ir ištekliai pasiekiami be papildomos
atsakomybės. Savo pareigų metu vykusių posėdžių prieiga išlieka ir pareigoms pasibaigus; tai
nesuteikia prieigos prie vėlesnių neviešų posėdžių.

</ChangelogNote>

Kiekvienas prisijungęs narys turi bazinę prieigą net neturėdamas jokios atsakomybės (atsakomybės
prideda tik tai, kas ją viršija):

| Įrašai | Ką gali kiekvienas narys |
|---|---|
| Institucijos | Matyti sąrašą ir aktyvių institucijų viešą informaciją; savo ir su jomis susietas institucijas – pilnai |
| Posėdžiai ir klausimai | Matyti viešus bei savo / sekamų / sekretoriaujamų institucijų posėdžius; redaguoti savo institucijų posėdžius, vykusius tavo pareigų laikotarpiu (ir pareigoms pasibaigus). Plačiau – [Posėdžių teisės](/visak/posedziai#teises) |
| Problemos | Matyti visų padalinių problemas |
| Ištekliai | Matyti visus išteklius |
| Pareigybės | Matyti savo dabartines ir buvusias pareigybes bei laikotarpius |
| Užduotys | Matyti ir atlikti tau priskirtas užduotis (savų užduočių ištrinti negalima) |
| Komentarai | Komentuoti visur, kur matai įrašą; savo komentarą redaguoti 15 min., o ištrinti – bet kada |
| Rezervacijos | Kurti rezervacijas; matyti ir keisti tas, kuriose dalyvauji; ištrinti savo rezervaciją, kol nė vienas jos daiktas nepatvirtintas |
| Nariai | Matyti ir redaguoti savo paskyrą (**Paskyra**) |

## Dažniausios atsakomybės {#roles}

| Atsakomybė | Kam skiriama | Ką leidžia | Aprašyta |
|---|---|---|---|
| **Studentų atstovas** | Pareigybėms su tipu „Studentų atstovas“ | Fiksuoti savo institucijų posėdžius, kelti problemas | [ViSAK](/visak/) |
| **Problemų redaktorius** | Pareigybėms su tipu „Koordinatorius (-ė)“ | Kelti ir tvarkyti padalinio problemas | [Problemos](/visak/problemos) |
| **Išteklių administratorius** | Padalinio pirmininkui ir administratoriui | Tvarkyti padalinio daiktus ir jų rezervacijas | [Rezervacijos](/rezervacijos/#istekliu-administratorius) |
| **Padalinio puslapių redaktorius** | Tvarkantiems padalinio svetainės tekstus | Redaguoti esamus padalinio puslapius | [Puslapiai](/svetaine/puslapiai) |

Atsakomybės, kurių pavadinime yra **„Centrinio biuro“**, leidžia tą patį visuose padaliniuose.

### Atsakomybės pagal pareigybės tipą {#roles-pagal-pareigybes-tipa}

Pareigybė atsakomybę gali gauti tiesiogiai, per pareigybės tipą arba per instituciją. Kaip tai
veikia ir kas gali priskirti tipus, aprašyta [Atsakomybėse](/pagrindai/atsakomybes), o pačių
atsakomybių ir jų leidimų tvarkymas – [Sistema → Atsakomybės ir leidimai](/sistema/roles-ir-leidimai).

## Kaip sistema nusprendžia {#kaip-sistema-nusprendzia}

1. **Superadministratorius** gali viską; kiekvienam nariui galioja ir [bazinė prieiga](#bazine-prieiga).
2. Tikrinamos tiesiogiai paskyrai priskirtos teisės.
3. Tikrinamos teisės, gautos per pareigybių atsakomybes.
4. Pagal apimtį (**Savo**, **Padalinyje**, **Visur**) nustatoma, kuriems įrašams teisė galioja.

Jei teisės neturi, sistema jos neišplečia (nerodo „bent jau savo padalinio“). Pakeitus atsakomybės
teises, suteikimus ar pareigybės tipus, nauja prieiga galioja nuo kito puslapio atvėrimo.

::: info Kodėl kai kurių puslapių nematai
Skiltys ir mygtukai, kuriems neturi teisių, paslepiami. Tiesiogiai atidarius tokį adresą, rodomas
puslapis „Prieiga uždrausta“.
:::

Kiekviename gido puslapyje skyrius **Kas ką gali** nurodo, kurios atsakomybės ką leidžia.
