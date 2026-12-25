<?php

return [
    'academic_positions' => [
        'professor' => 'profesorius',
        'associate_professor' => 'docentas',
        'assistant' => 'asistentas',
        'junior_assistant' => 'jaunesnysis asistentas',
        'senior_lecturer' => 'vyresnysis lektorius',
        'lecturer' => 'lektorius',
        'chief_researcher' => 'vyriausiasis mokslo darbuotojas',
        'senior_researcher' => 'vyresnysis mokslo darbuotojas',
        'researcher' => 'mokslo darbuotojas',
        'junior_researcher' => 'jaunesnysis mokslo darbuotojas',
    ],
    'staff_evaluation' => [
        'label' => 'Darbuotojo atestacija ar konkursas',
        'title_hint' => 'Pavadinimas sudaromas iš vardo, pareigų ir procedūros.',
        'title_example' => 'Minerva Makgonagal — profesorius (atestacija)',
        'public_title' => 'Uždaras klausimas',
        'procedures' => [
            'attestation' => 'atestacija',
            'competition' => 'konkursas pareigoms eiti',
        ],
        'fields' => [
            'procedure' => ['label' => 'Procedūra'],
            'position' => ['label' => 'Pareigos'],
            'full_name' => [
                'label' => 'Vardas ir pavardė',
                'help' => 'Pilnas vardas ir pavardė, be inicialų.',
            ],
            'student_opinion' => [
                'label' => 'Studentų nuomonė',
                'help' => 'Kodėl studentai balsavo taip, kaip balsavo – ypač jei balsuota prieš ar susilaikyta.',
            ],
            'student_grounds' => [
                'label' => 'Studentų argumentai',
                'help' => 'Kuo grindžiama studentų pozicija: faktai, studentų atsiliepimai, apklausų rezultatai.',
            ],
            'evaluation_form_notes' => [
                'label' => 'Vertinimo formos pastabos',
                'help' => 'Į ką atkreiptas dėmesys vertinimo formoje ir akademinės veiklos apraše.',
            ],
            'other_members_arguments' => [
                'label' => 'Kitų komisijos narių argumentai',
                'help' => 'Kaip savo sprendimą argumentavo kiti komisijos nariai.',
            ],
        ],
    ],
    'groups' => [
        'student_position' => 'Studentų pozicija',
    ],
    'ui' => [
        'former_description' => 'Ankstesnis aprašymas',
        'former_student_position' => 'Ankstesnė studentų pozicija',
        'always_no' => 'Visada ne',
        'always_yes' => 'Visada taip',
        'group_empty' => 'Dar neužpildyta.',
        'group_fill' => 'Užpildyti',
        'reasoning_hint' => 'Balsavus prieš ar susilaikius, verta pagrįsti studentų poziciją.',
        'remove_row' => 'Pašalinti eilutę',
        'details_missing' => 'Trūksta šablono laukų',
        'details_fill' => 'Užpildyti šablono laukus',
        'plain' => 'Paprastas klausimas',
        'paste_as' => 'Kiekviena eilutė yra',
        'change' => 'Keisti šabloną',
        'change_title' => 'Keisti šabloną?',
        'to_plain_body' => 'Šablono laukai bus ištrinti, o pavadinimas pakeistas bendru. Klausimas liks privatus, kol pats jo nepaviešinsi.',
        'to_other_body' => 'Išsaugojus bus ištrinti laukai, kurių naujas šablonas neturi. Klausimas liks privatus.',
        'private_short' => 'Visada privatus',
        'private_optional' => 'Galima rodyti viešai',
        'required' => 'privaloma',
        'view' => 'Peržiūrėti šabloną',
        'view_title' => 'Pavadinimas',
        'view_privacy' => 'Privatumas',
        'view_fields' => 'Laukai',
        'always_private' => 'Klausimai pagal šį šabloną visada privatūs: viešame puslapyje matomas tik bendras pavadinimas.',
        'type_field' => 'Darbotvarkės klausimų šablonai',
        'type_hint' => 'Pažymėtus šablonus galima pasirinkti pridedant klausimą.',
    ],
    'validation' => [
        'full_person_name' => 'Įrašyk vardą ir pavardę be inicialų. Kiekviename žodyje turi būti bent dvi raidės.',
    ],
];
