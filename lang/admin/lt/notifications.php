<?php

return [
    // Categories
    'categories' => [
        'comment' => 'Komentarai',
        'task' => 'Užduotys',
        'reservation' => 'Rezervacijos',
        'meeting' => 'Posėdžiai',
        'registration' => 'Registracijos',
        'user' => 'Vartotojas',
        'duty' => 'Pareigos',
        'system' => 'Sistema',
    ],

    // Channels
    'channels' => [
        'push_enable' => 'Įjungti',
        'push_disable' => 'Išjungti',
    ],

    // Digest
    'digest_subject_categories' => ':count pranešimas: :categories|:count pranešimai: :categories|:count pranešimų: :categories',
    'meeting_created_digest_group' => 'Sukurti nauji posėdžiai',
    'meeting_agenda_completed_digest_group' => 'Užpildytos posėdžių darbotvarkės',
    'reservation_status_batch_body' => ':changes.',
    'reservation_status_batch_body_with_user' => ':user pakeitė išteklių statusus: :changes.',
    'reservation_batch_hint_reserved' => 'Užduotyse rasi priminimą atsiimti patvirtintus išteklius (:date).',
    'reservation_batch_hint_lent' => 'Užduotyse rasi priminimą grąžinti paskolintus išteklius (:date).',

    'digest_footer' => 'Gali keisti pranešimų nustatymus savo profilyje.',
    'digest_more_items' => 'dar :count pranešimas|dar :count pranešimai|dar :count pranešimų',
    'digest_open_system' => 'Atidaryti Mano VU SA',
    'view_all' => 'Rodyti visus pranešimus',
    'toast_fallback_title' => 'Naujas pranešimas',

    'quote' => '„:text“',

    // Comment notifications
    'comment_digest_group' => 'Nauji komentarai',
    'comment_posted_title' => 'Naujas komentaras: :name',
    'comment_posted_body' => ':commenter paliko komentarą',
    'comment_mentioned_body' => ':commenter paminėjo tave komentare',
    'comment_poll_body' => ':commenter pradėjo apklausą',
    'poll_posted_title' => 'Nauja apklausa: :name',
    'poll_mentioned_body' => ':commenter paminėjo tave apklausoje',

    // Assignment notifications
    'assigned_to_resource_title' => 'Priskirta prie: :resource',
    'assigned_to_resource_body' => ':assigner pridėjo tave prie šio įrašo.',

    // Task notifications
    'task_assigned_title' => 'Nauja užduotis: :task',
    'task_assigned_body' => 'Atlik ją iki nurodyto termino.',
    'task_assigned_body_with_assigner' => ':assigner prašo ją atlikti iki nurodyto termino.',
    'task_reminder_title' => 'Artėja terminas: :task',
    'task_reminder_deadline_title' => 'Terminas: :task',
    'task_reminder_body' => 'Iki termino liko :days d.',
    'task_reminder_deadline' => 'Užduoties terminas – :date.',
    'task_auto_completed_title' => 'Automatiškai atlikta: :task',
    'task_auto_completed_body' => 'Priežastis: :reason.',
    'task_auto_completed_body_with_user' => 'Veiksmą atliko :user. Priežastis: :reason.',
    'task_overdue_title' => 'Turi :count vėluojančią užduotį|Turi :count vėluojančias užduotis|Turi :count vėluojančių užduočių',
    'task_overdue_body_single' => ':task',
    'task_overdue_body_multiple_more' => ':tasks ir dar :count',
    'overdue_tasks' => 'Vėluojančios užduotys',
    'activity_request_multi_title' => 'Ar vyko tavo institucijų posėdžiai?',
    'activity_request_note' => ':name rašo: „:note“',
    'action_register_meeting' => 'Taip, vyko',
    'action_report_activity' => 'Ne, nevyko',
    'action_not_mine' => 'Neatstovauju šiai institucijai',
    'action_answer' => 'Atsakyti',
    'action_open_institution' => 'Atverti instituciją',
    'activity_not_mine_title' => 'Patikrink „:institution“ atstovus',
    'activity_not_mine_body' => ':name pranešė, kad neatstovauja šiai institucijai. Patikrink atstovų ir sekretorių sąrašą.',

    // Registration notifications
    'member_registered_title' => 'Nario registracija: :name',
    'member_registered_body' => 'Nori prisijungti prie institucijos „:institution“. Susisiek dėl tolesnių žingsnių – patvirtinimą jau išsiuntėme.',
    'student_rep_registered_title' => 'Atstovavimo registracija: :name',
    'student_rep_registered_body' => 'Nori atstovauti studentams institucijoje „:institution“. Susisiek dėl tolesnių žingsnių – patvirtinimą jau išsiuntėme.',

    // Reservation notifications
    'reservation_status_changed_title' => 'Rezervacijos būsena pasikeitė: :reservation',
    'reservation_status_changed_body' => 'Ištekliaus „:resource“ statusas: :status.',
    'reservation_status_changed_body_with_user' => ':user pakeitė ištekliaus „:resource“ statusą į :status.',
    'reservation_task_hint_pickup' => 'Atsiimk iki :date.',
    'reservation_task_hint_return' => 'Grąžink iki :date.',
    'reservation_draft_item_taken_title' => 'Tavo rezervacijoje nebeužtenka išteklių',
    'reservation_draft_item_taken_body' => '{1} Kažkas užsirezervavo :resources, todėl tavo pasirinktam laikui jo nebeužtenka. Pakeisk kiekį arba laiką.|[2,*] Kažkas užsirezervavo :resources, todėl tavo pasirinktam laikui jų nebeužtenka. Pakeisk kiekius arba laiką.',

    // Approval notifications
    'approval_requested_title' => 'Patvirtink: :item',
    'approval_requested_body' => 'Peržiūrėk ir priimk sprendimą.',

    // Meeting notifications
    'meeting_reminder_title' => 'Artėja posėdis: :meeting',
    'meeting_reminder_soon_title' => 'Posėdis netrukus: :meeting',
    'meeting_reminder_body' => ':meeting prasidės po :hours val.',
    'meeting_reminder_body_duration' => ':meeting prasidės po :duration.',
    'meeting_reminder_body_one_hour' => ':meeting prasidės po valandos.',
    'meeting_created_title' => 'Naujas posėdis: :institution',
    'meeting_created_body' => ':meeting vyks :date.',
    'meeting_created_body_past' => ':meeting vyko :date.',
    'meeting_phrase' => 'Institucijos :institutions :noun',
    'meeting_phrase_joint' => 'Institucijų :institutions :noun',
    'meeting_phrase_without_institution' => ':Noun',
    'meeting_agenda_items' => ':count klausimas|:count klausimai|:count klausimų',
    'meeting_agenda_items_accusative' => ':count klausimą|:count klausimus|:count klausimų',
    'quoted' => '„:text“',
    'list_and' => 'ir',
    'agenda_items_waiting_count' => [
        'one' => ':count klausimą',
        'few' => ':count klausimus',
        'many' => ':count klausimų',
    ],
    'agenda_items_waiting_title' => ':institution perdavė :items',
    'agenda_items_waiting_body' => 'Laukia svarstymo: :receiver',
    'agenda_items_waiting_action' => 'Peržiūrėti klausimus',
    'meeting_agenda_completed_title' => 'Darbotvarkė užpildyta: :institution',
    'meeting_agenda_completed_body' => 'Užpildyta visa darbotvarkė – :items.',
    'meeting_agenda_completed_body_with_user' => ':user užpildė visą darbotvarkę – :items.',
    'meeting_agenda_additional_votes_note' => 'Jei buvo papildomų balsavimų, nepamiršk jų įtraukti.',

    // Duty notifications
    'duty_expiring_title' => 'Baigiasi kadencija: :duty',
    'access_changed_title' => 'Tavo prieiga pasikeitė',
    'access_changed_body' => 'Pasikeitė tavo pareigybės. Pažiūrėk, ką dabar gali daryti.',
    'duty_expiring_body' => 'Paskutinė tavo kadencijos diena – :date. Pasiruošk perduoti patirtį.',

    'key_expiring_title' => 'Baigiasi raktas: :key',
    'key_expired_title' => 'Raktas nebegalioja: :key',
    'key_expiring_body' => 'Raktas galioja iki :date. Sukurk naują, įrašyk jį serveryje ir atnaujink datą nustatymuose.',
    'key_expired_body' => 'Rakto galiojimas baigėsi :date, todėl su juo susijusios funkcijos gali neveikti. Sukurk naują, įrašyk jį serveryje ir atnaujink datą nustatymuose.',
    'action_update_key_date' => 'Atnaujinti datą',
    'system_failure_title' => 'Nepavyko sistemos užduotis: :task',
    'system_failure_body' => 'Sistemos būsenoje matyti klaida ir kada užduotis paskutinį kartą pavyko.',
    'action_open_system_status' => 'Atverti sistemos būseną',

    // System notifications
    'welcome_title' => 'Sveiki atvykę į Mano VU SA! 🎉',
    'welcome_body' => 'Puiku, :name! Baigei pirmą pažintį su Mano VU SA. Smagaus naudojimosi!',
    'test_notification_title' => 'Bandomasis pranešimas',
    'test_notification_body' => 'Push pranešimai veikia.',

    // Test email
    'test_email_button' => 'Siųsti bandomąjį laišką',
    'test_email_hint' => 'Laiškas bus išsiųstas išsaugotais adresais. Pirma išsaugok pakeitimus.',
    'test_email_sent' => 'Bandomasis laiškas išsiųstas: :emails',
    'test_email_failed' => 'Nepavyko išsiųsti laiško: :error',

    // Actions
    'action_view_comment' => 'Peržiūrėti komentarą',
    'action_view_resource' => 'Peržiūrėti išteklių',
    'action_view_details' => 'Peržiūrėti',
    'action_view_tasks' => 'Peržiūrėti užduotis',
    'action_view_registration' => 'Peržiūrėti registraciją',
    'action_view_reservation' => 'Peržiūrėti rezervaciją',
    'action_review_reservation_draft' => 'Peržiūrėti rezervaciją',
    'action_view_meeting' => 'Peržiūrėti posėdį',
    'action_view_duty' => 'Peržiūrėti pareigas',
    'action_view_access' => 'Peržiūrėti mano atsakomybes',

    'action_open_support_request' => 'Atverti užklausą',
    'support_request_created_title' => 'Nauja pagalbos užklausa: :title',
    'support_request_created_body' => ':user pateikė užklausą. Peržiūrėk ją ir paskirk, kas ją spręs.',
    'support_request_assigned_title' => 'Tau priskirta užklausa: :title',
    'support_request_assigned_body' => ':user priskyrė tau šią užklausą.',
    'support_request_involved_title' => 'Užklausos aptarimas: :title',
    'support_request_involved_body' => ':user įtraukė tave į šios užklausos aptarimą. Gali ją matyti ir komentuoti.',
    'support_request_status_changed_title' => 'Užklausos būsena: :title',
    'support_request_status_changed_body' => 'Nauja būsena: :status.',
    'support_request_status_changed_body_with_user' => ':user pakeitė būseną į :status.',
    // Email footer: sign-off and "why you got this"
    'mail' => [
        'why_received' => 'Gavai šį laišką, nes pranešimų nustatymuose įjungta „:category“ laiškų parinktis.',
        'settings_link' => 'Keisti pranešimų nustatymus',
    ],

    // Context rows (label/value pairs shown under a notification)
    'context' => [
        'institution' => 'Institucija',
        'deadline' => 'Terminas',
        'days_overdue' => 'Vėluoja',
        'days_since_activity' => 'Be veiklos',
        'days_value' => ':count d.',
        'date' => 'Laikas',
        'format' => 'Formatas',
        'step' => 'Etapas',
        'access_started' => 'Nuo :date turi',
        'access_ended' => 'Nuo :date nebeturi',
        'since' => 'Laikotarpis',
        'asked_by' => 'Klausia',
        'type' => 'Tipas',
        'visibility' => 'Matomumas',
    ],

    // One entry per NotificationType
    'types' => [
        'task_assigned' => [
            'label' => 'Tau priskirta užduotis',
            'description' => 'Kai kas nors tau priskiria užduotį. Automatinės užduotys, pvz., užpildyti posėdžio darbotvarkę, atsiranda Užduotyse be atskiro pranešimo – apie jas primenama prieš terminą.',
        ],
        'task_reminder' => [
            'label' => 'Artėja užduoties terminas',
            'description' => 'Vienas priminimas likus 3 arba 1 dienai iki neatliktos užduoties termino. Jei priminimas vėluoja, jis gali ateiti iki dviejų dienų vėliau.',
        ],
        'task_overdue' => [
            'label' => 'Vėluojančios užduotys',
            'description' => 'Pirmadienio suvestinėje, jei nuo paskutinės suvestinės atsirado naujai vėluojančių užduočių. Jei naujų nėra, ne dažniau kaip kas 4 savaites.',
        ],
        'task_auto_completed' => [
            'label' => 'Užduotis atlikta automatiškai',
            'description' => 'Kai sistema pati uždaro tavo užduotį, pvz., priėmus sprendimą dėl rezervacijos.',
        ],
        'meeting_reminder' => [
            'label' => 'Artėjantis posėdis',
            'description' => 'Pasirinktą valandų skaičių iki posėdžio institucijoje, kurioje turi pareigas. Jei pasirinkai bent 24 valandas, priminimas gali vėluoti iki 3 valandų.',
        ],
        'institution_activity' => [
            'label' => 'Ar institucija posėdžiavo?',
            'description' => 'Kai tavo institucija ilgai neturi užfiksuoto posėdžio arba koordinatorius klausia, ar ji posėdžiavo. Atsakai vienu mygtuku, prisijungti nereikia.',
        ],
        'institution_activity_not_mine' => [
            'label' => 'Laiškas pateko ne tam žmogui',
            'description' => 'Kai laiško „Ar vyko posėdis?“ gavėjas atsako, kad institucijos neatstovauja.',
        ],
        'meeting_created' => [
            'label' => 'Sukurtas naujas posėdis',
            'description' => 'Kai posėdis sukuriamas institucijoje, kurioje atstovauji, kurią koordinuoji ar kuruoji.',
        ],
        'agenda_items_waiting' => [
            'label' => 'Laukia svarstymo',
            'description' => 'Kai kita institucija perduoda klausimus tavo institucijai. Pranešimą gauna dabartiniai sekretoriai, o jei jų nėra – studentų atstovai.',
        ],
        'meeting_agenda_completed' => [
            'label' => 'Užpildyta posėdžio darbotvarkė',
            'description' => 'Kai koordinuojamos ar kuruojamos institucijos posėdžio darbotvarkė užpildoma iki galo.',
        ],
        'followed_institution_activity' => [
            'label' => 'Sekamų institucijų posėdžiai',
            'description' => 'Kai sekamoje institucijoje sukuriamas posėdis ar užpildoma jo darbotvarkė. Institucijas seki institucijų sąraše.',
        ],
        'approval_requested' => [
            'label' => 'Prašymas patvirtinti',
            'description' => 'Kai reikia peržiūrėti naują ar perimtą rezervaciją arba tavo padalinyje pateikiama apklausa, kurią gali tvirtinti.',
        ],
        'reservation_status_changed' => [
            'label' => 'Pasikeitė rezervacijos būsena',
            'description' => 'Kai tavo rezervuotas išteklius paimamas, grąžinamas ar pasikeičia kita jo būsena. Apie rezervacijas, pasibaigusias daugiau nei prieš 14 d., nepranešama.',
        ],
        'assigned_to_resource' => [
            'label' => 'Tave pridėjo prie rezervacijos',
            'description' => 'Kai kas nors prideda tave prie savo rezervacijos.',
        ],
        'reservation_draft_item_taken' => [
            'label' => 'Juodraščiui trūksta išteklių',
            'description' => 'Kai kiti rezervavo išteklius, kurių reikėjo tavo nepateiktai rezervacijai.',
        ],
        'comment_mention' => [
            'label' => 'Tave paminėjo komentare',
            'description' => 'Kai kas nors komentare pažymi tave @vardu.',
        ],
        'comment_activity' => [
            'label' => 'Nauji komentarai',
            'description' => 'Kai komentuojama tavo posėdyje, užduotyje ar kitame įraše arba atsakoma į tavo komentarą.',
        ],
        'duty_expiring' => [
            'label' => 'Baigiasi tavo kadencija',
            'description' => 'Likus maždaug 30 dienų iki tavo pareigų pabaigos.',
        ],
        'access_changed' => [
            'label' => 'Pasikeitė tavo prieigos',
            'description' => 'Kai prasideda ar baigiasi tavo pareigos ir pasikeičia, ką matai sistemoje.',
        ],
        'member_registration' => [
            'label' => 'Naujo nario registracija',
            'description' => 'Kai kas nors užsiregistruoja tapti VU SA nariu tavo padalinyje.',
        ],
        'student_rep_registration' => [
            'label' => 'Studentų atstovo registracija',
            'description' => 'Kai kas nors užsiregistruoja tapti studentų atstovu tavo padalinyje.',
        ],
        'support_request_created' => [
            'label' => 'Nauja pagalbos užklausa',
            'description' => 'Kai kas nors pateikia pagalbos užklausą. Gauna platformos administratoriai.',
        ],
        'support_request_assigned' => [
            'label' => 'Tau priskirta pagalbos užklausa',
            'description' => 'Kai tave paskiria atsakingu už pagalbos užklausą.',
        ],
        'support_request_involved' => [
            'label' => 'Tave pridėjo prie pagalbos užklausos',
            'description' => 'Kai tave pažymi susijusiu žmogumi pagalbos užklausoje.',
        ],
        'support_request_status_changed' => [
            'label' => 'Pagalbos užklausos būsena',
            'description' => 'Kai pasikeičia tavo pateiktos ar su tavimi susijusios pagalbos užklausos būsena.',
        ],
        'key_expiring' => [
            'label' => 'Baigiasi rakto galiojimas',
            'description' => 'Likus 30 ir 7 dienoms iki sistemos rakto galiojimo pabaigos ir pabaigos dieną.',
        ],
        'system_failure' => [
            'label' => 'Nepavyko sistemos užduotis',
            'description' => 'Kai nepavyksta suplanuota ar foninė sistemos užduotis, ne dažniau kaip kartą per dieną dėl kiekvienos.',
        ],
        'season_greeting' => [
            'label' => 'Kalėdinis sveikinimas',
            'description' => 'Kartą per metus, prieš Kalėdas: sveikinimas su bendros eglutės nuotrauka ir kvietimu ją aplankyti.',
        ],
    ],

    // Preferences UI
    'preferences' => [
        'lead' => 'Pasirink, kaip gauti kiekvieną pranešimą. Varpelyje visi pranešimai rodomi visada.',
        'email_label' => 'El. paštas',
        'push_label' => 'Push',
        'email_immediate' => 'Laiškas iškart',
        'email_digest' => 'Suvestinėje',
        'email_off' => 'Be laiško',
        'email_locked' => 'Siunčiama pareigybės el. paštu',
        'summary_immediate' => ':count iškart',
        'summary_digest' => ':count suvestinėje',
        'summary_off' => ':count be laiško',
        'summary_push' => ':count su push',
        'section_all' => 'Visiems',
        'push_no_devices' => 'Neturi prijungtų įrenginių, todėl push pranešimai neateis. Įjunk juos šoninėje skiltyje.',
        'emails_title' => 'El. laiškai',
        'mute_description' => 'Nutildžius praleidžiami el. laiškai, push pranešimai ir suvestinės – vėliau jie nebus išsiųsti. Varpelyje pranešimai vis tiek rodomi.',
        'mute_week' => '1 savaitė',
        'mute_month' => '1 mėnuo',
        'unmuted' => 'Pranešimai vėl įjungti.',
        'title' => 'Pranešimų nustatymai',
        'mute_all' => 'Laikinas išjungimas',
        'muted_until' => 'Nutildyta iki :date',
        'unmute' => 'Įjungti',
        'personal_email' => 'asmeninis',
        'duty_email' => 'pareigybės',
        'task_reminder_days' => 'Kada priminti apie užduotį',
        'meeting_reminder_hours' => 'Posėdžių priminimo valandos',
        'emails_hint' => 'Čia ateina ir iškart siunčiami laiškai, ir suvestinė. Nepasirinkus adreso, siunčiama :email.',
        'emails_label' => 'Adresai',
        'digest_daily' => 'Kasdien, pasirinktu laiku',
        'digest_every_four_hours' => 'Kas 4 valandas',
        'digest_send_hour' => 'Siuntimo laikas',
        'digest_label' => 'Suvestinė',
        'digest_hint' => 'Pasirink dienos suvestinės laiką nuo 07:00 iki 21:00 Lietuvos laiku arba siuntimą kas 4 valandas.',
        'section_all_label' => 'Visiems šios skilties pranešimams',
        'push_off_all' => 'Išjungti push visiems',
        'push_on_all' => 'Įjungti push visiems',
        'reset' => 'Atkurti numatytuosius',
        'reset_title' => 'Atkurti numatytuosius nustatymus?',
        'reset_description' => 'Visų pranešimų el. laiškų ir push pasirinkimai, priminimų laikai ir suvestinės siuntimo nustatymai grįš į numatytuosius. El. pašto adresai ir nutildymas nesikeis.',
        'reset_done' => 'Pranešimų nustatymai atkurti.',
        'how_title' => 'Kas ir kada gauna pranešimus?',
        'how_bell' => 'Varpelyje ir pranešimų centre matai visus savo pranešimus – net kai el. laiškai išjungti ar pranešimai nutildyti.',
        'how_email' => '„Laiškas iškart“ siunčia atskirą laišką tuoj pat, „Suvestinėje“ – kartu su kitais pasirinktu dažnumu. Dienos suvestinę gausi pasirinktu laiku (pagal nutylėjimą – 15:00) Lietuvos laiku.',
        'how_quiet' => 'Nuo 22:00 iki 07:00 push pranešimai ir suvestinės laukia ryto; skubūs laiškai siunčiami iškart.',
        'how_mute' => 'Nutildžius el. laiškai, push pranešimai ir laukiančios suvestinės praleidžiami ir vėliau nebesiunčiami, išskyrus registracijų laiškus pareigybės el. paštu.',
        'how_tasks' => 'Užduočių pranešimus gauna tie, kam užduotis priskirta ir kas vis dar turi pareigas toje institucijoje. Jei kadencijai paskirti sekretoriai, posėdžių užduotys tenka jiems, o ne visiems atstovams. Automatinės užduotys sukuriamos be atskiro pranešimo, o priminimai siunčiami artėjant terminui.',
        'how_meetings' => 'Posėdžių priminimai siunčiami visiems, kurie posėdžio dieną turi pareigas institucijoje, ir tos kadencijos sekretoriams. Apie naują posėdį sužino koordinatoriai ir tie, kam tenka darbotvarkės užduotis (išskyrus posėdį sukūrusįjį), apie užpildytą darbotvarkę – tik koordinatoriai. Apie perduotus klausimus sužino dabartiniai sekretoriai, o jei jų nėra – studentų atstovai. Žinutes prie perduoto klausimo gauna abiejų institucijų sekretoriai, o jei jų nėra – studentų atstovai.',
        'how_followed' => 'Sekamų institucijų pranešimus gauni tik tada, kai tų pačių žinių negauni dėl pareigų. Nebenori jų gauti – nebesek institucijos.',
        'how_reservations' => 'Prašymus peržiūrėti gauna rezervacijų administravimo paskirtį turintys žmonės. Pasikeitus atsakingiems žmonėms, nebaigtos peržiūros ir jų priminimai perduodami dabartiniams. Rezervacijos dalyviai sužino apie būsenos pasikeitimą. Apklausų tvirtintojai gauna pranešimą, kai jiems pateikiama apklausa.',
        'how_self' => 'Apie savo paties veiksmą (patvirtinimą, užduoties uždarymą, būsenos pakeitimą) pranešimo negauni.',
        'how_list' => 'Čia matai tik tuos pranešimus, kuriuos gali gauti pagal savo pareigas ir atsakomybes.',
    ],

    // Notifications index page
    'index' => [
        'filter_unread' => 'Neskaityti',
        'mark_all_read' => 'Pažymėti visus kaip skaitytus',
        'delete_read' => 'Ištrinti perskaitytus',
        'delete_all' => 'Ištrinti visus',
        'empty_unread_title' => 'Naujų pranešimų nėra',
        'empty_all_title' => 'Pranešimų nėra',
        'empty_unread_body' => 'Visus pranešimus perskaitei! Nauji pranešimai bus rodomi čia.',
        'empty_all_body' => 'Kol kas pranešimų nėra. Jie bus rodomi čia, kai gausi naujų.',
        'deleted' => 'Pranešimas ištrintas.',
        'all_marked_read' => 'Visi pranešimai pažymėti kaip perskaityti.',
        'read_deleted' => 'Perskaityti pranešimai ištrinti.',
        'all_deleted' => 'Visi pranešimai ištrinti.',
    ],

    // Push device management UI
    'push_devices' => [
        'title' => 'Push pranešimų įrenginiai',
        'this_device' => 'Šis įrenginys',
        'all_devices' => 'Visi įrenginiai',
        'no_devices' => 'Nėra įrenginių su įjungtais push pranešimais',
        'unknown_device' => 'Nežinomas įrenginys',
        'current_badge' => 'Šis',
        'send_test' => 'Siųsti bandomąjį pranešimą',
        'status_not_supported' => 'Push pranešimai nepalaikomi šioje naršyklėje',
        'status_blocked' => 'Push pranešimai užblokuoti naršyklės nustatymuose',
        'status_enabled' => 'Push pranešimai įjungti',
        'status_disabled' => 'Push pranešimai išjungti',
        'worker_missing' => 'Šioje naršyklėje push pranešimai dar neparuošti. Perkrauk puslapį; jei nepadeda, išvalyk svetainės duomenis.',
        'subscribe_failed' => 'Nepavyko įjungti push pranešimų. Patikrink naršyklės leidimus ir bandyk dar kartą.',
        'subscribed' => 'Naršyklės pranešimų prenumerata sukurta.',
        'unsubscribed' => 'Naršyklės pranešimų prenumerata pašalinta.',
        'subscription_not_found' => 'Prenumerata nerasta.',
        'enable_first' => 'Pirma įjunk naršyklės pranešimus.',
        'test_result' => 'Push paslauga priėmė pranešimą :accepted iš :total įrenginių. Jei jo nematai, patikrink įrenginio pranešimų leidimus naršyklei.',
        'test_failed' => 'Nė vienas įrenginys nepriėmė pranešimo. Pasenę įrenginiai pašalinti – įjunk push šiame įrenginyje iš naujo.',
    ],
];
