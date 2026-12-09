<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * The analytics date range (FR-70), whole days in the app timezone.
 *
 * Built from the query string like the other filter objects: an unknown
 * preset or a malformed date falls back to the last 30 days instead of
 * failing, so a stale bookmark still opens the dashboard.
 */
final readonly class DateRange
{
    public const PRESETS = ['7d' => 7, '30d' => 30, '90d' => 90];

    public const DEFAULT_PRESET = '30d';

    /** The longest custom range, so one request can't aggregate years. */
    public const MAX_DAYS = 366;

    public function __construct(
        /** Start of the first day. */
        public CarbonImmutable $from,
        /** End of the last day. */
        public CarbonImmutable $to,
        /** '7d', '30d', '90d', 'month' or 'custom'. */
        public string $preset,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input, ?CarbonImmutable $today = null): self
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $preset = is_string($input['range'] ?? null) ? $input['range'] : self::DEFAULT_PRESET;

        if ($preset === 'month') {
            return new self($today->startOfMonth(), $today->endOfDay(), 'month');
        }

        if ($preset === 'custom') {
            $from = self::date($input['from'] ?? null);
            $to = self::date($input['to'] ?? null);

            if ($from !== null && $to !== null && $from <= $to && $to <= $today) {
                $from = $from->max($to->subDays(self::MAX_DAYS - 1));

                return new self($from, $to->endOfDay(), 'custom');
            }
        }

        $days = self::PRESETS[$preset] ?? self::PRESETS[self::DEFAULT_PRESET];

        return new self(
            $today->subDays($days - 1),
            $today->endOfDay(),
            array_key_exists($preset, self::PRESETS) ? $preset : self::DEFAULT_PRESET,
        );
    }

    /**
     * Every day in the range, as Y-m-d, for filling days with no data.
     *
     * @return list<string>
     */
    public function days(): array
    {
        return array_map(
            fn ($day) => $day->format('Y-m-d'),
            iterator_to_array(CarbonPeriod::create($this->from, '1 day', $this->to->startOfDay()), false),
        );
    }

    /**
     * The applied range, in query-string form, for the filter bar.
     *
     * @return array{range: string, from: string, to: string}
     */
    public function toArray(): array
    {
        return [
            'range' => $this->preset,
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
        ];
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        // createFromFormat rolls 2026-02-31 over to March; refuse it instead.
        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
