---
doc_status: reviewed
title: Institucijos
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Admin/Management/InstitutionMergeTest.php
  - tests/Feature/Admin/Management/InstitutionSuccessionTest.php
  - tests/Feature/Admin/People/InstitutionPastMembersTest.php
  - tests/Feature/Admin/Taxonomies/TypeControllerTest.php
  - tests/Feature/Meetings/MeetingKindTest.php
  - tests/Feature/Search/ListFreshnessTest.php
  - tests/Feature/Api/Admin/InstitutionApiControllerTest.php
  - tests/Feature/Search/AdminSearchTranslationsTest.php
  - resources/js/Pages/Admin/People/__tests__/IndexInstitution.component.test.ts
  - resources/js/Pages/Admin/People/__tests__/ShowInstitution.component.test.ts
  - tests/Feature/InstitutionSubscriptionTest.php
  - resources/js/Components/Institutions/__tests__/InstitutionMeetingsCollection.component.test.ts
  - tests/Feature/Admin/Management/InstitutionControllerTest.php
  - tests/Feature/StudyPrograms/ProgramCommitteeLinksTest.php
  - resources/js/Composables/__tests__/searchTranslations.test.ts
  - resources/js/Pages/Admin/Dashboard/__tests__/ShowAtstovavimasPadaliniai.component.test.ts
  - tests/Browser/CollectionTrashRefreshTest.php
  - tests/Feature/Api/Admin/RecordActivityStatusTest.php
  - resources/js/Pages/Admin/People/__tests__/CreateRecordNavigation.component.test.ts
  - tests/Feature/Admin/Management/InstitutionControllerTest.php
  - tests/Feature/Admin/Management/InstitutionCheckInTest.php
  - tests/Feature/Admin/People/InstitutionSecretaryTest.php
  - tests/Feature/InstitutionSubscriptionTest.php
  - tests/Feature/Institutions/InstitutionScopeTest.php
  - tests/Feature/Public/PublicMeetingVisibilityTest.php
  - tests/Feature/Public/ContactControllerTest.php
  - tests/Feature/Institutions/InstitutionDeactivationTest.php
  - tests/Browser/InstitutionDeactivationTest.php
  - tests/Feature/Search/ContactSearchIndexSyncTest.php
  - tests/Feature/SoftDelete/ForceDeleteGuardsTest.php
  - tests/Feature/Tasks/InstitutionSecretaryTaskResyncTest.php
  - tests/Feature/Tasks/RepopulateInstitutionTasksTest.php
  - tests/Feature/Tasks/Handlers/PeriodicityGapTaskHandlerTest.php
  - tests/Feature/Tasks/Subscribers/InstitutionCheckInTaskSubscriberTest.php
  - tests/Feature/Tasks/InstitutionSecretaryTaskResyncTest.php
  - tests/Feature/Tasks/InstitutionSecretaryMailScopeTest.php
  - tests/Feature/Tasks/Subscribers/MeetingTaskSubscriberTest.php
  - resources/js/Components/ActionWindow/__tests__/CheckInUntilScreen.component.test.ts
  - tests/Feature/Api/Admin/ActionWindowApiControllerTest.php
  - tests/Browser/VisakRecordPagesTest.php
  - resources/js/Components/ActionWindow/__tests__/InstitutionPickerScreen.component.test.ts
  - tests/Unit/Services/InstitutionActivityStatusServiceTest.php
  - resources/js/Pages/Admin/People/__tests__/ShowInstitution.component.test.ts
  - resources/js/Pages/Admin/People/__tests__/IndexInstitution.component.test.ts
  - resources/js/Components/AdminForms/__tests__/InstitutionForm.component.test.ts
  - resources/js/Components/Institutions/__tests__/InstitutionDutiesSection.component.test.ts
  - resources/js/Components/Institutions/__tests__/InstitutionOverviewSection.component.test.ts
  - resources/js/Components/Institutions/__tests__/SecretariesSection.component.test.ts
  - resources/js/Components/ActionWindow/__tests__/InstitutionReportScreen.component.test.ts
  - resources/js/Search/admin/Config/__tests__/collectionFacetConfig.test.ts
  - tests/Feature/Permissions/StudentRepresentativeRoleTest.php
  - tests/Feature/Permissions/BaselineAccessTest.php
  - tests/Browser/VisakRecordPagesTest.php
---

# Institucijos

Institucija – organas ar organizacija, kurioje VU SA atstovauja studentams (pvz., fakulteto taryba,
studijų programos komitetas) arba kuri yra pati VU SA dalis (parlamentas, valdyba). Institucija
jungia kitus įrašus: jos **pareigybės** sieja žmones su institucija, o jos **posėdžiai** rodo, kaip
ji veikia.

Institucijų sąrašas pasiekiamas adresu `/mano/institutions`, o kiekviena institucija turi savo
puslapį `/mano/institutions/{id}`.

<DocScreenshot name="institution-record" alt="Institucijos puslapis: veiklos būklė, rūšis, padalinys, nariai, posėdžių viešumas ir paskutiniai posėdžiai" caption="Atstovės vaizdas: jos institucijos būklė, nariai ir paskutiniai posėdžiai." />

## Kaip tai veikia

Institucijų sąraše pavadinimai ir tipai rodomi pasirinkta Mano VU SA kalba. Jei vertimo nėra, rodomas lietuviškas arba kitas turimas pavadinimas. Padalinio trumpinys nesikeičia perjungus kalbą.

### Institucijų sujungimas {#sujungimas}

Superadministratoriai gali sujungti to paties padalinio institucijas. Institucijų sąraše pažymėk bent dvi institucijas ir atsiradusioje juostoje spausk **Sujungti**. Jei pažymėtų sujungti negalima, juostoje parašyta kodėl. Pasirink, kuri institucija liks. Ji turi būti nearchyvuota, o prijungiama gali būti ir archyvuota ar atkurta iš šiukšliadėžės, neturėti padalinio, būti kitos rūšies ar kitaip rodoma viešai. Skirtingų padalinių institucijų sujungti negalima.

Lieka galioti paliekamos institucijos rūšis ir viešumas. Jei dėl to prijungiamos institucijos posėdžiai ar nariai taptų vieši arba posėdžiai nebebūtų rodomi viešai, lange apie tai įspėjama prieš sujungiant.

Pareigybės, posėdžiai, dokumentai, wiki straipsnių sąsajos ir kiti susieti įrašai perkeliami į paliekamą instituciją. Išlieka jos tipai, kontaktai ir nuotraukos. Kiti institucijų įrašai ir jų nuotraukos ištrinami visam laikui.

<ChangelogNote date="2026-12-27" title="Institucijų sujungimas">

Pasikartojančias to paties padalinio institucijas galima sujungti į vieną.

</ChangelogNote>

### Institucijos puslapis {#puslapis}

Atvėrus instituciją rodoma **Santrauka** (aprašymas, veiklos būklė, iki trijų posėdžių ir
pareigybių peržiūra) bei skirtukai **Pareigybės**, **Posėdžiai**, **Užduotys**, **Problemos**,
**Ryšiai**, **Failai**, **Užklausos atstovams** ir **Kadencijos ir sekretoriai**. Telefone
skiltys perjungiamos pasirinkimu **Rodyti**.

Institucijos puslapyje atvėrus **Priskirti**, nario pasirinkimui taikomos tos pačios
[laikotarpių ir kvotų taisyklės](/organizacija/pareigybes#priskirti-nari) kaip pareigybės puslapyje.

<ChangelogNote date="2026-11-13" title="Atnaujintas institucijos puslapis">

Iki 2026-11-09 aprašymas buvo apžvalgos skiltyje, posėdžiai – sąrašu, o pareigybės visada turėjo atskirą skirtuką.

</ChangelogNote>

### Kadencijų pradžia {#kadenciju-pradzia}

<ChangelogNote date="2026-12-29" title="Kadencija prasideda konferencijoje">

Institucijoje galima nurodyti, nuo kurio posėdžio prasideda kadencija ir kas ją pradeda kartu.

</ChangelogNote>

Paprastai kadencijos visur prasideda [bendromis datomis](/sistema/nustatymai#kadencijos). Jei pareigos pradedamos
kitą dieną, institucijos skirtuke **Kadencijos ir sekretoriai** nurodoma:

- **Pridėti kadencijos pradžią** – kuri kadencija ir nuo kurios dienos čia prasideda. Diena įrašoma arba imama iš
  posėdžio. Perkėlus posėdį, pasikeičia ir kadencijos pradžia, o ištrynus – data lieka.
- **Kas pradeda kartu** – institucijos ir pareigybės, kurių kadencijos prasideda tą pačią dieną. Vienu kartu galima
  pasirinkti kelias. Pavyzdžiui, prie VU SA konferencijos nurodomas prezidentas ir Revizijos komisija, o prie
  padalinio konferencijos – jo pirmininkas.

Kadencija baigiasi dieną prieš kitos pradžią. Kol kita pradžia nenurodyta, laikoma, kad ji bus tą pačią dieną po metų,
ir tokia data pažymima kaip numatoma. Metams iki pirmos nurodytos pradžios galioja bendros datos.

Fiksuojant posėdį institucijoje, su kuria kažkas pradeda kadenciją, paskutiniame žingsnyje siūloma **Nuo šio posėdžio
prasideda … kadencija**. Pasiūlymas įjungtas, tik jei posėdis vyksta arti kadencijos pradžios, o ši dar nenurodyta, todėl
neeilinė konferencija naujos kadencijos nepradeda.

Jau įrašytos pareigų datos dėl to nesikeičia. Jas suderinti galima [Laikotarpių tvarkyklėje](/visak/pareigybiu-laikotarpiai).
Kadencijos pradžią nurodo galintys redaguoti instituciją, o tarp pradedančių kartu galima pridėti tik tas institucijas ir
pareigybes, kurias pats gali redaguoti.

### Institucijų sąrašas {#sarasas}

Eilutėje rodomas pavadinimas, padalinys, tipai ir narių skaičius. Greitieji filtrai **Mano institucijos** (kai jau eini pareigas ar šią kadenciją esi sekretorius bent vienoje institucijoje) ir **Sekamos** leidžia vienu paspaudimu susiaurinti sąrašą iki savų arba sekamų institucijų visuose padaliniuose (įjungus filtrą numatytasis padalinio filtras nuimamas), o skiltyje **Filtrai** galima rinktis padalinį, tipą, **Aktyvumą** ir **Būseną**.

Lentelės stulpeliai:

| Stulpelis                              | Ką rodo                                                                                                                                                                                                            |
| -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Institucija**                        | Pavadinimas; pagal jį galima rikiuoti                                                                                                                                                                              |
| **Padalinys**                          | Padalinio trumpinys                                                                                                                                                                                                |
| **Veiklos būklė**                      | Ar posėdžiai vyksta laiku – rodoma tik [atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas) pažymėtų organų nearchyvuotoms institucijoms (žr. [periodiškumą](#periodiskumas)); kitoms rodomas brūkšnys `—` |
| **Nariai**                             | Dabartinių ir visų narių skaičius. Atvėrus nariai su jų laikotarpiais rodomi tik galintiems matyti instituciją                                                                                                     |
| **Tipas**, **Sukurta**, **Atnaujinta** | Paslėpti, įjungiami meniu **Stulpeliai**. Pagal datas galima rikiuoti paspaudus antraštę                                                                                                                           |

[Archyvuotos](#aktyvumas) institucijos sąraše iš pradžių nerodomos; jos randamos filtru **Būsena**. Neatskaitomų organų (pvz., VU SA organų, kai
nustatymuose pažymėti tik VU organai) institucijos taip pat neturi veiklos būklės ir neįtraukiamos
į filtrą **Aktyvumas**. Eilutės veiksmai ir peržiūra veikia kaip kituose sąrašuose (žr.
[Platforma](/pagrindai/platforma#eilutes-veiksmai)).

<ChangelogNote date="2026-11-01" title="Sąrašas be būsenos keitimo eilutėje">

Institucijos būsena nebekeičiama eilutėje ar lentelėje – tik peržiūros kortelėje arba formoje. Lentelėje atsirado **Veiklos būklė** ir **Nariai**, o sąraše – **Būsenos** filtras.

</ChangelogNote>

Atskiroje formoje sukūrus instituciją, atveriamas jos puslapis. Pareigybių atnaujinimo vedlyje institucija sukuriama liekant vedlyje.

### Institucijos archyvavimas {#aktyvumas}

<DocScreenshot name="institution-archive" alt="Institucijos archyvavimo patvirtinimas: užbaigiamų laikotarpių skaičius ir paskutinė pareigų diena" caption="Prieš archyvuojant parodoma, kas bus užbaigta." />

Nebeveikianti institucija archyvuojama iš meniu **⋯** arba formos apačioje. Bendros taisyklės –
[Archyvuoti ar ištrinti?](/pagrindai/platforma#archyvavimas) Archyvavus instituciją:

- dabartinių narių laikotarpiai užbaigiami: paskutinė pareigų diena įrašoma vakar, todėl iš jų gaunama prieiga
  baigiasi iškart. Tai taikoma ir kitų padalinių deleguotiems nariams bei _ex officio_ pareigoms, taip pat
  ir _ex officio_ pareigoms, kurios iš šios institucijos gaunamos kitur;
- neatliktos jos užduotys atšaukiamos, naujų nekuriama;
- jos viešas kontaktų puslapis nebepasiekiamas arba nukreipia į [veiklą tęsiančią instituciją](#pertvarkymas), ji neberodoma viešuose sąrašuose ir paieškoje. Posėdžių viešumas
  priklauso nuo [jų nustatymų](/sistema/nustatymai#posedziai);
- jos pareigybės taip pat tampa tik skaitomos, o puslapyje neberodoma, kas instituciją koordinuoja;
- laikotarpiai, posėdžiai, failai ir komentarai lieka matomi.

Jei yra dar neprasidėjusių laikotarpių ar būsimų posėdžių, archyvuoti neleidžiama: lange jie išvardijami, ir pirmiau
juos reikia sutvarkyti.

**Grąžinus iš archyvo**, institucija ir jos pareigybės vėl redaguojamos, bet užbaigti laikotarpiai neatsinaujina –
grįžtančiam nariui kuriamas naujas. Praeities laikotarpį ar posėdį galima įrašyti tik grąžinus instituciją iš archyvo.

Bendras posėdis lieka redaguojamas, kol bent viena jo institucija nearchyvuota.

### Institucijos pertvarkymas {#pertvarkymas}

Kai kelios institucijos tampa viena, viena padalijama į kelias ar jos darbą perima nauja, ankstesnė institucija lieka
su savo nariais ir posėdžiais, o naujosios puslapyje nurodoma, kieno veiklą ji tęsia. Jei keitėsi tik pavadinimas ar kuruojamos studijų programos,
naujos institucijos nereikia: pakeisk esamą.

1. Sukurk naują instituciją, jei jos dar nėra.
2. Pareigybes, kurias perima naujoji, perkelk į ją: pareigybės formoje pakeisk instituciją, pasirink
   **Institucija pertvarkyta** ir nurodyk datą **Nuo**. Buvę nariai lieka ankstesnėje institucijoje, žr.
   [Pareigybė pereina į kitą instituciją](/organizacija/pareigybiu-istorija#atskyrimas).
3. Naujosios institucijos puslapyje spausk **Nurodyti ankstesnę instituciją**, pasirink ją ir datą **Nuo**. Jei
   ankstesnių institucijų kelios, nurodyk kiekvieną.
4. Ankstesnę instituciją [archyvuok](#aktyvumas).

Abiejų institucijų santraukoje atsiranda skiltis **Institucijos istorija**: **Perėmė iš** arba **Veiklą tęsia** ir data.
Joje rodomos tik tos institucijos, kurių puslapį gali atverti. Ankstesnės institucijos nariai ir posėdžiai lieka jos
puslapyje. Istoriją keisti gali tie, kurie gali redaguoti naująją instituciją ir matyti ankstesnę. **Pašalinti iš
istorijos** pirmiau paprašo patvirtinti; nariai, posėdžiai ir pareigybės nesikeičia.

Istorija prieigos nesuteikia. Jei vienos institucijos nariai turi matyti kitos posėdžius, sukurk
[ryšį](/sistema/rysiai).

Archyvuotos institucijos viešas adresas nukreipia į veiklą tęsiančią instituciją, jei ji viena ir rodoma viešai. Kitu
atveju puslapis nerandamas. Grąžinant iš archyvo instituciją, kurios veiklą tęsia kita, paprašoma patvirtinti.

[Sujungimas](#sujungimas) pertvarkymui netinka: jis skirtas pasikartojantiems įrašams ir ankstesnę instituciją ištrina.

<ChangelogNote date="2026-12-28" title="Institucijos pertvarkymas">

Naujos institucijos puslapyje galima nurodyti ankstesnes, kurių veiklą ji tęsia.

</ChangelogNote>

### Rodoma viešai {#rodoma-viesai}

Išjungus formos jungiklį **Rodoma viešai**, paslepiamas tik institucijos viešas kontaktų puslapis ir jos įrašai viešuose
sąrašuose. Nariai, posėdžiai ir užduotys tęsiasi kaip įprasta. Tai tinka, kai puslapį reikia paslėpti laikinai.

<ChangelogNote date="2026-12-27" title="Archyvuotos institucijos">

Būseną „Nebeveikianti“ pakeitė archyvas, o laikinai paslėpti instituciją galima jungikliu **Rodoma viešai**.

</ChangelogNote>

### Rūšis ir tipai

Institucijai priskiriami [tipai](/sistema/tipai). Iš jų nustatoma institucijos
[rūšis](/visak/#institucijos-rusis): VU organas, VU SA darinys, nacionalinis ar tarptautinis
organas. Institucija be tipo laikoma **VU organu**. Jei bent vienas tipas yra išorinis organas,
visa institucija laikoma išorine.

Rūšis lemia, ką rodo ir ko reikalauja kiti puslapiai:

- VU SA dariniams forma siūlo **kontaktų** laukus (adresas, darbo laikas, el. paštas, socialiniai
  tinklai). Po kiekvienu lauku nurodyta „Matoma vusa.lt“, nes jie rodomi viešame institucijos puslapyje.
- Viešoje padalinių kontaktų kategorijoje kortelė rodo institucijos nuotrauką, jei ji įkelta;
  jei nuotraukos nėra, rodomas logotipas.
- VU SA darinių posėdžiuose studentų pozicijos žymėti nereikia (žr.
  [Darbotvarkės klausimai](/visak/darbotvarkes-klausimai#vusa-isimtis)).
- [Koordinatorius](/visak/#koordinatorius) priskiriamas tik VU organams. Kaip jis parenkamas,
  aprašyta [Atsakomybėse](/pagrindai/atsakomybes).

### Studijų programos komiteto programos {#studiju-programos}

<ChangelogNote date="2026-12-25" title="Studijų programų komitetai">

Studijų programos komitetui galima nurodyti jo kuruojamas studijų programas.

</ChangelogNote>

Kai pasirenkamas studijų programos komiteto tipas, po juo formoje atsiranda laukas **Studijų programos**.
Pasirinktos programos rodomos institucijos puslapio apžvalgoje. Tą patį ryšį galima nurodyti ir
[studijų programos formoje](/organizacija/studiju-programos#komitetai).

### Posėdžių periodiškumas ir būklė {#periodiskumas}

**Periodiškumas** – kas kiek dienų tikimasi posėdžio ar pranešimo apie veiklą. Jį galima nurodyti
institucijos formoje (nuo 1 iki 365 dienų). Jei laukas tuščias, imamas trumpiausias iš
institucijos tipų periodiškumų, o jei ir jų nėra – **30 dienų**.

Pagal periodiškumą skaičiuojama institucijos **veiklos būklė** (Vėluoja, Artėja terminas,
Suplanuotas posėdis ir kt.). Kaip ji nustatoma, aprašyta [Apžvalgoje](/visak/apzvalga#busenos).
Tais pačiais pavadinimais būklės rodomos ir institucijų sąrašo filtre **Aktyvumas**.

### Kaip vadinami posėdžiai {#posedziu-pavadinimas}

Posėdžio pavadinimas baigiasi žodžiu, kuriuo vadinami institucijos posėdžiai: **Posėdis**
(numatytasis, pvz., Senatui ar Tarybai), **Susirinkimas** (pvz., padalinio ar klubo narių
susirinkimams), **Susitikimas** (neformaliems susitikimams, pvz., su dekanu) arba **Konferencija**.
Žodis nustatomas [institucijos tipe](/sistema/tipai) lauke **Kaip vadinami posėdžiai**. Jei
institucija turi kelis tipus su skirtingais žodžiais, imamas anksčiausiai sukurto tipo žodis.
Atskiram posėdžiui jį galima pakeisti [posėdžio redagavimo lange](/visak/posedziai#posedzio-tipas-ir-pavadinimas).

Pakeitus žodį, priskyrus ar pašalinus tipą, taip pat ištrynus ar atkūrus tipą, pervadinami ir jau
užfiksuoti institucijos posėdžiai, įskaitant esančius šiukšliadėžėje, jei jiems nenurodytas atskiras
žodis. Tai tik pavadinimas: kokie
balsavimo laukai rodomi ir kokios kuriamos užduotys, lemia institucijos [rūšis](#rusis-ir-tipai).
Sprendimai el. paštu visada vadinami „sprendimas el. paštu“.

<ChangelogNote date="2026-11-02" title="Kaip vadinami posėdžiai">

Institucijos tipui galima nurodyti, kad jos posėdžiai vadinami susirinkimais, susitikimais ar
konferencijomis. Atskiram posėdžiui žodis keičiamas posėdžio redagavimo lange.

</ChangelogNote>

### Posėdžių viešumas {#viesumas}

Ar institucijos posėdžiai rodomi vusa.lt, institucijoje **nenustatoma**. Tai lemia jos tipas:
[posėdžių nustatymuose](/sistema/nustatymai) pažymimi tipai, kurių institucijų posėdžiai yra
vieši (pvz., studijų programų komitetai). Institucijos puslapyje tai rodo laukas **Posėdžių
viešumas**. Kalendoriuje paskelbtas posėdis pats savaime viešu netampa.

### Ką rodo institucijos puslapis

Prie institucijos pavadinimo rasi jos veiklos būklę, informaciją apie posėdžių viešumą ir
koordinatoriaus kontaktus. Turintys redagavimo teisę šalia pavadinimo mato **Redaguoti**.

#### Veiklos būklės kortelė institucijos puslapyje {#bukles-kortele}

Veiklos būklė skaičiuojama [atstovavimo nustatymuose](/sistema/nustatymai#atstovavimas) pažymėtų
organų institucijoms. Būsenos ir terminai paaiškinti [ViSAK apžvalgoje](/visak/apzvalga#busenos).
Kitų organų puslapiuose galima matyti suplanuotą ar paskutinį posėdį arba galiojantį pranešimą.
Jei posėdžių matyti negali, jų duomenys kortelėje taip pat nerodomi.

Skirtukai:

| Skirtukas                     | Kas jame                                                                                                                                                      |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Santrauka**                 | Trys paskutiniai posėdžiai (ar užpildyti, kaip sutapo balsavimai, protokolas ir ataskaita), pareigybės (jei jų ne daugiau kaip trys), dabartiniai sekretoriai |
| **Pareigybės**                | Rodomas, kai pareigybių yra keturios ar daugiau: pareigybės ir jų nariai; čia keičiama pareigybių tvarka                                                      |
| **Posėdžiai**                 | Institucijos posėdžiai su paieška, filtrais (metai, būsena, balsavimo atitikimas) ir eilučių arba lentelės vaizdu – kaip [posėdžių sąraše](/visak/posedziai)  |
| **Užduotys**                  | Institucijos ir jos posėdžių užduotys; skaičius rodo neatliktas. Greitieji filtrai **Vėluoja**, **Automatinės** ir **Atliktos** – kaip užduočių sąraše        |
| **Problemos**                 | Su institucija susietos problemos, pirmiau neišspręstos (tik jei jų yra, žr. [Problemos](/visak/problemos#posedziai))                                         |
| **Ryšiai**                    | Visos susijusios institucijos viename sąraše, sugrupuotos pagal kryptį; rodomas, kai ryšių yra (žr. [Ryšiai](/sistema/rysiai))                                |
| **Failai**                    | Institucijos darbo failai SharePoint; viešai nerodomi, skirtukas rodomas, kai failų yra arba gali juos įkelti (žr. [Įrašų failai](/visak/failai))             |
| **Užklausos atstovams**       | Išsiųsti klausimai, ar vyko posėdis, ir atsakymai (žr. [Užklausos atstovams](/visak/veiklos-uzklausos#uzklausos))                                             |
| **Kadencijos ir sekretoriai** | Kadencijos ir kiekvienos jų sekretoriai (tik galintiems redaguoti)                                                                                            |

Kol ryšių nėra, tuščio skirtuko nerodoma: kas gali juos pridėti, po
kortelėmis mato **Pridėti ryšį**. Išsaugojus pirmąjį ryšį, skirtukas atsiranda ir atveriamas.
Sekretoriai skirtuke **Santrauka** rodomi su vardu ir mygtuku **Parašyti**, kaip koordinatoriai
atstovavimo apžvalgoje.

Posėdžių skirtuke rodomi tie patys posėdžiai, kuriuos matytum posėdžių sąraše: jei kurio nors posėdžio matyti negali, jis nerodomas ir čia.

**Savo** institucija (kurioje eini ar netrukus pradėsi eiti pareigas) matoma pilnai, net be atsakomybės.
**Kitą aktyvią** instituciją gali atidaryti kiekvienas narys, bet mato tik viešą jos pusę: apžvalgą, pareigybes ir – jei posėdžiai vieši – posėdžius. Jei posėdžiai nevieši,
nurodoma, kad jie yra, bet nerodomi, o vietoj veiklos būklės rašoma „Veiklos būklė nerodoma“. Failų, užduočių,
komentarų ir sekretorių toks lankytojas nemato.

## Veiksmai

### Fiksuoti veiklą

Institucijos puslapio mygtukas **Fiksuoti veiklą** atveria [veiksmų langą](/pagrindai/platforma)
jau pasirinktai institucijai: čia galima **užregistruoti posėdį** (žr.
[Posėdžiai](/visak/posedziai#fiksuoti)) arba pranešti, kad **posėdžio nebuvo**.

### Pranešimas „Posėdžio nebuvo“ {#posedzio-nebuvo}

Jei institucija nesirinko ar kurį laiką nesirinks (pvz., per sesiją), apie tai pranešama: nurodomas
laikotarpis ir, jei reikia, pastaba (iki 500 simbolių). Tai galima padaryti per **Veiksmai → Posėdžio
nebuvo**, pradžios mygtuką **Posėdžio nebuvo** arba institucijos meniu **⋯ → Pridėti pažymą**.

Institucijos narys gali pridėti ir peržiūrėti pranešimus, jei jo pareigų laikotarpis dar nesibaigė. Prieiga suteikiama ir prieš paskirto laikotarpio pradžią.

- Veiksmų lange laikotarpio pradžia parenkama pati ir parodoma su priežastimi: tai vėliausia iš
  **tavo kadencijos pradžios** (ta pati, nuo kurios klausia [veiklos užklausos](/visak/veiklos-uzklausos#paklausti)),
  **dienos po paskutinio posėdžio** ir **dienos po ankstesnio pranešimo**. Jei nė vienos nėra,
  pradedama nuo šiandien.
- Pabaiga renkama iš **Iki šiandien** (iki šiol posėdžių nebuvo), **Dar dvi savaites** ar **Iki
  mėnesio pabaigos**, arba įvedamos savos datos. Jei jau užregistruotas būsimas posėdis, laikotarpis
  baigiasi dieną prieš jį.
- Pradžia gali būti ir praeityje. Pabaiga turi būti vėlesnė už pradžią ir ne vėliau kaip **po 3
  mėnesių** nuo šiandien. Laikotarpis negali apimti jau užregistruoto posėdžio.
- Pranešimas, apimantis visą atviros veiklos užklausos laikotarpį, ją užbaigia.
- Kol pranešimas galioja, institucijos būklė yra „Apie veiklą pranešta“, o užduotis dėl
  periodiškumo užbaigiama.
- Jam pasibaigus, jei nėra dar galiojančio posėdžio termino, rodoma **Pranešimo laikotarpis baigėsi**.
  Ši būklė galioja pusę institucijos periodiškumo, be akademinių atostogų; paskui institucija vėluoja.
  Būklę paaiškina pranešimo pabaigos data, net jei institucija dar neturi nė vieno posėdžio.
- Jei vėliau užregistruojamas posėdis, patenkantis į pranešimo laikotarpį, pranešimas
  **sutrumpinamas** iki dienos prieš posėdį. Jei posėdis yra pranešimo pradžios dieną ar anksčiau,
  pranešimas **ištrinamas**.
- Galiojančius pranešimus galima panaikinti ir paskutinę jų galiojimo dieną. Narys panaikina tik
  savo pranešimą, koordinatorius ir institucijos redaguotojas – visus.

### Paklausti atstovų, ar vyko posėdis {#paklausti}

<span id="atsakymas"></span>
<span id="keli-atstovai"></span>
<span id="uzklausos"></span>

Koordinatorius gali paklausti atstovų, ar institucija posėdžiavo, arba paprašyti papildyti posėdžių įrašus. Kaip
klausti ir atsakyti, kas nutinka, kai atstovai keli, ir kada klausimas siunčiamas automatiškai, aprašyta puslapyje
[Veiklos užklausos](/visak/veiklos-uzklausos).

### Sekretoriai {#sekretoriai}

**Sekretorius** paskiriamas konkrečios kadencijos posėdžiams tvarkyti (skirtukas **Kadencijos ir
sekretoriai**). Sekretoriumi gali būti bet kuris narys, nebūtinai institucijos narys.

- Kai kadencijai paskirti sekretoriai, **tos kadencijos posėdžių užduotys ir laiškai tenka tik
  jiems**. Kiti institucijos nariai jų nebegauna. Jei sekretorių nėra, užduotys tenka tuo metu
  pareigas ėjusiems atstovams.
- Pakeitus sekretorius, atviros tos kadencijos užduotys perduodamos naujiems, o atliktos lieka
  kaip buvo. Perdavimas pranešimų nesiunčia.
- Paskyrus sekretorių, sukuriamos ir pastarųjų 90 dienų posėdžių užduotys, jei iki tol nebuvo kam jų skirti.
- Pasibaigus kadencijai, sekretorius institucijos puslapio nebemato, bet gali skaityti savo kadencijos
  posėdžius. Būsimos kadencijos sekretorius instituciją mato iš karto.
- Skirtuke keisti galima dabartinės ir kitos kadencijos sekretorius. Ankstesnių kadencijų sekretoriai
  rodomi tik kaip istorija.
- Jei institucija turi savo kadencijas, sekretoriai skiriami joms, jei ne – bendroms kadencijoms
  (žr. [Kadencijos](/sistema/nustatymai#kadencijos)). Savas kadencijas galima nustatyti tame pačiame
  skirtuke paspaudus **Nustatyti savas**; to prireikia retai.
- Nustačius pirmą savo kadenciją, sekretoriai perkeliami iš ją dengiančios bendros kadencijos, o
  atviros užduotys perskirstomos. Ištrynus paskutinę savo kadenciją, vėl galioja bendrosios
  kadencijos ir jų sekretoriai.
- Sekretoriai nerodomi tarp narių, kontaktų ir paieškoje.

Koordinavimo atsakomybė pati savaime sekretoriumi nepaskiria. Kuo šie darbai skiriasi, aprašyta [ViSAK](/visak/#koordinatorius) puslapyje.

### Pareigybės

Pareigybės ir jų nariai rodomi skirtuke **Santrauka**, o kai pareigybių yra keturios ar daugiau – atskirame
skirtuke **Pareigybės**. Eilutėje matyti pareigybės el. paštas ir, jei įrašytas vietų skaičius, kiek vietų užimta; nariai
rodomi nuotraukomis. Jei jau paskirtas kitas narys, redaguoti galintys mato ir jo vardą bei pareigų pradžią. Paspaudus nuotraukas atsiveria narių sąrašas su datomis, nuo kada jie eina
pareigas; ten redaguoti galintys gali pakeisti nario pareigų laikotarpį arba **Pridėti asmenį**.
Asmenį pridėti galima ir eilutės veiksmu. Pirmą kartą atvėrus puslapį, redaguoti galintiems
nuotraukas parodo trumpas patarimas. Redaguoti galintys taip pat keičia pareigybių tvarką
(**Keisti tvarką**, rodyklėmis, tada **Išsaugoti tvarką**). Pareigybės kuriamos ir tvarkomos
[Pareigybių](/organizacija/pareigybes) skiltyje.

Skirtuko **Pareigybės** apačioje yra **Buvę nariai**: pasibaigę laikotarpiai pagal pareigybę, naujausi viršuje. Jei
pareigybė tada vadinosi kitaip, rodomas ir ankstesnis pavadinimas. Archyvuotos institucijos sąrašas išskleistas iš karto.
Jį mato tie, kas gali matyti visą institucijos puslapį.

<ChangelogNote date="2026-12-28" title="Buvę nariai">

Institucijos puslapyje matyti, kas joje ėjo pareigas anksčiau.

</ChangelogNote>

### Sekti ir nebesekti {#sekti}

Institucijas galima **sekti**: gausi pranešimus apie jos naujus posėdžius ir užpildytas
darbotvarkes, o jos posėdžiai matysis tavo [Apžvalgoje](/visak/apzvalga). Sekti galima institucijos
puslapyje (**⋯ → Sekti**) arba sąraše, pažymėjus kelias institucijas. Sąrašo greitasis filtras
**Sekamos** rodo tik jas.

- Sekti galima institucijas, kurias galima matyti, ir kitų padalinių aktyvias institucijas, kurių
  posėdžiai vieši.
- Netekus prieigos prie institucijos, jos posėdžiai Apžvalgoje ir suvestinėse neberodomi, nors sekimas lieka.
- **Nebesekti** – pašalinti instituciją iš sekamų sąrašo ir nebegauti jos sekėjams skirtų pranešimų.
- Pranešimai dėl einamų pareigų nepriklauso nuo pasirinkimo sekti instituciją.
- Kol eini pareigas institucijoje, **Sekti** nesiūloma: apie jos posėdžius sužinai per pareigas.
  Pasibaigus kadencijai instituciją galima sekti kaip ir bet kurią kitą.

<ChangelogNote date="2026-10-02" title="Vienas pasirinkimas – sekti arba nebesekti">
Atskiras institucijos nutildymas pašalintas. Anksčiau sektos ir nutildytos institucijos
nebesekamos, kad jų pranešimai nebūtų vėl įjungti. Pranešimų nustatymuose išlieka laikinas
visų pranešimų nutildymas ir siuntimo kanalų pasirinkimai.
</ChangelogNote>

### Sukurti, redaguoti, ištrinti

- **Sukurti** instituciją galima tik savo padalinyje. Būtinas lietuviškas pavadinimas. Lietuviškas
  pavadinimas ir lietuviškas trumpinys turi būti **unikalūs visoje platformoje** – ištrintos
  institucijos neskaičiuojamos. Todėl trumpinys turėtų nurodyti ir padalinį (pvz., „VU TF SPK“, ne „SPK“).
- Jei redaguojama institucija, kurios pavadinimas ar trumpinys sutampa su kitos, išsaugoti pavyks tik
  juos pakeitus.
- **Padalinio** vėliau pakeisti negalima (išskyrus superadministratorių).

#### Viešas adresas {#adresas}

Kiekviena institucija turi savo viešą adresą, pvz., `mif.vusa.lt/lt/kontaktai/programu-sistemos-ba`.
Jis sudaromas iš lietuviško pavadinimo ir yra unikalus visoje platformoje, įskaitant ištrintas
institucijas. Jei toks adresas jau užimtas, priekyje pridedamas padalinio trumpinys
(pvz., `fsf-ma-sociologija`).

- Pakeitus pavadinimą, adresas pasikeičia kartu su juo, nebent jis buvo pakeistas ranka
  (formos skiltis **Nuoroda**). Adrese gali būti tik mažosios raidės be lietuviškų ženklų, skaičiai ir brūkšneliai.
- Senas adresas toliau nukreipia į instituciją. Ankstesni adresai rodomi po nuoroda, skiltyje
  **Ankstesni vieši adresai**; nebereikalingą galima ištrinti – tada jis nebeveiks.
- Padalinio pagrindinės institucijos ir centrinio biuro adresas nekeičiamas.
- **Ištrinti** galima tik instituciją be posėdžių ir laikotarpių; ji patenka į
  [šiukšliadėžę](/pagrindai/platforma#siuksline) kartu su savo pareigybėmis. Kitos [archyvuojamos](#aktyvumas).
- Atkūrus instituciją iš šiukšliadėžės, pranešime rodomas mygtukas **Atidaryti**. Įrašai be pavadinimo sąraše ir įrašo puslapyje rodomi kaip **Be pavadinimo · nuorodos kodas**, kad juos būtų galima atskirti ir rasti pagal kodą. **Galutinai ištrinti** negalima, kol ji turi
  posėdžių, pareigybių ar pranešimų apie veiklą arba yra padalinio pagrindinė institucija.
- Galutinai ištrynus instituciją, šiukšliadėžės sąrašas atsinaujina automatiškai.

## Kas ką gali {#teises}

| Veiksmas                                        | Bet kuris narys | Institucijos narys | Atstovauti studentams (-ėms) savo darinyje | Padalinio administratoriai | Matyti visas VU SA atstovavimo veiklas | Pilnai administruoti ir matyti vusa.lt |
| ----------------------------------------------- | --------------- | ------------------ | ------------------------------------------ | -------------------------- | -------------------------------------- | -------------------------------------- |
| Matyti sąrašą ir aktyvių institucijų viešą pusę | ✓               | ✓                  | ✓                                          | ✓                          | ✓                                      | ✓                                      |
| Matyti visą institucijos puslapį                | –               | ✓                  | ✓, savo ir su jomis susietų                | ✓, savo padalinio          | ✓, visų padalinių                      | ✓                                      |
| Fiksuoti posėdį                                 | –               | –                  | ✓, savo institucijose                      | ✓, savo padalinio          | –                                      | ✓                                      |
| Pranešti „Posėdžio nebuvo“                      | –               | ✓                  | ✓, savo institucijose                      | ✓, savo padalinio          | –                                      | ✓                                      |
| Paklausti atstovų, ar vyko posėdis              | –               | –                  | –                                          | ✓, savo padalinio          | –                                      | ✓                                      |
| Sukurti, redaguoti, skirti sekretorius          | –               | –                  | –                                          | ✓, savo padalinio          | –                                      | ✓                                      |
| Ištrinti ir atkurti                             | –               | –                  | –                                          | ✓, savo padalinio          | –                                      | ✓                                      |
| Galutinai ištrinti                              | –               | –                  | –                                          | –                          | –                                      | ✓                                      |

Šias atsakomybes turi:

- **Padalinio administratoriai**: „Vadovauti padaliniui“, „Redaguoti vusa.lt padalinio puslapio informaciją“, „Koordinuoti studentų (-čių) atstovus (-es) padalinyje“.

Galutinai ištrinti gali **Pilnai administruoti ir matyti vusa.lt** ir superadministratorius.
**Redaguoti savo iniciatyvų informaciją ir resursus** leidžia matyti, kurti ir redaguoti savo
iniciatyvos institucijas (be trynimo), pranešti apie posėdžio nebuvimą ir klausti atstovų.
**Revizuoti VU SA veiklą** mato visų padalinių institucijas. Pareigybė su studentų atstovų
[koordinavimo atsakomybe](/pagrindai/atsakomybes#teises) pranešimus „Posėdžio nebuvo“ tvarko ir
atstovų apie posėdžius klausia kuruojamose institucijose, net be atskiros institucijų redagavimo teisės.

## Pranešimai ir automatizavimas {#pranesimai}

### Automatinė užduotis ir laiškas pagal periodiškumą {#automatine-uzduotis-ir-laiskas}

Artėjant ir praėjus posėdžio terminui, sistema pati sukuria užduotį ir paklausia atstovų. Eiga ir pavyzdys –
[Veiklos užklausose](/visak/veiklos-uzklausos#automatine-uzduotis-ir-laiskas).

### Kiti pranešimai ir atnaujinimai

| Kada                                                                   | Kas gauna                                                                           | Ką                                                                            |
| ---------------------------------------------------------------------- | ----------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| Koordinatorius [paklausia atstovų](/visak/veiklos-uzklausos#paklausti) | Dabartiniai atstovai (arba kadencijos sekretoriai)                                  | Vieną laišką apie visas pasirinktas jų institucijas su koordinatoriaus žinute |
| Gavėjas atsako „Neatstovauju šiai institucijai“                        | Klausęs koordinatorius (automatinės užklausos atveju – institucijos koordinatoriai) | Pranešimą patikrinti institucijos atstovus                                    |
| Seki instituciją ir sukuriamas jos posėdis ar užpildoma darbotvarkė    | Sekėjai, galintys matyti posėdį                                                     | Pranešimą                                                                     |

- Veiklos būklė sąrašui perskaičiuojama kas naktį, o užregistravus posėdį ar pranešimą – iš karto.
- Pridėjus ar pakeitus nario laikotarpį, sąrašo nariai atsinaujina iš karto; savaime pasibaigę
  laikotarpiai – po naktinio perskaičiavimo.
- Papildomas 30 dienų pranešimo pavyzdys pateiktas
  [Apžvalgoje](/visak/apzvalga#periodiskumo-ir-pranesimo-pavyzdys).
