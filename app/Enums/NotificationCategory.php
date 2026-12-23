<?php

namespace App\Enums;

/**
 * Notification categories used for organizing and filtering notifications.
 * Each category maps to a model icon key for frontend display consistency.
 *
 * @typescript
 */
enum NotificationCategory: string
{
    case Comment = 'comment';
    case Task = 'task';
    case Reservation = 'reservation';
    case Meeting = 'meeting';
    case Registration = 'registration';
    case User = 'user';
    case Duty = 'duty';
    case System = 'system';

    /**
     * Get the ModelEnum key for icon mapping on frontend.
     */
    public function modelEnumKey(): string
    {
        return match ($this) {
            self::Comment => 'COMMENT',
            self::Task => 'TASK',
            self::Reservation => 'RESERVATION',
            self::Meeting => 'MEETING',
            self::Registration => 'FORM',
            self::User => 'USER',
            self::Duty => 'DUTY',
            self::System => 'TENANT', // Using tenant icon for system-wide notifications
        };
    }

    /**
     * The categorical colour token (`cat-1`…`cat-8`, or `neutral`) marking this category.
     *
     * The colour family of the record it is about (`FAMILY` in resources/js/Constants/entityTypes.ts);
     * small marks only, always beside a label, never status colours.
     */
    public function color(): string
    {
        return match ($this) {
            self::Comment, self::Registration => 'cat-1',
            self::Reservation => 'cat-2',
            self::Meeting => 'cat-3',
            self::Duty, self::User => 'cat-4',
            self::Task => 'cat-6',
            self::System => 'neutral',
        };
    }

    /**
     * Light-mode hex of color() for email, which cannot read CSS variables. Mirrors
     * `familyColor()` in resources/js/Constants/entityTypes.ts and `--status-neutral`.
     */
    public function colorHex(): string
    {
        return match ($this->color()) {
            'cat-1' => '#207170',
            'cat-2' => '#2b6d83',
            'cat-3' => '#4f638e',
            'cat-4' => '#6b5988',
            'cat-6' => '#89553c',
            default => '#58554f',
        };
    }

    /**
     * Get the translation key for this category.
     */
    public function labelKey(): string
    {
        return 'notifications.categories.'.$this->value;
    }

    /**
     * Get all categories as options for settings.
     *
     * @return array<string, array{value: string, modelEnumKey: string, color: string}>
     */
    public static function toOptions(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = [
                'value' => $case->value,
                'modelEnumKey' => $case->modelEnumKey(),
                'color' => $case->color(),
            ];
        }

        return $options;
    }
}
