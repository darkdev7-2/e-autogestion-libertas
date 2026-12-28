<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class AdminDashboardPeriod
{
    private function __construct(
        public readonly string $mode,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
    ) {}

    public static function fromFilters(array $filters = []): self
    {
        $today = CarbonImmutable::today(config('libertas.timezone_display'));
        $mode = $filters['period'] ?? 'month';

        if ($mode === 'year') {
            $start = $today->setDate((int) $filters['year'], 1, 1);

            return new self($mode, $start, $start->addYear()->subDay()->min($today));
        }

        if ($mode === 'day') {
            $date = CarbonImmutable::parse($filters['date'], $today->timezone);

            return new self($mode, $date, $date);
        }

        if ($mode === 'range') {
            return new self(
                $mode,
                CarbonImmutable::parse($filters['from'], $today->timezone),
                CarbonImmutable::parse($filters['to'], $today->timezone),
            );
        }

        return new self('month', $today->startOfMonth(), $today);
    }

    public function query(): array
    {
        return match ($this->mode) {
            'year' => ['period' => 'year', 'year' => $this->start->year],
            'day' => ['period' => 'day', 'date' => $this->start->toDateString()],
            'range' => ['period' => 'range', 'from' => $this->start->toDateString(), 'to' => $this->end->toDateString()],
            default => [],
        };
    }

    public function chartBuckets(): array
    {
        $end = $this->end->addDay();
        $unit = $this->mode !== 'year' && $this->start->diffInDays($end) <= 31 ? 'day' : 'month';
        if ($this->start->startOfMonth()->addMonths(24) < $end) {
            $unit = 'year';
        }

        $buckets = [];
        for ($start = $this->start; $start < $end; $start = $next) {
            [$next, $format] = match ($unit) {
                'day' => [$start->addDay(), 'D MMM'],
                'month' => [$start->startOfMonth()->addMonth(), 'MMM YY'],
                'year' => [$start->startOfYear()->addYear(), 'YYYY'],
            };
            $next = $next->min($end);
            $buckets[] = [
                'start' => $start->utc(),
                'end' => $next->utc(),
                'label' => $start->locale(app()->getLocale())->isoFormat($format),
            ];
        }

        return $buckets;
    }
}
