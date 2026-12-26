<?php

return [
    'internal_support' => [
        'guidance' => 'Dėl vidinės pagalbos kreipkis į',
        'link' => '„vusa.lt pagalba“.',
    ],
    'categories' => [
        'in_use' => '{1} Kategorija priskirta :count problemai – jos ištrinti negalima.|[2,9] Kategorija priskirta :count problemoms – jos ištrinti negalima.|[10,*] Kategorija priskirta :count problemų – jos ištrinti negalima.',
        'preview_empty' => 'Šiai kategorijai dar nepriskirta nė viena problema.',
        'preview_trashed' => 'Šiai kategorijai priskirtos tik ištrintos problemos. Kol jų nepašalinsi visam laikui, kategorijos ištrinti negalima.',
        'preview_error' => 'Nepavyko įkelti šios kategorijos problemų.',
        'preview_show_all' => 'Rodyti visas (:count)',
    ],
    'linked' => 'Problema susieta.',
    'unlinked' => 'Problemos susiejimas panaikintas.',
    'form' => [
        'responsible_user_placeholder' => 'Ieškok pagal vardą',
    ],
    'hints' => [
        'steps_taken' => 'Kas jau buvo daryta: pokalbiai, raštai, susitikimai ir jų rezultatai.',
        'solution' => 'Galutinis problemos sprendimas. Galima palikti tuščią ir užpildyti vėliau.',
    ],
    'validation' => [
        'title_required' => 'Problemos pavadinimas turi būti nurodytas bent viena kalba.',
        'description_required' => 'Problemos aprašymas turi būti nurodytas bent viena kalba.',
        'tenant_required' => 'Padalinys yra privalomas.',
        'tenant_exists' => 'Pasirinktas padalinys neegzistuoja.',
        'occurred_at_required' => 'Įvykimo data yra privaloma.',
        'resolved_at_after' => 'Išsprendimo data negali būti ankstesnė nei įvykimo data.',
        'status_in' => 'Pasirinkta būsena yra neteisinga.',
        'categories_exist' => 'Viena ar kelios pasirinktos kategorijos neegzistuoja.',
        'institutions_in_tenant' => 'Galima susieti tik su šio padalinio institucijomis.',
    ],
    'show' => [
        'status' => 'Būsena',
        'duration_resolved' => 'Išspręsta per :count d.',
        'duration_open' => 'Atvira jau :count d.',
        'created_by_label' => 'Sukūrė',
        'tab_description' => 'Aprašymas',
        'tab_steps' => 'Atlikti žingsniai',
        'tab_solution' => 'Sprendimas',
        'tab_meetings' => 'Svarstyta posėdžiuose',
        'no_description' => 'Aprašymas nepateiktas.',
        'no_steps_title' => 'Žingsniai dar neaprašyti',
        'no_steps_description' => 'Aprašyk veiksmus, kurie jau buvo atlikti bandant išspręsti šią problemą.',
        'add_steps' => 'Pridėti žingsnius',
        'unresolved_title' => 'Problema dar neišspręsta',
        'unresolved_description' => 'Kai problema bus išspręsta, aprašyk sprendimą čia.',
        'add_solution' => 'Pridėti sprendimą',
        'no_institutions_title' => 'Susijusių institucijų nėra',
        'no_institutions_description' => 'Prie šios problemos nėra priskirtų institucijų.',
    ],
];
