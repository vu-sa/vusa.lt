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
    'pak' => [
        'label' => 'Priėmimo-atestacijos komisija',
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
                'label' => 'Kitų PAK narių argumentai',
                'help' => 'Kaip savo sprendimą argumentavo kiti PAK nariai.',
            ],
        ],
    ],
    'groups' => [
        'student_position' => 'Studentų pozicija',
    ],
    'ui' => [
        'reasoning_hint' => 'Balsavus prieš ar susilaikius, verta pagrįsti studentų poziciją.',
        'reasoning_empty' => 'Studentų pozicija dar neužpildyta.',
        'reasoning_fill' => 'Užpildyti studentų poziciją',
        'always_private' => 'Šie klausimai visada privatūs: viešame puslapyje matomas tik bendras pavadinimas.',
        'title_generated' => 'Pavadinimas sudaromas iš vardo, pareigų ir procedūros.',
        'details_missing' => 'Trūksta asmens duomenų',
        'details_fill' => 'Užpildyti asmens duomenis',
        'convert' => 'Pildyti pagal šabloną',
        'unconvert' => 'Paversti paprastu klausimu',
        'add_person' => 'Pridėti asmenį',
        'add_other' => 'Kitas klausimas',
        'row_person' => 'Asmuo',
        'row_other' => 'Kitas klausimas',
        'unconvert_title' => 'Paversti paprastu klausimu?',
        'unconvert_body' => 'Asmens duomenys ir studentų pozicija bus ištrinti, o pavadinimas pakeistas bendru. Klausimas liks privatus, kol pats jo nepaviešinsi.',
        'reasoning_title' => 'Studentų pozicija',
        'type_field' => 'Darbotvarkės klausimų šablonas',
        'type_hint' => 'Šio tipo institucijų klausimai pildomi pagal šabloną ir visada lieka privatūs.',
        'type_none' => 'Be šablono',
        'remove_row' => 'Pašalinti eilutę',
    ],
    'validation' => [
        'full_person_name' => 'Įrašyk vardą ir pavardę be inicialų. Kiekviename žodyje turi būti bent dvi raidės.',
    ],
];
