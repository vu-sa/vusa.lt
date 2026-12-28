<?php

use App\Mail\ConfirmMemberRegistration;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create();
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->user = User::factory()->create(['name' => 'Jonas Jonaitis']);
    $this->duty = Duty::factory()
        ->for($this->institution)
        ->hasAttached($this->user, ['start_date' => now()->subDay(), 'end_date' => now()->addDay()])
        ->create([
            'email' => 'duty@example.com',
        ]);
});

describe('ConfirmMemberRegistration Mail', function (): void {

    it('never turns a name into a link', function (string $name): void {
        $html = (string) new ConfirmMemberRegistration($name, $this->institution, $this->duty)->render();

        expect($html)->not->toContain('href="https://example.com')
            ->and($html)->toContain('href="mailto:duty@example.com"');
    })->with([
        'markdown link' => ['[Patvirtink](https://example.com/x)'],
        'autolink' => ['<https://example.com/x>'],
        'image' => ['![x](https://example.com/x)'],
    ]);

    it('sets contact name from duty user when available', function (): void {
        $mail = new ConfirmMemberRegistration(
            'Jonas Petraitis',
            $this->institution,
            $this->duty
        );

        expect($mail->contactName)->toBe('Jono Jonaičio');
    });

    it('falls back to duty email when no user is assigned', function (): void {
        // Create duty without attached users
        $dutyWithoutUser = Duty::factory()
            ->for($this->institution)
            ->create(['email' => 'fallback@example.com']);

        $mail = new ConfirmMemberRegistration(
            'Jonas Petraitis',
            $this->institution,
            $dutyWithoutUser
        );

        expect($mail->contactName)->toBe('fallback@example.com');
    });

    it('builds email with correct subject and reply-to', function (): void {
        $mail = new ConfirmMemberRegistration(
            'Jonas Petraitis',
            $this->institution,
            $this->duty
        );

        $envelope = $mail->envelope();

        expect($envelope->subject)->toStartWith('Gavome tavo registraciją: ')
            ->not->toContain('📝')
            ->toContain($this->institution->maybe_short_name)
            ->and(mb_strlen($envelope->subject))->toBeLessThanOrEqual(60)
            ->and($envelope->replyTo[0]->address)->toBe($this->duty->email)
            ->and($mail->content()->markdown)->toBe('emails.memberRegistration.confirm');
    });

});
