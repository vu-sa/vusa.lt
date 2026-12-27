<?php

namespace Tests\Support\Scenarios;

use App\Enums\MailingListSourceType;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\MailingList;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\TypeSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Two bodies whose term ends the day before `$handover`. The council changes completely and one of its
 * seats stays empty; in the committee one rep is re-elected. A leaving council rep keeps a senate seat.
 */
final class YearlyHandover
{
    public readonly Tenant $tenant;

    public readonly Institution $council;

    public readonly Institution $committee;

    public readonly Institution $senate;

    public readonly Duty $councilSeat;

    public readonly Duty $councilSeatLeftEmpty;

    public readonly Duty $committeeSeat;

    public readonly User $coordinator;

    public readonly User $leaving;

    public readonly User $leavingKeepsSenate;

    public readonly User $leavingCommittee;

    public readonly User $reelected;

    public readonly User $incoming;

    public readonly User $incomingCommittee;

    public function __construct(public readonly Carbon $handover)
    {
        $this->tenant = Tenant::query()->firstOrFail();

        Cadence::factory()->create(['start_date' => $this->termStart(-1), 'end_date' => $this->lastDay()]);
        Cadence::factory()->create(['start_date' => $handover->toDateString(), 'end_date' => $this->nextLastDay()]);

        $this->council = $this->body('Eliksyrų fakulteto taryba', 'Faculty of Potions Council');
        $this->committee = $this->body('Skraidymo studijų programos komitetas', 'Flying Study Programme Committee');
        $this->senate = $this->body('Hogvartso Senatas', 'Hogwarts Senate');
        $office = $this->body('Hogvartso SA biuras', 'Hogwarts SR office');

        $this->councilSeat = $this->seat($this->council);
        $this->councilSeatLeftEmpty = $this->seat($this->council);
        $this->committeeSeat = $this->seat($this->committee);
        $senateSeat = $this->seat($this->senate);
        $coordination = $this->seat($office, TypeSeeder::REP_COORDINATOR_DUTY_TYPE_ID, 'Studentų atstovų koordinatorė', 'Rep coordinator');

        $this->coordinator = $this->person('Luna Geranorė');
        $this->leaving = $this->person('Sedrikas Digoris');
        $this->leavingKeepsSenate = $this->person('Persis Vizlis');
        $this->leavingCommittee = $this->person('Oliveris Medis');
        $this->reelected = $this->person('Čo Čang');
        $this->incoming = $this->person('Hermiona Įkyrėlė');
        $this->incomingCommittee = $this->person('Džinė Vizli');

        $this->hold($this->coordinator, $coordination, null);
        $this->hold($this->leaving, $this->councilSeat, $this->lastDay());
        $this->hold($this->leavingKeepsSenate, $this->councilSeatLeftEmpty, $this->lastDay());
        $this->hold($this->leavingKeepsSenate, $senateSeat, null);
        $this->hold($this->leavingCommittee, $this->committeeSeat, $this->lastDay());
        $this->hold($this->reelected, $this->committeeSeat, $this->lastDay());
    }

    /** @return list<array{0: User, 1: Duty}> The seats the coordinator fills for the next term. */
    public function nextTermSeats(): array
    {
        return [
            [$this->incoming, $this->councilSeat],
            [$this->incomingCommittee, $this->committeeSeat],
            [$this->reelected, $this->committeeSeat],
        ];
    }

    /** Opt-in: a secretary for the senate, this term only. */
    public function nominateSenateSecretary(): User
    {
        $secretary = $this->person('Minerva Makgonagal');
        InstitutionSecretary::create([
            'institution_id' => $this->senate->id,
            'cadence_id' => Cadence::query()->whereDate('end_date', $this->lastDay())->sole()->id,
            'user_id' => $secretary->id,
        ]);

        return $secretary;
    }

    /**
     * Opt-in: a managed list of every rep in the unit, and one of the council alone.
     *
     * @return array{reps: MailingList, council: MailingList}
     */
    public function mailingLists(): array
    {
        $list = function (string $name, MailingListSourceType $type, string|int $sourceId): MailingList {
            $list = MailingList::factory()->managed()->for($this->tenant)->create([
                'address' => "{$name}@konf.vusa.lt",
                'mailman_list_id' => "{$name}.konf.vusa.lt",
            ]);
            $list->sources()->create(['type' => $type, 'source_id' => $sourceId]);

            return $list;
        };

        return [
            'reps' => $list('atstovai', MailingListSourceType::DutyType, TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID),
            'council' => $list('taryba', MailingListSourceType::Institution, $this->council->id),
        ];
    }

    /** @return array<string, string> Payload for `dutiables.store`. */
    public function nextTermPayload(User $user, Duty $duty): array
    {
        return [
            'user_id' => $user->id,
            'duty_id' => $duty->id,
            'start_date' => $this->handover->toDateString(),
            'end_date' => $this->nextLastDay(),
        ];
    }

    /** @return array<string, mixed> Payload for `meetings.store`, with an agenda nobody has filled in. */
    public function meetingPayload(Institution $body, Carbon $start): array
    {
        return [
            'institution_id' => $body->id,
            'start_time' => $start->toDateTimeString(),
            'agendaItems' => [
                ['title' => 'Eliksyrų laboratorijos darbo laikas', 'order' => 1],
                ['title' => 'Kambarių skirstymas bokštuose', 'order' => 2],
            ],
        ];
    }

    public function lastDay(): string
    {
        return $this->handover->copy()->subDay()->toDateString();
    }

    public function nextLastDay(): string
    {
        return $this->handover->copy()->addYear()->subDay()->toDateString();
    }

    private function termStart(int $years): string
    {
        return $this->handover->copy()->addYears($years)->toDateString();
    }

    private function body(string $nameLt, string $nameEn): Institution
    {
        return Institution::factory()->for($this->tenant)->create([
            'name' => ['lt' => $nameLt, 'en' => $nameEn],
            'short_name' => ['lt' => $nameLt, 'en' => $nameEn],
            'description' => ['lt' => '', 'en' => ''],
        ]);
    }

    private function seat(Institution $body, int $typeId = TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID, string $nameLt = 'Studentų atstovas (-ė)', string $nameEn = 'Student representative'): Duty
    {
        $duty = Duty::factory()->for($body)->create([
            'name' => ['lt' => $nameLt, 'en' => $nameEn],
            'description' => ['lt' => '', 'en' => ''],
            'email' => null,
        ]);
        $duty->types()->attach(DutyType::query()->findOrFail($typeId));

        return $duty;
    }

    private function person(string $name): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => Str::slug($name, '.').'@hogvartsas.test',
            'profile_photo_path' => null,
        ]);
    }

    private function hold(User $user, Duty $duty, ?string $until): void
    {
        $user->duties()->attach($duty, ['start_date' => $this->termStart(-1), 'end_date' => $until]);
    }
}
