<?php

use App\Models\Document;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Support\Commentables;
use App\Support\LiveRecords;
use App\Support\Season;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', fn (User $user, string $id): bool => $user->id === $id);

Broadcast::channel('records.{type}.{id}', function (User $user, string $type, string $id): bool {
    $record = LiveRecords::resolve($type, $id);

    return $record !== null && Gate::forUser($user)->allows('view', $record);
});

Broadcast::channel(LiveRecords::DOCUMENT_DISCOVERY, fn (User $user): bool => $user->can('create', Document::class));

Broadcast::channel('season-tree.{year}', function (User $user, string $year): array|false {
    $now = now();
    $current = app(Season::class)->current($now);

    if (! ctype_digit($year) || $current === null || $current->year !== (int) $year || $current->treeLocked($now)) {
        return false;
    }

    if (($user->ui_preferences['season_tree_alias'] ?? false) === true) {
        return [
            'id' => 'turtle-'.substr(hash_hmac('sha256', "season-tree:{$year}:{$user->id}", (string) config('app.key')), 0, 32),
            'name' => __('season.tree.alias_name'),
            'profile_photo_path' => '/logos/emblems/turtle-santa.svg',
            'alias' => true,
        ];
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
        'profile_photo_path' => $user->profile_photo_path,
    ];
});

/*
 * Presence channel for the private real-time collaborative agenda-item notes.
 *
 * Membership is the single authorization gate for the realtime layer: only users
 * who may "update" the agenda item can join, send/receive whispered Y.js updates,
 * and appear in the live presence list. Returning an array authorizes the member.
 */
Broadcast::channel('agenda-item-notes.{agendaItemId}', function ($user, string $agendaItemId) {
    $agendaItem = AgendaItem::find($agendaItemId);

    if (! $agendaItem || ! Gate::forUser($user)->allows('update', $agendaItem)) {
        return false;
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
        'profile_photo_path' => $user->profile_photo_path,
    ];
});

/*
 * Presence channel for live discussion (comment) updates on a commentable.
 *
 * Membership follows the parent's "view" ability ("see it → discuss it"), so it
 * matches the comment read audience — broader than the notes channel above.
 * {type} is resolved through the Commentables allowlist; arbitrary classes can
 * never be instantiated.
 */
Broadcast::channel('comments.{type}.{id}', function ($user, string $type, string $id) {
    $commentable = Commentables::resolve($type, $id);

    if (! $commentable || ! Gate::forUser($user)->allows('view', $commentable)) {
        return false;
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
        'profile_photo_path' => $user->profile_photo_path,
    ];
});
