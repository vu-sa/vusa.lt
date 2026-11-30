<?php

namespace App\Enums;

/** @typescript */
enum SurveyStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('surveys.status.draft'),
            self::PendingApproval => __('surveys.status.pending_approval'),
            self::Approved => __('surveys.status.approved'),
            self::Rejected => __('surveys.status.rejected'),
            self::Active => __('surveys.status.active'),
            self::Closed => __('surveys.status.closed'),
        };
    }

    public function tagType(): string
    {
        return match ($this) {
            self::Draft => 'default',
            self::PendingApproval => 'warning',
            self::Approved, self::Active => 'success',
            self::Rejected => 'danger',
            self::Closed => 'info',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
