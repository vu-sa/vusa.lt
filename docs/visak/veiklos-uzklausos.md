---
doc_status: reviewed
title: Veiklos užklausos
last_reviewed: 2026-12-28
tests:
  - tests/Feature/Admin/Management/InstitutionActivityRequestControllerTest.php
  - tests/Feature/Notifications/InstitutionActivityAnswerTest.php
  - tests/Feature/Tasks/Handlers/PeriodicityGapTaskHandlerTest.php
  - tests/Unit/Services/InstitutionActivityStatusServiceTest.php
  - tests/Browser/InstitutionActivityReplyTest.php
  - resources/js/Components/ActionWindow/__tests__/ActivityRequestScreens.component.test.ts
  - resources/js/Components/Institutions/__tests__/InstitutionActivityReply.component.test.ts
---

# Veiklos užklausos

Veiklos užklausa – laiškas institucijos atstovams su klausimu **Ar vyko posėdis?** arba prašymu
**Papildyk posėdžių įrašus**. Ją siunčia koordinatorius arba, praėjus terminui, pati sistema, o atstovas atsako tiesiai iš
laiško.

- Gavai užklausą? Pradėk nuo [atsakymo iš laiško](#atsakymas).
- Nori paklausti? Žr. [kaip paklausti atstovų](#paklausti).

## Paklausti atstovų, ar vyko posėdis {#paklausti}

Koordinatorius gali pats paklausti atstovų, ar institucija posėdžiavo – nelaukdamas automatinio
priminimo. Klausimą galima išsiųsti iš:

- **ViSAK → Stebėsena → Padalinių apžvalga**, sąrašo **Reikia dėmesio** mygtuko **Paklausti atstovų** (pasirinktos visos
  sąrašo institucijos, atitinkančios lango filtrus, iki 100);
- **Veiksmai → Paklausti, ar vyko posėdžiai** (institucijas pasirenki pats);
- institucijos meniu **⋯ → Paklausti, ar vyko posėdžiai** (klausiama tik apie šią instituciją, kitų pridėti negalima).

Pirmiausia pasirenkama **Ar vyko posėdis?** arba **Papildyk posėdžių įrašus** – net jei institucijos
jau pasirinktos. Klausiant iš institucijos meniu, iškart atveriama peržiūra. Kitais atvejais
pasirenkama, kaip bus renkami gavėjai:

- **Pagal institucijas** – klausiama institucijos studentų atstovų.
  Galima pasirinkti kelis padalinius ir valdysenos sritį arba ieškoti pagal pavadinimą.
  Prieš atveriant langą pasirinktos institucijos (pvz., iš **Reikia dėmesio**) lieka sąrašo pradžioje,
  jei atitinka filtrus ir paiešką, o tų, kurių paklausti nebūtų ko, žymėjimas nuimamas.
  Pasirinkus **Papildyk posėdžių įrašus**, prie institucijos rodoma, kiek jos posėdžių neužpildyta
  laikotarpiu, apie kurį būtų klausiama. Įkeltos institucijos rikiuojamos pagal šį skaičių, o
  ieškant išlaikoma paieškos tvarka. **Rodyti daugiau** įkelia kitas ir perrikiuoja sąrašą.
- **Pagal atstovus** – pasirenkami atstovai; kiekvieno klausiama apie jo institucijas, atitinkančias
  padalinių ir valdysenos srities filtrus. Ieškoma pagal vardą arba institucijos pavadinimą.

Iš **ViSAK → Stebėsena → Padalinių apžvalga** atvertas langas perima rodiklių padalinių filtrą ir pasirenka
**VU organas**. Filtrus galima keisti abiem gavėjų rinkimo būdais. Pakeitus padalinius ar valdysenos sritį,
jų neatitinkančios institucijos nužymimos; vien teksto paieška pasirinkimo nekeičia.

**Pažymėti atitinkančias** pažymi institucijas, kurias galima įtraukti pagal filtrus ir paiešką.
**Nuimti žymėjimus** išvalo ir tuos pasirinkimus, kurie dabar sąraše nematomi.

Vienu kartu galima apimti iki **100 institucijų**. Institucija ar žmogus, kurių paklausti nebūtų ko
(pvz., jau paklausta, posėdis jau užfiksuotas), sąraše rodomi neaktyvūs su priežastimi, savo vietoje.
Jei bus klausiama tik dalies gavėjų ar institucijų, eilutėje parašyta, kiek jų liks.

Peržiūroje **Ką ir kam išsiųsime** gavėjai sugrupuoti taip, kaip pasirinkta: pagal institucijas arba
pagal atstovus. Kiekviena eilutė turi žymimąjį langelį – galima nužymėti tuos, kurių šįkart klausti nenorima.
Mygtukais **Pažymėti visus** ir **Nuimti žymėjimus** galima iš karto keisti visų siunčiamų
gavėjų eilučių žymėjimą. Nenurodžius nė vieno gavėjo, siųsti negalima.
**Kam laiško nesiųsime** paaiškina praleistas institucijas ir gavėjų pranešimų nustatymus:
laiškas dabar, santrauka, išjungtas el. paštas ar nutildyti pranešimai. Galima pridėti žinutę iki 500
simbolių. Patvirtinus rodoma, kiek užklausų paruošta, kiek yra gavėjų ir kiek laiškų numatyta siųsti iš karto. Tai dar nėra pristatymo patvirtinimas.

<DocScreenshot name="activity-request-review" narrow alt="Veiksmų lango peržiūra prieš siunčiant veiklos užklausas" caption="Veiksmų lango peržiūra: gavėjų sąrašas, laikotarpis ir koordinatoriaus žinutė prieš išsiunčiant užklausas." />

Užklausa skiriama dabartiniams institucijos studentų atstovams. Jei kadencijai paskirtas
[sekretorius](/visak/institucijos#sekretoriai) (dažniausiai VU SA vidinėse institucijose), renkantis pagal institucijas
klausiama jo, o ne atstovų; atstovas, kuris pasirinktas tiesiogiai, įtraukiamas ir tada, kai yra sekretorius.

Jei nėra nei sekretoriaus, nei gavėjų, priežastis atskiria du atvejus: institucijoje nėra
pareigybių su tipu **Studentų atstovas**, arba tokių pareigybių yra, bet jos neturi dabartinių
atstovų. Vien pareigybės pavadinimo neužtenka – tipas turi būti priskirtas pačiai pareigybei.
Nepriskirtas pareigybes galima rasti [pareigybių sąrašo filtru **Be tipo**](/organizacija/pareigybes#tipai).

**Ar vyko posėdis?** laikotarpis prasideda vėliausią iš šių dienų: kadencijos pradžią, dieną po
paskutinio posėdžio arba dieną po ankstesnio pranešimo „Posėdžio nebuvo“ – kaip ir
[pranešimo pradžia](/visak/institucijos#posedzio-nebuvo). Kadencijos pradžia atstovui negali būti ankstesnė už jo
pareigybės laikotarpį; jei dabartinės kadencijos nėra, naudojama atstovo pareigų pradžia.
**Papildyk posėdžių įrašus** laikotarpis prasideda nuo kadencijos pradžios, nes apima posėdžius,
kuriuos reikia papildyti. Paskutinė pareigų diena dar yra galiojanti. Laikotarpio pabaiga
užfiksuojama siunčiant ir vėliau nesikeičia.

**Kada galima klausti „Ar vyko posėdis?“** Institucija turi būti aktyvi, ir turi tikti bent viena sąlyga:

- institucija vėluoja;
- jos būklė yra **Pranešimo laikotarpis baigėsi** (tada renkantis gavėjus rodoma pranešimo pabaigos data);
- joje dar neužregistruota nei posėdžių, nei pranešimų apie veiklą.

Klausti negalima, kol yra būsimas posėdis, galioja pranešimas „Posėdžio nebuvo“ arba nepraėjęs paskutinio
posėdžio terminas, net jei jis jau artėja. Akademinių atostogų dienos neskaičiuojamos. Priežastis, kodėl
klausti dar negalima, rodoma renkantis gavėjus. **Papildyk posėdžių įrašus** šios sąlygos negalioja.

**Kada klausimas siunčiamas automatiškai.** Tik pradėjus vėluoti. Jei institucijoje dar nieko
neužregistruota, laikas skaičiuojamas nuo dienos, kai gavėjas pradėjo eiti pareigas, net jei tai buvo
ankstesnėje kadencijoje, o sekretoriui – nuo kadencijos pradžios. Pavyzdžiui, jei atstovas pareigas pradėjo
**rugsėjo 1 d.**, periodiškumas yra **30 dienų** ir nėra atostogų, klausimas siunčiamas nuo **spalio 2 d.**
Vėliau pareigas pradėjęs atstovas laukia savo termino, o koordinatorius gali paklausti ir anksčiau. Pats
klausimas apima tik dabartinę kadenciją. Kol veikla neužregistruota, apžvalgoje institucija žymima
**Nėra duomenų**.

Pranešimas, kuris prasidės tik ateityje, dabartinio neapimto laikotarpio neuždengia.
Sąlygos tikrinamos ir patvirtinant siuntimą, ir prieš pristatant laukiančius laiškus ar santraukas.
**Papildyk posėdžių įrašus** klausia apie jau vykusius posėdžius, kurių darbotvarkės tuščios arba
neužpildyti sprendimai. Jei laikotarpiu įrašytų posėdžių nėra, papildyti nėra ko: priežastyje
**Ar vyko posėdis?** siūloma tik tada, kai šį klausimą galima išsiųsti. Jei visos darbotvarkės
užpildytos, papildymo užklausos nesiunčiamos. Papildyti įrašus galima prašyti ir po
neseniai vykusio posėdžio ar kol galioja pranešimas „Posėdžio nebuvo“.
Koordinatorius, kuris pats yra institucijos atstovas, gali įtraukti ir save.

Kol tam pačiam gavėjui apie tą pačią instituciją galioja neatsakyta ir neužbaigta užklausa,
tos pačios rūšies užklausa pakartotinai nesiunčiama, net jei laikotarpio pabaiga jau kita.
Nuoroda galioja 14 dienų. Atsakytos ar užbaigtos užklausos saugo nuo pakartotinio klausimo
apie visą jų jau apimtą laikotarpį; atsakymas „Ne mano institucija“ naujo klausimo neblokuoja.
Skirtingos užklausų rūšys vertinamos atskirai.

Automatinės užklausos siunčiamos kartą per dieną kartu su periodiškumo užduočių patikrinimu (žr.
[Automatinė užduotis ir laiškas pagal periodiškumą](#automatine-uzduotis-ir-laiskas)).

## Atsakymas iš laiško {#atsakymas}

Atsakyti galima **neprisijungus** – atsakymas įrašomas tik patvirtinus, o nuoroda galioja
**14 dienų**. Viename laiške pateikiamos visos tą dieną klausiamos tavo institucijos su laikotarpiu
ir užklausos tipu (**Ar vyko posėdis?** arba **Papildyk posėdžių įrašus**).

<DocScreenshot name="activity-request-email" narrow alt="Atstovui siunčiamas pranešimo el. laiškas su veiklos klausimu ir atsakymo mygtukais" caption="Pranešimo el. laiškas atstovui su pasirašytomis greitojo atsakymo nuorodomis." />

- **Taip, vyko** – įrašomos vieno ar kelių posėdžių datos, formatai ir laikas. Sprendimui el. paštu
  laiko nereikia. Užpildžius posėdį, atsiranda **Pridėti dar vieną posėdį**.
  Virš laukų rodomi iki penkių paskutinių atstovo kadencijos posėdžių, o pasirinkus dieną, kurią posėdis
  jau užfiksuotas, apie tai įspėjama; įrašyti kitą tos dienos posėdį vis tiek galima. Darbotvarkės pildomos prisijungus prie Mano VU SA.
- **Ne, nevyko** – veiklos užklausoje patvirtinama, kad visą nurodytą laikotarpį posėdžio nebuvo.
  Kaip ir [pranešime „Posėdžio nebuvo“](/visak/institucijos#posedzio-nebuvo), galima nurodyti, kad posėdžių nebus ir toliau:
  **Dar dvi savaites**, **Iki mėnesio pabaigos** arba iki pasirinktos datos, ne vėliau kaip po
  3 mėnesių ir ne vėliau kaip dieną prieš jau suplanuotą posėdį. Atsakant vėliau, siūloma ir
  **Iki šiandien**, o kai suplanuotas posėdis trumpina pasirinkimą – **Iki dienos prieš suplanuotą posėdį**.
  Jei posėdis suplanuotas kitą dieną po klausiamo laikotarpio, pratęsti negalima.
  Jei posėdis tuo metu jau įrašytas, šio atsakymo patvirtinti negalima.
- **Viskas užfiksuota** – įrašų papildymo užklausoje patvirtinama, kad visi laikotarpio posėdžiai
  įrašyti ir jų darbotvarkės bei sprendimai užpildyti. Kol dar yra neužpildytų įrašų,
  atsakymas užrakintas ir rodoma, kiek posėdžių liko papildyti. Pranešimas apie laiką be posėdžių apima tik likusį tarpą po paskutinio posėdžio iki
  nurodytos pabaigos. Jau patvirtinti tarpai nedubliuojami.
- **Neatstovauju šiai institucijai** – pranešama klaususiems koordinatoriams patikrinti atstovų duomenis.
  Kitų gavėjų užklausos lieka atviros.

<DocScreenshot name="activity-request-reply" narrow alt="Atsakymo puslapis be prisijungimo, kuriame atstovas pažymi posėdžius" caption="Viešas atsakymo puslapis: atstovė nurodo posėdžio datą, laiką ir formatą be prisijungimo." />

Įrašų papildymo laiške ir puslapyje rodomi posėdžiai, kuriuos reikia papildyti. **Atverti užklausą**
atveria atsakymo puslapį; konkretaus posėdžio nuoroda veda į Mano VU SA, kur prisijungus papildoma
darbotvarkė ir sprendimai. Puslapyje matomi ir jau užpildyti laikotarpio posėdžiai. Papildžius darbotvarkes,
**Patikrinti iš naujo** atnaujina būseną, o nebelikus neužpildytų posėdžių **Viskas užfiksuota** rodoma pirma
ir paruošta patvirtinti. Jei trūksta paties posėdžio, pasirenkama **Pridėti trūkstamą posėdį**. Atsakius
lieka nuorodos į dar neužpildytus posėdžius.

<ChangelogNote date="2026-12-01" title="Aiškesnis atsakymas į įrašų užklausas">

Kol darbotvarkės neužpildytos, atsakymas „Viskas užfiksuota“ užrakintas, o būseną galima patikrinti iš naujo.

</ChangelogNote>

Klaidingai užpildytos eilutės ir pasirinktas atsakymas išlieka, kad būtų galima pataisyti laukus.
Laikas įvedamas 24 val. formatu (galima pasirinkti iš sąrašo arba įrašyti tikslų laiką, pvz., `14:32`).

Užfiksuotas posėdis gali užbaigti tik to laikotarpio veiklos užklausą. Įrašų papildymo užklausas
kitiems gavėjams atsakymu užbaigia tik **Viskas užfiksuota**, kai patvirtintas laikotarpis apima jų
klausiamą laikotarpį; kartu su užduotimi jos užsibaigia [tik nelikus ko patvirtinti](#keli-atstovai). Senas, nesusijęs posėdis ar pranešimas dabartinės priminimo užduoties neužbaigia.

### Kai institucijoje keli atstovai {#keli-atstovai}

Kiekvienas atstovas gauna savo užklausą, bet atsakymai pildo tą patį institucijos įrašą. Kai vienas
atstovas užfiksuoja posėdį ar patvirtina, kad jo nebuvo, kitų užklausos užsibaigia. Atvėrus savo
nuorodą rodoma, kas ir kada atsakė, bei skiltis **Jau užfiksuota** su laikotarpio posėdžiais ir
patvirtintais tarpais be posėdžių. Žinant apie posėdį, kurio kolega neįrašė, galima pridėti jį ten pat
(**Žinai apie kitą posėdį? Pridėk jį.**); tą patį posėdį pakartotinai įrašius, dublikatas nesukuriamas.
Patvirtinti, kad posėdžio nebuvo, kai kolega jau įrašė posėdį, negalima. Jei atstovo laikotarpis
prasidėjo anksčiau nei kolegos, puslapis rodo, kurią laikotarpio dalį dar liko patvirtinti.
Kolegos atsakymai laiškais nesiunčiami.

Kadencijos viduryje pareigas pradėjęs atstovas automatinę užklausą gauna tą pačią dieną kaip ir kiti,
bet klausiamas tik nuo savo pareigų pradžios. Jei institucijoje dar neužregistruota jokios veiklos,
jo klausiama, kai suėjus jo paties terminui praėjo ir [mėnuo nuo paskutinės užklausos](#paklausti).

- **Ne, nevyko** įrašo tik dienas, kurių dar nepatvirtino joks pranešimas. Kolegų pranešimai
  nekeičiami, o atšaukti atstovas gali tik savo pranešimą.
- Kai institucija nebevėluoja, užduotis **Pranešti apie veiklą** užsibaigia, bet **Ar vyko posėdis?**
  užklausa lieka atvira, kol dalis jos laikotarpio nepatvirtinta. Pavyzdžiui, jei vėliau pareigas
  pradėjęs atstovas patvirtina tik savo laikotarpį, kolegos vis dar gali atsakyti apie ankstesnę dalį –
  įrašoma tik ji. Visą laikotarpį apėmusios užklausos užsibaigia kartu su užduotimi.
- **Papildyk posėdžių įrašus** užklausa kartu su užduotimi užsibaigia tik tada, kai visos laikotarpio
  darbotvarkės užpildytos ir apie laiką po paskutinio posėdžio jau pranešta. Kitu atveju ji lieka atvira,
  kol atsakys gavėjas ar kolega arba baigsis nuorodos galiojimas.
- Užfiksuotas posėdis sutrumpina kolegos pranešimą „Posėdžio nebuvo“ arba jį ištrina
  ([kaip ir visada](/visak/institucijos#posedzio-nebuvo)). Iš laiško posėdį galima įrašyti tik savo klausiamame laikotarpyje.

## Užklausos atstovams {#uzklausos}

Institucijos skiltyje **Užklausos atstovams** koordinatorius mato visas institucijos
užklausas, gavėjas – tik savąsias; kiti skaitytojai jų nemato. Naujausios siuntimo grupės rodomos
pirmos. Siuntėjas arba automatinis šaltinis, siuntimo laikas ir bendra žinutė rodomi vieną kartą.
Kiekvienos rūšies gavėjai sugrupuoti pagal laikotarpį, apie kurį jų klausta. Prie gavėjo matoma
būsena, atsakymas arba užbaigimo priežastis ir susiję posėdžiai ar pranešimai „Posėdžio nebuvo“.
Gavėjai, kurių užklausos turi tą pačią būseną ir baigtį, rodomi vienoje eilutėje. Paspaudus jų nuotraukų grupę, atsiveria vardų sąrašas. Asmeniniai atsakymai
rodomi atskirai. Jei vieno atstovo atsakymas užbaigia kitų gavėjų užklausas, jų vardai rodomi prie to atsakymo.
Kai sistema užbaigia užklausas kartu su veiklos pranešimo užduotimi, nurodomas
jos užbaigimo laikas. Šiam užbaigimui atskiro patvirtinimo nėra. Koordinatoriui nerodomos gavėjo atsakymo nuorodos.

<DocScreenshot name="activity-request-history" alt="Institucijos skiltis Užklausos atstovams: užklausos rūšis, gavėjas, būsena, laikotarpis, siuntėjas, žinutė ir galiojimo pabaiga" caption="Koordinatoriaus vaizdas: kam ir kada išsiųsta užklausa ir ar jau atsakyta." />

Istorija įkeliama atskirai, po 20 siuntimo grupių; senesnės atveriamos mygtuku **Rodyti daugiau**.
Būsena rodo, ar dar laukiama atsakymo, jau atsakyta, veikla patvirtinta kitu įrašu (ir kuris
kolega atsakė), ar nuorodos galiojimas baigėsi. Ankstesnės užklausos be užfiksuotos pabaigos išlaiko laikotarpį iki atsakymo dienos.

Dar neatsakytos užklausos taip pat pažymimos [posėdžių laiko juostoje](/visak/padaliniai#posedziu-laiko-juosta),
tiems patiems žmonėms kaip ir ši skiltis.

## Automatinė užduotis ir laiškas pagal periodiškumą {#automatine-uzduotis-ir-laiskas}

Kasdien **10.00** sistema patikrina visas aktyvias atskaitomų organų institucijas (pažymėtas
[atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas)) ir skaičiuoja **skaičiuojamąsias
dienas** (be akademinių atostogų) nuo paskutinio posėdžio – arba, jei institucija dar neturi
įrašų, nuo anksčiausios dabartinio gavėjo pareigų pradžios.

Jei institucija turi būsimą posėdį arba galiojantį pranešimą „Posėdžio nebuvo“, nauja užduotis
nekuriama ir laiškas nesiunčiamas. Kitu atveju eiga tokia:

```text
Kasdien 10.00 (dienos skaičiuojamos be akademinių atostogų)
  │
  ├─ < 80 % periodiškumo (P)
  │    Būklė: Aktyvi → nieko nedaroma
  │
  ├─ 80 % – 100 % P
  │    Būklė: Artėja terminas
  │    └─ Sukuriama užduotis „Pranešti apie veiklą“
  │       (gavėjai: kadencijos sekretoriai arba dabartiniai atstovai;
  │        terminas = P + 1 + 7 skaičiuojamosios dienos)
  │       → Automatinis laiškas DAR NESIUNČIAMAS
  │
  └─ > 100 % P (diena P + 1 ir vėliau)
       Būklė: Vėluoja
       ├─ Užduotis sukuriama (jei dar nebuvo atvira) ir kasdien
       │  atnaujinami jos atsakingieji
       └─ Siunčiamas 1 automatinis laiškas (ne dažniau nei 1× per mėn.
          apie instituciją; nuoroda galioja 14 d.):
            • jei yra neužpildytų posėdžių → „Papildyk posėdžių įrašus“
            • kitaip → „Ar vyko posėdis?“
          └─ Neatsakius, po 7 skaičiuojamųjų dienų sueina užduoties
             terminas → vėliau įtraukiama į pirmadienio 14.30 suvestinę
```

**Užbaigimas ir atšaukimas:** užregistravus posėdį arba pranešus „Posėdžio nebuvo“, užduotis
užbaigiama automatiškai ir susijusios atviros užklausos uždaromos. Jei prasidėjo nauja kadencija ir
naujiems atstovams terminas dar nesuėjo (arba institucija archyvuota), užduotis atšaukiama.

**Mėnesio pertrauka:** automatinė užklausa apie instituciją siunčiama ne dažniau kaip **kartą per
mėnesį** nuo paskutinės bet kurios užklausos apie ją (automatinės ar koordinatoriaus, net jei jos
nuoroda pasibaigė ar atsakyta „Neatstovauju šiai institucijai“). Koordinatorius pats paklausti gali
bet kada.

### Pavyzdys: 90 dienų periodiškumas (be akademinių atostogų)

```text
0 d.   Įvyksta paskutinis posėdis (arba prasideda pareigos be ankstesnių įrašų)
       → Būklė: Aktyvi

72 d.  80 % nuo 90 d. → Būklė: Artėja terminas
       → 10.00 sukuriama užduotis „Pranešti apie veiklą“
         (terminas: 98 d. = 90 + 1 + 7 d.)
       → Automatinis laiškas dar nesiunčiamas

91 d.  Praėjo daugiau nei 90 d. → Būklė: Vėluoja
       → 10.00 išsiunčiamas automatinis laiškas (nuoroda galioja iki 105 d.)
         • jei yra neužpildytų posėdžių → „Papildyk posėdžių įrašus“
         • kitaip → „Ar vyko posėdis?“

98 d.  Sueina užduoties terminas (7 d. po 91 d.)
       → Jei vis dar neatsakyta, užduotis patenka į kitą pirmadienio suvestinę

Jei pranešta „Posėdžio nebuvo“ iki X d.:
  • Iki X d. imtinai → Būklė: Apie veiklą pranešta (užduotis užbaigta)
  • Nuo X + 1 d. iki X + 45 d. (pusė periodiškumo = 45 d.)
      → Būklė: Pranešimo laikotarpis baigėsi (automatinis laiškas dar nesiunčiamas;
        koordinatorius jau gali paklausti ranka)
  • Nuo X + 46 d. → Būklė: Vėluoja (kuriama užduotis ir siunčiamas laiškas,
    jei nuo paskutinės užklausos praėjo bent mėnuo)
```

## Kas ką gali {#teises}

Klausti gali tie, kurie gali [redaguoti instituciją arba koordinuoja jos atstovus](/visak/institucijos#teises). Atsakyti
gali kiekvienas užklausos gavėjas.
