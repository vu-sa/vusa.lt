<?php

use App\Http\Middleware\ConvertOffsetDatesToAppTimezone;
use Illuminate\Http\Request;

function sentDate(mixed $value, string $uri = '/mano/meetings'): mixed
{
    $request = Request::create($uri, 'POST', ['meeting' => ['start_time' => $value]]);

    return (new ConvertOffsetDatesToAppTimezone)->handle($request, fn (Request $request) => $request->input('meeting.start_time'));
}

test('a time with an offset becomes the Vilnius hour', function (string $sent, string $expected): void {
    expect(sentDate($sent))->toBe($expected);
})->with([
    'summer' => ['2026-07-01T15:00:00Z', '2026-07-01 18:00:00'],
    'winter, from JavaScript' => ['2026-12-01T16:00:00.000Z', '2026-12-01 18:00:00'],
    'another offset' => ['2026-07-01T16:00+01:00', '2026-07-01 18:00:00'],
    'already Vilnius' => ['2026-07-01T18:00:00+03:00', '2026-07-01 18:00:00'],
    'past midnight' => ['2026-11-30T22:30:00Z', '2026-12-01 00:30:00'],
    'before the clocks go forward' => ['2027-03-28T00:59:00Z', '2027-03-28 02:59:00'],
    'after the clocks go forward' => ['2027-03-28T01:00:00Z', '2027-03-28 04:00:00'],
    'after the clocks go back' => ['2026-10-25T02:00:00Z', '2026-10-25 04:00:00'],
]);

test('everything else stays as sent', function (mixed $sent): void {
    expect(sentDate($sent))->toBe($sent);
})->with([
    'wall clock' => '2026-07-01 18:00:00',
    'wall clock with T' => '2026-07-01T18:00:00',
    'day' => '2026-07-01',
    'timestamp' => 1782921600000,
    'text around it' => 'Nuo 2026-07-01T15:00:00Z',
    'impossible day' => '2026-02-31T15:00:00Z',
    'impossible hour' => '2026-07-01T45:00:00Z',
    'missing' => null,
]);

test('an editor recovery draft stays as sent', function (): void {
    expect(sentDate('2026-07-01T15:00:00Z', '/api/v1/admin/content-editor/news/drafts/1'))->toBe('2026-07-01T15:00:00Z');
});
