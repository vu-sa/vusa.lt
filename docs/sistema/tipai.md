---
doc_status: reviewed
title: Tipai ir kategorijos
last_reviewed: 2026-12-25
tests:
  - tests/Feature/Meetings/MeetingKindTest.php
  - tests/Feature/Permissions/DutyTypeAssignmentTest.php
  - tests/Feature/Responsibilities/ProjectDutyResponsibilitiesTest.php
  - tests/Feature/Admin/Taxonomies/TypeControllerTest.php
  - resources/js/Pages/Admin/Taxonomies/__tests__/IndexDomainTypes.component.test.ts
  - resources/js/Pages/Admin/Taxonomies/__tests__/ShowType.component.test.ts
  - tests/Browser/TypeDirectoryTest.php
  - resources/js/Components/AdminForms/TypeTree/__tests__/TypeTree.component.test.ts
---

# Tipai ir kategorijos

Tipai ir kategorijos skirti institucijoms, pareigybėms, renginiams, ištekliams ir problemoms klasifikuoti bei valdyti. Skiltis pasiekiama adresu `/mano/types`.

<DocScreenshot name="sistema-types" alt="Tipų ir kategorijų katalogas su penkiomis sritimis" caption="Tipų ir kategorijų skiltis jungia penkis klasifikavimo sąrašus." href="/mano/types" />

## Susitarimai {#susitarimai}

- Institucijų ir pareigybių tipai yra atskiri sąrašai. Tipo rūšies redaguojant rekomenduojama nekeisti; sukuriamas tinkamos rūšies tipas ir su juo susiejami reikalingi įrašai.
- Nebenaudojamas institucijos ar pareigybės tipas [archyvuojamas](/pagrindai/platforma#archyvavimas): jis nebesiūlomas naujiems įrašams, o esamos pareigybės išlaiko ir tipą, ir jo atsakomybes. [Sistemos paskirtyse](/sistema/nustatymai#sistemos-paskirtys) naudojamo tipo archyvuoti negalima.
- Ištrintą tipą galima atkurti iš šiukšliadėžės. Visam laikui ištrinti nepavyksta, kol su juo susieti įrašai, vaikiniai tipai arba tipui suteiktos atsakomybės; tai galioja ir ištrintiems susietiems įrašams.

## Kaip tai veikia

<ChangelogNote date="2026-10-02" title="Atskiri institucijų ir pareigybių tipų sąrašai">

Institucijų ir pareigybių tipai tvarkomi atskirai. Renkantis sąrašą išlieka bendras katalogas, o susiejimai tvarkomi konkretaus tipo įraše.

</ChangelogNote>

Prie kiekvienos su tipu susietos ar siejamos pareigybės rodoma jos institucija, todėl vienodai vadinamas pareigybes lengva atskirti. Susiejant ieškoti galima ir pagal institucijos pavadinimą.

Skiltyje **Sistema → Tipai ir kategorijos** pasirenkamas vienas iš penkių sąrašų:

- **Institucijų tipai** grupuoja institucijas, nustato valdymo sritį ir institucijų ryšius. Kurio tipo institucijos rodomos kaip _Valdyba_ padalinio kontaktuose, nustatoma [Sistemos paskirtyse](/sistema/nustatymai#sistemos-paskirtys).
- **Pareigybių tipai** grupuoja pareigybes; tipui suteiktas atsakomybes gauna visos to tipo ir jo potipių pareigybės. Kurie tipai rodomi kaip _Koordinatoriai_ ir _Kuratoriai_ viešuose kontaktuose, nustatoma [Sistemos paskirtyse](/sistema/nustatymai#sistemos-paskirtys); tokio tipo ištrinti negalima.
- **Renginių tipai** apibūdina kalendoriaus įvykius. [Plačiau](/svetaine/renginiu-tipai)
- **Išteklių kategorijos** grupuoja rezervuojamus išteklius. [Plačiau](/rezervacijos/kategorijos)
- **Problemų kategorijos** grupuoja registruojamas problemas. [Plačiau](/visak/problemos)

Rodomi tik tie sąrašai, kuriuos naudotojas turi teisę pasiekti. Bendrame puslapyje pateikiamos nuorodos į sąrašus;
konkretūs tipai ir kategorijos tvarkomi pasirinktame sąraše.

## Veiksmai

Institucijos ar pareigybės tipą sukurk per **Veiksmai**. Įrašyk lietuvišką ir anglišką
pavadinimus bei aprašymus. Tėvinį tipą pasirink iš tos pačios rūšies sąrašo; tipų hierarchija
negali sudaryti rato. Iš institucijos tipo tėvų paveldima valdymo sritis, o pareigybės tipas
paveldi tėvinių tipų atsakomybes. Institucijos tipe taip pat nurodoma, kaip vadinami jo institucijų
posėdžiai (posėdis, susirinkimas, susitikimas ar konferencija); šis laukas iš tėvinio tipo
nepaveldimas. Atskiram posėdžiui žodis keičiamas [posėdžio redagavimo lange](/visak/posedziai#posedzio-tipas-ir-pavadinimas). [Kaip vadinami posėdžiai](/visak/institucijos#posedziu-pavadinimas). Visur, kur renkamasi tipą, sąrašas rodomas medžiu: potipiai
pateikiami po savo tėviniu tipu, o paieškoje matyti visas kelias, pvz., „Koordinatorius ›
Administratorius“.

Pasirinktame sąraše taip pat gali spausti **Naujas institucijos tipas** arba
**Naujas pareigybės tipas**. Mygtukas rodomas tik turint teisę kurti tos rūšies tipus;
šiukšliadėžėje jo nėra.

Atidaręs tipo įrašą, skiltyje **Susieti įrašai** tvarkyk institucijas arba pareigybes.
Viena institucija ar pareigybė gali turėti kelis tipus. Institucijos tipo skirtuke **Ryšiai** tvarkyk
[tipų ryšius](/sistema/rysiai#tipu-rysio-kurimas).

<ChangelogNote date="2026-11-02" title="Kaip vadinami posėdžiai">

Institucijos tipo laukas **Kaip vadinami posėdžiai** nustato numatytąjį žodį.
Atskiras posėdis gali turėti savo žodį, pasirinktą jo redagavimo lange.

</ChangelogNote>

### Pareigybės tipo atsakomybės {#pareigybes-tipo-atsakomybes}

<ChangelogNote date="2026-10-19" title="Atsakomybių suteikimas vienoje vietoje">

Tipo įraše suteikimai rodomi su aprėptimi ir nuorodomis; jie tvarkomi atsakomybės puslapyje.

</ChangelogNote>

<ChangelogNote date="2026-10-20" title="Potipiai paveldi atsakomybes">

Pareigybės potipis gauna ir tėvinių tipų atsakomybes. Pareigybių tipams negalima suteikti atsakomybių su leidimais „Visur“ ar „Ištrinti visam laikui“.

</ChangelogNote>

Tipo skirtuke **Atsakomybės** matyti visi jam galiojantys suteikimai ir jų aprėptis, taip pat
iš tėvinių tipų paveldėti suteikimai, pažymėti „Paveldėta iš tipo …“. Pavyzdžiui, jei
_Koordinatoriaus (-ės)_ tipui suteikta **Atnaujinti ir tvarkyti problemų sąrašą**, ją gauna ir
_Padalinio ar iniciatyvos vadovo (-ės)_ bei _Administratoriaus (-ės)_ potipių pareigybės. Atvirkščiai neveikia: potipiui suteikta atsakomybė
tėviniam tipui neperduodama. Atverk
atsakomybę arba spausk **Atverti atsakomybes**, tada jos skirtuke **Kam suteikta** spausk
**Pridėti tipą**. Pasirink tipą ir, jei paskirtis to reikalauja, padalinį, institucijų tipą ar
instituciją. Suteikimai ir jų pašalinimas tvarkomi šiame viename puslapyje.

Pareigybės tipui galima suteikti tik atsakomybę be leidimų „Visur“ ir „Ištrinti visam laikui“:
vienas tipo suteikimas pasiekia daug pareigybių skirtinguose padaliniuose, todėl jo teisės lieka
kiekvienos pareigybės padalinio ribose. Tokią atsakomybę suteik pareigybėms atskirai. Atsakomybei,
kurią jau gauna tipai, šių leidimų pridėti taip pat negalima.

Jei prie esamo suteikimo rodoma, kad aprėptis nenurodyta arba netinkama, atsakomybės puslapyje
pašalink tą suteikimą ir suteik iš naujo su teisinga aprėptimi. Sistema jos nenuspėja ir pati nekeičia.

## Kas ką gali {#teises}

Superadministratorius gali tvarkyti visus penkis sąrašus. Atsakomybė **Pilnai administruoti ir
matyti vusa.lt** leidžia peržiūrėti institucijų ir pareigybių tipus bei tvarkyti renginių tipus,
išteklių ir problemų kategorijas. Kitiems naudotojams sąrašai ir veiksmai
rodomi pagal suteiktas teises; teisė tvarkyti institucijas ar pareigybes savaime nesuteikia teisės
keisti bendro tipų sąrašo.

Pareigybės tipą priskirti ar pašalinti galima tik turint jo delegavimą ir teisę redaguoti
kiekvieną keičiamą pareigybę. Atsakomybes valdantys administratoriai gali priskirti visus tinkamus
tipus, bet jiems taip pat reikia prieigos prie pareigybės. Vien teisės redaguoti tipą neužtenka.

Pareigybės tipą perkelti po kitu tėviniu tipu gali tik tas, kas galėtų suteikti visas
atsakomybes, kurias jo pareigybės dėl to gautų ar prarastų – kitiems toks pakeitimas atmetamas.
Kitų padalinių esami priskyrimai išlieka, tačiau jų keisti negalima. Pasibaigusios pareigos
delegavimo nebesuteikia; paskutinę pareigų dieną jis dar galioja.

## Pranešimai ir automatizavimas {#pranesimai}

- **Atsakomybių suteikimas**: priskyrus pareigybės tipą pareigybei, ji gauna tipui ir jo tėviniams tipams suteiktas atsakomybes. Pašalinus tipą, jos atimamos, nebent suteiktos pareigybei ir tiesiogiai. Perkėlus tipą po kitu tėviniu tipu, perkėlus jį į šiukšliadėžę ar atkūrus, atsakomybės perskaičiuojamos visoms jo ir jo potipių pareigybėms.
- **Teisių atnaujinimas**: atnaujinus tipo atsakomybes ar susiejimus, išvaloma susijusių naudotojų prieigos ir navigacijos talpykla.
- **Vientisumo apsauga**: visam laikui ištrinti tipą, turintį vaikinių tipų, susietų įrašų ar atsakomybių, neleidžiama. Perkėlimui į šiukšliadėžę šis apribojimas netaikomas.

Susietų įrašų skaičius rodomas institucijos ar pareigybės tipo puslapio skirtuke **Susieti įrašai**. Pareigybės tipo skirtuke **Atsakomybės** taip pat matomas suteikimų skaičius.
