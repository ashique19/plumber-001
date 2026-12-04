<div
    class="payments-dues min-w-0 max-w-full overflow-x-hidden pb-24 lg:pb-8"
    x-data="{
        scrollStatementMobile() {
            if (! window.matchMedia('(max-width: 1023px)').matches) return;
            this.$nextTick(() => document.getElementById('payments-dues-statement')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
        scrollRecordSection() {
            this.$nextTick(() => document.getElementById('payments-dues-record')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
    }"
    x-on:payments-dues-scroll-statement.window="scrollStatementMobile()"
    x-on:payments-dues-scroll-record.window="scrollRecordSection()"
>
    @vite(['resources/css/hub-document-table.css', 'resources/css/payments-dues-hub.css'])

    <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="app-page-title">{{ __('payments.title') }}</h1>
            <p class="app-page-lead">{{ __('payments.subtitle') }}</p>
        </div>
        <div class="w-full min-w-0 sm:max-w-sm">
            <x-app.stat-card
                :label="__('payments.total_outstanding')"
                :value="number_format($totalOutstanding, 2).' '.__('dashboard.sar')"
                icon="chart"
            />
        </div>
    </header>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="app-card p-4" aria-label="{{ __('payments.outstanding_customers') }}">
            <h2 class="text-sm font-semibold">{{ __('payments.outstanding_customers') }}</h2>
            <p class="mt-1 text-xs text-[var(--app-muted)]">{{ __('payments.outstanding_hint') }}</p>

            @if ($customers->total() === 0)
                <p class="mt-4 text-sm text-[var(--app-muted)]" data-testid="dues-customer-empty">{{ __('payments.no_outstanding') }}</p>
            @else
                <ul class="mt-4 space-y-2 sm:hidden" data-testid="dues-customer-cards">
                    @foreach ($customers as $row)
                        @php($selected = $customerKey === $row['key'])
                        <li
                            wire:key="cust-card-{{ $row['key'] }}"
                            role="button"
                            tabindex="0"
                            wire:click="selectCustomer('{{ $row['key'] }}')"
                            @class([
                                'payments-dues-customer-row rounded-xl border border-[var(--app-border)] p-3',
                                'payments-dues-customer-row--selected' => $selected,
                            ])
                            aria-selected="{{ $selected ? 'true' : 'false' }}"
                            data-testid="dues-customer-card"
                        >
                            <p class="payments-dues-customer-row__name font-medium">{{ $row['name'] }}</p>
                            <dl class="payments-dues-invoice-balance mt-2 text-xs">
                                <dt>{{ __('payments.due_now') }}</dt>
                                <dd><x-payments.dues-amount :amount="$row['principal_outstanding']" /></dd>
                                <dt>{{ __('payments.retention_due') }}</dt>
                                <dd><x-payments.dues-amount :amount="$row['retention_outstanding']" class="text-amber-800" /></dd>
                            </dl>
                        </li>
                    @endforeach
                </ul>
                <div class="-mx-4 mt-4 hidden overflow-x-auto overscroll-x-contain px-4 sm:block" data-testid="dues-customer-table">
                    <table class="w-full min-w-[28rem] text-left text-sm">
                        <thead>
                            <tr class="border-b border-[var(--app-border)] text-xs text-[var(--app-muted)]">
                                <th class="pb-2 pe-2 font-medium">{{ __('payments.customer') }}</th>
                                <th class="pb-2 px-2 text-end font-medium">{{ __('payments.due_now') }}</th>
                                <th class="pb-2 ps-2 text-end font-medium">{{ __('payments.retention_due') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($customers as $row)
                                @php($selected = $customerKey === $row['key'])
                                <tr
                                    wire:key="cust-{{ $row['key'] }}"
                                    wire:click="selectCustomer('{{ $row['key'] }}')"
                                    @class([
                                        'payments-dues-customer-row border-b border-[var(--app-border)]',
                                        'payments-dues-customer-row--selected' => $selected,
                                    ])
                                    aria-selected="{{ $selected ? 'true' : 'false' }}"
                                    data-testid="dues-customer-row"
                                >
                                    <td class="py-2.5 pe-2">
                                        <p class="payments-dues-customer-row__name font-medium">{{ $row['name'] }}</p>
                                        <p class="text-xs text-[var(--app-muted)]">
                                            {{ $row['invoice_count'] }} {{ __('payments.invoices') }}
                                            @if ($row['phone'])
                                                · {{ $row['phone'] }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="py-2.5 px-2 text-end">
                                        <x-payments.dues-amount :amount="$row['principal_outstanding']" class="text-sm" />
                                    </td>
                                    <td class="py-2.5 ps-2 text-end">
                                        <x-payments.dues-amount :amount="$row['retention_outstanding']" class="text-sm text-amber-800" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-admin.hub-pager :paginator="$customers" />
            @endif
        </section>

        <section id="payments-dues-statement" class="app-card p-4 scroll-mt-4" aria-label="{{ __('payments.statement') }}">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold">{{ __('payments.statement') }}</h2>
                @if ($statement)
                    <button type="button" class="tap-action-muted min-h-9 px-3 text-xs" wire:click="clearCustomer">
                        {{ __('payments.clear_statement') }}
                    </button>
                @endif
            </div>

            @if (! $statement)
                <p class="mt-4 text-sm text-[var(--app-muted)]">{{ __('payments.statement_hint') }}</p>
            @else
                <div class="mt-3 rounded-lg border border-[var(--app-border)] bg-[var(--app-surface-muted)]/40 p-3 text-sm">
                    <p class="font-semibold">{{ $statement['customer']['name'] }}</p>
                    @if ($statement['customer']['phone'])
                        <p class="text-xs text-[var(--app-muted)]">{{ $statement['customer']['phone'] }}</p>
                    @endif
                </div>

                <h3 class="mt-4 text-xs font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('payments.open_invoices') }}</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($statement['invoices'] as $row)
                        <li class="rounded-lg border border-[var(--app-border)] p-3" wire:key="stmt-inv-{{ $row['invoice']->id }}" data-testid="payments-statement-invoice">
                            <div class="payments-dues-statement-invoice">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium">{{ $row['document_number'] }}</span>
                                        <span class="rounded-full bg-[var(--app-surface-muted)] px-2 py-0.5 text-xs font-medium">
                                            {{ $row['status']->label() }}
                                        </span>
                                    </div>
                                    <dl class="payments-dues-invoice-balance">
                                        <dt>{{ __('payments.due_now') }}</dt>
                                        <dd><x-payments.dues-amount :amount="$row['principal_outstanding']" /></dd>
                                        <dt>{{ __('payments.retention_due') }}</dt>
                                        <dd><x-payments.dues-amount :amount="$row['retention_outstanding']" class="text-amber-800" /></dd>
                                    </dl>
                                </div>
                                <div class="payments-dues-statement-invoice__actions">
                                    <x-hub.invoice-row-actions
                                        :invoice-id="$row['invoice']->id"
                                        :actions="$row['actions']"
                                        :more="$row['more']"
                                        :view-url="$row['view_url']"
                                        :download-url="$row['print_urls']['download']"
                                        :print-url="$row['print_urls']['print']"
                                        :print-a4-url="$row['print_urls']['a4'] ?? null"
                                        :print-cash-url="$row['print_urls']['cash'] ?? null"
                                        :print-layout="$row['print_urls']['layout'] ?? 'a4'"
                                        :print-back-url="$row['print_urls']['fallback_back'] ?? route('admin.payments.dues')"
                                        :record-payment-on-page="$canRecord"
                                    />
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($statement['payments'] !== [])
                    <h3 class="mt-4 text-xs font-semibold uppercase tracking-wide text-[var(--app-muted)]">{{ __('payments.payment_history') }}</h3>
                    <ul class="mt-2 space-y-1 text-xs">
                        @foreach ($statement['payments'] as $p)
                            <li class="flex flex-wrap justify-between gap-2 border-t border-[var(--app-border)] pt-2 first:border-t-0 first:pt-0">
                                <span>
                                    {{ $p['document_number'] }}
                                    · {{ $p['method']->label() }}
                                    @if ($p['for_retention'])
                                        <span class="text-amber-800">({{ __('payments.retention_payment') }})</span>
                                    @endif
                                </span>
                                <span class="inline-flex flex-wrap items-center justify-end gap-1">
                                    <x-payments.dues-amount :amount="$p['amount']" class="text-xs" />
                                    <span class="text-[var(--app-muted)]">· {{ $p['paid_on']?->format('Y-m-d') }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </section>
    </div>

    @if ($canRecord)
        <section id="payments-dues-record" class="app-card mt-4 scroll-mt-4 p-4" aria-label="{{ __('payments.record_payment') }}">
            <h2 class="text-sm font-semibold">{{ __('payments.record_payment') }}</h2>
            <p class="mt-1 text-xs text-[var(--app-muted)]">{{ __('payments.record_hint') }}</p>

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <div>
                    <x-field.input
                        type="search"
                        :label="__('payments.invoice_search')"
                        name="invoiceSearch"
                        wire:model.live.debounce.300ms="invoiceSearch"
                    />
                    <ul class="mt-2 max-h-64 space-y-1 overflow-y-auto text-sm">
                        @foreach ($invoicePicklist as $inv)
                            <li>
                                <button
                                    type="button"
                                    wire:click="selectInvoice({{ $inv['id'] }})"
                                    @class([
                                        'w-full rounded-lg border px-3 py-2 text-left',
                                        'border-[var(--app-accent)] bg-[var(--app-surface-muted)]' => $selectedInvoiceId === $inv['id'],
                                        'border-[var(--app-border)]' => $selectedInvoiceId !== $inv['id'],
                                    ])
                                >
                                    <span class="font-medium">{{ $inv['document_number'] }}</span>
                                    <span class="ms-2 text-xs text-[var(--app-muted)]">{{ $inv['status']->label() }}</span>
                                    <span class="mt-1 block text-xs">
                                        {{ __('payments.due_now') }}
                                        <x-payments.dues-amount :amount="$inv['principal_outstanding']" class="text-xs" />
                                        @if ($inv['retention_outstanding'] > 0)
                                            · {{ __('payments.retention_due') }}
                                            <x-payments.dues-amount :amount="$inv['retention_outstanding']" class="text-xs text-amber-800" />
                                        @endif
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <x-admin.hub-pager :paginator="$invoicePicklist" />
                </div>

                <form
                    wire:submit="recordPayment"
                    class="rounded-xl border border-[var(--app-border)] bg-[var(--app-surface)] p-4 shadow-sm"
                    x-data="{
                        principalDue: {{ (float) ($selectedBalance['principal_outstanding'] ?? 0) }},
                        retentionDue: {{ (float) ($selectedBalance['retention_outstanding'] ?? 0) }},
                        forRetention: $wire.entangle('forRetention'),
                        amount: $wire.entangle('paymentAmount'),
                        get activeDue() {
                            return this.forRetention ? this.retentionDue : this.principalDue;
                        },
                        get entered() {
                            const n = parseFloat(String(this.amount ?? '').replace(/,/g, ''));
                            return Number.isFinite(n) && n > 0 ? n : 0;
                        },
                        get remaining() {
                            return Math.max(0, this.activeDue - this.entered);
                        },
                        fmt(v) {
                            return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        },
                    }"
                    x-effect="principalDue = {{ (float) ($selectedBalance['principal_outstanding'] ?? 0) }}; retentionDue = {{ (float) ($selectedBalance['retention_outstanding'] ?? 0) }};"
                >
                    <div class="grid gap-4 md:grid-cols-2">
                        @if ($selectedBalance)
                            <div class="col-span-full grid grid-cols-3 gap-2 rounded-xl border border-[var(--app-border)] bg-[var(--app-surface-muted)]/60 p-3 text-xs" data-testid="payments-dues-live-summary">
                                <div>
                                    <div class="text-[var(--app-muted)]">{{ __('payments.due_now') }}</div>
                                    <div class="mt-0.5 text-sm font-semibold tabular-nums" x-text="fmt(activeDue) + ' SAR'">
                                        {{ number_format((float) $selectedBalance['principal_outstanding'], 2) }} SAR
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[var(--app-muted)]">{{ __('payments.amount') }}</div>
                                    <div class="mt-0.5 text-sm font-semibold tabular-nums text-[var(--app-accent)]" x-text="fmt(entered) + ' SAR'">0.00 SAR</div>
                                </div>
                                <div>
                                    <div class="text-[var(--app-muted)]">Remaining Due</div>
                                    <div
                                        class="mt-0.5 text-sm font-bold tabular-nums"
                                        :class="remaining <= 0.005 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400'"
                                        x-text="fmt(remaining) + ' SAR'"
                                    >
                                        {{ number_format((float) $selectedBalance['principal_outstanding'], 2) }} SAR
                                    </div>
                                </div>
                                @if ($selectedBalance['retention_outstanding'] > 0)
                                    <div class="col-span-full border-t border-[var(--app-border)] pt-2 text-[var(--app-muted)]">
                                        {{ __('payments.retention_due') }}:
                                        <span class="font-semibold text-amber-800 dark:text-amber-400 tabular-nums">{{ number_format((float) $selectedBalance['retention_outstanding'], 2) }} SAR</span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <x-field.input type="date" :label="__('payments.paid_on')" name="paidOn" wire:model="paidOn" />

                        <div class="space-y-1">
                            <x-field.input
                                type="text"
                                inputmode="decimal"
                                placeholder="0.00"
                                :label="__('payments.amount')"
                                name="paymentAmount"
                                wire:model="paymentAmount"
                                :live-validate="false"
                            />
                            @if ($selectedBalance)
                                <div class="flex justify-end">
                                    <button
                                        type="button"
                                        class="text-xs font-medium text-[var(--app-accent)] hover:underline"
                                        x-on:click="amount = activeDue > 0 ? String(Number(activeDue.toFixed(2))) : ''"
                                    >
                                        Fill full due
                                    </button>
                                </div>
                            @endif
                        </div>

                        <x-field.select :label="__('payments.method.label')" name="paymentMethod" wire:model="paymentMethod">
                            <option value="cash">{{ __('payments.method.cash') }}</option>
                            <option value="bank">{{ __('payments.method.bank') }}</option>
                            <option value="card">{{ __('payments.method.card') }}</option>
                        </x-field.select>
                        <x-field.input :label="__('payments.reference')" name="paymentReference" wire:model="paymentReference" />
                        <label class="col-span-full flex min-h-11 items-center gap-2 text-sm">
                            <input type="checkbox" class="rounded border-[var(--app-border)]" wire:model="forRetention" />
                            {{ __('payments.apply_to_retention') }}
                        </label>
                        <div class="col-span-full pt-1">
                            <button type="submit" class="tap-action-primary min-h-11 w-full px-4 text-sm font-semibold" @disabled(! $selectedInvoiceId)>
                                {{ __('payments.save_payment') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif
</div>