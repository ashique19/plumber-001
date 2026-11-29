<?php

use App\Business\BusinessContext;
use App\Enums\InvoiceDocumentType;
use App\Enums\InvoiceStatus;
use App\Enums\PosPaymentMethod;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\StaffUser;
use App\Services\Invoicing\InvoiceCorrectedDocumentService;
use Database\Seeders\DemoStaffSeeder;

beforeEach(function () {
    $this->withoutVite();
    (new DemoStaffSeeder)->run();
    BusinessContext::set(BusinessSetting::singleton());
    $this->owner = StaffUser::query()->where('email', 'owner@example.test')->firstOrFail();
    seedDemoPaidPosOrder();
});

it('renders a4 layout with document type title for pos-derived invoices', function () {
    $invoice = Invoice::query()->firstOrFail();

    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.invoices.print', ['invoice' => $invoice, 'layout' => 'a4']))
        ->assertOk()
        ->assertSee(__('pos.receipt_title_simplified_en'), false)
        ->assertSee(__('pos.receipt_title_simplified_ar'), false);
});

it('accepts transfer payment method on pos', function () {
    expect(PosPaymentMethod::Transfer->value)->toBe('transfer');
});

it('renders credit details table at the bottom for credit notes in a4 and cash print', function () {
    $invoice = Invoice::query()->firstOrFail();

    // Issue a credit note for the invoice
    $result = app(InvoiceCorrectedDocumentService::class)->issueSalesReturnCreditNote($invoice, 'Customer return defective goods');
    $creditNote = $result->invoice;

    // A4 layout
    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.invoices.print', ['invoice' => $creditNote, 'layout' => 'a4']))
        ->assertOk()
        ->assertSee('data-testid="print-credit-details-table"', false)
        ->assertSee('print-credit-details__header-table', false)
        ->assertSee('Credit Details', false)
        ->assertSee('تفاصيل الإشعار الدائن', false)
        ->assertSee($invoice->document_number, false)
        ->assertSee('Customer return defective goods', false);

    // Cash layout
    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.invoices.print', ['invoice' => $creditNote, 'layout' => 'cash']))
        ->assertOk()
        ->assertSee('data-testid="cash-credit-details"', false)
        ->assertSee('Credit Details:', false)
        ->assertSee($invoice->document_number, false)
        ->assertSee('Customer return defective goods', false);
});

it('normalizes legacy bengali credit reason to clean english in presenter and print view', function () {
    $invoice = Invoice::query()->firstOrFail();

    $creditNote = Invoice::query()->create([
        'branch_id' => $invoice->branch_id,
        'document_number' => 'CN-RUH-TEST-0001',
        'document_type' => InvoiceDocumentType::CreditNote,
        'status' => InvoiceStatus::Issued,
        'issued_at' => now(),
        'referenced_invoice_id' => $invoice->id,
        'payload' => [
            'referenced_invoice_number' => $invoice->document_number,
            'refund_reason' => "ইনভয়েস {$invoice->document_number} এর বিক্রয় ফেরত",
            'lines' => [
                ['name' => 'Item', 'quantity' => 1, 'unit_price_ex_vat' => 10, 'vat_rate' => 15],
            ],
        ],
    ]);

    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.invoices.print', ['invoice' => $creditNote, 'layout' => 'a4']))
        ->assertOk()
        ->assertSee("Sales return for invoice {$invoice->document_number}", false)
        ->assertDontSee('ইনভয়েস', false);
});

it('does not render credit details table for regular invoices', function () {
    $invoice = Invoice::query()->firstOrFail();

    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.invoices.print', ['invoice' => $invoice, 'layout' => 'a4']))
        ->assertOk()
        ->assertDontSee('data-testid="print-credit-details-table"', false);
});
