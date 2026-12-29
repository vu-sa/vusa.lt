<?php

return [
    'missing_form_option_source' => 'Pasirink formą su pasirinkimo lauku, kuris naudoja šį duomenų šaltinį: :source.',
    // Settings index page
    'title' => 'Nustatymai',

    // Settings categories
    'categories' => [
        'general' => 'Bendri nustatymai',
    ],

    // Settings pages
    'pages' => [
        'keys' => [
            'title' => 'Raktų galiojimas',
            'description' => 'Microsoft ir kitų prieigos raktų galiojimo datos.',
        ],
        'season' => [
            'title' => 'Žiemos šventės',
            'description' => 'Šventinių dekoracijų ir eglutės datos',
        ],
        'forms' => [
            'title' => 'Formų nustatymai',
            'description' => 'Konfigūruok formų nustatymus, pvz., narystės registraciją.',
        ],
        'meetings' => [
            'title' => 'Posėdžių rodymo nustatymai',
            'description' => 'Konfigūruok, kurių institucijų tipų posėdžiai rodomi viešai.',
        ],
        'documents' => [
            'title' => 'Dokumentų nustatymai',
            'description' => 'Konfigūruok svarbiausius dokumentus ir jų tipus viešojoje paieškoje.',
        ],
        'atstovavimas' => [
            'title' => 'Atstovavimo nustatymai',
            'description' => 'Konfigūruok atstovavimo rodiklių palyginimą, skaičiuojamus organus ir studentų atstovų organų tipą.',
        ],
        'cadences' => [
            'title' => 'Kadencijos',
            'description' => 'Nurodyk bendras kadencijų pradžios ir pabaigos datas.',
        ],
        'site' => [
            'title' => 'Svetainės nustatymai',
            'description' => 'Nurodyk svetainės puslapius, į kuriuos nukreipia sistema, pvz., privatumo politiką.',
        ],
        'purposes' => [
            'title' => 'Sistemos paskirtys',
            'description' => 'Nurodyk, kuri atsakomybė ir kurie pareigybių tipai atlieka sistemos numatytas paskirtis.',
        ],
    ],

    // Key expiry page
    'key_expiry' => [
        'microsoft_login' => 'Microsoft prisijungimas',
        'microsoft_login_hint' => 'MICROSOFT_CLIENT_SECRET. Pasibaigus nebeveikia prisijungimas su Microsoft paskyra.',
        'sharepoint' => 'SharePoint',
        'sharepoint_hint' => 'SHAREPOINT_CLIENT_SECRET. Pasibaigus nebeveikia dokumentai ir failai iš SharePoint.',
        'microsoft_description' => 'Datas rasi Entra administravimo centre, programos skiltyje „Certificates & secrets“. Pačių raktų čia nerašyk.',
        'other_title' => 'Kiti raktai',
        'name' => 'Pavadinimas',
        'name_placeholder' => 'pvz. Mailgun API raktas',
        'expires_on' => 'Galioja iki',
        'add' => 'Pridėti raktą',
        'remove' => 'Pašalinti raktą „:name“',
        'remove_unnamed' => 'Pašalinti raktą',
    ],

    // Form settings page
    'form_settings' => [
        'registration_form_title' => 'Narių registracijos forma',
        'registration_form_description' => 'Pasirinkti, kuri registracijos forma iš duombazės bus naudojama narių registracijai. Jeigu registracijos forma turi padalinio laukelį, automatiškai bus siunčiami laiškai užsiregistravusiems ir narių registracijos atsakomybę turintiems padalinio nariams.',
        'form_label' => 'Forma',
        'recipients_title' => 'Kas gauna registracijas',
        'recipients_description' => 'Registracijas gauna ir mato atsakomybės „Narių registracija“ turėtojai savo padalinyje.',
        'recipients_link' => 'Atverti atsakomybę',
        'recipients_missing' => 'Narių registracijos paskirčiai dar nepriskirta jokia atsakomybė. Ją nurodai skiltyje „Sistemos paskirtys“.',
        'recipients_gaps' => 'Registracijų niekas negauna šiuose padaliniuose: :tenants.',
        'student_rep_title' => 'Studentų atstovų registracijos forma',
        'student_rep_description' => 'Pasirinkti, kuri forma bus naudojama studentų atstovų registracijai. Kai institucija neturi aktyvių atstovų, bus rodomas mygtukas užsiregistruoti.',
        'student_rep_form_label' => 'Studentų atstovų forma',
        'student_rep_types_label' => 'Institucijų tipai',
        'student_rep_types_description' => 'Pasirink, kuriuose institucijų tipuose bus rodomas registracijos mygtukas, kai nėra aktyvių atstovų.',
        'student_rep_types_placeholder' => 'Pasirink institucijų tipus',
        'no_types_found' => 'Tipų nerasta',
        'no_form_selected' => 'Nepasirinkta (išjungta)',
    ],

    // Meeting settings page
    'meeting_settings' => [
        'types_title' => 'Institucijų tipai su viešais posėdžiais',
        'types_description' => 'Pasirink, kurių institucijų tipų posėdžiai bus rodomi viešai kontaktų puslapiuose. Pavyzdžiui: studijų kolegija, KAP taryba, studijų programų komitetas.',
        'types_label' => 'Institucijų tipai',
        'types_placeholder' => 'Pasirinkti institucijų tipus',
    ],

    // Atstovavimas settings page
    'atstovavimas_settings' => [
        'baseline_title' => 'Atstovų rodiklių palyginimas',
        'baseline_label' => 'Palyginimo kadencija',
        'baseline_hint' => 'Rodikliai lyginami bendrų organizacijos kadencijų datomis. Pasirinkta kadencija skaičiuojama visa; dabartinė – iki šiandien. Institucijų kadencijų išimtys šio palyginimo nekeičia.',
        'baseline_automatic' => 'Automatiškai – ankstesnė baigta kadencija',
        'student_rep_type_title' => 'Studentų atstovų organų šakninis tipas',
        'student_rep_type_description' => 'Pasirink šakninį institucijos tipą, kuris (ir visi jo potipiai) laikomas studentų atstovų organu. Pagal jį sudaromas viešas puslapis „Studentų atstovai“ (/kontaktai/studentu-atstovai), o kontaktų paieškoje (/kontaktai) šioms institucijoms rodoma studentų atstovų kortelė vietoje standartinės.',
        'student_rep_type_label' => 'Šakninis tipas',
        'student_rep_type_placeholder' => 'Nepasirinkta (išjungta)',
        'student_rep_type_note' => 'Nepasirinkus tipo, puslapis „Studentų atstovai“ bus tuščias, o kontaktų paieškoje bus rodomos tik standartinės institucijų kortelės. Atstovavimo rodikliai nuo šio pasirinkimo nepriklauso.',
        'per_body_types_label' => 'Tipai, rodomi po vieną instituciją',
        'per_body_types_hint' => 'Kiekvienam iš šių tipų Statistikoje skiriamas atskiras grafikas, kuriame kiekviena institucija turi savo kvadratėlį (pvz., SPK). Kitų tipų institucijos sumuojamos padalinyje. Šiam vaizdui pasirink tiesioginį šakninio tipo potipį.',
        'program_committee_types_label' => 'Tipai, kuruojantys studijų programas',
        'program_committee_types_hint' => 'Šių tipų ir jų potipių institucijoms (pvz., SPK) redagavimo formoje galima nurodyti studijų programas. Iš jų renkamasi ir studijų programos formoje.',
        'counted_scopes_title' => 'Kurie organai skaičiuojami rodikliuose',
        'counted_scopes_description' => 'Padalinių statistika (atstovai, posėdžių registravimas, institucijų būklė) skaičiuojama tik pažymėtų organų institucijoms. Posėdžių grafike vis tiek matysi visas institucijas.',
        'counted_scopes_label' => 'Skaičiuojami organai',
        'counted_scopes' => [
            'vusa' => 'Parlamentas, Taryba, padalinių valdybos ir kiti VU SA organai.',
            'vu' => 'VU Senatas, Taryba, fakultetų tarybos, komitetai ir kiti VU organai, į kuriuos deleguojami studentų atstovai.',
            'national' => 'Lietuvos organai, pvz., LSS ar ministerijų darbo grupės.',
            'international' => 'Tarptautiniai organai, pvz., ESU.',
        ],
    ],

    // Document settings page
    'document_settings' => [
        'important_types_title' => 'Svarbiausi dokumentų tipai',
        'important_types_description' => 'Pasirink tipus, kuriuos rodyti pirmus filtre ir aukščiau tarp vienodai aktualių paieškos rezultatų.',
        'important_types_label' => 'Dokumentų tipai',
        'important_types_placeholder' => 'Pasirinkti dokumentų tipus',
        'no_types_found' => 'Dokumentų tipų nerasta.',
        'recommendations_title' => 'Svarbiausi dokumentai',
        'recommendations_description' => 'Dokumentas rodomas virš paieškos rezultatų, kai visi ieškomi žodžiai yra vienoje jo frazėje, pvz., „įstat“ atitinka „VU SA įstatai“. Frazes atskirk kableliais; galūnės atpažįstamos automatiškai.',
        'phrases_label' => 'Rodyti ieškant (frazes atskirk kableliais)',
        'when_empty' => 'Rodyti ir tuščioje paieškoje',
        'pause' => 'Laikinai išjungti',
        'phrases_placeholder' => 'pvz. įstatai, VU SA įstatai',
        'change_document' => 'keisti dokumentą',
        'phrases_required' => 'Įrašyk bent vieną frazę arba pažymėk „Rodyti ir tuščioje paieškoje“.',
    ],

    // System purposes page
    'purposes' => [
        'intro' => 'Kai kurias atsakomybes ir pareigybių tipus sistema naudoja ne tik teisėms ar rodymui: pagal juos ji randa žmones ir grupuoja viešus kontaktus.',
        'responsibilities_title' => 'Atsakomybių paskirtys',
        'responsibilities_description' => 'Pagal šias atsakomybes sistema randa žmones. Kitos atsakomybės tik suteikia teises.',
        'responsibility_none' => 'Nepriskirta',
        'duty_types_title' => 'Viešieji kontaktai',
        'duty_types_description' => 'Pagal šiuos pareigybių tipus grupuojami padalinių kontaktų puslapiai. Nuorodos nesikeičia.',
        'fallback' => 'Nepasirinkta.',
        'duty_types' => [
            'coordinator' => [
                'label' => 'Koordinatoriai',
                'drives' => 'Puslapis /kontaktai/koordinatoriai ir koordinatorių vieta padalinio kontaktų sąraše. Šio tipo ir jo potipių pareigas einantys žmonės gauna ir kalėdinį sveikinimą.',
            ],
            'curator' => [
                'label' => 'Kuratoriai',
                'drives' => 'Puslapis /kontaktai/kuratoriai ir studijų programos laukelis, kai priskiri narį kuratoriaus pareigybei.',
            ],
            'integration_coordinator' => [
                'label' => 'Integracijos koordinatoriai',
                'drives' => 'Padalinio kuratorių puslapyje /kontaktai/kuratoriai šio tipo ir jo potipių pareigas einantys žmonės rodomi virš kuratorių.',
            ],
            'delete_blocked' => 'Šio tipo ištrinti negalima: jis naudojamas kaip :parts (Nustatymai → Sistemos paskirtys).',
        ],
        'board' => [
            'label' => 'Valdyba',
            'drives' => 'Kortelė „Valdyba“ padalinio kontaktų puslapyje (/kontaktai/valdyba). Joje rodomi šio institucijų tipo ir jo potipių institucijos nariai.',
        ],
        'one_each' => 'Viena atsakomybė gali atlikti tik vieną paskirtį.',
    ],

    // Messages
    'messages' => [
        'updated' => 'Nustatymai atnaujinti sėkmingai.',
        'unauthorized' => 'Tu neturi teisių valdyti nustatymus.',
    ],

    'site_settings' => [
        'privacy_page_title' => 'Privatumo politikos puslapis',
        'privacy_page_description' => 'Puslapiai, į kuriuos veda slapukų juostos nuoroda. Kiekvienai kalbai pasirink atskirą puslapį; jei viena kalba nepasirinkta, jos lankytojams bus rodoma kitos kalbos puslapio nuoroda.',
        'privacy_page_label' => 'Privatumo politikos puslapis',
        'privacy_page_placeholder' => 'Nepasirinkta',
        'privacy_page_search_placeholder' => 'Ieškoti puslapio pagal pavadinimą...',
    ],
];
