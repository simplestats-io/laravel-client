<?php

use SimpleStatsIo\LaravelClient\Enums\SubscriptionInterval;

it('maps a billing cycle to its interval', function (?string $unit, int $count, ?SubscriptionInterval $expected) {
    expect(SubscriptionInterval::fromBillingCycle($unit, $count))->toBe($expected);
})->with([
    'one month' => ['month', 1, SubscriptionInterval::Month],
    'three months, plural' => ['months', 3, SubscriptionInterval::Quarter],
    'twelve months' => ['month', 12, SubscriptionInterval::Year],
    'one year' => ['Year', 1, SubscriptionInterval::Year],
    'six months' => ['month', 6, null],
    'two years' => ['year', 2, null],
    'one week' => ['week', 1, null],
    'no unit' => [null, 1, null],
]);
