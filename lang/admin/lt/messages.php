<?php

/*
 * Flash messages shown after an admin action.
 *
 * The four CRUD actions keep one variant per grammatical gender ('f' / 'm'), because the
 * Lithuanian participle agrees with the entity it describes ("naujiena sukurta", but
 * "puslapis sukurtas"). Controllers never pick the variant themselves — they call
 * App\Http\Controllers\AdminController::entityMessage(), which reads the gender from
 * entities.php.
 */

return [
    'created' => [
        'f' => ':Model sėkmingai sukurta.',
        'm' => ':Model sėkmingai sukurtas.',
    ],
    'updated' => [
        'f' => ':Model sėkmingai atnaujinta.',
        'm' => ':Model sėkmingai atnaujintas.',
    ],
    'deleted' => [
        'f' => ':Model sėkmingai ištrinta.',
        'm' => ':Model sėkmingai ištrintas.',
    ],
    'restored' => [
        'f' => ':Model sėkmingai atkurta.',
        'm' => ':Model sėkmingai atkurtas.',
    ],
    'bulk_updated' => 'Atnaujinta įrašų: :count.',
    'bulk_deleted' => 'Ištrinta įrašų: :count.',
    'users_attached_to_reservation' => 'Rezervacijos valdytojai pridėti!',

    'event_type' => [
        'order_updated' => 'Renginių tipų tvarka sėkmingai atnaujinta!',
        'order_stale' => 'Renginių tipų sąrašas pasikeitė. Atverk tvarką iš naujo ir pabandyk dar kartą.',
    ],

    'auth' => [
        'logout_success' => 'Sėkmingai atsijungei.',
        'password_changed' => 'Slaptažodis sėkmingai pakeistas.',
        'login_cancelled' => 'Prisijungimas buvo atšauktas. Bandyk dar kartą, jei nori prisijungti.',
        'login_error' => 'Prisijungimo metu įvyko klaida. Bandyk dar kartą.',
        'login_failed' => 'Prisijungimas nepavyko. Bandyk dar kartą.',
        'login_unexpected_error' => 'Įvyko netikėta klaida. Bandyk dar kartą.',
        'duty_email_many_users' => 'Nepavyko prisijungti su pareigybiniu paštu, nes pareigybinis paštas turi daugiau nei vieną aktyvų vartotoją. Susisiek su administratoriumi.',
        'duty_email_no_user' => 'Nepavyko prisijungti su pareigybiniu paštu, nes pareigybinis paštas neturi aktyvaus vartotojo. Bandyk ištrinti slapukus arba naudoti naršyklės privatų rėžimą.',
        'no_account_found' => 'Su šiuo el. pašto adresu nerastas nei vartotojas, nei pareigybė. Susisiek su VU SA padalinio studentų atstovų koordinatoriumi ar administratoriumi, kad gautum prieigą.',
    ],

    'meeting' => [
        'created' => 'Posėdis sukurtas sėkmingai!',
        'create_failed' => 'Nepavyko sukurti posėdžio.',
        'updated' => 'Posėdis sėkmingai atnaujintas.',
        'deleted' => 'Posėdis ištrintas sėkmingai!',
        'discarded' => 'Posėdis ištrintas visam laikui.',
        'restored' => 'Posėdis sėkmingai atkurtas.',
        'institution_attached' => 'Institucija sėkmingai pridėta prie posėdžio.',
        'calendar_event_created' => 'Sukurtas kalendoriaus įrašo juodraštis. Paskelbk jį, kad posėdis taptų matomas viešai.',
        'calendar_event_linked' => 'Posėdis susietas su kalendoriaus įrašu.',
        'calendar_event_unlinked' => 'Posėdis atsietas nuo kalendoriaus įrašo. Pats įrašas nepašalintas.',
        'document_linked' => 'Dokumentas susietas su posėdžiu.',
        'picked_document_elsewhere' => 'Šie failai priklauso kitam padaliniui arba jiems SharePoint nenurodytas padalinys: :titles.',
        'document_unlinked' => 'Dokumentas atsietas nuo posėdžio.',
        'document_linked_elsewhere' => 'Šis dokumentas jau susietas su kitu posėdžiu. Pirma atsiek jį ten.',
        'institution_detached' => 'Institucija sėkmingai pašalinta iš posėdžio.',
        'institution_required' => 'Posėdis turi turėti bent vieną instituciją.',
    ],

    'agenda_item' => [
        'confirmed' => 'Klausimas patvirtintas',
        'confirmed_many' => 'Patvirtintas :count klausimas|Patvirtinti :count klausimai|Patvirtinta :count klausimų',
        'confirmation_removed' => 'Patvirtinimas atšauktas',
        'not_filled' => 'Pirmiausia užpildyk visus klausimo laukus ir balsavimą',
        'created_many' => 'Darbotvarkės punktai sukurti sėkmingai!',
        'reordered' => 'Darbotvarkės punktų tvarka pakeista sėkmingai!',
        'notes_saved' => 'Pastabos išsaugotos.',
        'notes_conflict' => 'Pastabos tuo metu pasikeitė. Sujungiame ir išsaugome dar kartą.',
    ],

    'vote' => [
        'main_changed' => 'Pagrindinis balsavimas pakeistas sėkmingai!',
    ],

    'comment' => [
        'invalid_type' => 'Neleistinas komentaro tipas.',
        'model_not_found' => 'Modelis nerastas.',
    ],

    'document' => [
        'edit_unavailable' => 'Dokumento SharePoint nuorodos nėra arba failas jau pašalintas.',
        'none_to_process' => 'Nėra dokumentų, kuriuos būtų galima apdoroti.',
        'stored' => 'Dokumentai sėkmingai išsaugoti.',
        'refresh_queued' => 'Dokumento atnaujinimas įtrauktas į eilę. Jis bus atnaujintas netrukus.',
        'bulk_sync_queued' => 'Į eilę įtrauktas :count dokumentų atnaujinimas. Jie bus atnaujinti netrukus.',
        'published' => 'Paskelbta dokumentų: :count. Viešos nuorodos bus sukurtos per kelias minutes.',
        'hidden' => 'Paslėpta dokumentų: :count. Jie nebematomi vusa.lt.',
        'hidden_unpublished' => 'Paslėpta dokumentų: :count. Jie nebus rodomi vusa.lt.',
        'discovery_queued' => 'Tikriname SharePoint – nauji failai atsiras per kelias minutes.',
        'removed_deleted' => 'Ištrinta dokumentų: :count.',
        'only_removed_deletable' => 'Ištrinti galima tik dokumentus, kurių failai pašalinti iš SharePoint.',
        'picked_published' => 'Paskelbta failų: :count. Viešos nuorodos bus sukurtos per kelias minutes.',
        'picked_incomplete' => 'Šiems failams trūksta SharePoint duomenų, juos užpildyk SharePoint: :titles.',
        'picked_no_institution' => 'Šiems failams SharePoint nenurodytas „Padalinys“, todėl negali jų paskelbti. Užpildyk jį SharePoint ir bandyk dar kartą: :titles.',
        'pick_outside_archive' => 'Failas „:name“ ne iš dokumentų archyvo, todėl jo paskelbti negalima.',
        'pick_not_found' => 'Pasirinkto failo SharePoint nerasta. Pabandyk dar kartą.',
    ],

    'duty' => [
        'order_updated' => 'Pareigų tvarka sėkmingai atnaujinta!',
        'email_updated' => 'Pareigybės el. paštas sėkmingai atnaujintas!',
    ],

    'tenant' => [
        'has_records' => 'Padalinio ištrinti negalima: jam dar priklauso institucijų, naujienų ar kitų įrašų.',
    ],

    'institution' => [
        'cannot_delete_own' => 'Negalima ištrinti institucijos, kurioje esate!',
    ],

    'navigation' => [
        'order_updated' => 'Navigacijos tvarka sėkmingai atnaujinta!',
    ],

    'news' => [
        'duplicated' => 'Naujiena sėkmingai nukopijuota!',
        'no_available_tenant' => 'Nėra prieinamo padalinio, kuriam galėtum sukurti naujieną.',
    ],

    'pages' => [
        'no_available_tenant' => 'Nėra prieinamo padalinio, kuriam galėtum sukurti puslapį.',
    ],

    'quick_link' => [
        'order_updated' => 'Greitųjų nuorodų tvarka sėkmingai atnaujinta!',
    ],

    'role' => [
        'not_editable' => 'Šios atsakomybės redaguoti negalima.',
        'not_deletable' => 'Šios atsakomybės ištrinti negalima.',
        'permissions_updated' => 'Atsakomybės teisės atnaujintos.',
        'attachables_updated' => 'Atnaujinta, kokius tipus gali priskirti šios atsakomybės nariai.',
        'duties_updated' => 'Atsakomybės pareigybės atnaujintos.',
        'not_assignable_to_duty' => 'Šios atsakomybės pareigybėms suteikti negalima.',
    ],

    'study_program' => [
        'merged' => 'Studijų programos sėkmingai sujungtos.',
        'in_use' => 'Negalima ištrinti studijų programos. Ji priskirta :count pareigybės laikotarpiui (-iams). Kam ji priskirta, matysi programos redagavimo puslapyje.',
    ],

    'task' => [
        'automatic_not_markable' => 'Ši užduotis užsibaigia automatiškai ir negali būti pažymėta rankiniu būdu.',
        'cannot_reopen_without_subject' => 'Negalima grąžinti užduoties į neatliktas, nes jos įrašas ištrintas.',
        'status_updated' => 'Užduoties būsena sėkmingai atnaujinta.',
    ],

    'system_maintenance' => [
        'done' => 'Atlikta.',
        'queued' => 'Užduotis įtraukta į eilę — ji bus įvykdyta per kelias minutes.',
        'failed' => 'Nepavyko atlikti veiksmo. Patikrink žurnalą.',
    ],

    'mail_queue' => [
        'item_deleted' => 'Laiško eilutė pašalinta iš eilės.',
        'recipient_cleared' => 'Pašalinta :count gavėjo laukiančių eilučių.',
        'cleared' => 'Laiškų eilė išvalyta – pašalinta :count eilutė (-ės).',
    ],

    'user' => [
        'merged' => 'Nariai sėkmingai sujungti.',
        'password_created' => 'Slaptažodis sėkmingai sukurtas!',
        'password_deleted' => 'Slaptažodis sėkmingai ištrintas!',
    ],

    'dashboard' => [
        'settings_saved' => 'Nustatymai išsaugoti.',
        'notification_settings_saved' => 'Pranešimų nustatymai išsaugoti.',
    ],

    'feedback' => [
        'thanks' => 'Ačiū už atsiliepimą!',
    ],

    'calendar' => [
        'duplicated' => 'Renginys nukopijuotas kaip juodraštis!',
        'image_deleted' => 'Nuotrauka ištrinta!',
    ],

    'sharepoint' => [
        'not_fileable' => 'Failas negali būti priskirtas objektui.',
        'fileable_missing' => 'Susijęs objektas neegzistuoja.',
        'fileable_not_allowed' => 'Susijęs objektas negali turėti failų.',
        'uploaded' => 'Failas sėkmingai įkeltas į Sharepoint!',
        'file_deleted' => 'Failas ištrintas.',
        'invalid_request' => 'Neteisinga užklausa. Pranešk administratoriui.',
        'deleted_locally_only' => 'Failas pažymėtas kaip ištrintas, bet SharePoint operacija nepavyko.',
        'uploaded_many' => 'Įkelta failų: :count.',
        'uploaded_partially' => 'Įkelta :uploaded iš :total. Nepavyko: :failed.',
        'upload_failed' => 'Nepavyko įkelti failų: :failed.',
        'link_failed' => 'Nepavyko atidaryti failo. Pabandyk dar kartą arba parašyk administratoriui.',
        'file_missing' => 'Šio failo SharePoint nebėra.',
        'link_revoked' => 'Nuoroda nebeveikia. Atvėrus failą bus sukurta nauja.',
        'link_revoke_failed' => 'Nepavyko atšaukti nuorodos. Pabandyk dar kartą arba parašyk administratoriui.',
    ],
];
