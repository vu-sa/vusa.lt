<?php

namespace App\Mail;

use App\Models\Institution;
use App\Models\User;
use App\Support\GenitivizeHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class ConfirmStudentRepRegistration extends Mailable
{
    use Queueable, SerializesModels;

    public string $contactName;

    public ?string $contactEmail;

    public bool $hasValidContactEmail;

    /**
     * Create a new message instance.
     *
     * @param  string  $name  The registrant's name (addressivized)
     * @param  Institution  $institution  The institution they want to represent
     * @param  User|null  $manager  The institution manager to contact
     */
    public function __construct(
        public string $name,
        public Institution $institution,
        public ?User $manager = null
    ) {
        $this->contactName = $manager?->name
            ? GenitivizeHelper::genitivizeEveryWord($manager->name)
            : __('mail.student_rep.default_contact');
        $this->contactEmail = $manager?->email;
        $this->hasValidContactEmail = $this->contactEmail !== null
            && filter_var($this->contactEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: array_filter([$this->contactEmail]),
            subject: Str::limit(__('mail.student_rep.confirm.title', ['institution' => $this->institution->maybe_short_name]), 59, '…'),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.studentRepRegistration.confirm');
    }
}
