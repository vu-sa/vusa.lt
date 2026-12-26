<?php

use App\Services\AcademicCalendarService;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->calendar = new AcademicCalendarService;
});

describe('easterSunday', function (): void {
    test('calculates known Easter dates', function (int $year, string $expected): void {
        expect(AcademicCalendarService::easterSunday($year)->toDateString())->toBe($expected);
    })->with([
        [2024, '2024-03-31'],
        [2025, '2025-04-20'],
        [2026, '2026-04-05'],
        [2027, '2027-03-28'],
    ]);
});

describe('isVacationDate', function (): void {
    test('recognizes vacation days', function (string $date): void {
        expect($this->calendar->isVacationDate(CarbonImmutable::parse($date)))->toBeTrue();
    })->with([
        '2025-07-15', // summer
        '2025-08-31', // last day of summer vacation
        '2025-12-27', // winter
        '2026-01-01', // last day of winter vacation, previous year's period
        '2026-02-01', // late January vacation
        '2026-04-06', // Easter Monday (Easter 2026: April 5)
    ]);

    test('recognizes working days', function (string $date): void {
        expect($this->calendar->isVacationDate(CarbonImmutable::parse($date)))->toBeFalse();
    })->with([
        '2025-10-15', // plain autumn day
        '2025-09-01', // day after summer vacation ends
        '2025-12-23', // day before winter vacation starts
        '2026-02-05', // day after late January vacation ends
    ]);
});

describe('effectiveDaysBetween', function (): void {
    test('ignores the time of day across vacations, leap years and clock changes', function (string $from, string $to, int $days): void {
        $start = CarbonImmutable::parse($from)->setTime(23, 59, 59);
        $end = CarbonImmutable::parse($to)->setTime(8, 30);

        expect($this->calendar->effectiveDaysBetween($start, $end))->toBe($days);
    })->with([
        'leap day' => ['2024-02-01', '2024-03-15', 39],
        'clocks forward and Easter' => ['2024-03-20', '2024-04-20', 21],
        'clocks back' => ['2025-10-20', '2025-11-10', 21],
        'winter vacations' => ['2023-12-23', '2024-03-01', 53],
        'summer vacation' => ['2024-06-20', '2024-09-10', 20],
        'several years' => ['2023-12-23', '2026-04-07', 630],
    ]);

    test('counts between dates in different timezones', function (string $timezone, int $days): void {
        $from = CarbonImmutable::parse('2025-12-23', $timezone);
        $to = CarbonImmutable::parse('2026-02-05', 'Europe/Vilnius');

        expect($this->calendar->effectiveDaysBetween($from, $to))->toBe($days);
    })->with([['UTC', 24], ['America/New_York', 24], ['Europe/Vilnius', 25]]);

    test('equals the calendar difference outside vacations', function (): void {
        $days = $this->calendar->effectiveDaysBetween(
            CarbonImmutable::parse('2025-10-01'),
            CarbonImmutable::parse('2025-10-31'),
        );

        expect($days)->toBe(30);
    });

    test('excludes a fully contained vacation period', function (): void {
        // July 1 - August 31 (62 days) sits entirely inside this range.
        $days = $this->calendar->effectiveDaysBetween(
            CarbonImmutable::parse('2025-06-01'),
            CarbonImmutable::parse('2025-09-30'),
        );

        expect($days)->toBe(121 - 62);
    });

    test('returns zero when the whole range is vacation', function (): void {
        $days = $this->calendar->effectiveDaysBetween(
            CarbonImmutable::parse('2025-07-05'),
            CarbonImmutable::parse('2025-08-20'),
        );

        expect($days)->toBe(0);
    });

    test('subtracts only the overlapping part of a vacation', function (): void {
        // June 25 -> July 10: 15 calendar days, of which July 1-9 (9 days) are vacation.
        $days = $this->calendar->effectiveDaysBetween(
            CarbonImmutable::parse('2025-06-25'),
            CarbonImmutable::parse('2025-07-10'),
        );

        expect($days)->toBe(6);
    });

    test('is order-insensitive and never negative', function (): void {
        $forwards = $this->calendar->effectiveDaysBetween(
            CarbonImmutable::parse('2025-06-01'),
            CarbonImmutable::parse('2025-09-30'),
        );

        $backwards = $this->calendar->effectiveDaysBetween(
            CarbonImmutable::parse('2025-09-30'),
            CarbonImmutable::parse('2025-06-01'),
        );

        expect($backwards)->toBe($forwards)->toBeGreaterThan(0);
    });

    test('subtracts winter and late-January vacations accurately across a year boundary', function (): void {
        // 90 calendar days minus winter (Dec 24 - Jan 1 = 9 days) and late Jan (Jan 26 - Feb 4 = 10 days).
        $days = $this->calendar->effectiveDaysBetween(
            CarbonImmutable::parse('2025-12-01'),
            CarbonImmutable::parse('2026-03-01'),
        );

        expect($days)->toBe(71);
    });
});

describe('addEffectiveDays', function (): void {
    test('skips over a vacation period', function (): void {
        // 7 effective days from June 28: June 29, 30 count, July is vacation,
        // so the remaining 5 days land in September.
        $due = $this->calendar->addEffectiveDays(CarbonImmutable::parse('2025-06-28'), 7);

        expect($due->toDateString())->toBe('2025-09-05');
    });

    test('adds plain days outside vacations', function (): void {
        $due = $this->calendar->addEffectiveDays(CarbonImmutable::parse('2025-10-01'), 7);

        expect($due->toDateString())->toBe('2025-10-08');
    });

    test('never returns a vacation day', function (): void {
        $due = $this->calendar->addEffectiveDays(CarbonImmutable::parse('2025-12-20'), 5);

        expect($this->calendar->isVacationDate($due))->toBeFalse();
    });
});
