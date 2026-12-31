<?php

namespace Database\Seeders;

use App\Enums\ResponsibilityPurpose;
use App\Enums\ResponsibilityScope;
use App\Models\DutyType;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * The responsibilities production uses. They are edited in Mano VU SA, so copy a lasting change
 * there back here; tests and fresh installs get their access from this list.
 */
class ResponsibilitySeeder extends Seeder
{
    public const string UNIT_LEADERSHIP = 'vadovauti-padaliniui';

    public const string UNIT_COMMUNICATION = 'redaguoti-vusalt-padalinio-puslapio-informacija';

    public const string REP_COORDINATION = 'studentu-atstovu-koordinavimas';

    public const string REPRESENTATION = 'Studentų atstovas';

    public const string UNIT_MEETINGS = 'padalinio-susirinkimu-registravimas';

    public const string RESERVATIONS = 'rezervaciju-administravimas';

    public const string SURVEY_APPROVAL = 'apklausu-tvirtinimas';

    public const string MEMBER_REGISTRATION = 'Narių registracijos duomenų gavėjas';

    public const string PROBLEMS = 'Problemų redaktorius';

    public const string INITIATIVE = 'PKP administratorius';

    public const string CENTRAL_REP_VIEWER = 'Centrinio biuro studentų atstovų koordinatorius';

    public const string CENTRAL_RESOURCES = 'Centrinio biuro išteklių administratorius';

    public const string AUDIT = 'Revizijos komisijos narys';

    public const string FULL_ADMIN = 'Pilnas administratorius';

    public function run(): void
    {
        foreach (self::responsibilities() as $name => $definition) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'], [
                'title' => $definition['title'],
                'description' => $definition['description'] ?? null,
                'purpose' => $definition['purpose'] ?? null,
            ]);

            $role->syncPermissions(self::permissions($name));
            $role->attachable_types()->syncWithoutDetaching($definition['assignable_types'] ?? []);

            if (isset($definition['granted_to_type'])) {
                DutyType::query()->findOrFail($definition['granted_to_type'])->responsibilityGrants()->firstOrCreate([
                    'role_id' => $role->id,
                    'scope_type' => $role->purpose?->isScoped() ? ResponsibilityScope::Tenant->value : null,
                    'scope_id' => null,
                ]);
            }
        }
    }

    /**
     * @return list<string>
     */
    public static function permissions(string $name): array
    {
        return collect(self::responsibilities()[$name]['permissions'])
            ->flatMap(function (string $pattern): array {
                [$resource, $abilities, $scope] = explode('.', $pattern);

                return array_map(
                    fn (string $ability): string => "{$resource}.{$ability}.{$scope}",
                    explode(',', trim($abilities, '{}')),
                );
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{title: array<string, string>, description?: array<string, string>, purpose?: ResponsibilityPurpose, granted_to_type?: int, assignable_types?: list<int>, permissions: list<string>}>
     */
    public static function responsibilities(): array
    {
        return [
            self::UNIT_LEADERSHIP => [
                'title' => ['lt' => 'Vadovauti padaliniui', 'en' => 'Manage the tenant'],
                'description' => ['lt' => 'Kaip padalinio ar iniciatyvos vadovui (-ei) - suteikiamos visos teisės susijusios su galėjimu peržiūrėti, redaguoti ir atnaujinti informaciją padalinyje.'],
                'granted_to_type' => TypeSeeder::CHAIR_DUTY_TYPE_ID,
                'permissions' => [
                    'agendaItems.{create,read,update,delete}.padalinys',
                    'banners.{create,read,update,delete}.padalinys',
                    'calendars.{create,read,update,delete}.padalinys',
                    'comments.delete.padalinys',
                    'documents.{create,read,update,delete}.padalinys',
                    'dutiables.{create,read,update,delete}.padalinys',
                    'duties.{create,read,update,delete}.padalinys',
                    'files.{create,read,update,delete}.padalinys',
                    'forms.{create,read,update,delete}.padalinys',
                    'goals.{create,update,delete}.padalinys',
                    'institutions.{create,read,update,delete}.padalinys',
                    'meetings.{create,read,update,delete}.padalinys',
                    'news.{create,read,update,delete}.padalinys',
                    'pages.{create,read,update,delete}.padalinys',
                    'problems.{create,update,delete}.padalinys',
                    'quickLinks.{create,read,update,delete}.padalinys',
                    'reservations.{read,update,delete}.padalinys',
                    'resources.{create,update,delete}.padalinys',
                    'studyPrograms.{create,read,update,delete}.padalinys',
                    'studySets.{create,read,update,delete}.padalinys',
                    'surveys.{create,read,update,delete}.padalinys',
                    'tasks.{create,read,update,delete}.padalinys',
                    'users.{create,read,update,delete}.padalinys',
                ],
            ],
            self::UNIT_COMMUNICATION => [
                'title' => ['lt' => 'Redaguoti vusa.lt padalinio puslapio informaciją'],
                'description' => ['lt' => 'Atsakingi už ir gali redaguoti visa tai, kas pateikiama viešame vusa.lt puslapyje'],
                'granted_to_type' => TypeSeeder::COMMUNICATION_DUTY_TYPE_ID,
                'assignable_types' => [TypeSeeder::COORDINATOR_DUTY_TYPE_ID, TypeSeeder::CURATOR_DUTY_TYPE_ID, TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID, TypeSeeder::HUMAN_RESOURCES_DUTY_TYPE_ID, TypeSeeder::ADMINISTRATOR_DUTY_TYPE_ID, TypeSeeder::REP_COORDINATOR_DUTY_TYPE_ID, TypeSeeder::COMMUNICATION_DUTY_TYPE_ID],
                'permissions' => [
                    'agendaItems.{create,read,update,delete}.padalinys',
                    'banners.{create,read,update,delete}.padalinys',
                    'calendars.{create,read,update,delete}.padalinys',
                    'comments.delete.padalinys',
                    'documents.{create,read,update,delete}.padalinys',
                    'dutiables.{create,read,update,delete}.padalinys',
                    'duties.{create,read,update,delete}.padalinys',
                    'files.{create,read,update,delete}.padalinys',
                    'forms.{create,read,update,delete}.padalinys',
                    'goals.{create,update,delete}.padalinys',
                    'institutions.{create,read,update,delete}.padalinys',
                    'meetings.{create,read,update,delete}.padalinys',
                    'news.{create,read,update,delete}.padalinys',
                    'pages.{create,read,update,delete}.padalinys',
                    'quickLinks.{create,read,update,delete}.padalinys',
                    'studyPrograms.{create,read,update,delete}.padalinys',
                    'studySets.{create,read,update,delete}.padalinys',
                    'surveys.{create,read,update,delete}.padalinys',
                    'users.{create,read,update,delete}.padalinys',
                ],
            ],
            self::REP_COORDINATION => [
                'title' => ['lt' => 'Koordinuoti studentų (-čių) atstovus (-es) padalinyje', 'en' => 'Student representative coordination'],
                'description' => ['lt' => 'Atsakomybei pridėta sisteminė paskirtis, per kurią studentų atstovų koordinatoriams (-ėms) ateina laiškai, kai jų padalinyje užfiksuojami posėdžiai, taip pat šie žmonės yra rodomi kaip koordinatoriai studentų (-čių) atstovams (-ėms). Be to, pridėta pakankama prieiga matyti ir redaguoti informaciją, kuri gali būti susijusi su studentų (-čių) atstovavimu padalinyje.'],
                'purpose' => ResponsibilityPurpose::StudentRepCoordination,
                'granted_to_type' => TypeSeeder::REP_COORDINATOR_DUTY_TYPE_ID,
                'assignable_types' => [TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID],
                'permissions' => [
                    'agendaItems.{create,read,update,delete}.padalinys',
                    'documents.{create,read,update,delete}.padalinys',
                    'dutiables.{create,read,update,delete}.padalinys',
                    'duties.{create,read,update,delete}.padalinys',
                    'forms.{create,read,update,delete}.padalinys',
                    'institutions.{create,read,update,delete}.padalinys',
                    'meetings.{create,read,update,delete}.padalinys',
                    'pages.{create,read,update,delete}.padalinys',
                    'problems.{create,update,delete}.padalinys',
                    'studyPrograms.{create,read,update,delete}.padalinys',
                    'studySets.{create,read,update,delete}.padalinys',
                    'surveys.{create,read,update,delete}.padalinys',
                    'tasks.{read,delete}.padalinys',
                    'users.{create,read,update,delete}.padalinys',
                ],
            ],
            self::REPRESENTATION => [
                'title' => ['lt' => 'Atstovauti studentams (-ėms) savo darinyje', 'en' => 'Represent students in your institution'],
                'description' => ['lt' => 'Iš esmės tik susieta su sistemine paskirtimi Studentų atstovavimas. Kelios teisės pridėtos patogesniam informacijos valdymui.'],
                'purpose' => ResponsibilityPurpose::StudentRepresentation,
                'granted_to_type' => TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID,
                'permissions' => [
                    'meetings.{create,update,delete}.own',
                    'problems.{create,update}.padalinys',
                ],
            ],
            self::UNIT_MEETINGS => [
                'title' => ['lt' => 'Registruoti padalinio susirinkimus ir dokumentus'],
                'description' => ['lt' => 'Padalinių administratoriai (-ės) yra sutarę, kad kelia VU SA padalinių susirinkimus į ViSAKą, su šia atsakomybe tam yra suteikiamos teisės. Taip pat suteikiama teisė ir įkelti dokumentus iš archyvo, juos tiesiog paviešinti arba pridėti prie viešo kalendoriaus renginio.'],
                'granted_to_type' => TypeSeeder::ADMINISTRATOR_DUTY_TYPE_ID,
                'permissions' => [
                    'calendars.{create,read,update,delete}.padalinys',
                    'documents.{create,read,update,delete}.padalinys',
                    'meetings.{create,update,delete}.own',
                ],
            ],
            self::RESERVATIONS => [
                'title' => ['lt' => 'Administruoti padalinio rezervacijas ir resursus', 'en' => 'Administer tenant reservations and resources'],
                'purpose' => ResponsibilityPurpose::ReservationHandling,
                'granted_to_type' => TypeSeeder::ADMINISTRATOR_DUTY_TYPE_ID,
                'permissions' => [
                    'reservations.{read,update,delete}.padalinys',
                    'resources.{create,update,delete}.padalinys',
                ],
            ],
            self::MEMBER_REGISTRATION => [
                'title' => ['lt' => 'Vykdyti narių priėmimą padalinyje'],
                'description' => ['lt' => 'Iš esmės tik susieta su sistemine paskirtimi Narių registracija, su kuria siunčiami laiškai ir rodoma narių registracija padaliniui. Daugiau teisių šiai atsakomybei šiuo metu nereikia.'],
                'purpose' => ResponsibilityPurpose::MemberRegistration,
                'granted_to_type' => TypeSeeder::HUMAN_RESOURCES_DUTY_TYPE_ID,
                'permissions' => [],
            ],
            self::PROBLEMS => [
                'title' => ['lt' => 'Atnaujinti ir tvarkyti problemų sąrašą'],
                'description' => ['lt' => 'VU SA kaupia iššūkių, su kuriais susiduria studentai sąrašą, kurį tvarko koordinatoriai (-ės)'],
                'granted_to_type' => TypeSeeder::COORDINATOR_DUTY_TYPE_ID,
                'permissions' => [
                    'problems.{create,update,delete}.padalinys',
                ],
            ],
            self::INITIATIVE => [
                'title' => ['lt' => 'Redaguoti savo iniciatyvų informaciją ir resursus'],
                'description' => ['lt' => 'Siauresnis teisių rinkinys, kadangi iniciatyvos viešina mažiau informacijos vusa.lt, negu padaliniai.'],
                'assignable_types' => [TypeSeeder::MEMBER_DUTY_TYPE_ID, TypeSeeder::MANAGER_DUTY_TYPE_ID],
                'permissions' => [
                    'calendars.{create,read,update,delete}.padalinys',
                    'dutiables.{create,read,update,delete}.padalinys',
                    'duties.{create,read,update,delete}.padalinys',
                    'forms.{create,read,update,delete}.padalinys',
                    'institutions.{create,read,update}.padalinys',
                    'problems.{create,update}.padalinys',
                    'reservations.{read,update,delete}.padalinys',
                    'resources.{create,update,delete}.padalinys',
                    'surveys.{create,read,update,delete}.padalinys',
                    'users.{create,read,update,delete}.padalinys',
                ],
            ],
            self::CENTRAL_REP_VIEWER => [
                'title' => ['lt' => 'Matyti visas VU SA atstovavimo veiklas'],
                'description' => ['lt' => 'Kad Centrinio biuro koordinatoriai galėtų įgyvendinti metų veiklas, suteikiamos papildomos teisės matyti išsamią atstovavimo informaciją.'],
                'permissions' => [
                    'agendaItems.read.*',
                    'dutiables.read.*',
                    'duties.read.*',
                    'forms.read.*',
                    'institutions.read.*',
                    'mailingLists.read.*',
                    'meetings.read.*',
                    'studyPrograms.read.*',
                    'surveys.read.*',
                    'tasks.read.*',
                    'users.read.*',
                ],
            ],
            self::CENTRAL_RESOURCES => [
                'title' => ['lt' => 'Valdyti VU SA rezervacijos sistemą'],
                'description' => ['lt' => 'Suteikiamos visos teisės matyti ir atlikti visus veiksmus, susijusius su rezervacijomis'],
                'permissions' => [
                    'reservations.{read,update,delete}.*',
                    'resources.{create,update,delete,forceDelete}.*',
                ],
            ],
            self::AUDIT => [
                'title' => ['lt' => 'Revizuoti VU SA veiklą'],
                'description' => ['lt' => 'Skiriamos visos galimybės matyti informaciją ir taip pat pridėti kalendoriaus renginius ir dokumentus. Teisės pritaikytos VU SA Revizijos komisijai.'],
                'permissions' => [
                    'agendaItems.read.*',
                    'calendars.read.*',
                    'calendars.{create,update,delete}.padalinys',
                    'documents.read.*',
                    'documents.{create,update,delete}.padalinys',
                    'dutiables.read.*',
                    'duties.read.*',
                    'duties.update.own',
                    'files.{create,read,update}.*',
                    'forms.read.*',
                    'institutions.read.*',
                    'mailingLists.read.*',
                    'meetings.read.*',
                    'meetings.{create,update,delete}.own',
                    'news.read.*',
                    'news.{create,update,delete}.padalinys',
                    'pages.read.*',
                    'reservations.read.*',
                    'roles.read.*',
                    'settings.read.*',
                    'studyPrograms.read.*',
                    'studySets.read.*',
                    'surveys.read.*',
                    'tasks.read.*',
                    'users.read.*',
                ],
            ],
            self::SURVEY_APPROVAL => [
                'title' => ['lt' => 'Apklausų tvirtinimas', 'en' => 'Survey approval'],
                'description' => ['lt' => 'Peržiūrėti, tvirtinti arba atmesti padalinio apklausas prieš jas paskelbiant „LimeSurvey“.'],
                'purpose' => ResponsibilityPurpose::SurveyApproval,
                'permissions' => [
                    'surveys.read.padalinys',
                ],
            ],
            self::FULL_ADMIN => [
                'title' => ['lt' => 'Pilnai administruoti ir matyti vusa.lt'],
                'description' => ['lt' => 'Laipteliu žemiau nuo super admin, šios išskirtinės teisės kartais gali būti suteikiamos tiems, kas privalo matyti bene visą puslapyje esančią informaciją.'],
                'assignable_types' => [TypeSeeder::CHAIR_DUTY_TYPE_ID, TypeSeeder::COORDINATOR_DUTY_TYPE_ID, TypeSeeder::MEMBER_DUTY_TYPE_ID, TypeSeeder::CURATOR_DUTY_TYPE_ID, TypeSeeder::MANAGER_DUTY_TYPE_ID, TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID, TypeSeeder::HUMAN_RESOURCES_DUTY_TYPE_ID, TypeSeeder::ADMINISTRATOR_DUTY_TYPE_ID, TypeSeeder::REP_COORDINATOR_DUTY_TYPE_ID, TypeSeeder::COMMUNICATION_DUTY_TYPE_ID],
                'permissions' => [
                    'agendaItems.{create,read,update,delete}.*',
                    'banners.{create,read,update,delete,forceDelete}.*',
                    'calendars.{create,read,update,delete,forceDelete}.*',
                    'documents.{create,read,update,delete}.*',
                    'dutiables.{create,read,update,delete}.*',
                    'duties.{create,read,update,delete,forceDelete}.*',
                    'dutyTypes.read.*',
                    'eventTypes.{create,read,update,delete,forceDelete}.*',
                    'files.{create,read,update,delete}.*',
                    'forms.{create,read,update,delete,forceDelete}.*',
                    'goals.{create,update,delete}.*',
                    'institutionTypes.read.*',
                    'institutions.{create,read,update,delete,forceDelete}.*',
                    'mailingLists.{create,read,update,delete}.*',
                    'meetings.{create,read,update,delete,forceDelete}.*',
                    'navigations.{create,read,update,delete,forceDelete}.*',
                    'news.{create,read,update,delete,forceDelete}.*',
                    'pages.{create,read,update,delete,forceDelete}.*',
                    'permissions.read.*',
                    'problems.{create,update,delete,forceDelete}.*',
                    'quickLinks.{create,read,update,delete,forceDelete}.*',
                    'relationships.{create,update,delete}.*',
                    'reservations.{read,update,delete}.*',
                    'resources.{create,update,delete,forceDelete}.*',
                    'roles.read.*',
                    'settings.read.*',
                    'studyPrograms.{create,read,update,delete,forceDelete}.*',
                    'studySets.{create,read,update,delete,forceDelete}.*',
                    'surveys.{create,read,update,delete,forceDelete}.*',
                    'tags.{create,read,update,delete,forceDelete}.*',
                    'tasks.{create,read,update,delete}.*',
                    'users.{create,read,update,delete,forceDelete}.*',
                ],
            ],
        ];
    }
}
