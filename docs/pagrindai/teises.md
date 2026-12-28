---
doc_status: reviewed
title: Teisės
last_reviewed: 2026-12-25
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

# Teisės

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

| Įrašai                 | Ką gali kiekvienas narys                                                                                                                                                                                                                                                             |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Institucijos           | Matyti sąrašą ir aktyvių institucijų viešą informaciją; savo ir su jomis susietas institucijas – pilnai                                                                                                                                                                              |
| Posėdžiai ir klausimai | Matyti viešus bei savo / sekamų / sekretoriaujamų institucijų posėdžius; pasibaigus sekretoriaus kadencijai – jos posėdžius; redaguoti savo institucijų posėdžius, vykusius tavo pareigų laikotarpiu (ir pareigoms pasibaigus). Plačiau – [Posėdžių teisės](/visak/posedziai#teises) |
| Problemos              | Matyti visų padalinių problemas                                                                                                                                                                                                                                                      |
| Ištekliai              | Matyti visus išteklius                                                                                                                                                                                                                                                               |
| Pareigybės             | Matyti savo dabartines ir buvusias pareigybes bei laikotarpius                                                                                                                                                                                                                       |
| Užduotys               | Matyti ir atlikti tau priskirtas užduotis (savų užduočių ištrinti negalima)                                                                                                                                                                                                          |
| Komentarai             | Komentuoti visur, kur matai įrašą; savo komentarą redaguoti 15 min., o ištrinti – bet kada                                                                                                                                                                                           |
| Rezervacijos           | Kurti rezervacijas; matyti ir keisti tas, kuriose dalyvauji; ištrinti savo rezervaciją, kol nė vienas jos daiktas nepatvirtintas                                                                                                                                                     |
| Nariai                 | Matyti ir redaguoti savo paskyrą (**Paskyra**)                                                                                                                                                                                                                                       |

## Atsakomybės {#roles}

| Atsakomybė                                                | Kam skiriama                                                         | Ką leidžia                                                                                                                                                                                                                                                 | Aprašyta                                                                         |
| --------------------------------------------------------- | -------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| **Vadovauti padaliniui**                                  | Pareigybės tipui „Padalinio ar iniciatyvos vadovas (-ė)“             | Tvarkyti padalinio svetainės turinį, failus, dokumentus, institucijas, posėdžius, darbotvarkes, problemas, tikslus, užduotis, pareigybes, narius, formas, rezervacijas ir išteklius                                                                        | [ViSAK](/visak/), [Svetainė](/svetaine/), [Organizacija](/organizacija/)         |
| **Redaguoti vusa.lt padalinio puslapio informaciją**      | Pareigybės tipui „Komunikacijos koordinatorius (-ė)“                 | Tvarkyti padalinio puslapius, naujienas, kalendorių, banerius, greitąsias nuorodas, failus, dokumentus, formas, studijų programas ir rinkinius, narius, pareigybes, institucijas, posėdžius ir tikslus                                                     | [Svetainė](/svetaine/)                                                           |
| **Koordinuoti studentų (-čių) atstovus (-es) padalinyje** | Pareigybės tipui „Studentų (-čių) atstovų (-ių) koordinatorius (-ė)“ | Koordinuoti padalinio studentų atstovus (sistemos paskirtis), tvarkyti padalinio institucijas, posėdžius, darbotvarkes, problemas, dokumentus, pareigybes, narius, formas, puslapius, studijų programas bei rinkinius, matyti ir trinti padalinio užduotis | [ViSAK](/visak/)                                                                 |
| **Atstovauti studentams (-ėms) savo darinyje**            | Pareigybės tipui „Studentų (-čių) atstovas (-ė)“                     | Atstovauti studentams savo institucijose (sistemos paskirtis), fiksuoti ir tvarkyti jų posėdžius, kelti ir redaguoti padalinio problemas                                                                                                                   | [ViSAK](/visak/)                                                                 |
| **Registruoti padalinio susirinkimus ir dokumentus**      | Pareigybės tipui „Administratorius (-ė)“                             | Fiksuoti ir tvarkyti savo institucijų posėdžius, tvarkyti padalinio kalendoriaus renginius ir archyvo dokumentus                                                                                                                                           | [Posėdžiai](/visak/posedziai), [Dokumentai](/visak/dokumentai)                   |
| **Administruoti padalinio rezervacijas ir resursus**      | Pareigybės tipui „Administratorius (-ė)“                             | Tvarkyti padalinio išteklius ir rezervacijas bei gauti rezervacijų peržiūras (sistemos paskirtis)                                                                                                                                                          | [Rezervacijos](/rezervacijos/#istekliu-administratorius)                         |
| **Vykdyti narių priėmimą padalinyje**                     | Pareigybės tipui „Žmogiškųjų išteklių koordinatorius (-ė)“           | Gauti ir matyti naujų narių registracijas savo padalinyje (sistemos paskirtis)                                                                                                                                                                             | [Formos ir registracijos](/organizacija/formos-ir-registracijos)                 |
| **Atnaujinti ir tvarkyti problemų sąrašą**                | Pareigybės tipui „Koordinatorius (-ė)“                               | Kelti, redaguoti ir trinti padalinio problemas                                                                                                                                                                                                             | [Problemos](/visak/problemos)                                                    |
| **Redaguoti savo iniciatyvų informaciją ir resursus**     | Suteikiama atskirai                                                  | Tvarkyti iniciatyvos kalendorių, formas, narius, pareigybes, institucijas (be trynimo), problemas (be trynimo), rezervacijas ir išteklius                                                                                                                  | [Organizacija](/organizacija/), [Rezervacijos](/rezervacijos/)                   |
| **Matyti visas VU SA atstovavimo veiklas**                | Suteikiama atskirai                                                  | Peržiūrėti (be redagavimo) visų padalinių institucijas, posėdžius, darbotvarkes, užduotis, pareigybes, narius, formas, konferencijas ir studijų programas                                                                                                  | [Padaliniai](/visak/padaliniai), [Užduočių suvestinė](/visak/uzduociu-suvestine) |
| **Valdyti VU SA rezervacijos sistemą**                    | Suteikiama atskirai                                                  | Tvarkyti visų padalinių rezervacijas ir išteklius, įskaitant galutinį išteklių ištrynimą                                                                                                                                                                   | [Rezervacijos](/rezervacijos/#centrinio-biuro)                                   |
| **Revizuoti VU SA veiklą**                                | Suteikiama atskirai                                                  | Peržiūrėti visų padalinių įrašus, nustatymus ir atsakomybes; tvarkyti savo padalinio renginius, naujienas ir dokumentus, savo institucijų posėdžius ir failus (be trynimo)                                                                                 | [ViSAK](/visak/), [Svetainė](/svetaine/)                                         |
| **Pilnai administruoti ir matyti vusa.lt**                | Suteikiama atskirai                                                  | Tvarkyti visų padalinių svetainės turinį, posėdžius, institucijas, pareigybes, narius, formas, konferencijas, rezervacijas, išteklius, užduotis ir ryšius; matyti atsakomybes, leidimus, tipus ir nustatymus                                               | [Sistema](/sistema/roles-ir-leidimai)                                            |

### Atsakomybės pagal pareigybės tipą {#roles-pagal-pareigybes-tipa}

Pareigybė atsakomybę gali gauti tiesiogiai, per pareigybės tipą arba per instituciją. Kaip tai
veikia ir kas gali priskirti tipus, aprašyta [Atsakomybėse](/pagrindai/atsakomybes), o pačių
atsakomybių ir jų leidimų tvarkymas – [Sistema → Atsakomybių tvarkymas](/sistema/roles-ir-leidimai).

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
