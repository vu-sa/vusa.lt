# Gido puslapių rengimas

Galiojančios taisyklės: [.ai/rules/docs.md](../../.ai/rules/docs.md).
Bendras balsas ir žodynas: [.ai/rules/lang-glossary.md](../../.ai/rules/lang-glossary.md).
Šis failas yra šablonų rinkinys; jis neskelbiamas svetainėje ar PDF.

Kopijuok tik temai reikalingą šabloną. `last_reviewed` įrašyk po tikro turinio patikrinimo;
jei dar netikrinai, lauką praleisk. `tests` turi nurodyti esamus failus, kurie tikrina aprašytas
elgsenos dalis. Vien testų ar sėkmingo build neužtenka būsenai `reviewed`.

## Skilties gidas

```markdown
---
title: Skilties pavadinimas
doc_status: draft
---

# Skilties pavadinimas

Kam ši skiltis skirta ir kaip ją atverti.

::: warning Rašoma
Šio puslapio instrukcijos dar neparuoštos.
:::

## Susitarimai {#susitarimai}

## Rekomendacijos {#rekomendacijos}

## Kaip tai veikia

## Veiksmai

## Kas ką gali {#teises}

## Pranešimai ir automatizavimas {#pranesimai}
```

Po įvadinio teksto eiliškumas: **Susitarimai** (organizaciniai susitarimai, pateikiami sąrašu, o
ne rėmelyje), po to **Rekomendacijos** (praktiniai patarimai, pateikiami `::: tip` rėmelyje), jei jų yra.
**Susitarimai** – tik konkretūs organizaciniai susitarimai, kurių sistema automatiškai netikrina.
**Rekomendacijos** – neprivalomi praktiniai patarimai, padedantys pasirengti darbui. Nepaversk bendro
patarimo tariama VU SA taisykle ir nepriskirk organizacijai dokumentais nepagrįstų reikalavimų,
terminų ar skaičių. Jei tokių patarimų ar susitarimų nėra, atitinkamą skyrių praleisk; nerašyk „Nėra“.
Pervadindamas esamą skyrių išsaugok jo inkarą, kad ankstesnės nuorodos liktų veikti.

Pildydamas naudok `partial` ir perspėjime įvardyk, kurios dalys jau aprašytos.
Tik toms dalims gali pridėti `tests`. Patikrinęs visą parašytą puslapį, pakeisk būseną į
`reviewed`, įrašyk tikrą datą ir pašalink rašymo perspėjimą.

## Darbo eiga

```markdown
---
title: Atlikti konkretų darbą
doc_status: draft
walkthrough: tests/Browser/Walkthroughs/PavyzdysWalkthroughTest.php
---

# Atlikti konkretų darbą

## Kada pradėti {#pries-pradedant}

## Žingsniai {#zingsniai}

### 1. Pirmas veiksmas {#first-step}

## Rezultatas {#rezultatas}

## Jei nepavyko {#jei-nepavyko}
```

Puslapis dedamas į `docs/darbu-eigos/` ir pats nustato žingsnius. Jo `walkthrough` testas kiekvienam žingsniui
kviečia `walkthroughStep($page, 'eiga', 'first-step', 'Užrašas ekrane')`: patikrina užrašą ir nufotografuoja
`<DocScreenshot name="eiga-first-step" … />`. Tas užrašas žingsnio tekste rašomas **pusjuodžiu**. Jei yra ir
„Storybook“ eiga, ji nurodoma lauke `story` ir naudoja tuos pačius žingsnių id. Nesutapimus randa `DocProcessContractTest`.

Taisykles ir teisių lenteles susiek su autoritetingu skilties gidu. Jei puslapis aprašo
testuojamą funkciją, nurodyk įrodymų failus `tests` lauke.

## Sąvoka arba darbo srities apžvalga

```markdown
---
title: Sąvoka arba darbo sritis
doc_status: draft
---

# Sąvoka arba darbo sritis

Paaiškinimas paprastais žodžiais, apimtis ir nuorodos į susijusius puslapius.
```

Pridėk tik reikalingas antraštes; visų gido skyrių čia nereikia.
Apžvalgos peržiūros data nepatvirtina visų jos nuorodomis pasiekiamų puslapių.

## Patikrinimas prieš užbaigiant

- Palygink žingsnius su dabartine sąsaja, roles su seeders, policies ir rolių testais.
- Atskirai įvardyk sistemos patikras, siūlomas reikšmes ir organizacinius susitarimus.
- Patikrink statusą, įrodymų apimtį, nuorodas ir išsaugotus antraščių inkarus.
- Ekrano nuotraukoms naudok `DocsSeeder` (arba išgalvotus fantastinius `@hogvartsas.test` duomenis, o ne tikrus asmenvardžius, VU padalinius ar Faker vardus), kad nuotraukos neatrodytų kaip asmens duomenys.
- Paleisk `./vendor/bin/sail artisan test --compact tests/Feature/Docs/DocTestCitationsTest.php`.
- Sukurk PDF kompiuteryje su `npx vp run docs:pdf` (reikia `typst` ir Node ≥ 22.18), tada svetainę su `./vendor/bin/sail npx vp run docs:build`.
- Pakeitęs maketą patikrink 390, 820, 1180 ir 1440 px, abi temas, klaviatūrą ir lietimą.

Parengtį nurodo `doc_status`.
