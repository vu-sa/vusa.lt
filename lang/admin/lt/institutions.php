<?php

return [
    'archived_institution' => 'Archyvuota institucija',
    'last_representatives' => 'Paskutiniai atstovai',
    'succession' => [
        'title' => 'Institucijos istorija',
        'took_over' => 'Perėmė iš',
        'handed_over' => 'Veiklą tęsia',
        'link' => 'Nurodyti ankstesnę instituciją',
        'changes' => [
            'shown' => 'Abiejų institucijų puslapiuose matysis, kuri kurios veiklą tęsia ir nuo kada.',
            'redirect' => 'Ankstesnę instituciją archyvavus, jos viešas adresas nukreips čia, jei ją tęsia tik ši institucija.',
        ],
        'stays' => [
            'records' => 'Nariai, pareigybės ir posėdžiai liks ankstesnėje institucijoje.',
            'access' => 'Posėdžių matomumas nesikeis: jį suteikia „Ryšiai“.',
            'archive' => 'Ankstesnė institucija nebus archyvuota: tai padaryk atskirai.',
        ],
        'archive_hint' => 'Jei veiklą tęsia kita institucija, jos puslapyje pasirink „Nurodyti ankstesnę instituciją“.',
        'unlink_description' => 'Abiejų institucijų puslapiuose nebesimatys, kad viena tęsia kitos veiklą, o senas viešas adresas čia nebenukreips. Nariai, posėdžiai ir pareigybės nesikeis.',
        'own_predecessor' => 'Institucija negali būti savo pačios pirmtakė.',
        'already_linked' => 'Ši institucija jau nurodyta šia data.',
    ],
    'merge' => [
        'reorganised' => 'Jei institucijos pertvarkytos, jų nesujunk: naujosios puslapyje nurodyk ankstesnes, o šias archyvuok.',
        'confirm' => 'Pasirink, kurią instituciją paliksi. Išliks jos informacija, tipai ir nuotraukos. Susieti įrašai bus perkelti į ją, o kitos institucijos ir jų nuotraukos bus ištrintos visam laikui.',
        'no_match' => 'Nerasta tinkamų institucijų.',
        'search_failed' => 'Nepavyko ieškoti institucijų. Bandyk dar kartą.',
        'invalid' => 'Pasirink skirtingas institucijas, kurių nėra šiukšliadėžėje.',
        'tenant' => 'Skirtingų padalinių institucijų sujungti negalima.',
        'limit' => 'Vienu metu galima sujungti ne daugiau kaip :count įrašą.',
        'check_failed' => 'Nepavyko patikrinti, kas pasikeis sujungus.',
        'target_archived' => 'Pasirink palikti nearchyvuotą instituciją.',
        'meetings_become_public' => 'Prijungiamos institucijos posėdžiai taps vieši.',
        'meetings_become_hidden' => 'Prijungiamos institucijos posėdžiai svetainėje nebebus rodomi, nebent jie susieti ir su kita viešai posėdžius skelbiančia institucija.',
        'members_become_public' => 'Prijungiamos institucijos nariai gali būti rodomi svetainėje.',
        'archived' => 'Archyvuota institucija bus prijungta prie tos, kurią paliksi.',
        'no_tenant' => 'Prijungiama institucija neturi padalinio. Jos įrašai bus perkelti į paliekamą instituciją.',
        'loses_tenant' => 'Prijungiamos institucijos įrašai bus perkelti į instituciją be padalinio. Gali pasikeisti prieiga, kurią suteikė ankstesnis padalinys.',
        'links' => 'Prieš sujungiant suderink nesutampančius institucijų ryšius.',
        'handoffs' => 'Prieš sujungiant suderink nesutampančius darbotvarkės klausimų perdavimus.',
    ],
];
