<?php

namespace App\Services\Vat;

use App\Models\BusinessExpense;
use App\Models\Purchase;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final class VatInputAggregator
{
    /**
     * Aggregate deductible purchases and business expenses for a period key (e.g. "2026-Q1" or "2026-03")
     * or explicit date range into ZATCA Form-1 input VAT boxes.
     *
     * @return array{
     *     box7_amount: float,
     *     box10_amount: float,
     *     box11_amount: float,
     *     box7_vat_amount: float,
     *     purchases_count: int,
     *     expenses_count: int,
     *     period_start: string,
     *     period_end: string,
     * }
     */
    public function aggregateForPeriodKey(string $periodKey, ?string $periodStart = null, ?string $periodEnd = null): array
    {
        if (is_string($periodStart) && $periodStart !== '' && is_string($periodEnd) && $periodEnd !== '') {
            return $this->aggregate(
                Carbon::parse($periodStart)->startOfDay(),
                Carbon::parse($periodEnd)->endOfDay(),
            );
        }

        [$start, $end] = self::resolvePeriodBounds($periodKey);

        return $this->aggregate($start, $end);
    }

    /**
     * @return array{
     *     box7_amount: float,
     *     box10_amount: float,
     *     box11_amount: float,
     *     box7_vat_amount: float,
     *     purchases_count: int,
     *     expenses_count: int,
     *     period_start: string,
     *     period_end: string,
     * }
     */
    public function aggregate(CarbonInterface $periodStart, CarbonInterface $periodEnd): array
    {
        $box7 = 0.0;
        $box10 = 0.0;
        $box11 = 0.0;
        $box7Vat = 0.0;

        $purchases = Purchase::query()
            ->with('lines')
            ->where('is_vat_deductible', true)
            ->whereBetween('purchased_at', [
                $periodStart->copy()->startOfDay(),
                $periodEnd->copy()->endOfDay(),
            ])
            ->get();

        foreach ($purchases as $purchase) {
            $category = (string) ($purchase->vat_category ?: 'standard');
            $netAmount = (float) $purchase->lines->sum(
                fn ($line): float => (float) $line->quantity * (float) $line->unit_cost_ex_vat
            );

            match ($category) {
                'standard' => (function () use (&$box7, &$box7Vat, $netAmount, $purchase): void {
                    $box7 += $netAmount;
                    $box7Vat += (float) $purchase->vat_amount;
                })(),
                'zero' => $box10 += $netAmount,
                'exempt' => $box11 += $netAmount,
                default => null,
            };
        }

        $expenses = BusinessExpense::query()
            ->where('is_vat_deductible', true)
            ->whereBetween('spent_on', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->get();

        foreach ($expenses as $expense) {
            $category = (string) ($expense->vat_category ?: 'standard');
            $netAmount = (float) $expense->amount_ex_vat;

            match ($category) {
                'standard' => (function () use (&$box7, &$box7Vat, $netAmount, $expense): void {
                    $box7 += $netAmount;
                    $box7Vat += (float) $expense->vat_amount;
                })(),
                'zero' => $box10 += $netAmount,
                'exempt' => $box11 += $netAmount,
                default => null,
            };
        }

        return [
            'box7_amount' => round($box7, 2),
            'box10_amount' => round($box10, 2),
            'box11_amount' => round($box11, 2),
            'box7_vat_amount' => round($box7Vat, 2),
            'purchases_count' => $purchases->count(),
            'expenses_count' => $expenses->count(),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePeriodBounds(string $periodKey): array
    {
        if (preg_match('/^(\d{4})-Q([1-4])$/', $periodKey, $matches) === 1) {
            $year = (int) $matches[1];
            $quarter = (int) $matches[2];
            $startMonth = (($quarter - 1) * 3) + 1;
            $start = Carbon::create($year, $startMonth, 1)->startOfDay();
            $end = $start->copy()->addMonths(2)->endOfMonth()->endOfDay();

            return [$start, $end];
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', $periodKey, $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            if ($month >= 1 && $month <= 12) {
                $start = Carbon::create($year, $month, 1)->startOfDay();
                $end = $start->copy()->endOfMonth()->endOfDay();

                return [$start, $end];
            }
        }

        throw new InvalidArgumentException("Unsupported VAT return period key: {$periodKey}");
    }
}
