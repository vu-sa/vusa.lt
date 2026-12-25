---
doc_status: reviewed
title: Institucijų grafas
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Core/DashboardControllerTest.php
  - tests/Feature/Services/InstitutionRelationServiceTest.php
---

# Institucijų grafas

Grafas padeda suprasti, kaip susijusios institucijos ir jų tipai. Navigacijos nuoroda
**ViSAK → Institucijos → Institucijų grafas** rodoma turint padalinio ar visų padalinių institucijų
peržiūros prieigą, pavyzdžiui, su atsakomybe **Koordinuoti studentų (-čių) atstovus (-es) padalinyje**,
**Redaguoti vusa.lt padalinio puslapio informaciją**, **Vadovauti padaliniui** arba **Matyti visas VU SA
atstovavimo veiklas**.
Adresas – `/mano/institutionGraph`.

<DocScreenshot name="visak-institution-graph" alt="Institucijų grafas su institucijų mazgais, ryšių kryptimis ir rodinio pasirinkimu" caption="Institucijų grafas: institucijų arba tipų ryšiai viename vaizde." href="/mano/institutionGraph" />

## Kaip tai veikia

Viršuje galima pasirinkti vieną iš dviejų rodinių:

- **Institucijos** – institucijų mazgai ir jų ryšiai. Mazgo dydį lemia šiuo metu pareigas einančių
  narių skaičius. Kiekvienas narys skaičiuojamas vieną kartą, net jei eina kelias pareigas.
  Institucijos išdėstomos grupėmis pagal padalinį.
- **Tipai** – institucijų tipai ir tarp jų nustatyti ryšiai. Mazgo dydį lemia to tipo
  institucijų skaičius.

Linijų spalvas paaiškina legenda apačioje. Institucijų rodinyje skiriami tiesioginiai, per tipus
atsirandantys ir Centrinio biuro su padaliniais siejantys ryšiai; rodyklė žymi, kas ką mato.

Grafas rodo ryšių struktūrą, o ne institucijos veiklos būklę ar naudotojo teises ją redaguoti.
Ryšių taisykles ir jų apimtį paaiškina [Ryšių gidas](/sistema/rysiai).

## Veiksmai

- **Priartinti / Atitolinti** keičia mastelį, **Atstatyti vaizdą** grąžina pradinę padėtį.
- Tempiant tuščią vietą paslenkamas vaizdas; tempiant mazgą keičiama jo vieta tik šiame rodinyje.
- Paspaudus ryšį jis paryškinamas kartu su galais; dar kartą paspaudus – paryškinimas nuimamas.

Norėdamas pakeisti institucijos duomenis, atverk [Institucijų sąrašą](/visak/institucijos).
Tipus keisk per [Tipai ir kategorijos](/sistema/tipai), ryšius – institucijos ar tipo
kortelės skirtuke **Ryšiai** (žr. [Ryšiai](/sistema/rysiai)). Mazgų pertempimas šių duomenų nekeičia.

## Kas ką gali {#teises}

Grafą atverti ir meniu nuorodą matyti gali padalinio ar visų padalinių institucijas peržiūrintys
nariai (**Vadovauti padaliniui**, **Redaguoti vusa.lt padalinio puslapio informaciją**,
**Koordinuoti studentų (-čių) atstovus (-es) padalinyje**, **Redaguoti savo iniciatyvų informaciją ir
resursus**, **Matyti visas VU SA atstovavimo veiklas**, **Revizuoti VU SA veiklą**, **Pilnai
administruoti ir matyti vusa.lt**) ir superadministratorius.
Ši prieiga būtina ir atveriant tiesioginę nuorodą.
Tai nėra atskiras leidimas keisti institucijas ar tipus. Redagavimą visada sprendžia
to įrašo teisės. Dalis papildomų ryšio paaiškinimų rodoma užvedus žymeklį;
ši funkcija nėra pilnas klaviatūros ar telefono įrašų redaktorius.

## Pranešimai ir automatizavimas {#pranesimai}

Grafas sudaromas iš institucijų ir ryšių duomenų. Vien peržiūra, mastelio keitimas ar mazgo
pertempimas nesiunčia pranešimų ir nekeičia išsaugotų ryšių. Pakeitus duomenis kitame
puslapyje, grafą reikia atnaujinti.
