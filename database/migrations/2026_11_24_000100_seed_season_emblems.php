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
        'turtle' => [
            'name' => ['lt' => 'Klėja su Kalėdų kepure', 'en' => 'Klėja in a Santa hat'],
            'description' => ['lt' => 'VU SA vėžliukė Klėja su Kalėdų senelio kepure. Logotipu ji niekada nebuvo, tačiau pati yra gyva istorija.', 'en' => 'Klėja, the VU SA turtle, in a Santa hat. She was never a logo, but she is living history herself.'],
            'hung_line' => ['lt' => 'pakabino Klėją', 'en' => 'hung Klėja'],
        ],
        'efsa' => [
            'name' => ['lt' => 'EF SA ženklas', 'en' => 'EF SA sign'],
            'description' => ['lt' => 'Oranžinės „efsa“ raidės iš istorinio EF SA ženklo.', 'en' => 'The orange "efsa" letters from the historic EF SA sign.'],
            'hung_line' => ['lt' => 'pakabino EF SA ženklą', 'en' => 'hung the EF SA sign'],
        ],
        'filf-sa' => [
            'name' => ['lt' => 'FilF SA knyga', 'en' => 'FilF SA book'],
            'description' => ['lt' => 'Atversta knyga su „FilF“ ir oranžiniu SA ratuku.', 'en' => 'An open book with "FilF" and an orange SA circle.'],
            'hung_line' => ['lt' => 'pakabino FilF SA knygą', 'en' => 'hung the FilF SA book'],
        ],
        'filf-lape' => [
            'name' => ['lt' => 'Filologų lapė', 'en' => 'Philologists\' fox'],
            'description' => ['lt' => 'Koralinė lapė su lapų uodega iš filologų ženklo.', 'en' => 'The coral fox with a leafy tail from the philologists\' sign.'],
            'hung_line' => ['lt' => 'pakabino filologų lapę', 'en' => 'hung the philologists\' fox'],
        ],
        'kf-sa' => [
            'name' => ['lt' => 'KF SA', 'en' => 'KF SA'],
            'description' => ['lt' => 'Mėlynos ir oranžinės KF SA raidės.', 'en' => 'The blue and orange KF SA letters.'],
            'hung_line' => ['lt' => 'pakabino KF SA ženklą', 'en' => 'hung the KF SA sign'],
        ],
        'mif-sa' => [
            'name' => ['lt' => 'MIF SA', 'en' => 'MIF SA'],
            'description' => ['lt' => 'Oranžinės „mif“ raidės ir juodas „sa“ blokas.', 'en' => 'Orange "mif" letters and a black "sa" block.'],
            'hung_line' => ['lt' => 'pakabino MIF SA ženklą', 'en' => 'hung the MIF SA sign'],
        ],
        'susa' => [
            'name' => ['lt' => 'ŠUSA ranka', 'en' => 'ŠUSA hand'],
            'description' => ['lt' => 'Mėlyna ranka iš Šiaulių universiteto studentų atstovybės ženklo.', 'en' => 'The blue hand from the Šiauliai University students\' representation sign.'],
            'hung_line' => ['lt' => 'pakabino ŠUSA ranką', 'en' => 'hung the ŠUSA hand'],
        ],
        'uki' => [
            'name' => ['lt' => 'VU SA UKI', 'en' => 'VU SA UKI'],
            'description' => ['lt' => 'Juodas burbulas su raudonu VU SA ir baltu UKI.', 'en' => 'A black blob with red VU SA and white UKI.'],
            'hung_line' => ['lt' => 'pakabino VU SA UKI ženklą', 'en' => 'hung the VU SA UKI sign'],
        ],
        'khf' => [
            'name' => ['lt' => 'KHF lapė', 'en' => 'KHF fox'],
            'description' => ['lt' => 'Lapė su VU KHF megztiniu iš istorinio Kauno humanitarinio fakulteto ženklo.', 'en' => 'A fox in a VU KHF jumper from the historic Kaunas Faculty of Humanities sign.'],
            'hung_line' => ['lt' => 'pakabino KHF lapę', 'en' => 'hung the KHF fox'],
        ],
        'saoc' => [
            'name' => ['lt' => 'VU SA OC tigras', 'en' => 'VU SA OC tiger'],
            'description' => ['lt' => 'Tigro snukis iš istorinio VU SA OC ženklo.', 'en' => 'The tiger\'s face from the historic VU SA OC sign.'],
            'hung_line' => ['lt' => 'pakabino VU SA OC tigrą', 'en' => 'hung the VU SA OC tiger'],
        ],
        'ff-laidas' => [
            'name' => ['lt' => 'FF SA laidas', 'en' => 'FF SA cord'],
            'description' => ['lt' => 'Istorinis FF SA ženklas: „ffsa“, parašyta elektros laidu su kištukais abiejuose galuose.', 'en' => 'The historic FF SA sign: "ffsa" written as an electric cord with a plug at each end.'],
            'hung_line' => ['lt' => 'pakabino FF SA laidą', 'en' => 'hung the FF SA cord'],
        ],
        'ff-lempute' => [
            'name' => ['lt' => 'FFSA lemputė', 'en' => 'FFSA light bulb'],
            'description' => ['lt' => 'Istorinis FFSA ženklas su kaitrine lempute vietoj S.', 'en' => 'The historic FFSA sign with a light bulb in place of the S.'],
            'hung_line' => ['lt' => 'pakabino FFSA lemputę', 'en' => 'hung the FFSA light bulb'],
        ],
        'startfm' => [
            'name' => ['lt' => 'Start FM', 'en' => 'Start FM'],
            'description' => ['lt' => 'Studentų radijo „Start FM“ ženklas.', 'en' => 'The sign of the student radio Start FM.'],
            'hung_line' => ['lt' => 'pakabino Start FM', 'en' => 'hung Start FM'],
        ],
        'antroklubas' => [
            'name' => ['lt' => 'Antro klubas', 'en' => 'Antro klubas'],
            'description' => ['lt' => 'Žydras „Antro klubas“ ženklas geltonomis raidėmis.', 'en' => 'The teal Antro klubas sign with yellow letters.'],
            'hung_line' => ['lt' => 'pakabino Antro klubo ženklą', 'en' => 'hung the Antro klubas sign'],
        ],
        'esn' => [
            'name' => ['lt' => 'ESN VU žvaigždė', 'en' => 'ESN VU star'],
            'description' => ['lt' => 'Spalvota ESN žvaigždė.', 'en' => 'The colourful ESN star.'],
            'hung_line' => ['lt' => 'pakabino ESN žvaigždę', 'en' => 'hung the ESN star'],
        ],
        'kuratoriai' => [
            'name' => ['lt' => 'Kuratorių ranka', 'en' => 'Mentors\' hand'],
            'description' => ['lt' => '„Viskas gerai“ ranka iš VU SA kuratorių ženklo.', 'en' => 'The OK hand from the VU SA mentors\' sign.'],
            'hung_line' => ['lt' => 'pakabino kuratorių ranką', 'en' => 'hung the mentors\' hand'],
        ],
        'saziningai-sirdis' => [
            'name' => ['lt' => 'Sąžiningai širdis', 'en' => 'Sąžiningai heart'],
            'description' => ['lt' => 'Širdis su ranka iš akcijos „Sąžiningai“ ženklo.', 'en' => 'A heart with a hand from the Sąžiningai ("Honestly") campaign sign.'],
            'hung_line' => ['lt' => 'pakabino „Sąžiningai“ širdį', 'en' => 'hung the Sąžiningai heart'],
        ],
        'debatai' => [
            'name' => ['lt' => 'VU debatų klubas', 'en' => 'VU Debate Society'],
            'description' => ['lt' => 'Violetinis VU debatų klubo ženklas su dviem kardais, plunksna ir knyga.', 'en' => 'The purple VU Debate Society sign with two swords, a pen and a book.'],
            'hung_line' => ['lt' => 'pakabino debatų klubo ženklą', 'en' => 'hung the Debate Society sign'],
        ],
        'siff' => [
            'name' => ['lt' => 'SIFF jautis', 'en' => 'SIFF bull'],
            'description' => ['lt' => 'Mėlynas jautis iš SIFF ženklo.', 'en' => 'The blue bull from the SIFF sign.'],
            'hung_line' => ['lt' => 'pakabino SIFF jautį', 'en' => 'hung the SIFF bull'],
        ],
        'smms' => [
            'name' => ['lt' => 'SMMS kubai', 'en' => 'SMMS cubes'],
            'description' => ['lt' => 'Raudoni ir geltoni SMMS kubai.', 'en' => 'The red and yellow SMMS cubes.'],
            'hung_line' => ['lt' => 'pakabino SMMS kubus', 'en' => 'hung the SMMS cubes'],
        ],
        'ekologiska' => [
            'name' => ['lt' => '(EKO) LOGIŠKA', 'en' => '(EKO) LOGIŠKA'],
            'description' => ['lt' => 'Tvarumo ambasadorių galva su vingiuota mintimi ir „(EKO) LOGIŠKA“.', 'en' => 'The sustainability ambassadors\' head with a winding thought and "(EKO) LOGIŠKA".'],
            'hung_line' => ['lt' => 'pakabino (EKO) LOGIŠKA ženklą', 'en' => 'hung the (EKO) LOGIŠKA sign'],
        ],
        'uygl' => [
            'name' => ['lt' => 'UYGL', 'en' => 'UYGL'],
            'description' => ['lt' => 'Spalvoti spinduliai ir UYGL raidės.', 'en' => 'Coloured rays and the UYGL letters.'],
            'hung_line' => ['lt' => 'pakabino UYGL ženklą', 'en' => 'hung the UYGL sign'],
        ],
        'kendo' => [
            'name' => ['lt' => 'VU Kendo klubas', 'en' => 'VU Kendo club'],
            'description' => ['lt' => 'Vilniaus universiteto Kendo klubo herbas, „anno 2008“.', 'en' => 'The crest of the Vilnius University Kendo club, "anno 2008".'],
            'hung_line' => ['lt' => 'pakabino Kendo klubo herbą', 'en' => 'hung the Kendo club crest'],
        ],
        'jek' => [
            'name' => ['lt' => 'JEK ženklas', 'en' => 'JEK sign'],
            'description' => ['lt' => 'Raudonas JEK ženklas su vėjo malūnu ir klaustuku.', 'en' => 'The red JEK sign with a wind turbine and a question mark.'],
            'hung_line' => ['lt' => 'pakabino JEK ženklą', 'en' => 'hung the JEK sign'],
        ],
        'rasytojai' => [
            'name' => ['lt' => 'Rašytojų klubo lankas', 'en' => 'Writers\' club bow'],
            'description' => ['lt' => 'Lankas su strėle, kurios smaigalys – plunksna, iš Rašytojų klubo ženklo.', 'en' => 'A bow with an arrow tipped by a pen nib, from the Writers\' club sign.'],
            'hung_line' => ['lt' => 'pakabino Rašytojų klubo lanką', 'en' => 'hung the Writers\' club bow'],
        ],
        'zurnalistai' => [
            'name' => ['lt' => 'Žurnalistų plunksna', 'en' => 'Journalists\' nib'],
            'description' => ['lt' => 'Plunksnos smaigalys rate iš žurnalistų ženklo.', 'en' => 'A pen nib in a ring from the journalists\' sign.'],
            'hung_line' => ['lt' => 'pakabino žurnalistų plunksną', 'en' => 'hung the journalists\' nib'],
        ],
        'be-etikeciu' => [
            'name' => ['lt' => 'Be etikečių žirklės', 'en' => 'Be etikečių scissors'],
            'description' => ['lt' => 'Spalvotos žirklės iš akcijos „Be etikečių“ ženklo.', 'en' => 'The colourful scissors from the Be etikečių ("No labels") campaign sign.'],
            'hung_line' => ['lt' => 'pakabino „Be etikečių“ žirkles', 'en' => 'hung the Be etikečių scissors'],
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
