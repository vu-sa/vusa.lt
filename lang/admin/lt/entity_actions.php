<?php

/*
 * One text per action, for every entity: 'Ieškoti naujienų', 'Naujas puslapis'. entityText() in
 * resources/js/Utils/entityText.ts fills them from the noun forms in entities.php.
 *
 *  :one — vardininkas (naujiena), :plural — daugiskaita (naujienos),
 *  :many — daugiskaitos kilmininkas (naujienų), :object — galininkas (naujieną)
 */

return [
    'new' => [
        'f' => 'Nauja :one',
        'm' => 'Naujas :one',
    ],
    'all' => [
        'f' => 'Visos :plural',
        'm' => 'Visi :plural',
    ],
    'search' => 'Ieškoti :many',
    'empty' => ':Many dar nėra',
    'empty_trash' => 'Šiukšliadėžėje :many nėra',
    'none' => ':Many nėra',
    'not_found' => ':Many nerasta',
    'add' => 'Pridėti :object',
    'choose' => 'Pasirink :object',
    'edit' => 'Redaguoti :object',
    'open' => 'Atidaryti :object',
    'delete' => 'Ištrinti :object',
    'remove' => 'Pašalinti :object',
];
