<?php

use App\Business\BusinessContext;
use App\Livewire\Invoices\InvoiceHub;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\StaffUser;
use App\Services\Invoicing\InvoiceDuesLedgerService;
use App\Support\Hub\HubInvoiceTableRow;
use App\Support\Invoicing\StandardInvoiceBuyerSnapshotRefresh;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

afterEach(function () {
    Auth::guard('staff')->logout();
    BusinessContext::clear();
});

beforeEach(function () {
    $this->withoutVite();
    (new DemoStaffSeeder)->run();
    $this->tenant = BusinessSetting::singleton();
    $this->owner = StaffUser::query()
        ->where('email', 'owner@example.test')->firstOrFail();
    $this->cashier = StaffUser::query()
        ->where('email', 'cashier@example.test')->firstOrFail();

    BusinessContext::set($this->tenant);
    session()->forget('locale');
    $this->order = seedDemoPaidPosOrder();
});

it('lists issued invoices for owner', function () {
    $invoice = Invoice::query()->firstOrFail();

    Livewire::actingAs($this->owner, 'staff')
        ->test(InvoiceHub::class)
        ->assertSee($invoice->document_number, false);
});

it('groups lifecycle and ZATCA filter chips on one row at large breakpoints', function () {
    Livewire::actingAs($this->owner, 'staff')
        ->test(InvoiceHub::class)
        ->assertSeeHtml('data-testid="hub-invoice-filter-chips"')
        ->assertSeeHtml('data-testid="hub-invoice-lifecycle-tabs"')
        ->assertSeeHtml('data-testid="hub-invoice-zatca-tabs"')
        ->assertSeeHtml('lg:justify-between')
        ->assertSeeHtml('lg:flex-row');
});

it('puts invoice search guidance in the placeholder and aligns filter fields', function () {
    app()->setLocale('bn');

    $hint = __('invoices.search_hint');

    Livewire::actingAs($this->owner, 'staff')
        ->test(InvoiceHub::class)
        ->assertSeeHtml('app-filter-fields')
        ->assertSeeHtml('items-end')
        ->assertSeeHtml('placeholder="'.$hint.'"', false)
        ->assertDontSeeHtml('form-field__hint');
});

it('denies cashier', function () {
    expect($this->cashier->can('invoices.issue'))->toBeFalse();
});

it('renders cash print layout by default for simplified pos invoices', function () {
    $invoice = Invoice::query()->firstOrFail();

    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.invoices.print', [$invoice, 'layout' => 'cash']))
        ->assertOk()
        ->assertSee('invoice-print-sheet--cash', false)
        ->assertSee('invoice-cash80', false)
        ->assertSee('SIMPLIFIED TAX INVOICE', false)
        ->assertSee($invoice->document_number, false);
});

it('switches header to sales returns when typeFilter is credit_note', function () {
    Livewire::actingAs($this->owner, 'staff')
        ->withQueryParams(['typeFilter' => 'credit_note'])
        ->test(InvoiceHub::class)
        ->assertSee(__('admin_nav.items.sales_returns'))
        ->assertSee(__('invoices.sales_returns_subtitle'));
});

it('allows issuing a credit note from invoice hub and suppresses dues on credit notes', function () {
    $invoice = Invoice::query()->firstOrFail();

    $component = Livewire::actingAs($this->owner, 'staff')
        ->test(InvoiceHub::class)
        ->call('issueCreditNote', $invoice->id);

    $creditNote = Invoice::query()
        ->where('referenced_invoice_id', $invoice->id)
        ->firstOrFail();

    expect($creditNote->document_type->value)->toBe('credit_note')
        ->and($creditNote->status->value)->toBe('issued')
        ->and($creditNote->payload['supply_date'] ?? null)->not->toBeEmpty();

    $component->assertSee($creditNote->document_number);

    $ledger = app(InvoiceDuesLedgerService::class);
    $row = HubInvoiceTableRow::fromInvoice($creditNote, $ledger);

    expect($row['due_amount'])->toBeNull()
        ->and($row['payment_status'])->toBeNull()
        ->and($row['actions']['record_payment'])->toBeFalse()
        ->and($row['actions']['can_issue_credit_note'])->toBeFalse();
});

it('auto populates missing supply date on standard invoice snapshot refresh', function () {
    $invoice = Invoice::query()->firstOrFail();
    Invoice::withoutEvents(function () use ($invoice) {
        $invoice->forceFill([
            'payload' => array_merge($invoice->payload ?? [], [
                'invoice_category' => 'standard',
                'supply_date' => null,
            ]),
        ])->save();
    });

    $refreshed = StandardInvoiceBuyerSnapshotRefresh::mergeMissingFromCustomer($invoice);

    expect($refreshed['supply_date'])->not->toBeEmpty();
});
