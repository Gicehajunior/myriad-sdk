<?php

namespace Xfix\Myriad\Services;

class AnalyticsAggregator
{
    public function aggregate(array $platforms, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        // Fetch from each platform's analytics and combine
    }
}