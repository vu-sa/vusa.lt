<?php

return [
    'overview' => [
        'title' => 'Apžvalga',
        'new_requests' => 'Naujos pagalbos užklausos',
        'new_requests_empty' => 'naujų užklausų nėra',
        'status' => 'Sistemos būsena',
        'status_ok' => 'visos sistemos veikia',
        'status_problem' => ':check — :status',
        'status_link' => 'Išsami būsena',
        'checks' => [
            'redis' => 'Redis',
            'database' => 'Duomenų bazė',
            'cache' => 'Talpykla',
            'typesense' => 'Paieška',
            'scheduler' => 'Planuoklis',
            'queue' => 'Užduočių eilė',
            'background_work' => 'Fono darbai',
            'digest' => 'Suvestinių laiškai',
            'mail' => 'Paštas',
            'external_sites' => 'Kitos sistemos',
            'key_expiry' => 'Raktų galiojimas',
        ],
        'statuses' => [
            'warning' => 'įspėjimas',
            'error' => 'klaida',
        ],
        'queued_mail' => 'Laiškų eilėje',
        'future_duty_holders' => 'Nariai su būsimomis pareigomis',
    ],
    'status' => [
        'database_check_failed' => 'Nepavyko patikrinti duomenų bazės būsenos.',
    ],
    'background' => [
        'title' => 'Fono darbai',
        'long_running_queue' => 'Ilgų užduočių eilė',
        'problems' => ':count darbas reikalauja dėmesio|:count darbai reikalauja dėmesio|:count darbų reikalauja dėmesio',
        'failed_jobs' => 'Nepavykusios užduotys',
        'last_backup' => 'Paskutinė kopija',
        'last_success' => 'Paskutinį kartą pavyko',
        'never' => 'Dar nepavyko',
        'show_error' => 'Rodyti klaidą',
        'states' => [
            'failing' => 'Nepavyko',
            'skipped' => 'Praleista',
            'late' => 'Vėluoja',
        ],
    ],
    'external_sites' => [
        'open' => 'Atverti UptimeRobot',
        'uptime' => 'Veikė per 30 d.',
        'last_outage' => 'Paskutinis sutrikimas',
        'unavailable' => 'Nepavyko gauti UptimeRobot duomenų.',
        'last_data' => 'Paskutiniai duomenys: :date',
    ],
    'key_expiry' => [
        'expired' => 'Bent vienas raktas nebegalioja.',
        'expiring' => 'Bent vieno rakto galiojimas baigiasi.',
        'missing' => 'Nenurodyta, iki kada galioja raktas.',
        'days_left' => ':date (liko :days d.)',
        'expired_on' => ':date (nebegalioja)',
        'no_date' => 'data nenurodyta',
        'manage' => 'Tvarkyti datas',
    ],
    'maintenance' => [
        'title' => 'Priežiūra',
        'lead' => 'Veiksmai, kuriuos kitaip tektų paleisti serveryje. Kiekvienas įrašomas į veiklos žurnalą.',
        'run' => 'Paleisti',
        'queued_hint' => 'Vykdoma fone',
        'disruptive_hint' => 'Trumpam paveiks naudotojus',
        'confirm_title' => 'Paleisti „:action“?',
        'runs' => [
            'title' => 'Priežiūros darbai',
            'count' => ':completed / :total',
            'failed_count' => 'Nepavyko patikrinti: :count',
            'states' => [
                'queued' => 'Eilėje',
                'running' => 'Vykdoma',
                'completed' => 'Baigta',
                'interrupted' => 'Nutrūko',
            ],
            'stages' => [
                'collections' => 'Paieškos kolekcijos',
                'search_settings' => 'Taikomi paieškos nustatymai',
                'public_search' => 'Viešoji paieška',
                'documents' => 'SharePoint dokumentų patikros',
            ],
        ],
        'actions' => [
            'refresh-public-content' => [
                'label' => 'Atnaujinti viešo turinio talpyklą',
                'description' => 'Išvalo naujienų, puslapių, meniu, reklamjuosčių, kalendoriaus ir kitų viešų duomenų talpyklą. Naudok, kai pakeitimai nesimato svetainėje.',
            ],
            'clear-application-cache' => [
                'label' => 'Išvalyti visą talpyklą',
                'description' => 'Išvalo visą programos talpyklą. Prisijungimai išlieka, bet pirmi puslapiai kurį laiką kraunasi lėčiau.',
            ],
            'restart-queue-workers' => [
                'label' => 'Perkrauti eilės procesus',
                'description' => 'Liepia fono procesams baigti dabartinę užduotį ir pasileisti iš naujo. Naudok, kai užduotys užstrigo.',
            ],
            'send-test-mail' => [
                'label' => 'Išsiųsti bandomąjį laišką',
                'description' => 'Išsiunčia laišką tavo el. pašto adresu, kad patikrintum pašto nustatymus.',
            ],
            'sync-public-search' => [
                'label' => 'Sinchronizuoti viešą paiešką',
                'description' => 'Atnaujina naujienas, puslapius ir kontaktus viešoje paieškoje pagal jų dabartinę būseną.',
            ],
            'refresh-institution-activity' => [
                'label' => 'Atnaujinti institucijų aktyvumą',
                'description' => 'Perskaičiuoja institucijų aktyvumo būseną administravimo paieškoje.',
            ],
            'sync-sharepoint-documents' => [
                'label' => 'Sinchronizuoti SharePoint dokumentus',
                'description' => 'Patikrina atrinktų seniai tikrintų SharePoint dokumentų viešąsias nuorodas.',
            ],
            'reindex-search' => [
                'label' => 'Perindeksuoti visą paiešką',
                'description' => 'Iš naujo sukuria visas Typesense kolekcijas. Apie minutę paieška gali grąžinti neišsamius rezultatus.',
            ],
        ],
    ],
];
