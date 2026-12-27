<?php

return [
    'field_decision_tooltip' => 'Galutinis viso organo sprendimas šiuo klausimu. Pasirink: priimtas (teigiamas balsavimas), nepriimtas (neigiamas balsavimas) arba susilaikyta (nebuvo priimtas joks sprendimas, nebuvo balsuota).',
    'field_student_vote_tooltip' => 'Kaip balsavo studentų atstovas(-ai) šiuo klausimu.',
    'field_student_benefit_tooltip' => 'Atstovų vertinimas, ar sprendimas naudingas studentams. Palankus, pvz., gerina studijų kokybę ar suteikia lankstumo, nepalankus – griežtina reikalavimus. Neprivaloma: jei abejoji, palik tuščią.',
    'field_description_tooltip' => 'Trumpai aprašyk, kas buvo svarstoma ar nuspręsta. Įtrauk pagrindinius punktus, kurie gali būti svarbūs kitiems atstovams arba studentams (jeigu susitikimas rodomas viešai).',
    'unexpected_benefit' => [
        'positive' => 'Ar tikrai palanku?',
        'negative' => 'Ar tikrai nepalanku?',
        'adopted_for' => 'Studentai pritarė, ir klausimas priimtas. Jei tikrai, paspausk dar kartą.',
        'adopted_against' => 'Studentai nepritarė, bet klausimas priimtas. Jei tikrai, paspausk dar kartą.',
        'refused_for' => 'Studentai pritarė, bet klausimas nepriimtas. Jei tikrai, paspausk dar kartą.',
        'refused_against' => 'Studentai nepritarė, ir klausimas nepriimtas. Jei tikrai, paspausk dar kartą.',
        'saved' => 'Nauda studentams pažymėta',
        'explain' => 'Parašyk, kodėl studentai taip vertina.',
        'write' => 'Rašyti',
    ],
    'help_title' => 'Kaip pildyti balsavimo duomenis',
    'help_description' => 'Balsavimo duomenys padeda sekti studentų atstovavimo veiklą ir užtikrina skaidrumą.',
    'help_why_important' => 'Kodėl tai svarbu?',
    'help_why_important_text' => 'Balsavimo duomenys leidžia studentams matyti, kaip jų atstovai balsuoja ir ar sprendimai atitinka studentų interesus. Tai skatina atskaitomybę ir padeda vertinti atstovavimo efektyvumą.',
    'help_tips_title' => 'Patarimai pildant',
    'help_tip_1' => 'Pildyk iš karto po posėdžio, kol informacija šviežia',
    'help_tip_2' => 'Jei abejoji dėl naudos studentams, palik ją nepažymėtą. „Neutralu“ rinkis, kai sprendimas studentams nei naudingas, nei žalingas',
    'help_tip_3' => 'Aprašyme paminėk svarbius argumentus ar diskusijas',
    'help_contact' => 'Jei turi klausimų – kreipkis į savo studentų atstovų koordinatorių',

    // Agenda item status explanations
    'help_agenda_status_description' => 'Kiekvienas darbotvarkės klausimas viešai rodomas pagal jo tipą ir balsavimo rezultatą. Štai ką reiškia kiekviena būsena:',
    'status_aligned_admin_help' => 'Galutinis sprendimas atitinka studentų atstovų balsą. Pažymėk, kai organas pritarė tam, už ką balsavo studentai.',
    'status_misaligned_admin_help' => 'Galutinis sprendimas skiriasi nuo studentų atstovų balso. Pažymėk, kai organas nusprendė kitaip nei balsavo studentai.',
    'status_neutral_admin_help' => 'Organas dėl klausimo susilaikė: jis nei priimtas, nei atmestas.',
    'status_mixed_admin_help' => 'Klausimas turi kelis balsavimus be pagrindinio, ir jų rezultatai skiriasi. Jei vienas balsavimas lemia klausimo rezultatą, pažymėk jį pagrindiniu.',
    'status_no_vote_admin_help' => 'Balsavimo klausimas, tačiau balsavimo duomenys dar neįvesti. Nepamiršk užpildyti!',
    'status_deferred_admin_help' => 'Klausimo svarstymas perkeltas į vėlesnį posėdį. Pasirink tipą "Atidėtas".',
    'status_informational_admin_help' => 'Klausimas pristatytas ar aptartas, dėl jo nebalsuota. Pasirink tipą "Aptarimas".',
    'status_withdrawn_admin_help' => 'Klausimas išbrauktas iš darbotvarkės ar atsiimtas ir nesvarstytas. Pasirink tipą "Išbrauktas".',
    'status_unset_admin_help' => 'Klausimo tipas dar nenurodytas. Būtinai pasirink atitinkamą tipą!',

    // Agenda item type tooltips
    'validation' => [
        'agenda_item_required' => 'Darbotvarkės punktas yra privalomas.',
        'agenda_item_exists' => 'Nurodytas darbotvarkės punktas neegzistuoja.',
        'title_string' => 'Balsavimo pavadinimas turi būti tekstas.',
        'title_max' => 'Balsavimo pavadinimas negali būti ilgesnis nei 200 simbolių.',
        'student_vote_enum' => 'Studentų balsavimo reikšmė turi būti viena iš: positive, negative, neutral.',
        'decision_enum' => 'Sprendimo reikšmė turi būti viena iš: positive, negative, neutral.',
        'student_benefit_enum' => 'Naudos studentams reikšmė turi būti viena iš: positive, negative, neutral.',
        'note_max' => 'Pastaba negali būti ilgesnė nei 2000 simbolių.',
    ],
];
