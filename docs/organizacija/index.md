---
doc_status: reviewed
last_reviewed: 2026-12-25
title: Organizacija
---

# Organizacija

Darbo sritis **Organizacija** skirta žmonėms ir struktūrai: nariams, pareigybėms, padaliniams,
studijų programoms, formoms ir registracijoms. Čia keičiasi, **kas** eina kokias pareigas, o nuo to
priklauso ir jų teisės platformoje.

**Organizacijos apžvalga** taip pat parodo padalinius, kuriems trūksta dabar dirbančio
[studentų atstovų koordinatoriaus](/pagrindai/atsakomybes).

<DocScreenshot name="user-record" alt="Nario puslapis: el. paštas, telefonas, dabartinės ir buvusios pareigos su datomis" caption="Organizacijos srityje tvarkomi nariai, pareigybės, padaliniai, konferencijos ir registracijos." />

## Kas mato šią sritį

| Skiltis                                                 | Adresas                        | Kas mato                                                                        |
| ------------------------------------------------------- | ------------------------------ | ------------------------------------------------------------------------------- |
| Apžvalga                                                | `/mano/dashboard/organizacija` | Visi, kurie mato bent vieną kitą skiltį                                         |
| Nariai                                                  | `/mano/users`                  | Turintys teisę matyti naudotojus                                                |
| Pareigybės                                              | `/mano/duties`                 | Turintys teisę matyti pareigybes                                                |
| Pareigybių atnaujinimas                                 | `/mano/duties-update-users`    | Turintys teisę kurti pareigybes                                                 |
| [Laikotarpių tvarkyklė](/visak/pareigybiu-laikotarpiai) | `/mano/dutiables/timeline`     | Turintys teisę matyti pareigybes                                                |
| [Institucijos](/visak/institucijos)                     | `/mano/institutions`           | Turintys teisę matyti padalinio institucijas; visi kiti jas randa srityje ViSAK |
| Padaliniai                                              | `/mano/tenants`                | Turintys teisę matyti padalinius                                                |
| Studijų programos                                       | `/mano/studyPrograms`          | Turintys teisę matyti studijų programas                                         |
| Konferencijos                                           | `/mano/mailingLists`           | Turintys teisę matyti konferencijas                                             |
| Narių / studentų atstovų registracija                   | `/mano/forms/{id}`             | Galintys peržiūrėti atitinkamą formą (nustatoma nustatymuose)                   |
| Formos                                                  | `/mano/forms`                  | Turintys teisę matyti formas                                                    |
| [Apklausos](/organizacija/apklausos)                    | `/mano/surveys`                | Turintys teisę matyti apklausas arba tvirtinantys padalinio apklausas           |
| [Šablonai](/organizacija/apklausos#sablonai)            | `/mano/surveyTemplates`        | Turintys teisę matyti apklausas                                                 |

Mygtukas **Veiksmai** šioje srityje siūlo **Pareigybių atnaujinimas**, **Pareigybių
laikotarpiai** ir **Konferencija**.

::: tip Svarbu administratoriams
Pakeitus pareigybės narius, pasikeičia ir jų teisės, nes teisės ateina per pareigybių atsakomybes
(žr. [Teisės](/pagrindai/teises)). Baigus kadenciją, būtinai atnaujink pareigybes, kitaip
buvę nariai išlaikys prieigą.
:::
