<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array EMBLEMS = [
        'ff' => [
            'name' => ['lt' => 'FF SA robotukas', 'en' => 'FF SA robot'],
            'description' => ['lt' => 'Robotukas su FF SA ant pilvo.', 'en' => 'A little robot with FF SA on its belly.'],
            'hung_line' => ['lt' => 'pridėjo robotiškumo VU SA eglutei', 'en' => 'made the VU SA tree a bit more robotic'],
        ],
        'filf' => [
            'name' => ['lt' => 'Perbraukta paukščio pėdutė', 'en' => 'Crossed-out bird track'],
            'description' => ['lt' => 'Legenda sako, kad Filologijos fakultete filologės taip išreiškė, ką galvoja apie vieną į paukštį panašų gyvūną. Ar kada nors pavyks sulaukti atleidimo..?', 'en' => 'Legend has it the Faculty of Philology\'s philologists said this about a certain bird-like animal. Will it ever forgive them..?'],
            'hung_line' => ['lt' => 'pakabino (perbrauktą) dinozauro pėdutę...', 'en' => 'hung a (crossed-out) dinosaur track...'],
        ],
        'gmc' => [
            'name' => ['lt' => 'GMF SA logotipo lapas', 'en' => 'GMF SA logo leaf'],
            'description' => ['lt' => 'Oranžinis lapas su trimis taškais iš GMF SA ženklo.', 'en' => 'The orange leaf with three dots from the GMF SA logo.'],
            'hung_line' => ['lt' => 'pakabino GMF lapą', 'en' => 'hung the GMF leaf'],
        ],
        'if' => [
            'name' => ['lt' => 'Istorikų peliukas', 'en' => 'Historians\' little mouse'],
            'description' => ['lt' => 'Peliukas ant jonėninės kolonos (iš IF SA ženklo).', 'en' => 'A little mouse on an Ionic column (from the IF SA logo).'],
            'hung_line' => ['lt' => 'pakabino istorikų peliuką', 'en' => 'hung the historians\' little mouse'],
        ],
        'knf' => [
            'name' => ['lt' => 'KnF pelėda', 'en' => 'KnF owl'],
            'description' => ['lt' => 'Žalia pelėda iš istorinio KHF SA ženklo.', 'en' => 'The green owl from the KHF SA logo.'],
            'hung_line' => ['lt' => 'pakabino KnF pelėdą', 'en' => 'hung the KnF owl'],
        ],
        'mf' => [
            'name' => ['lt' => 'Medikas ir slaugytoja', 'en' => 'Doctor and nurse'],
            'description' => ['lt' => 'Gydytojas ir slaugytoja iš istorinio MF SA ženklo.', 'en' => 'The doctor and nurse from the historic MF SA logo.'],
            'hung_line' => ['lt' => 'pakabino mediką ir slaugytoją', 'en' => 'hung the doctor and nurse'],
        ],
        'tf' => [
            'name' => ['lt' => 'T', 'en' => 'T'],
            'description' => ['lt' => 'Vingiuota T raidė iš istorinio TF SA ženklo.', 'en' => 'The swirling T from the historic TF SA logo.'],
            'hung_line' => ['lt' => 'pakabino teisininkų T', 'en' => 'hung the lawyers\' T'],
        ],
        'tspmi' => [
            'name' => ['lt' => 'TSPMI SA susikabinę kampai', 'en' => 'TSPMI SA interlocking corners'],
            'description' => ['lt' => 'Du susikabinę kampai (?) iš istorinio TSPMI SA ženklo.', 'en' => 'Two interlocking corners (?) from the historic TSPMI SA logo.'],
            'hung_line' => ['lt' => 'pakabino TSPMI ženklą', 'en' => 'hung the TSPMI sign'],
        ],
        'vm' => [
            'name' => ['lt' => 'Istorinis TVM SA ženklas Nr. 1', 'en' => 'Historic TVM SA badge No. 1'],
            'description' => ['lt' => 'Raudonas ovalas su auksinėmis TVM SA raidėmis.', 'en' => 'The red oval with gold TVM SA letters.'],
            'hung_line' => ['lt' => 'pakabino TVM ženklą', 'en' => 'hung the TVM badge'],
        ],
        'vm-sa' => [
            'name' => ['lt' => 'Istorinis TVM SA rombas', 'en' => 'Historic TVM SA diamond'],
            'description' => ['lt' => 'Geltonas rombas su TVM SA užrašu.', 'en' => 'The yellow diamond sign of TVM SA.'],
            'hung_line' => ['lt' => 'pakabino TVM rombą', 'en' => 'hung the TVM diamond'],
        ],
        'kd' => [
            'name' => ['lt' => 'Karjeros laiptai', 'en' => 'Career stairs'],
            'description' => ['lt' => 'Raudoni VU karjeros dienų laiptai.', 'en' => 'The red stairs of VU Career Days.'],
            'hung_line' => ['lt' => 'pakabino karjeros laiptus', 'en' => 'hung the career stairs'],
        ],
        'csklp' => [
            'name' => ['lt' => 'Istorinis CSK LP ženklas', 'en' => 'Historic CSK LP sign'],
            'description' => ['lt' => 'Chemikų studentų klubo „LP“ – VU SA CHGF pirmtako – ženklas su letenėle.', 'en' => 'The paw-print sign of the Chemistry Students\' Club "LP", the club before VU SA CHGF.'],
            'hung_line' => ['lt' => 'pakabino CSK LP ženklą', 'en' => 'hung the CSK LP sign'],
        ],
        'chgidk' => [
            'name' => ['lt' => 'CHGIDK tigras', 'en' => 'CHGIDK tiger'],
            'description' => ['lt' => 'Šuoliuojantis tigras su CHGIDK užrašu ant šono.', 'en' => 'A leaping tiger with CHGIDK on its side.'],
            'hung_line' => ['lt' => 'pakabino CHGIDK tigrą', 'en' => 'hung the CHGIDK tiger'],
        ],
        'gmf' => [
            'name' => ['lt' => 'GMF bebras', 'en' => 'GMF beaver'],
            'description' => ['lt' => 'Bebras su VU SA GMF užrašu – senasis VU SA Gamtos mokslų fakulteto ženklas.', 'en' => 'The beaver with VU SA GMF on it, the old sign of VU SA at the Faculty of Natural Sciences.'],
            'hung_line' => ['lt' => 'pakabino GMF bebrą', 'en' => 'hung the GMF beaver'],
        ],
        'varna' => [
            'name' => ['lt' => 'FsF varna', 'en' => 'FsF crow'],
            'description' => ['lt' => 'Filosofų varna su raudona peteliške.', 'en' => 'The philosophers\' crow with a red bow tie.'],
            'hung_line' => ['lt' => 'pakabino FsF varną', 'en' => 'hung the FsF crow'],
        ],
        'coins' => [
            'name' => ['lt' => 'COINS obuolys', 'en' => 'COINS apple'],
            'description' => ['lt' => 'Žemės obuolys su lapeliu iš tarptautinės konferencijos „The COINS“ ženklo.', 'en' => 'The globe apple with a leaf from the The COINS international conference logo.'],
            'hung_line' => ['lt' => 'pakabino COINS obuolį', 'en' => 'hung the COINS apple'],
        ],
        'fiesta' => [
            'name' => ['lt' => 'Fiesta Personæ paukštis', 'en' => 'Fiesta Personæ bird'],
            'description' => ['lt' => 'Liepsnojantis „Fiesta Personæ“ paukštis violetinių ir koralinių atspalvių.', 'en' => 'The flaming Fiesta Personæ bird, shading from violet to coral.'],
            'hung_line' => ['lt' => 'pakabino Fiesta Personæ paukštį', 'en' => 'hung the Fiesta Personæ bird'],
        ],
        'kodi' => [
            'name' => ['lt' => 'KoDi ženklas', 'en' => 'KoDi sign'],
            'description' => ['lt' => 'KoDi rėmelis su trispalvės juostele.', 'en' => 'The KoDi frame with a tricolour ribbon.'],
            'hung_line' => ['lt' => 'pakabino KoDi ženklą', 'en' => 'hung the KoDi sign'],
        ],
        'midi' => [
            'name' => ['lt' => 'MIDI ženklas', 'en' => 'MIDI sign'],
            'description' => ['lt' => 'MIDI raidės su strėle.', 'en' => 'The MIDI letters with their arrow.'],
            'hung_line' => ['lt' => 'pakabino MIDI ženklą', 'en' => 'hung the MIDI sign'],
        ],
        'saziningai' => [
            'name' => ['lt' => 'Sąžiningai', 'en' => 'Sąžiningai'],
            'description' => ['lt' => 'Du studentai su studentų kepurėmis iš akcijos „Sąžiningai“ – vienas ilga nosimi. Neilgai gyvavęs logotipas.', 'en' => 'Two students in student caps from the Sąžiningai ("Honestly") campaign, one with a long nose. A short-lived logo.'],
            'hung_line' => ['lt' => 'pakabino „Sąžiningai“ studentus', 'en' => 'hung the Sąžiningai students'],
        ],
        'turtle' => [
            'name' => ['lt' => 'Klėja su Kalėdų kepure', 'en' => 'Klėja in a Santa hat'],
            'description' => ['lt' => 'VU SA vėžlė Klėja su raudona Kalėdų senelio kepure.', 'en' => 'Klėja, the VU SA turtle, in a red Santa hat.'],
            'hung_line' => ['lt' => 'pakabino Klėją', 'en' => 'hung Klėja'],
        ],
    ];

    public function up(): void
    {
        $rows = [];
        $now = now();

        foreach (self::EMBLEMS as $alias => $translations) {
            $rows[] = [
                'alias' => $alias,
                'name' => json_encode($translations['name'], JSON_THROW_ON_ERROR),
                'description' => json_encode($translations['description'], JSON_THROW_ON_ERROR),
                'hung_line' => json_encode($translations['hung_line'], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('emblems')->insert($rows);
    }

    public function down(): void
    {
        DB::table('emblems')->whereIn('alias', array_keys(self::EMBLEMS))->delete();
    }
};
