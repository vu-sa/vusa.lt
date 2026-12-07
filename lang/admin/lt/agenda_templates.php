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
    'validation' => [
        'full_person_name' => 'Įrašyk vardą ir pavardę be inicialų. Kiekviename žodyje turi būti bent dvi raidės.',
    ],
];
