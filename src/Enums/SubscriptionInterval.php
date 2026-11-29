<?php

namespace SimpleStatsIo\LaravelClient\Enums;

enum SubscriptionInterval: string
{
    case Month = 'month';
    case Quarter = 'quarter';
    case Year = 'year';
}
