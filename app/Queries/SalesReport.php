<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\PaymentType;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Sales report for a date range. Completed sales only. Money is summed in PHP with
 * bcmath (the range is capped at a year), so no database-specific SQL is needed.
 */
final class SalesReport
{
    public const MAX_DAYS = 366;

    public const MAX_LIST_ROWS = 1000;

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {}

    /**
     * Parse the from/to query values. Invalid, reversed or over-long ranges fall back
     * to the default: the 1st of this month through today.
     */
    public static function forRange(?string $from, ?string $to): self
    {
        $today = CarbonImmutable::now()->startOfDay();
        $default = [$today->startOfMonth(), $today];

        $start = self::parseDate($from);
        $end = self::parseDate($to);

        if ($start === null || $end === null || $end->lt($start) || $start->diffInDays($end) > self::MAX_DAYS - 1) {
            [$start, $end] = $default;
        }

        return new self($start, $end);
    }

    public static function parseDate(?string $value): ?CarbonImmutable
    {
        if ($value === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    /**
     * @return array{
     *     summary: array<string, string|int|null>,
     *     payments: Collection<string, array{label: string, count: int, total: string}>,
     *     daily: Collection<int, array{date: CarbonImmutable, count: int, net: string, cost: string, profit: string}>,
     *     sales: Collection<int, array{sale: Sale, cost: string, profit: string}>|null,
     *     list_too_long: bool
     * }
     */
    public function build(): array
    {
        $sales = Sale::query()
            ->completed()
            ->between($this->from, $this->to)
            ->with(['items:id,sale_id,quantity,unit_cost', 'customer:id,name'])
            ->orderBy('sold_at')
            ->orderBy('id')
            ->get();

        $rows = $sales->map(function (Sale $sale): array {
            $cost = '0.00';
            foreach ($sale->items as $item) {
                $cost = bcadd($cost, bcmul((string) $item->unit_cost, (string) $item->quantity, 2), 2);
            }

            return ['sale' => $sale, 'cost' => $cost, 'profit' => bcsub((string) $sale->total, $cost, 2)];
        });

        $gross = $discount = $net = $cost = '0.00';
        foreach ($rows as $row) {
            $gross = bcadd($gross, (string) $row['sale']->subtotal, 2);
            $discount = bcadd($discount, (string) $row['sale']->discount, 2);
            $net = bcadd($net, (string) $row['sale']->total, 2);
            $cost = bcadd($cost, $row['cost'], 2);
        }
        $profit = bcsub($net, $cost, 2);

        $payments = collect(PaymentType::cases())->mapWithKeys(function (PaymentType $type) use ($rows): array {
            $of = $rows->filter(fn (array $r) => $r['sale']->payment_type === $type);

            return [$type->value => [
                'label' => $type->label(),
                'count' => $of->count(),
                'total' => $of->reduce(fn (string $carry, array $r) => bcadd($carry, (string) $r['sale']->total, 2), '0.00'),
            ]];
        });

        $daily = $rows
            ->groupBy(fn (array $r) => $r['sale']->sold_at->format('Y-m-d'))
            ->map(fn (Collection $day, string $date) => [
                'date' => CarbonImmutable::parse($date),
                'count' => $day->count(),
                'net' => $day->reduce(fn (string $c, array $r) => bcadd($c, (string) $r['sale']->total, 2), '0.00'),
                'cost' => $day->reduce(fn (string $c, array $r) => bcadd($c, $r['cost'], 2), '0.00'),
                'profit' => $day->reduce(fn (string $c, array $r) => bcadd($c, $r['profit'], 2), '0.00'),
            ])
            ->values();

        $tooLong = $rows->count() > self::MAX_LIST_ROWS;

        return [
            'summary' => [
                'gross' => $gross,
                'discount' => $discount,
                'net' => $net,
                'cost' => $cost,
                'profit' => $profit,
                'margin' => bccomp($net, '0', 2) === 1 ? round((float) $profit / (float) $net * 100, 2) : null,
                'count' => $rows->count(),
            ],
            'payments' => $payments,
            'daily' => $daily,
            'sales' => $tooLong ? null : $rows->values(),
            'list_too_long' => $tooLong,
        ];
    }
}
