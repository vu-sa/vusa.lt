<?php

/**
 * Dutiable integrity convention tests
 *
 * Delete dutiable rows through the model layer
 * (`$user->dutiables()->get()->each->delete()`, see `ForceDeleteRecord`).
 * `detach()` on the `->using(Dutiable::class)` relations does fire model events,
 * but a relation declared without `->using()` would delete raw rows and skip
 * `DutiableChanged` and the ex-officio cascade, so this test keeps every
 * `duties()->detach()` / `users()->detach()` call on the model path (with
 * `Reservation` and `Task` exempt) and also guards against
 * `duties()->attach()` and `attachAudited('users' | 'duties')` (with
 * `ReservationController` exempt).
 *
 * @see https://github.com/JustasKav/vusa.lt/issues/623
 */

use Tests\Fixtures\AppSource;

/**
 * Files still allowed to call detach() on a `duties`/`users` relation. Each entry
 * needs a justification.
 *
 * @var array<int, string>
 */
const DETACH_EXEMPTIONS = [
    // Reservation::users() is a plain belongsToMany over reservation_user, not
    // the dutiables pivot.
    'app/Models/Reservation.php',
    // Task::users() is a plain belongsToMany over task_user, not the dutiables
    // pivot. The detach is required: task_user.task_id is a RESTRICT foreign key.
    'app/Models/Task.php',
];

const DUTIABLE_ATTACH_EXEMPTIONS = [
    // Reservation::users() writes to reservation_user.
    'app/Http/Controllers/Admin/ReservationController.php',
];

const SUPPORT_REQUEST_ROLE_EXEMPTIONS = [
    // Both controllers write support request assignments through their own pivot.
    'app/Http/Controllers/Admin/MySupportRequestController.php',
    'app/Http/Controllers/Admin/SupportRequestController.php',
];

test('app code never detaches through a relation backed by the dutiables pivot', function (): void {
    $offenders = AppSource::matches('/\b(?:duties|users)\s*\(\s*\)\s*->\s*detach\s*\(/', DETACH_EXEMPTIONS);

    expect($offenders)->toBeEmpty("Delete dutiable rows through their models.\n".implode("\n", $offenders));
});

test('app code avoids creating manual duty terms through pivot attaches', function (): void {
    $offenders = AppSource::matches(
        '/\bduties\s*\(\s*\)\s*->\s*attach\s*\(|\battachAudited\s*\(\s*([\'"])(?:users|duties)\1/',
        DUTIABLE_ATTACH_EXEMPTIONS,
    );

    expect($offenders)->toBeEmpty("Use DutyAssignmentService::startTerm() to create manual terms.\n".implode("\n", $offenders));
});

test('secretary assignments are written through their models', function (): void {
    $offenders = AppSource::matches('/\bsecretaries\s*\(\s*\)\s*\??->\s*(?:sync|attach|detach)\s*\(/');

    expect($offenders)->toBeEmpty("Write secretary assignments through InstitutionSecretary.\n".implode("\n", $offenders));
});

test('role assignments use the role or responsibility grant APIs', function (): void {
    $offenders = AppSource::matches(
        '/\broles\s*\(\s*\)\s*\??->\s*(?:sync|attach|detach)\s*\(/',
        SUPPORT_REQUEST_ROLE_EXEMPTIONS,
    );

    expect($offenders)->toBeEmpty("Use assignRole(), removeRole(), syncRoles() or ResponsibilityGrant.\n".implode("\n", $offenders));
});

test('tasks are deleted through their models', function (): void {
    $offenders = AppSource::matches('/\btasks\s*\(\s*\)\s*\??->\s*delete\s*\(/');

    expect($offenders)->toBeEmpty("Delete task models individually so their assignees are detached.\n".implode("\n", $offenders));
});
