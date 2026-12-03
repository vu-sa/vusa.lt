<?php

namespace Database\Seeders;

use App\Actions\PairTranslatedRecord;
use App\Enums\AgendaItemType;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\MeetingType;
use App\Enums\ResponsibilityPurpose;
use App\Enums\ResponsibilityScope;
use App\Events\MeetingFullyCreated;
use App\Models\Cadence;
use App\Models\Content;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\FieldResponse;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Problem;
use App\Models\ProblemCategory;
use App\Models\Registration;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\AtstovavimasSettings;
use App\Support\MeetingTitle;
use App\Tasks\Handlers\PeriodicityGapTaskHandler;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tiptap\Editor;

/**
 * A small, hand-written fantastical (Hogwarts-inspired) world for the screenshots shown in the docs
 * (tests/Browser README, "Docs screenshots"). Never uses real VU people, emails, or Faker names so
 * documentation frames cannot be mistaken for personal data.
 */
class DocsSeeder extends Seeder
{
    public const REPRESENTATIVE_EMAIL = 'hermiona.ikyrele@hogvartsas.test';

    public const RESOURCE_MANAGER_EMAIL = 'nevis.neveksla@hogvartsas.test';

    public const COORDINATOR_EMAIL = 'luna.geranore@hogvartsas.test';

    public const CENTRAL_COORDINATOR_EMAIL = 'albas.dumbldoras@hogvartsas.test';

    public const COMMUNICATION_COORDINATOR_EMAIL = 'dzine.vizli@hogvartsas.test';

    public const MIXED_RESERVATION_NAME = 'Kvidičo dienos stendas';

    public const PRIMARY_RESERVATION_NAME = 'Pirmakursių stovyklos prie ežero įranga';

    public const TIMELINE_INSTITUTION = 'Hogvartso SA parlamentas';

    public const TIMELINE_MEMBER_NAME = 'Haris Poteris';

    public const COUNCIL_INSTITUTION = 'Eliksyrų fakulteto taryba';

    public const COMMITTEE_INSTITUTION = 'Šluotų skraidymo studijų programos komitetas';

    public const HEALTHY_COMMITTEE_INSTITUTION = 'Kerėjimų studijų programos komitetas';

    public const UNFINISHED_AGENDA_ITEM = 'Kambarių skirstymas Grifų Gūžtos bokšte';

    public const OPEN_PROBLEM = 'Kambariai bokštuose skirstomi per vėlai';

    public const RESOLVED_PROBLEM = 'Eliksyrų laboratorinių tvarkaraštis kirtosi su burtų paskaitomis';

    public const NEWS_TITLE = 'Prasideda registracija į pirmakursių stovyklą prie Juodojo ežero';

    public const PAGE_TITLE = 'Kaip tapti studentų atstovu Hogvartse';

    public const REGISTRATION_FORM = 'Pirmakursių stovyklos prie Juodojo ežero registracija';

    public const FORM_RESPONDENT_NAME = 'Čo Čang';

    public function run(): void
    {
        $tenant = Tenant::query()->firstOrFail();

        $council = $this->institution($tenant, self::COUNCIL_INSTITUTION, 'Faculty of Potions Council', 'Eliksyrų taryba');
        $senate = $this->institution($tenant, 'Hogvartso burtų mokyklos Senatas', 'Hogwarts School of Witchcraft Senate', 'Hogvartso Senatas');
        $committee = $this->institution($tenant, self::COMMITTEE_INSTITUTION, 'Broomstick Flying Study Programme Committee', 'Skraidymo SPK');
        $healthyCommittee = $this->institution($tenant, self::HEALTHY_COMMITTEE_INSTITUTION, 'Charms Study Programme Committee', 'Kerėjimų SPK');

        $representative = User::factory()->create([
            'name' => 'Hermiona Įkyrėlė',
            'email' => self::REPRESENTATIVE_EMAIL,
        ]);

        $secondRepresentative = User::factory()->create([
            'name' => 'Seimas Finiganas',
            'email' => 'seimas.finiganas@hogvartsas.test',
        ]);

        $representativeType = DutyType::query()->find(TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID)
            ?? DutyType::query()->where('title->lt', 'Studentų atstovas')->firstOrFail();

        // Representation bodies get the student-rep root type so Padaliniai tracks them cleanly.
        $studentRepType = InstitutionType::query()->where('slug', 'studentu-atstovu-organas')->firstOrFail();
        $vusaBodyType = InstitutionType::query()->where('slug', 'vu-sa-darinys')->firstOrFail();

        foreach ([$council, $senate, $committee, $healthyCommittee] as $tracked) {
            $tracked->types()->attach($studentRepType);
        }

        $settings = app(AtstovavimasSettings::class);
        $settings->student_rep_root_type_id = $studentRepType->id;
        $settings->save();
        AtstovavimasSettings::clearStudentRepTypeCache();

        // Duty inboxes show up in the notification settings frame; faker addresses read as placeholders.
        foreach ([
            'eliksyrutaryba@hogvartsas.test' => $council,
            'senatas@hogvartsas.test' => $senate,
            'skraidymas.spk@hogvartsas.test' => $committee,
        ] as $email => $institution) {
            $duty = Duty::factory()->for($institution)->create([
                'name' => ['lt' => 'Studentų atstovė', 'en' => 'Student representative'],
                'description' => ['lt' => '', 'en' => ''],
                'email' => $email,
            ]);
            $representative->duties()->attach($duty, ['start_date' => now()->subYear()]);
            $duty->types()->attach($representativeType);
        }

        $charmsDuty = Duty::factory()->for($healthyCommittee)->create([
            'name' => ['lt' => 'Studentų atstovas', 'en' => 'Student representative'],
            'description' => ['lt' => '', 'en' => ''],
            'email' => 'kerejimai.spk@hogvartsas.test',
        ]);
        $secondRepresentative->duties()->attach($charmsDuty, ['start_date' => now()->subYear()]);
        $charmsDuty->types()->attach($representativeType);

        // Tasks come from the app's own subscribers, so each frame shows what a rep really gets:
        // agenda items → "Užpildyti darbotvarkės klausimų informaciją", none → "Sukurti … klausimus".
        $pastMeeting = $this->meeting($council, now()->subDays(12)->setTime(15, 0), MeetingType::InPerson, [
            ['lt' => 'V.B.S. egzaminų sesijos rezultatai', 'en' => 'O.W.L. exam session results'],
            ['lt' => self::UNFINISHED_AGENDA_ITEM, 'en' => 'Gryffindor Tower dormitory allocation'],
        ]);
        $this->recordVotes($pastMeeting);

        $this->meeting($council, now()->addDays(3)->setTime(15, 0), MeetingType::InPerson, [
            ['lt' => 'Eliksyrų studijų programos atnaujinimas', 'en' => 'Potions study programme renewal'],
            ['lt' => 'Burtų lazdelių stipendijų skyrimo tvarka', 'en' => 'Wand scholarship allocation rules'],
            ['lt' => 'Einamieji klausimai', 'en' => 'Other business'],
        ]);

        $this->meeting($senate, now()->addDays(11)->setTime(13, 0), MeetingType::Remote, []);

        $charmsMeeting = $this->meeting($healthyCommittee, now()->subDays(18)->setTime(14, 0), MeetingType::InPerson, [
            ['lt' => 'Levitacijos praktinių darbų tvarkaraštis', 'en' => 'Levitation practicals schedule'],
        ]);
        $charmsItem = $charmsMeeting->agendaItems()->firstOrFail();
        $charmsItem->update(['type' => AgendaItemType::Voting]);
        $charmsItem->votes()->create([
            'is_main' => true,
            'decision' => 'positive',
            'student_vote' => 'positive',
            'student_benefit' => 'positive',
        ]);

        app(PeriodicityGapTaskHandler::class)->findOrCreate($committee, collect([$representative]), now()->addDays(5));

        $this->reservations($tenant, $representative, $vusaBodyType);
        $this->problems($tenant, $representative, $council, $committee);
        $this->dutyTimeline($tenant, $vusaBodyType);
        $this->coordinators($tenant, $vusaBodyType);
        $this->activityRequests($tenant, $representative, $committee);
        $this->content($tenant);
    }

    /**
     * A communication coordinator with a news item, a page paired with its English version and a
     * filled-in registration form, so the Svetainė and Formos frames show real content.
     */
    private function content(Tenant $tenant): void
    {
        $board = Institution::query()->where('name->lt', 'Hogvartso SA padalinio valdyba')->firstOrFail();
        $duty = Duty::factory()->for($board)->create([
            'name' => ['lt' => 'Komunikacijos koordinatorė', 'en' => 'Communication coordinator'],
            'description' => ['lt' => '', 'en' => ''],
        ]);
        $duty->assignRole('Komunikacijos koordinatorius');

        User::factory()->create(['name' => 'Džinė Vizli', 'email' => self::COMMUNICATION_COORDINATOR_EMAIL])
            ->duties()->attach($duty, ['start_date' => now()->subYear()]);

        News::factory()->for($tenant)->create([
            'title' => self::NEWS_TITLE,
            'permalink' => 'prasideda-registracija-i-stovykla-prie-juodojo-ezero',
            'short' => 'Trys dienos prie Juodojo ežero su naujais kurso draugais: registruokis iki rugsėjo 20 d.',
            'content_id' => $this->richContent(
                '<p>Kviečiame visus pirmakursius į tradicinę stovyklą prie Juodojo ežero. Laukia pažintiniai žaidimai, susitikimas su profesoriais ir vakaras prie magiško laužo.</p><p>Vietų skaičius ribotas, todėl registruokis kuo greičiau.</p>'
            ),
            'important' => false,
            'draft' => false,
            'publish_time' => now()->subDays(2)->setTime(10, 0),
            'lang' => 'lt',
        ]);

        $page = Page::factory()->for($tenant)->create([
            'title' => self::PAGE_TITLE,
            'permalink' => 'kaip-tapti-studentu-atstovu-hogvartse',
            'content_id' => $this->richContent(
                '<p>Studentų atstovai kalba studentų vardu fakultetų tarybose, studijų programų komitetuose ir Hogvartso Senate.</p><p>Užpildyk registracijos formą, o padalinio koordinatorius susisieks pelėdų paštu ir papasakos apie rinkimus.</p>'
            ),
            'is_active' => true,
            'lang' => 'lt',
        ]);
        $englishPage = Page::factory()->for($tenant)->create([
            'title' => 'How to become a student representative at Hogwarts',
            'permalink' => 'how-to-become-a-student-representative-at-hogwarts',
            'content_id' => $this->richContent(
                '<p>Student representatives speak for students in faculty councils, study programme committees and the Hogwarts Senate.</p><p>Fill in the registration form and the unit coordinator will send an owl with details about the elections.</p>'
            ),
            'is_active' => true,
            'lang' => 'en',
        ]);
        PairTranslatedRecord::execute($page, $englishPage->id);

        $this->registrationForm($tenant);
    }

    private function registrationForm(Tenant $tenant): void
    {
        $form = Form::factory()->for($tenant)->create([
            'name' => ['lt' => self::REGISTRATION_FORM, 'en' => 'Black Lake first-year camp registration'],
            'description' => ['lt' => '<p>Registracija į rugsėjo pabaigos stovyklą prie Juodojo ežero.</p>', 'en' => '<p>Registration for the camp at the Black Lake at the end of September.</p>'],
            'path' => ['lt' => 'stovykla-prie-juodojo-ezero', 'en' => 'black-lake-camp'],
            'publish_time' => now()->subWeek(),
        ]);

        $fields = collect([
            ['Vardas ir pavardė', 'Full name', 'string'],
            ['El. paštas', 'Email', 'string'],
            ['Studijų programa', 'Study programme', 'string'],
            ['Reikia nakvynės', 'Needs accommodation', 'boolean'],
        ])->map(fn (array $field, int $order): FormField => FormField::factory()->for($form)->create([
            'label' => ['lt' => $field[0], 'en' => $field[1]],
            'description' => ['lt' => '', 'en' => ''],
            'type' => $field[2],
            'is_required' => $field[2] === 'string',
            'order' => $order,
        ]));

        foreach ([
            ['Drakas Smirdžius', 'drakas.smirdzius@hogvartsas.test', 'Eliksyrai', true],
            [self::FORM_RESPONDENT_NAME, 'co.cang@hogvartsas.test', 'Kerėjimai', false],
            ['Dinas Tomas', 'dinas.tomas@hogvartsas.test', 'Herbologija', true],
        ] as $daysAgo => $answers) {
            $registration = Registration::factory()->for($form)->create(['created_at' => now()->subDays($daysAgo + 1)]);

            foreach ($fields as $index => $field) {
                FieldResponse::factory()->create([
                    'registration_id' => $registration->id,
                    'form_field_id' => $field->id,
                    'response' => ['value' => $answers[$index]],
                ]);
            }
        }
    }

    private function richContent(string $html): int
    {
        $content = Content::query()->create();
        $content->parts()->create([
            'type' => 'tiptap',
            'order' => 0,
            'json_content' => (new Editor)->setContent($html)->getDocument(),
        ]);

        return $content->id;
    }

    /**
     * Open, in-progress and resolved problems, one raised in the council's dormitory item, so the
     * list, record and institution frames show every status and the meeting link.
     */
    private function problems(Tenant $tenant, User $representative, Institution $council, Institution $committee): void
    {
        $this->call(ProblemCategorySeeder::class);
        $category = fn (string $slug): int => ProblemCategory::query()->where('slug', $slug)->value('id');

        $open = Problem::query()->create([
            'title' => ['lt' => self::OPEN_PROBLEM, 'en' => 'Tower dormitories are allocated too late'],
            'description' => [
                'lt' => '<p>Pirmakursiai sužino, kuriame bokšte gyvens, tik likus savaitei iki mokslo metų pradžios. Atvykstantiems iš tolimesnių vietovių sunku planuoti kelionę Hogvartso ekspresu.</p>',
                'en' => '<p>First-year students learn their tower allocation only a week before term starts.</p>',
            ],
            'steps_taken' => [
                'lt' => '<p>Surinkome 40 studentų atsiliepimų ir pristatėme juos Eliksyrų fakulteto tarybai.</p>',
                'en' => '<p>Collected feedback from 40 students and presented it to the Faculty of Potions Council.</p>',
            ],
            'tenant_id' => $tenant->id,
            'created_by' => $representative->id,
            'responsible_user_id' => $representative->id,
            'occurred_at' => now()->subDays(40),
            'status' => 'in_progress',
        ]);
        $open->categories()->attach([$category('administrative'), $category('processes')]);
        $open->institutions()->attach($council);
        $open->agendaItems()->attach(
            AgendaItem::query()->where('title->lt', self::UNFINISHED_AGENDA_ITEM)->firstOrFail()
        );

        $resolved = Problem::query()->create([
            'title' => ['lt' => self::RESOLVED_PROBLEM, 'en' => 'Potions lab schedule clashed with charms lectures'],
            'description' => [
                'lt' => '<p>Antro kurso eliksyrų laboratoriniai darbai požemiuose buvo suplanuoti tuo pačiu metu kaip privaloma burtų paskaita.</p>',
                'en' => '<p>Second-year potions labs in the dungeons were scheduled at the same time as a mandatory charms lecture.</p>',
            ],
            'solution' => [
                'lt' => '<p>Studijų programos komitetas perkėlė laboratorinius darbus į ketvirtadienio popietę.</p>',
                'en' => '<p>The study programme committee moved the labs to Thursday afternoon.</p>',
            ],
            'tenant_id' => $tenant->id,
            'created_by' => $representative->id,
            'occurred_at' => now()->subDays(75),
            'resolved_at' => now()->subDays(50),
            'status' => 'resolved',
        ]);
        $resolved->categories()->attach($category('processes'));
        $resolved->institutions()->attach($committee);

        $newProblem = Problem::query()->create([
            'title' => ['lt' => 'Trūksta informacijos apie pakartotinius V.B.S. egzaminus', 'en' => 'Missing information on O.W.L. exam retakes'],
            'description' => [
                'lt' => '<p>Studentai neranda, kur skelbiamos pakartotinių V.B.S. egzaminų datos.</p>',
                'en' => '<p>Students cannot find where O.W.L. retake dates are announced.</p>',
            ],
            'tenant_id' => $tenant->id,
            'created_by' => $representative->id,
            'occurred_at' => now()->subDays(6),
            'status' => 'open',
        ]);
        $newProblem->categories()->attach($category('communication'));
    }

    /**
     * One item fully recorded and one still missing whether the outcome favoured students, so the
     * meeting and agenda item frames show both a finished row and the checklist's open step.
     */
    private function recordVotes(Meeting $meeting): void
    {
        [$finished, $unfinished] = $meeting->agendaItems()->orderBy('order')->get()->all();

        foreach ([[$finished, 'positive'], [$unfinished, null]] as [$item, $benefit]) {
            $item->update(['type' => AgendaItemType::Voting]);
            $item->votes()->create([
                'is_main' => true,
                'decision' => 'positive',
                'student_vote' => 'positive',
                'student_benefit' => $benefit,
            ]);
        }
    }

    /**
     * The padalinys coordinator sees the Padaliniai statistics for this padalinys only; the
     * central one also reads every padalinys' tasks, which the Užduotys frame needs.
     */
    private function coordinators(Tenant $tenant, InstitutionType $vusaBodyType): void
    {
        $board = $this->institution($tenant, 'Hogvartso SA padalinio valdyba', 'Hogwarts SR unit board', 'Valdyba');
        $board->types()->attach($vusaBodyType);

        $coordinationRole = Role::firstOrCreate(
            ['purpose' => ResponsibilityPurpose::StudentRepCoordination],
            ['name' => 'studentu-atstovu-koordinavimas', 'title' => ['lt' => 'Studentų atstovų koordinavimas', 'en' => 'Student representative coordination'], 'guard_name' => 'web'],
        );

        foreach ([
            [self::COORDINATOR_EMAIL, 'Luna Geranorė', 'Studentų atstovų koordinatorė', 'Student representative coordinator', 'Studentų atstovų koordinatorius'],
            [self::CENTRAL_COORDINATOR_EMAIL, 'Albas Dumbldoras', 'Centrinio biuro studentų atstovų koordinatorius', 'Central office student representative coordinator', 'Centrinio biuro studentų atstovų koordinatorius'],
        ] as [$email, $name, $dutyLt, $dutyEn, $role]) {
            $duty = Duty::factory()->for($board)->create([
                'name' => ['lt' => $dutyLt, 'en' => $dutyEn],
                'description' => ['lt' => '', 'en' => ''],
            ]);
            $duty->assignRole($role);

            if ($email === self::COORDINATOR_EMAIL) {
                $duty->responsibilityGrants()->firstOrCreate([
                    'role_id' => $coordinationRole->id,
                    'scope_type' => ResponsibilityScope::Tenant->value,
                    'scope_id' => (string) $tenant->id,
                ]);
            }

            User::factory()->create(['name' => $name, 'email' => $email])
                ->duties()->attach($duty, ['start_date' => now()->subYear()]);
        }
    }

    /**
     * An open activity request from the coordinator to the representative for the committee,
     * providing realistic data for the activity request tab and documentation frames.
     */
    private function activityRequests(Tenant $tenant, User $representative, Institution $committee): void
    {
        $coordinator = User::query()->where('email', self::COORDINATOR_EMAIL)->firstOrFail();

        $request = InstitutionActivityRequest::query()
            ->where('institution_id', $committee->id)
            ->where('recipient_id', $representative->id)
            ->first();

        if ($request !== null) {
            $request->update([
                'requested_by_id' => $coordinator->id,
                'note' => 'Ar per pastarąjį mėnesį vyko Skraidymo SPK posėdis? Laukiame informacijos apie priimtus sprendimus.',
                'locale' => 'lt',
            ]);
        } else {
            InstitutionActivityRequest::factory()->create([
                'institution_id' => $committee->id,
                'recipient_id' => $representative->id,
                'requested_by_id' => $coordinator->id,
                'campaign_type' => InstitutionActivityCampaign::ActivityConfirmation,
                'period_start' => now()->subDays(30),
                'period_end' => today(),
                'note' => 'Ar per pastarąjį mėnesį vyko Skraidymo SPK posėdis? Laukiame informacijos apie priimtus sprendimus.',
                'locale' => 'lt',
            ]);
        }
    }

    /**
     * The padalinys' equipment, a manager with requests in every stage, and the representative's
     * cart, so the Rezervacijos frames show a working queue rather than empty states.
     */
    private function reservations(Tenant $tenant, User $representative, InstitutionType $vusaBodyType): void
    {
        $office = $this->institution($tenant, 'Hogvartso SA padalinio biuras', 'Hogwarts SR unit office', 'Biuras');
        $office->types()->attach($vusaBodyType);

        $managerDuty = Duty::factory()->for($office)->create([
            'name' => ['lt' => 'Administratorius', 'en' => 'Administrator'],
            'description' => ['lt' => '', 'en' => ''],
        ]);
        $managerDuty->assignRole(RoleResourceManagerSeeder::NAME);
        (new RoleReservationHandlerSeeder)->run();
        $managerDuty->responsibilityGrants()->firstOrCreate([
            'role_id' => Role::forPurpose(ResponsibilityPurpose::ReservationHandling)->id,
            'scope_type' => 'tenant',
            'scope_id' => (string) $tenant->id,
        ]);

        $manager = User::factory()->create(['name' => 'Nevis Nevėkšla', 'email' => self::RESOURCE_MANAGER_EMAIL]);
        $manager->duties()->attach($managerDuty, ['start_date' => now()->subYear()]);

        $speaker = $this->resource($tenant, 'Magiškas megafonas „Sonorus“', 'Magical megaphone "Sonorus"', 2);
        $projector = $this->resource($tenant, 'Minčių projektorius „Ominė“', 'Pensieve projector', 1);
        $tent = $this->resource($tenant, 'Kvidičo varžybų palapinė 3×3 m', 'Quidditch match tent 3×3 m', 4);
        $flag = $this->resource($tenant, 'Hogvartso SA vėliava', 'Hogwarts SR flag', 5);

        $this->reservation($representative, self::PRIMARY_RESERVATION_NAME, now()->addDays(6), 3, [[$speaker, 1, 'created'], [$tent, 2, 'created']]);
        $this->reservation($representative, 'Mokymai naujiems burtininkų atstovams', now()->addDays(2), 1, [[$projector, 1, 'reserved']]);
        $this->reservation($manager, 'Padalinio visuotinis susirinkimas Didžiojoje salėje', now()->subDays(4), 2, [[$flag, 2, 'lent']]);
        // One of each next step, so the record page shows Tvirtinti, Išduoti and Grąžinti together.
        $this->reservation($representative, self::MIXED_RESERVATION_NAME, now()->subDay(), 3, [[$tent, 1, 'lent'], [$speaker, 1, 'reserved'], [$flag, 1, 'created']]);

        $cart = $representative->reservationDraft()->create([
            'name' => 'Burtų mugės stendas',
            'description' => 'Stendui Didžiosios salės fojė: atsiimsime išvakarėse, grąžinsime kitą dieną.',
            'start_time' => now()->addDays(14)->setTime(9, 0),
            'end_time' => now()->addDays(15)->setTime(18, 0),
        ]);
        $cart->items()->create(['resource_id' => $tent->id, 'quantity' => 1]);
        $cart->items()->create(['resource_id' => $flag->id, 'quantity' => 2]);
    }

    private function resource(Tenant $tenant, string $nameLt, string $nameEn, int $capacity): Resource
    {
        return Resource::factory()->for($tenant)->create([
            'name' => ['lt' => $nameLt, 'en' => $nameEn],
            'description' => ['lt' => '', 'en' => ''],
            'location' => 'Hogvartso SA biuras',
            'capacity' => $capacity,
            'is_reservable' => true,
        ]);
    }

    /**
     * Attaching through the pivot fires ReservationResourceCreated, so pending items raise the
     * managers' approval tasks exactly as a submitted cart does.
     *
     * @param  list<array{0: resource, 1: int, 2: string}>  $items
     */
    private function reservation(User $owner, string $name, Carbon $start, int $days, array $items): void
    {
        $reservation = Reservation::create([
            'name' => $name,
            'description' => '',
            'start_time' => $start->copy()->setTime(10, 0),
            'end_time' => $start->copy()->addDays($days)->setTime(16, 0),
        ]);
        $reservation->users()->attach($owner);

        foreach ($items as [$resource, $quantity, $state]) {
            $reservation->resources()->attach($resource->id, [
                'quantity' => $quantity,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'state' => $state,
            ]);
        }
    }

    /**
     * Three terms of a parliament: ended seats, current ones, a re-election and one date off
     * the month grid, so the Pareigybių laikotarpiai frame shows every mark the guide explains.
     */
    private function dutyTimeline(Tenant $tenant, InstitutionType $vusaBodyType): void
    {
        $parliament = $this->institution($tenant, self::TIMELINE_INSTITUTION, 'Hogwarts SR Parliament', 'Parlamentas');
        $parliament->types()->attach($vusaBodyType);

        // Terms run July to June; `$current` is the start year of the one in progress.
        $current = now()->month >= 7 ? now()->year : now()->year - 1;

        foreach ([$current - 2, $current - 1, $current] as $year) {
            Cadence::factory()->create([
                'institution_id' => null,
                'start_date' => sprintf('%d-07-01', $year),
                'end_date' => sprintf('%d-06-30', $year + 1),
            ]);
        }

        $chair = Duty::factory()->for($parliament)->create([
            'name' => ['lt' => 'Pirmininkas (-ė)', 'en' => 'Chair'],
            'description' => ['lt' => '', 'en' => ''],
            'email' => 'parlamentas@hogvartsas.test',
        ]);
        $member = Duty::factory()->for($parliament)->create([
            'name' => ['lt' => 'Parlamento narys (-ė)', 'en' => 'Member of Parliament'],
            'description' => ['lt' => '', 'en' => ''],
            'email' => 'parlamento.nariai@hogvartsas.test',
        ]);

        $term = fn (int $year): array => [sprintf('%d-07-01', $year), sprintf('%d-06-30', $year + 1)];

        $seats = [
            [$chair, 'Minerva Makgonagal', $term($current - 2)],
            [$chair, self::TIMELINE_MEMBER_NAME, [$term($current - 1)[0], null]],
            [$member, self::TIMELINE_MEMBER_NAME, $term($current - 2)],
            [$member, 'Ronis Vizlis', [$term($current - 2)[0], $term($current - 1)[1]]],
            [$member, 'Sedrikas Digoris', $term($current - 1)],
            [$member, 'Čo Čang', [sprintf('%d-09-15', $current - 1), null]],
            [$member, 'Fredis Vizlis', [$term($current)[0], null]],
            [$member, 'Džordžas Vizlis', [$term($current)[0], null]],
        ];

        $people = [];

        foreach ($seats as [$duty, $name, [$start, $end]]) {
            $people[$name] ??= User::factory()->create([
                'name' => $name,
                'email' => Str::slug($name, '.').'@hogvartsas.test',
                'phone' => sprintf('+370 600 %05d', 100 + count($people)),
            ]);

            Dutiable::factory()->create([
                'duty_id' => $duty->id,
                'dutiable_id' => $people[$name]->id,
                'study_program_id' => null,
                'additional_email' => null,
                'additional_photo' => null,
                'additional_photo_focal_point' => null,
                'description' => null,
                'use_original_duty_name' => false,
                'start_date' => $start,
                'end_date' => $end,
            ]);
        }
    }

    private function institution(Tenant $tenant, string $nameLt, string $nameEn, string $shortName): Institution
    {
        return Institution::factory()->for($tenant)->create([
            'name' => ['lt' => $nameLt, 'en' => $nameEn],
            'short_name' => ['lt' => $shortName, 'en' => $shortName],
            'description' => ['lt' => '', 'en' => ''],
        ]);
    }

    /**
     * Mirrors MeetingController::store(): generated title, agenda items, then MeetingFullyCreated.
     *
     * @param  array<int, array{lt: string, en: string}>  $agendaTitles
     */
    private function meeting(Institution $institution, Carbon $startTime, MeetingType $type, array $agendaTitles): Meeting
    {
        $meeting = Meeting::create([
            'title' => MeetingTitle::build($startTime, $type, 'lt'),
            'start_time' => $startTime,
            'end_time' => $startTime->copy()->addHours(2),
            'type' => $type,
        ]);
        $meeting->institutions()->attach($institution);

        foreach ($agendaTitles as $order => $title) {
            AgendaItem::factory()->for($meeting)->create([
                'title' => $title,
                'description' => null,
                'order' => $order + 1,
            ]);
        }

        event(new MeetingFullyCreated($meeting));

        return $meeting;
    }
}
