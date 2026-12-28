<?php

namespace App\Mail;

use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Support\GenitivizeHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ConfirmMemberRegistration extends Mailable
{
    use Queueable, SerializesModels;

    public string $contactName;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(public string $name, public Institution $institution, public Duty $dutyContact)
    {
        /** @var User|null $user */
        $user = $dutyContact->relationLoaded('current_users')
            ? $dutyContact->current_users->first()
            : $dutyContact->current_users()->first();

        $this->contactName = $user?->name ? GenitivizeHelper::genitivizeEveryWord($user->name) : $dutyContact->email;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: array_filter([$this->dutyContact->email]),
            subject: Str::limit(__('mail.confirm.title', ['institution' => $this->institution->maybe_short_name]), 59, '…'),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.memberRegistration.confirm');
    }
}
