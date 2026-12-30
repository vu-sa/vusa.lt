<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityRequests\GetUserActivityRequests;
use App\Actions\GetUserAccessSummary;
use App\Actions\Media\SyncPersonPhoto;
use App\Enums\NotificationType;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Requests\ActivityRequests\ActivityRequestHistoryRequest;
use App\Http\Requests\MuteNotificationsRequest;
use App\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Http\Requests\UpdateOwnPhotoRequest;
use App\Http\Requests\UpdateOwnTermPhotosRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateUserSettingsRequest;
use App\Mail\NotificationDigest;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Notifications\TestPushNotification;
use App\Policies\DutiablePolicy;
use App\Services\Appearance\HeroPhotos;
use App\Services\Duties\DutyAssignmentService;
use App\Services\Media\PersonPhotos;
use App\Services\NotificationRouter;
use App\Services\Notifications\NotificationAudience;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ProfileController extends AdminController
{
    use ApiResponses;

    public function activityRequests(ActivityRequestHistoryRequest $request, GetUserActivityRequests $requests)
    {
        return Inertia::render('Admin/ShowMyActivityRequests', [
            'activityRequests' => fn () => $requests->history($request->user(), $request->user(), $request->historyPage()),
        ]);
    }

    public function userSettings(PersonPhotos $photos)
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);

        // The roles list moved to `profile.roles` (PR 5.9); only the shallow relations stay in the payload.
        $user->load('roles:id,name', 'current_duties:id,name,institution_id', 'profilePhotoMedia')->makeVisible(['show_pronouns']);

        return Inertia::render('Admin/ShowProfile', [
            'user' => [...$user->append('has_password')->toFullArray(), 'profile_photo_media' => $user->imageData('profile_photo')],
            'photoTerms' => fn () => $user->dutiables()->notEnded()
                ->with(['duty.institution', 'duty.types', 'photoMedia', 'curatorLeadPhotoMedia'])
                ->orderBy('start_date')->orderBy('id')->get()
                ->filter(fn (Dutiable $term): bool => app(DutiablePolicy::class)->updateOwnPhotos($user, $term))->values()
                ->map(fn (Dutiable $term): array => [
                    'id' => $term->id,
                    'duty_name' => $term->duty?->name,
                    'institution_name' => $term->duty?->institution?->name,
                    'start_date' => $term->start_date->toDateString(),
                    'end_date' => $term->end_date?->toDateString(),
                    'photo_media' => $term->imageData('photo'),
                    'curator_lead_photo_media' => $term->imageData('curator_lead_photo'),
                    'takes_curator_lead_photo' => $photos->takesCuratorLeadPhoto($term->duty),
                ])->all(),
        ]);
    }

    /**
     * Read-only and self-scoped: the subject is always the acting user, so there is nothing to authorize against.
     */
    public function roles()
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);

        return Inertia::render('Admin/ShowMyRoles', [
            'access' => GetUserAccessSummary::execute($user),
        ]);
    }

    /**
     * Self-scoped, like `roles()`; the choices are saved through the UI preferences API.
     */
    public function appearance(HeroPhotos $photos)
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);

        return Inertia::render('Admin/ShowAppearance', [
            'ownPhoto' => $photos->own($user),
            'tenantPhotos' => $photos->tenants(),
            'communityPhotos' => $photos->community(),
        ]);
    }

    /**
     * Read-only and self-scoped, like `roles()`: the subject is always the acting user.
     */
    public function notificationSettings(NotificationAudience $audience)
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);
        $preferences = $user->notification_preferences;

        return Inertia::render('Admin/ShowNotificationSettings', [
            'notificationTypes' => array_map(fn (NotificationType $type): array => [
                'value' => $type->value,
                'section' => $type->section()->value,
                'sectionModelEnumKey' => $type->section()->modelEnumKey(),
                'lockedEmail' => $type->lockedEmail()?->value,
                'email' => $user->emailDeliveryFor($type)->value,
                'push' => $user->wantsPushFor($type),
                'supportsPush' => $type->supportsPush(),
            ], $audience->typesFor($user)),
            'notificationPreferences' => [
                'digest_frequency_hours' => $preferences['digest_frequency_hours'],
                'digest_send_hour' => $preferences['digest_send_hour'],
                'emails' => $preferences['emails'],
                'muted_until' => $user->isGloballyMuted() ? $preferences['muted_until'] : null,
                'reminder_settings' => $preferences['reminder_settings'],
            ],
            'availableEmails' => $user->getAvailableNotificationEmails(),
            'defaultEmail' => app(NotificationRouter::class)->preferredEmail($user),
        ]);
    }

    public function updateUserSettings(UpdateUserSettingsRequest $request)
    {
        $request->user()->update($request->validated());

        return back()->with('success', __('messages.dashboard.settings_saved'));
    }

    public function updatePhoto(UpdateOwnPhotoRequest $request, SyncPersonPhoto $photos): RedirectResponse
    {
        DB::transaction(
            fn () => $photos->fromValidated($request->user(), 'profile_photo', $request->validated(), 'profile_photo_media', $request->user()),
            attempts: 3,
        );

        return back()->with('success', __('dutiables.photos.saved'));
    }

    public function updateTermPhotos(Dutiable $dutiable, UpdateOwnTermPhotosRequest $request, SyncPersonPhoto $photos, DutyAssignmentService $assignments): RedirectResponse
    {
        DB::transaction(function () use ($dutiable, $request, $photos, $assignments): void {
            $dutyId = $dutiable->duty_id;
            $assignments->lockDuty($dutiable->duty);
            User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $dutiable->refreshForUpdate();
            abort_unless($dutiable->duty_id === $dutyId && $request->authorize(), 403);
            $photos->termFromValidated($dutiable, $request->validated(), $request->user());
        }, attempts: 3);

        return back()->with('success', __('dutiables.photos.saved'));
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = User::find(Auth::id());

        $user->password = bcrypt($request->password);
        $user->save();

        return redirect()->back()->with('success', __('messages.auth.password_changed'));
    }

    /**
     * Stores per-type choices as overrides only, so a changed default still reaches this user
     * for every type they never touched.
     */
    public function updateNotificationPreferences(UpdateNotificationPreferencesRequest $request)
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);
        $validated = $request->validated();
        $preferences = $user->notification_preferences;

        if (array_key_exists('types', $validated)) {
            $preferences['types'] = $this->typeOverrides($validated['types'] ?? []);
        }

        foreach (['digest_frequency_hours', 'digest_send_hour'] as $key) {
            if (array_key_exists($key, $validated)) {
                $preferences[$key] = (int) $validated[$key];
            }
        }

        if (array_key_exists('emails', $validated)) {
            $available = array_column($user->getAvailableNotificationEmails(), 'email');
            $preferences['emails'] = array_values(array_intersect($validated['emails'], $available));
        }

        foreach (['task_reminder_days', 'meeting_reminder_hours'] as $key) {
            if (array_key_exists($key, $validated['reminder_settings'] ?? [])) {
                $values = array_values(array_unique(array_map(intval(...), $validated['reminder_settings'][$key])));
                rsort($values);
                $preferences['reminder_settings'][$key] = $values;
            }
        }

        $user->notification_preferences = $preferences;
        $user->save();

        return back()->with('success', __('messages.dashboard.notification_settings_saved'));
    }

    /**
     * Back to the defaults for every type, reminder and digest schedule; the chosen addresses
     * and an active mute stay, since those are not preferences with a default.
     */
    public function resetNotificationPreferences()
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);
        $preferences = $user->notification_preferences;

        $user->notification_preferences = [
            'emails' => $preferences['emails'],
            'muted_until' => $preferences['muted_until'],
        ];
        $user->save();

        return back()->with('success', __('notifications.preferences.reset_done'));
    }

    public function muteNotifications(MuteNotificationsRequest $request)
    {
        $user = User::query()->find(Auth::id()) ?? abort(404);
        $hours = $request->validated('hours');

        $user->muteNotificationsUntil($hours === null ? null : now()->addHours((int) $hours));

        return back()->with('success', $hours === null
            ? __('notifications.preferences.unmuted')
            : __('notifications.preferences.muted_until', ['date' => now()->addHours((int) $hours)->format('Y-m-d H:i')]));
    }

    /**
     * @param  array<string, array{email?: string, push?: bool}>  $types
     * @return array<string, array{email?: string, push?: bool}>
     */
    private function typeOverrides(array $types): array
    {
        $overrides = [];

        foreach ($types as $value => $choice) {
            $type = NotificationType::from($value);
            $override = [];

            if (isset($choice['email']) && $type->lockedEmail() === null && $choice['email'] !== $type->defaultEmail()->value) {
                $override['email'] = $choice['email'];
            }

            if ($type->supportsPush() && isset($choice['push']) && (bool) $choice['push'] !== $type->defaultPush()) {
                $override['push'] = (bool) $choice['push'];
            }

            if ($override !== []) {
                $overrides[$value] = $override;
            }
        }

        return $overrides;
    }

    /**
     * Send a sample digest email to the addresses the user's notifications go to.
     *
     * Sent with sendNow() rather than send(): NotificationDigest is a ShouldQueue
     * mailable, so send() would only enqueue it and report success even when the
     * mail server is rejecting everything — which defeats the point of a test.
     */
    public function sendTestNotificationEmail(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $emails = $user->notificationEmails();

        // Build the sample from a real notification so the item shape cannot drift
        // away from what the digest template expects.
        $notification = new TestPushNotification;

        $sampleItems = [
            $notification->category()->value => [$notification->toDigestItem($user)],
        ];

        try {
            Mail::to($emails)->sendNow(new NotificationDigest($user, $sampleItems));
        } catch (TransportExceptionInterface $e) {
            return $this->jsonError(
                __('notifications.test_email_failed', ['error' => $e->getMessage()]),
                500
            );
        }

        return $this->jsonSuccess(
            message: __('notifications.test_email_sent', ['emails' => implode(', ', $emails)])
        );
    }
}
