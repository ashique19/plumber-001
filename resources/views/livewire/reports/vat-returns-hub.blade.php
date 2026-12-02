<div class="admin-hub-page space-y-6 pb-20 lg:pb-8" data-testid="vat-returns-hub">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="app-page-title">VAT Returns (Z-Heart)</h1>
            <p class="app-page-lead">
                Prepare ZATCA Form-1 VAT returns, sync deductible purchases &amp; expenses, and download filing packs.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($selectedPeriodKey !== '')
                <button
                    type="button"
                    wire:click="syncPurchases"
                    wire:loading.attr="disabled"
                    data-testid="vat-sync-purchases-btn"
                    class="tap-action-primary inline-flex items-center gap-2"
                >
                    <span wire:loading.remove wire:target="syncPurchases">Sync Purchases to Z-Heart</span>
                    <span wire:loading wire:target="syncPurchases">Syncing…</span>
                </button>

                <a
                    href="{{ route('admin.vat-returns.pack-pdf', ['periodKey' => $selectedPeriodKey]) }}"
                    data-testid="vat-download-pack-pdf"
                    class="tap-action-muted inline-flex items-center gap-2"
                >
                    Download Pack PDF
                </a>

                <a
                    href="{{ route('admin.vat-returns.sales-register-csv', ['periodKey' => $selectedPeriodKey]) }}"
                    data-testid="vat-download-sales-csv"
                    class="tap-action-muted inline-flex items-center gap-2"
                >
                    Sales Register CSV
                </a>
            @endif
        </div>
    </header>

    @if ($errorMessage)
        <div class="app-card border border-rose-300 bg-rose-50/80 p-4 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200" role="alert" data-testid="vat-return-error">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($syncMessage)
        <div class="app-card border border-emerald-300 bg-emerald-50/80 p-4 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200" role="status" data-testid="vat-return-sync-status">
            {{ $syncMessage }}
        </div>
    @endif

    {{-- Period Selector --}}
    @if ($periods !== [])
        <section class="app-card p-4" aria-label="VAT return periods">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($periods as $period)
                        @php
                            $key = (string) ($period['period_key'] ?? $period['periodKey'] ?? '');
                            $isSelected = $key === $selectedPeriodKey;
                        @endphp
                        @if ($key !== '')
                            <button
                                type="button"
                                wire:key="vat-period-{{ $key }}"
                                wire:click="selectPeriod('{{ $key }}')"
                                class="{{ $isSelected ? 'tap-action-primary' : 'tap-action-muted' }} text-sm"
                            >
                                {{ $period['label'] ?? $key }}
                            </button>
                        @endif
                    @endforeach
                </div>

                @if ($activeReturn)
                    <span class="pos-status-pill uppercase">
                        {{ $activeReturn['status'] ?? 'draft' }}
                    </span>
                @endif
            </div>
        </section>
    @endif

    {{-- 5-Step Z-Heart Progress Tracker --}}
    <section class="app-card p-4" aria-label="Z-Heart VAT filing progress" data-testid="vat-return-progress">
        <h2 class="mb-3 text-sm font-semibold">Z-Heart Filing Progress</h2>
        <ol class="grid gap-3 sm:grid-cols-5">
            @foreach ($steps as $step)
                <li
                    wire:key="vat-step-{{ $step['key'] }}"
                    @class([
                        'rounded-xl border p-3 text-xs transition',
                        'border-emerald-500/50 bg-emerald-50/60 text-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-100' => $step['completed'],
                        'border-[var(--app-accent)] bg-[var(--app-surface-subtle)] font-semibold' => $step['current'],
                        'border-[var(--app-border)] text-[var(--app-muted)]' => ! $step['completed'] && ! $step['current'],
                    ])
                >
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-xs font-bold">
                            {{ $step['completed'] ? '✓' : $step['step'] }}
                        </span>
                        <span>{{ $step['label'] }}</span>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Local Deductible Inputs Preview --}}
    @if ($localInputPreview !== null)
        <section class="app-card p-4" aria-label="Local deductible purchases and expenses" data-testid="vat-local-inputs-preview">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold">Local Deductible Inputs ({{ $localInputPreview['period_start'] }} → {{ $localInputPreview['period_end'] }})</h2>
                <span class="text-xs text-[var(--app-muted)]">
                    {{ $localInputPreview['purchases_count'] }} purchases · {{ $localInputPreview['expenses_count'] }} expenses
                </span>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-lg border border-[var(--app-border)] p-3">
                    <div class="text-xs text-[var(--app-muted)]">Box 7 — Standard (15%)</div>
                    <div class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($localInputPreview['box7_amount'], 2) }} SAR</div>
                </div>
                <div class="rounded-lg border border-[var(--app-border)] p-3">
                    <div class="text-xs text-[var(--app-muted)]">Box 10 — Zero-rated</div>
                    <div class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($localInputPreview['box10_amount'], 2) }} SAR</div>
                </div>
                <div class="rounded-lg border border-[var(--app-border)] p-3">
                    <div class="text-xs text-[var(--app-muted)]">Box 11 — Exempt</div>
                    <div class="mt-1 text-lg font-semibold tabular-nums">{{ number_format($localInputPreview['box11_amount'], 2) }} SAR</div>
                </div>
            </div>
        </section>
    @endif

    {{-- 16-Box ZATCA Form-1 Summary --}}
    <section class="app-card overflow-hidden" aria-label="ZATCA Form-1 16-box summary">
        <div class="border-b border-[var(--app-border)] px-4 py-3">
            <h2 class="text-sm font-semibold">
                ZATCA Form-1 Summary
                @if ($selectedPeriodKey !== '')
                    <span class="ms-2 text-xs font-normal text-[var(--app-muted)]">({{ $selectedPeriodKey }})</span>
                @endif
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm" data-testid="vat-return-form1-table">
                <thead>
                    <tr class="border-b border-[var(--app-border)] bg-[var(--app-surface-subtle)] text-xs uppercase text-[var(--app-muted)]">
                        <th class="px-4 py-2.5 text-start">Box</th>
                        <th class="px-4 py-2.5 text-start">Description</th>
                        <th class="px-4 py-2.5 text-end">Amount (SAR)</th>
                        <th class="px-4 py-2.5 text-end">Adjustment (SAR)</th>
                        <th class="px-4 py-2.5 text-end">VAT Amount (SAR)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--app-border)]">
                    @foreach ($form1Boxes as $row)
                        @php
                            $isTotalRow = in_array($row['box'], [6, 12, 13, 16], true);
                        @endphp
                        <tr wire:key="form1-box-{{ $row['box'] }}" @class(['bg-[var(--app-surface-subtle)]/60 font-semibold' => $isTotalRow])>
                            <td class="px-4 py-2.5 tabular-nums">{{ $row['box'] }}</td>
                            <td class="px-4 py-2.5">{{ $row['label'] }}</td>
                            <td class="px-4 py-2.5 text-end tabular-nums">
                                {{ $row['amount'] !== null ? number_format($row['amount'], 2) : '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-end tabular-nums">
                                {{ $row['adjustment'] !== null ? number_format($row['adjustment'], 2) : '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-end tabular-nums">
                                {{ $row['vat'] !== null ? number_format($row['vat'], 2) : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
