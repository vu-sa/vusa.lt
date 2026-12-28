<?php

return [
    'title' => 'Šiukšliadėžė',
    'active_records' => 'Aktyvūs',
    'notice' => 'Rodomi ištrinti įrašai. Juos gali atkurti arba ištrinti visam laikui.',
    'exit_trash_view' => 'Išeiti iš šiukšliadėžės',

    // Every delete dialog: resources/js/Utils/deleteDialog.ts.
    'delete_named' => 'Ištrinti „:name“?',
    'delete_named_forever' => 'Ištrinti „:name“ visam laikui?',
    'delete_forever' => 'Ištrinti visam laikui',
    'delete_forever_blocked' => 'Negalima ištrinti visam laikui',
    'moves_to_trash' => 'Įrašas bus perkeltas į šiukšliadėžę – iš ten jį galėsi atkurti.',
    'moves_many_to_trash' => 'Įrašai bus perkelti į šiukšliadėžę – iš ten juos galėsi atkurti.',
    'irreversible' => 'Šis veiksmas negrįžtamas.',
    'restore_failed' => 'Įrašo atkurti nepavyko.',
    'delete_failed' => 'Įrašo ištrinti nepavyko.',

    'restore_conflict' => 'Įrašo atkurti nepavyko — kol jis buvo ištrintas, jo reikšmę užėmė kitas įrašas.',
    'restore_parent_first' => 'Pirma reikia atkurti instituciją, kuriai įrašas priklauso.',
    'restore_forbidden' => 'Neturi teisės atkurti šio įrašo.',
    'restored' => 'Įrašas atkurtas.',

    // The dialog that asks what else to restore: Components/Collection/RestoreRelatedDialog.vue.
    'restore_named' => 'Atkurti „:name“?',
    'restore_selected' => 'Atkurti pažymėtus įrašus (:count)?',
    'related_hint' => 'Pažymėk, kas dar turėtų grįžti iš šiukšliadėžės.',
    'related_required' => 'Būtina atkurti kartu',
    'related_omitted' => 'Dar :count susijusių įrašų čia netilpo. Juos rasi šiukšliadėžėje.',
    'returns_access' => 'Atgaus pareigų suteiktą prieigą',
    'returns_responsibilities' => 'Pareigybės atgaus tipo atsakomybes',
    'deleted_on' => 'ištrinta :date',
    'deleted_mark' => 'Ištrinta',
    'in_trash' => 'šiukšliadėžėje',
    'term_open' => 'neterminuotai',
    'deleted_duties' => 'Ištrintos · :count',
    'live_duties' => 'Neištrintos',
    'duties_go_along' => 'Kartu bus ištrinta: :duties.',

    'bulk_restored' => 'Atkurta įrašų: :count.',
    'bulk_archived' => 'Perkelta į archyvą įrašų: :count.',
    'bulk_permanently_deleted' => 'Visam laikui ištrinta įrašų: :count.',
    'bulk_skipped' => 'Nepavyko: :count. Pirmo įrašo priežastis: :reason',
    'selection_changed' => 'Dalis pažymėtų įrašų jau atkurta arba ištrinta. Pažymėk juos iš naujo.',

    'permanently_deleted' => 'Įrašas ištrintas visam laikui.',
    'must_be_deleted_first' => 'Visam laikui ištrinti galima tik šiukšliadėžėje esančius įrašus.',

    'blocked' => [
        'generic' => 'Šio įrašo negalima ištrinti visam laikui – su juo susieta: :blockers. Šie duomenys turi išlikti, todėl įrašas lieka šiukšliadėžėje.',
        'has_related_records' => 'Įrašo negalima ištrinti visam laikui, nes su juo yra susietų kitų įrašų.',
        'duty_has_membership_history' => 'Pareigybės negalima ištrinti visam laikui – su ja susieta narystės istorija (:count įr.), kurią būtina išsaugoti. Pareigybė lieka šiukšliadėžėje.',
    ],

    // Referenced-record labels used by trash.blocked.generic. Models that already have
    // an entities.*.model pluralisation reuse that instead of appearing here.
    'blockers' => [
        'check_ins' => 'veiklos žyma|veiklos žymos|veiklos žymų',
        'registrations' => 'registracija|registracijos|registracijų',
        'comments' => 'komentaras|komentarai|komentarų',
        'membership_history' => 'narystės įrašas|narystės įrašai|narystės įrašų',
        'type_assignments' => 'tipo priskyrimas|tipo priskyrimai|tipo priskyrimų',
        'primary_institution_of_tenant' => 'padalinys, kuriam ji yra pagrindinė institucija|padaliniai, kuriems ji yra pagrindinė institucija|padalinių, kuriems ji yra pagrindinė institucija',
        'reported_problems' => 'užregistruota problema|užregistruotos problemos|užregistruotų problemų',
    ],

    'type_to_confirm' => 'Patvirtinimui įvesk šį tekstą:',
    'confirmation_label' => 'Patvirtinimo tekstas',
];
