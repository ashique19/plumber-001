<?php

namespace App\Support\Hub;

use App\Models\Quotation;
use Illuminate\Database\Eloquent\Builder;

final class HubQuotationLifecycleTab
{
    public const ALL = 'all';

    public const OPEN = 'open';

    public const CONVERTED = 'converted';

    public const EXPIRED = 'expired';

    /**
     * @return list<string>
     */
    public static function allowed(): array
    {
        return [self::ALL, self::OPEN, self::CONVERTED, self::EXPIRED];
    }

    public static function normalize(string $tab): string
    {
        return in_array($tab, self::allowed(), true) ? $tab : self::ALL;
    }

    public static function applyScope(Builder $query, string $tab): void
    {
        $tab = self::normalize($tab);

        match ($tab) {
            self::OPEN => $query
                ->whereNull('converted_invoice_id')
                ->whereDate('validity_until', '>=', now('Asia/Riyadh')->toDateString()),
            self::CONVERTED => $query->whereNotNull('converted_invoice_id'),
            self::EXPIRED => $query
                ->whereNull('converted_invoice_id')
                ->whereDate('validity_until', '<', now('Asia/Riyadh')->toDateString()),
            default => null,
        };
    }

    public static function countOpen(): int
    {
        return (int) Quotation::query()
            ->whereNull('converted_invoice_id')
            ->whereDate('validity_until', '>=', now('Asia/Riyadh')->toDateString())
            ->count();
    }

    public static function statusKey(Quotation $quotation): string
    {
        if ($quotation->converted_invoice_id !== null) {
            return self::CONVERTED;
        }

        if ($quotation->validity_until !== null && $quotation->validity_until->format('Y-m-d') < now('Asia/Riyadh')->toDateString()) {
            return self::EXPIRED;
        }

        return 'draft';
    }

    public static function statusLabel(Quotation $quotation): string
    {
        return match (self::statusKey($quotation)) {
            self::CONVERTED => __('quotations.status_converted'),
            self::EXPIRED => __('quotations.status_expired'),
            default => __('quotations.status_draft'),
        };
    }

    public static function statusPillVariant(Quotation $quotation): string
    {
        return match (self::statusKey($quotation)) {
            self::CONVERTED => 'paid',
            self::EXPIRED => 'cancelled',
            default => 'muted',
        };
    }
}
