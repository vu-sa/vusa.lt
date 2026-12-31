---
doc_status: reviewed
last_reviewed: 2026-09-30
title: Svetainė
---

# Svetainė

Darbo sritis **Svetainė** skirta viešos svetainės vusa.lt turiniui: puslapiams, naujienoms,
kalendoriui, meniu, baneriams ir failams. Kiekvienas padalinys tvarko savo svetainės dalį
(pvz., `mif.vusa.lt`), o bendrą turinį – VU SA CB.

<DocScreenshot name="news-form" alt="Svetainės turinio redagavimas: naujienos forma su pavadinimu, nuoroda, turiniu ir paskelbimo nustatymais" caption="Svetainės turinio redagavimo pavyzdys – naujienos forma." />

## Kas mato šią sritį

Kiekviena skiltis rodoma tik turintiems teisę matyti tos rūšies įrašus. Apžvalga rodoma turintiems
teisę matyti puslapius.

| Skiltis             | Adresas                    |
| ------------------- | -------------------------- |
| Apžvalga            | `/mano/dashboard/svetaine` |
| Puslapiai           | `/mano/pages`              |
| Naujienos           | `/mano/news`               |
| Kalendorius         | `/mano/calendar`           |
| Baneriai            | `/mano/banners`            |
| Navigacija          | `/mano/navigation`         |
| Greitosios nuorodos | `/mano/quickLinks`         |
| Renginių tipai      | `/mano/eventTypes`         |
| Žymos               | `/mano/tags`               |
| Failai              | `/mano/files`              |
| Dokumentai          | `/mano/documents`          |
| Studijų rinkiniai   | `/mano/studySets`          |

Dokumentų skiltis aprašyta ViSAK skyriuje: [Dokumentai](/visak/dokumentai).

## Lankomumas {#lankomumas}

<ChangelogNote date="2026-12-18" title="Lankomumas su grafikais">

Apžvalgoje lankomumas rodomas grafiku su šaltiniais ir lankomiausiais puslapiais, formose – peržiūros nuo paskelbimo, o sąrašuose – 30 dienų peržiūros.

</ChangelogNote>

Lankomumą skaičiuoja svetainės statistikos įrankis Umami. Duomenys renkami nuo nurodytos datos, todėl anksčiau paskelbto turinio skaičiai yra mažesni nei tikri – tai pažymima prie jų.

- **Apžvalga:** pasirink laikotarpį (7 d., 30 d. ar 12 mėn.). Matai peržiūras, lankytojus, apsilankymus, vidutinę apsilankymo trukmę ir kiek apsilankymų baigėsi pirmame puslapyje. Peržiūras gali matyti kreive arba mėnesio kalendoriumi (metų laikotarpiui – tik kreive); užvedęs ar bakstelėjęs matai dienos skaičių. Lankomiausi puslapiai rodomi plotais, nuspalvintais pagal turinio rūšį, arba sąrašu, kuris veda į jų redagavimą, jei turi teisę juos redaguoti. Kiekvieną grafiką galima atverti lentele arba atsisiųsti.
- **Iš kur ateina lankytojai:** plotai rodo socialinių tinklų, paieškos, tiesioginių apsilankymų, nuorodų iš kitų svetainių ir el. laiškų dalis, o po jais – svetaines, iš kurių ateinama dažniausiai.
- **Naujienos, puslapio ar renginio formoje:** peržiūros nuo paskelbimo, jų kreivė ir pagrindinis šaltinis. Renginio peržiūros sudedamos iš abiejų kalbų versijų.
- **Sąrašuose:** stulpelis **Peržiūros** (įjunk jį per **Stulpeliai**) rodo pastarųjų 30 dienų peržiūras tiems įrašams, kuriuos gali redaguoti. Brūkšnys reiškia, kad skaičius nežinomas (pvz., statistika nepasiekiama). Šiukšliadėžėje stulpelio nėra.

Automatinės naršyklės ir žinomi duomenų rinkėjai į statistiką neįskaičiuojami. Apsilankymai iš Singapūro ir Kinijos taip pat nerodomi, nes beveik visi jie – automatiniai.
