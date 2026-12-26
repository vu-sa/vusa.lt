<?php

return [
    'table' => [
        'compared_with' => ':term m. kadencija',
        'details' => 'Kaip skaičiuojama',
        'agenda_definition' => 'Klausimas užpildytas, kai nurodytas jo tipas, o balsavimo klausimui užpildytas pagrindinis balsavimas. VU valdymo organuose taip pat būtinas studentų atstovo balsas ir naudos studentams įvertinimas.',
        'task_definition' => 'Skaičiuojamos tik institucijų ir posėdžių užduotys; rezervacijų užduotys neįtraukiamos.',

        'current_cadence' => 'Dabartinė kadencija',
        'comparison_cadence' => 'Palyginimo kadencija',
        'recording_definition' => 'Skaičiuojami jau įvykę, sistemoje užregistruoti posėdžiai. Įrašas sukurtas iki posėdžio arba per 7 dienas po jo laikomas užfiksuotu laiku; darbotvarkės užpildymas šiuo rodikliu nematuojamas.',
        'trend_definition' => 'Pokytis prie rodiklio lygina dabartinės kadencijos rodiklį su tuo pačiu rodikliu, kaip jis atrodė prieš :days d. (:date). Abu skaičiai perskaičiuojami pagal šiandien turimus įrašus, o pokyčiai iki 0,5 p. p. laikomi nepasikeitusiais. Kol kadencija nesenesnė nei :days d., pokytis nerodomas.',
        'retrospective' => 'Dabartinė kadencija skaičiuojama iki šiandien, palyginimo – visa. Abu laikotarpiai perskaičiuojami pagal išlikusius įrašus: vėliau įvesti posėdžiai, balsavimo informacija ar įvykdytos užduotys gali pakeisti ir ankstesnės kadencijos reikšmes.',
    ],
    'metrics' => [
        'agenda_completion' => 'Užpildyti darbotvarkės klausimai',
        'recorded_within_week' => 'Posėdis užfiksuotas per 7 d.',
        'vote_information' => 'Darbotvarkės klausimai su balsavimo informacija',
        'task_completion' => 'Įvykdytos užduotys',
        'active_reps' => 'Atstovai, aktyvūs per pastarąsias 30 d.',
    ],
    'trend' => [
        'legend' => 'Pokytis nuo :date',
    ],
    'baseline' => [
        'unavailable' => 'Kadencija nenustatyta arba nebegalima palyginti. Patikrink atstovavimo nustatymus.',
    ],
    'history' => [
        'flow_period' => 'Pokyčiai: :from – :until',
        'baseline_end' => 'Palyginimo kadencijos pabaiga',
        'pending' => 'Atkuriamos trūkstamos dienos…',
        'error' => 'Rodiklių įkelti nepavyko. Pabandyk iš naujo įkelti puslapį.',
        'inspect' => 'Institucijų skaičiai kiekvieną dieną. Dieną pasirink rodyklėmis į kairę arba į dešinę.',
        'total' => 'Iš viso :count institucijų',
    ],
];
