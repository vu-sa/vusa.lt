<?php

return [
    'missing_form_option_source' => 'Choose a form with a selection field that uses this data source: :source.',
    // Settings index page
    'title' => 'Settings',

    // Settings categories
    'categories' => [
        'general' => 'General Settings',
    ],

    // Settings pages
    'pages' => [
        'keys' => [
            'title' => 'Key expiry',
            'description' => 'Expiry dates of Microsoft and other access keys.',
        ],
        'season' => [
            'title' => 'Winter holidays',
            'description' => 'Dates for holiday decorations and the winter tree',
        ],
        'forms' => [
            'title' => 'Form Settings',
            'description' => 'Configure form-related settings like member registration.',
        ],
        'meetings' => [
            'title' => 'Meeting Display Settings',
            'description' => 'Configure which institution types have publicly visible meetings.',
        ],
        'documents' => [
            'title' => 'Document Settings',
            'description' => 'Configure the most important documents and document types in public search.',
        ],
        'atstovavimas' => [
            'title' => 'Representation Settings',
            'description' => 'Configure representation metric comparisons, counted bodies, and the student representative root type.',
        ],
        'cadences' => [
            'title' => 'Cadences',
            'description' => 'Set the shared start and end dates for cadences.',
        ],
        'site' => [
            'title' => 'Site settings',
            'description' => 'Point the system at the pages it links to, such as the privacy policy.',
        ],
        'purposes' => [
            'title' => 'System purposes',
            'description' => 'Choose which responsibility and which duty types fulfil the parts the system relies on.',
        ],
    ],

    // Key expiry page
    'key_expiry' => [
        'microsoft_login' => 'Microsoft sign-in',
        'microsoft_login_hint' => 'MICROSOFT_CLIENT_SECRET. Once it expires, signing in with a Microsoft account stops working.',
        'sharepoint' => 'SharePoint',
        'sharepoint_hint' => 'SHAREPOINT_CLIENT_SECRET. Once it expires, documents and files from SharePoint stop working.',
        'microsoft_description' => 'Find the dates in the Entra admin centre, under the app’s “Certificates & secrets”. Do not enter the keys themselves here.',
        'other_title' => 'Other keys',
        'name' => 'Name',
        'name_placeholder' => 'e.g. Mailgun API key',
        'expires_on' => 'Valid until',
        'add' => 'Add key',
        'remove' => 'Remove key “:name”',
        'remove_unnamed' => 'Remove key',
    ],

    // Form settings page
    'form_settings' => [
        'registration_form_title' => 'Member Registration Form',
        'registration_form_description' => 'Select which registration form from the database will be used for member registration. If the registration form has a tenant field, emails will be automatically sent to registrants and to the tenant members who hold the member registration responsibility.',
        'form_label' => 'Form',
        'recipients_title' => 'Who receives registrations',
        'recipients_description' => 'Holders of the "Member registration" responsibility receive and see registrations in their tenant.',
        'recipients_link' => 'Open the responsibility',
        'recipients_missing' => 'No responsibility fulfils the member registration purpose yet. Choose one under "System purposes".',
        'recipients_gaps' => 'Nobody receives registrations in these tenants: :tenants.',
        'student_rep_title' => 'Student Representative Registration Form',
        'student_rep_description' => 'Select which form will be used for student representative registration. When an institution has no active representatives, a registration button will be displayed.',
        'student_rep_form_label' => 'Student Representative Form',
        'student_rep_types_label' => 'Institution Types',
        'student_rep_types_description' => 'Select which institution types will show the registration button when there are no active representatives.',
        'student_rep_types_placeholder' => 'Select institution types',
        'no_types_found' => 'No types found',
        'no_form_selected' => 'Not selected (disabled)',
    ],

    // Meeting settings page
    'meeting_settings' => [
        'types_title' => 'Institution Types with Public Meetings',
        'types_description' => 'Select which institution types will have their meetings displayed publicly on contact pages. For example: study board, QAP council, study programme committee.',
        'types_label' => 'Institution Types',
        'types_placeholder' => 'Select institution types',
    ],

    // Atstovavimas settings page
    'atstovavimas_settings' => [
        'baseline_title' => 'Representative metrics comparison',
        'baseline_label' => 'Comparison cadence',
        'baseline_hint' => 'Metrics use the shared organisation-wide cadence dates. The selected cadence is measured in full and the current cadence through today. Institution-specific cadence overrides do not change this comparison.',
        'baseline_automatic' => 'Automatic – previous completed cadence',
        'student_rep_type_title' => 'Student representative body root type',
        'student_rep_type_description' => 'Select the root institution type that (along with all its descendant types) is treated as a student representative body. It drives the public “Student representatives” page (/contacts/student-representatives) and displays these institutions with the student representative card instead of the standard card in public contacts search.',
        'student_rep_type_label' => 'Root type',
        'student_rep_type_placeholder' => 'Not selected (disabled)',
        'student_rep_type_note' => 'Without a selected type, the “Student representatives” page will be empty and contacts search will only show standard institution cards. Representation metrics do not depend on this selection.',
        'per_body_types_label' => 'Types shown one body at a time',
        'per_body_types_hint' => 'Statistics shows one square per institution of these types in a separate chart for each type (e.g. study committees). Other types are grouped by tenant. Choose a direct subtype of the root type to use this view.',
        'program_committee_types_label' => 'Types that look after study programmes',
        'program_committee_types_hint' => 'Institutions of these types and their subtypes (e.g. study programme committees) can list their study programmes in the edit form. The study programme form offers the same institutions.',
        'counted_scopes_title' => 'Which bodies the metrics count',
        'counted_scopes_description' => 'Tenant statistics (representatives, meeting registration, institution status) only count institutions of the ticked bodies. The meetings chart still shows every institution.',
        'counted_scopes_label' => 'Counted bodies',
        'counted_scopes' => [
            'vusa' => 'The Parliament, the Board, tenant boards and other VU SR bodies.',
            'vu' => 'The VU Senate, Council, faculty councils, committees and other VU bodies student representatives are delegated to.',
            'national' => 'Lithuanian bodies, e.g. LSS or ministry working groups.',
            'international' => 'International bodies, e.g. ESU.',
        ],
    ],

    // Document settings page
    'document_settings' => [
        'important_types_title' => 'Most Important Document Types',
        'important_types_description' => 'Choose types to show first in the filter and above equally relevant search results.',
        'important_types_label' => 'Document Types',
        'important_types_placeholder' => 'Select document types',
        'no_types_found' => 'No document types found.',
        'recommendations_title' => 'Most important documents',
        'recommendations_description' => 'A document appears above the search results when every searched word is in one of its phrases, e.g. “statut” matches “VU SR statutes”. Separate phrases with commas; word forms are recognised automatically.',
        'phrases_label' => 'Show when searching (separate phrases with commas)',
        'when_empty' => 'Also show when the search is empty',
        'pause' => 'Turn off for now',
        'phrases_placeholder' => 'e.g. statutes, VU SR statutes',
        'change_document' => 'change document',
        'phrases_required' => 'Enter at least one phrase or tick “Also show when the search is empty”.',
    ],

    // System purposes page
    'purposes' => [
        'intro' => 'The system uses some responsibilities and duty types for more than permissions or display: it finds people and groups public contacts by them.',
        'responsibilities_title' => 'Responsibility purposes',
        'responsibilities_description' => 'The system finds people through these responsibilities. Other responsibilities only grant permissions.',
        'responsibility_none' => 'Unassigned',
        'duty_types_title' => 'Public contacts',
        'duty_types_description' => 'Tenant contact pages are grouped by these duty types. The links do not change.',
        'fallback' => 'Not chosen.',
        'duty_types' => [
            'coordinator' => [
                'label' => 'Coordinators',
                'drives' => 'The /kontaktai/koordinatoriai page and where coordinators sit in a tenant contact list. People holding duties of this type or its subtypes also get the Christmas greeting.',
            ],
            'curator' => [
                'label' => 'Mentors',
                'drives' => 'The /kontaktai/kuratoriai page and the study programme field when you assign a member to a mentor duty.',
            ],
            'integration_coordinator' => [
                'label' => 'Integration coordinators',
                'drives' => 'People holding duties of this type or its subtypes are shown above the mentors on /kontaktai/kuratoriai.',
            ],
            'delete_blocked' => 'This type cannot be deleted: it is used as :parts (Settings → System purposes).',
        ],
        'board' => [
            'label' => 'Board',
            'drives' => 'The Board tab on a tenant contact page (/kontaktai/valdyba). It shows the members of the tenant institution of this type or its subtypes.',
        ],
        'one_each' => 'A responsibility can fulfil only one purpose.',
    ],

    // Messages
    'messages' => [
        'updated' => 'Settings updated successfully.',
        'unauthorized' => 'You are not authorised to manage settings.',
    ],

    'site_settings' => [
        'privacy_page_title' => 'Privacy policy page',
        'privacy_page_description' => 'The pages the cookie banner links to. Pick a separate page for each language; when one language has no page, its visitors get the other language\'s link.',
        'privacy_page_label' => 'Privacy policy page',
        'privacy_page_placeholder' => 'Not set',
        'privacy_page_search_placeholder' => 'Search pages by title...',
    ],
];
