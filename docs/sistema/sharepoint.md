---
doc_status: reviewed
title: SharePoint integracija
last_reviewed: 2026-10-07
tests:
  - tests/Feature/SharepointStagingProtectionTest.php
  - tests/Feature/SyncFileableFilesJobTest.php
  - tests/Feature/Listeners/UpdateSharepointFolderTest.php
---

# SharePoint integracija

Platforma nesaugo dokumentų savo serveryje – jie laikomi VU SA „Microsoft 365“ SharePoint. Mano
VU SA per „Microsoft Graph“ sąsają juos įkelia, atveria ir susieja su platformos įrašais. Aplankus ir
failus tvarko VU SA „Microsoft“ paskyrą turintys žmonės pačiame SharePoint. Platforma tik rodo aplanko
**Dokumentų sistema** failus Dokumentuose (sąrašu arba SharePoint aplankais), kad dokumentų
valdytojai nuspręstų, kurie rodomi vusa.lt – žr. [Dokumentai](/visak/dokumentai#laukia). Failą
galima pasirinkti ir SharePoint lange (**Pasirinkti iš SharePoint**); jam reikia https ir VU SA
„Microsoft“ paskyros.

<DocScreenshot name="visak-documents" alt="Dokumentų archyvas su SharePoint failais ir jų būsenomis" caption="SharePoint „Dokumentų sistemos“ failai tvarkomi Dokumentų archyve." href="/mano/documents" />

## Susitarimai {#susitarimai}

- Netrink ir nepervadink šakninių aplankų (`General`, `Padaliniai`, padalinių santrumpų), nes
  pagal juos sudaromi įrašų aplankai.

## Kaip tai veikia

SharePoint naudojamas dviem tikslais:

| Kas | Kur aprašyta | Ar rodoma viešai |
|---|---|---|
| Įrašų failai – posėdžių, institucijų, pareigybių ir jų tipų skirtukas **Failai** | [Įrašų failai](/visak/failai) | Niekada |
| Dokumentų archyvas – nuostatai, nutarimai, protokolai ir kiti skelbiami dokumentai | [Dokumentai](/visak/dokumentai) | Taip, per vusa.lt dokumentų paiešką ir viešus posėdžius |

Kiekvienas įrašas turi savo aplanką `General` medyje. Pervadinus instituciją, pareigybę ar tipą,
platforma pervadina ir aplanką, todėl aplankų ranka nepervadink ir neperkelk.

### Apsauga ne gamybinėse aplinkose

Bandomojoje (*staging*) aplinkoje failų keitimas, šalinimas ir nuorodų kūrimas ar atšaukimas
blokuojamas, kai įjungtas skaitymo režimas arba pasirinkta neleistina svetainė ar gamybinis
diskas. Veiksmas nėra imituojamas ir automatiškai nenukreipiamas į kitą diską.

## Pranešimai ir automatizavimas {#pranesimai}

- Įrašų failai kartą per savaitę sutikrinami su SharePoint: atnaujinami jų duomenys, o
  SharePoint nebesantys failai pašalinami iš sąrašų. Failas pašalinamas tik tada, kai SharePoint
  patvirtina, kad jo nebėra; laikinos klaidos failų nepaslepia. Jei per vieną patikrinimą dingtų
  daugiau nei pusė failų (ir daugiau nei 20), nepašalinamas nė vienas: dažniausiai tai reiškia
  neteisingai nurodytą diską, o klaida užregistruojama.
- Dokumentų archyvo sinchronizavimas aprašytas puslapyje [Dokumentai](/visak/dokumentai).
