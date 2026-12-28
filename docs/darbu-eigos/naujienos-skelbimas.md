---
title: Paskelbti naujieną
doc_status: reviewed
last_reviewed: 2026-12-28
walkthrough: tests/Browser/Walkthroughs/PublishNewsWalkthroughTest.php
tests:
  - tests/Feature/Admin/Content/NewsControllerTest.php
  - tests/Browser/WebsiteContentFormsTest.php
---

# Paskelbti naujieną

Šioje eigoje komunikacijos koordinatorius parašo naujieną, pasilieka ją juodraščiu ir paskelbia.

## Ko reikia iš anksto {#pries-pradedant}

Naujienas skelbia nariai, turintys atsakomybę **Vadovauti padaliniui** arba **Redaguoti vusa.lt padalinio puslapio
informaciją**. Kaip parašyti gerą naujieną, žr. [Rekomendacijos](/svetaine/naujienos#rekomendacijos).

## Žingsniai {#zingsniai}

### 1. Pradėk naujieną {#create}

Skiltyje **Naujienos** spausk **Nauja naujiena**.

<DocScreenshot name="publish-news-create" alt="Naujienų sąrašas su mygtuku Nauja naujiena" href="/mano/news" />

### 2. Parašyk {#write}

Įrašyk pavadinimą. Laukelyje **Įvadinis tekstas** vienu ar dviem sakiniais pasakyk svarbiausia: jis rodomas ir naujienų
sąraše. Žemiau parašyk visą tekstą ir įkelk nuotrauką.

<DocScreenshot name="publish-news-write" alt="Naujienos forma su pavadinimu ir įvadiniu tekstu" href="/mano/news/create" />

### 3. Pasilik juodraštį {#save-draft}

Nauja naujiena iš karto pažymėta kaip **Paskelbta**. Jei dar nori ją peržiūrėti ar parodyti kolegai, prieš išsaugodamas
pasirink **Juodraštis**, tada spausk **Išsaugoti**.

<DocScreenshot name="publish-news-save-draft" alt="Skydelyje Paskelbimas pasirinkta būsena Juodraštis" />

### 4. Paskelbk {#publish}

Kai tekstas paruoštas, pasirink **Paskelbta**, patikrink **Paskelbimo laikas** ir spausk **Išsaugoti**. Jei laikas
ateityje, naujiena svetainėje pasirodys pati.

<DocScreenshot name="publish-news-publish" alt="Pasirinkta būsena Paskelbta ir nurodytas paskelbimo laikas" />

### 5. Patikrink svetainėje {#check}

Spausk **Peržiūrėti viešai** ir perskaityk naujieną taip, kaip ją mato lankytojai. Patikrink ir telefone.

<DocScreenshot name="publish-news-check" alt="Paskelbta naujiena su mygtuku Peržiūrėti viešai" />

## Rezultatas {#rezultatas}

- Naujiena matoma padalinio svetainėje ir naujienų archyve.
- Svetainės paieškoje ji atsiranda per kelias minutes.

## Jei nepavyko {#jei-nepavyko}

- **Forma neišsaugoma** – viršuje išvardytos klaidos; paspaudus klaidą, atveriamas jos laukas. Dažniausiai įvadas per ilgas.
- **Svetainėje naujienos nėra** – patikrink, ar ji ne juodraštis ir ar jau atėjo paskelbimo laikas.
- **Paskelbei per anksti** – pasirink **Juodraštis** ir išsaugok: naujiena iš svetainės dings.
- **Dingo neišsaugotas tekstas** – atverk formą iš naujo, jis [atkuriamas pats](/svetaine/naujienos#atkurimas).
