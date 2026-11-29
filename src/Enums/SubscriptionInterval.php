<?php

namespace SimpleStatsIo\LaravelClient\Enums;

enum SubscriptionInterval: string
{
    case Month = 'month';
    case Quarter = 'quarter';
    case Year = 'year';

    public function months(): int
    {
        return match ($this) {
            self::Month => 1,
            self::Quarter => 3,
            self::Year => 12,
        };
    }

    /**
     * Maps a provider's billing cycle (e.g. "month" x 3, "years" x 1) to an interval.
     * Cycles without a matching interval (weekly, every six months, ...) return null,
     * so the payment is tracked as a one-time payment.
     */
    public static function fromBillingCycle(?string $unit, int $count): ?self
    {
        $months = match (rtrim(strtolower((string) $unit), 's')) {
            'month' => $count,
            'year' => $count * 12,
            default => null,
        };

        foreach (self::cases() as $interval) {
            if ($interval->months() === $months) {
                return $interval;
            }
        }

        return null;
    }
}
