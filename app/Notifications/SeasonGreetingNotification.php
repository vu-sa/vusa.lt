<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Support\MailGreeting;
use App\Support\Season;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Notifications\Messages\MailMessage;

/** The Christmas greeting with a picture of the shared tree, sent by hand with season:send-greeting. */
class SeasonGreetingNotification extends BaseNotification
{
    /** @param list<string> $greetings */
    public function __construct(
        private readonly int $year,
        private readonly CarbonImmutable $lastDay,
        private readonly ?string $pictureUrl,
        private readonly bool $hasOrnament,
        private readonly array $greetings = [],
        private readonly int $otherGreetings = 0,
    ) {}

    public function type(): NotificationType
    {
        return NotificationType::SeasonGreeting;
    }

    public function title(object $notifiable): string
    {
        return __('season-tree.greeting_email.title');
    }

    public function body(object $notifiable): string
    {
        return $this->text('invitation').' '.__('season-tree.greeting_email.thanks');
    }

    public function url(): string
    {
        return route('seasonTree.show', ['year' => $this->year]);
    }

    #[\Override]
    public function icon(): string
    {
        return '🎄';
    }

    #[\Override]
    public function primaryAction(): array
    {
        return ['label' => $this->text('action'), 'url' => $this->url()];
    }

    /** An invitation that waited in the queue past the lock would ask for something no longer possible. */
    #[\Override]
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return app(Season::class)->treeIsOpen($this->year) && parent::shouldSend($notifiable, $channel);
    }

    #[\Override]
    public function toMail(object $notifiable): MailMessage|Mailable
    {
        $otherLocale = app()->getLocale() === 'en' ? 'lt' : 'en';

        return (new MailMessage)
            ->subject(__('season-tree.greeting_email.subject'))
            ->action($this->primaryAction()['label'], $this->url())
            ->markdown('emails.season-greeting', [
                'recipientName' => $notifiable->name ?? null,
                'title' => __('season-tree.greeting_email.subject'),
                'pictureUrl' => $this->pictureUrl,
                'pictureAlt' => __('season-tree.greeting_email.picture_alt'),
                'story' => __('season-tree.greeting_email.story'),
                'greetings' => $this->greetings,
                'otherGreetings' => $this->otherGreetingsLine(app()->getLocale()),
                'invitation' => $this->text('invitation'),
                'thanks' => __('season-tree.greeting_email.thanks'),
                'otherLocale' => $otherLocale,
                'otherLanguageBelow' => __('season-tree.greeting_email.below', [], $otherLocale),
                'otherLanguage' => [
                    'paragraphs' => array_values(array_filter([
                        MailGreeting::forName($notifiable->name ?? null, $otherLocale),
                        __('season-tree.greeting_email.story', [], $otherLocale),
                        $this->otherGreetingsLine($otherLocale),
                        $this->text('invitation', $otherLocale),
                    ])),
                    'action' => $this->text('action', $otherLocale),
                    'thanks' => __('season-tree.greeting_email.thanks', [], $otherLocale),
                ],
                'category' => __($this->category()->labelKey()),
                'settingsUrl' => route('profile.notifications'),
            ]);
    }

    private function otherGreetingsLine(string $locale): ?string
    {
        return $this->greetings === [] || $this->otherGreetings < 1
            ? null
            : trans_choice('season-tree.greeting_email.other_greetings', $this->otherGreetings, ['count' => $this->otherGreetings], $locale);
    }

    private function text(string $key, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return __('season-tree.greeting_email.'.$key.($this->hasOrnament ? '_hung' : ''), [
            'date' => $this->lastDay->locale($locale)->isoFormat($locale === 'en' ? 'D MMMM' : 'MMMM D [d.]'),
        ], $locale);
    }
}
