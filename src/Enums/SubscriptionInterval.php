<?php

namespace SimpleStatsIo\LaravelClient\Enums;

use SimpleStatsIo\PhpClient\Rules\SubscriptionInterval as SharedSubscriptionInterval;

/**
 * Kept as the package's own type, customers reference it in their TrackingSubscription.
 */
enum SubscriptionInterval: string
{
    case Month = 'month';
    case Quarter = 'quarter';
    case Year = 'year';

    public function months(): int
    {
        return SharedSubscriptionInterval::from($this->value)->months();
    }

    /**
     * Maps a provider's billing cycle (e.g. "month" x 3, "years" x 1) to an interval.
     * Cycles without a matching interval (weekly, every six months, ...) return null,
     * so the payment is tracked as a one-time payment.
     */
    public static function fromBillingCycle(?string $unit, int $count): ?self
    {
        return self::tryFrom((string) SharedSubscriptionInterval::fromBillingCycle($unit, $count)?->value);
    }
}
