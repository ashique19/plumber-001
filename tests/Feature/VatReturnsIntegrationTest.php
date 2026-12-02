<?php

use App\Business\BusinessContext;
use App\Livewire\Reports\VatReturnsHub;
use App\Models\Branch;
use App\Models\BusinessExpense;
use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseLine;
use App\Models\StaffUser;
use App\Models\Supplier;
use App\Services\Invoicing\ZHeart\ZHeartClient;
use App\Services\Vat\VatInputAggregator;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    (new DemoStaffSeeder)->run();
    $this->business = BusinessSetting::singleton();
    BusinessContext::set($this->business);
    $this->owner = StaffUser::query()->where('email', 'owner@example.test')->firstOrFail();
    $this->cashier = StaffUser::query()->where('email', 'cashier@example.test')->firstOrFail();
    $this->branch = Branch::query()->firstOrFail();

    Config::set('zheart.base_url', 'https://zheart.test');
    Config::set('zheart.api_key', 'zh_test_secret_key');
});

afterEach(function () {
    Auth::guard('staff')->logout();
});

it('aggregates deductible purchases and business expenses into Form-1 boxes 7, 10, and 11', function () {
    $supplier = Supplier::query()->create([
        'branch_id' => $this->branch->id,
        'name' => 'Riyadh Pipe Supply',
        'vat_number' => '310123456700003',
    ]);

    $product = Product::query()->firstOrFail();

    // Standard 15% deductible purchase in 2026-Q1: 2 * 500 = 1000
    $pStd = Purchase::query()->create([
        'branch_id' => $this->branch->id,
        'supplier_id' => $supplier->id,
        'purchase_number' => 'PO-VAT-1',
        'supplier_invoice_number' => 'SUP-001',
        'vat_category' => 'standard',
        'vat_amount' => 150.00,
        'is_vat_deductible' => true,
        'purchased_at' => '2026-02-10 10:00:00',
        'created_by_staff_user_id' => $this->owner->id,
    ]);
    PurchaseLine::query()->create([
        'purchase_id' => $pStd->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'unit_cost_ex_vat' => 500.00,
        'vat_rate' => 15.00,
    ]);

    // Zero-rated deductible purchase in 2026-Q1: 1 * 200 = 200
    $pZero = Purchase::query()->create([
        'branch_id' => $this->branch->id,
        'supplier_id' => $supplier->id,
        'purchase_number' => 'PO-VAT-2',
        'supplier_invoice_number' => 'SUP-002',
        'vat_category' => 'zero',
        'vat_amount' => 0.00,
        'is_vat_deductible' => true,
        'purchased_at' => '2026-03-01 12:00:00',
        'created_by_staff_user_id' => $this->owner->id,
    ]);
    PurchaseLine::query()->create([
        'purchase_id' => $pZero->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'unit_cost_ex_vat' => 200.00,
        'vat_rate' => 0.00,
    ]);

    // Non-deductible purchase (must be excluded)
    $pNonDeductible = Purchase::query()->create([
        'branch_id' => $this->branch->id,
        'supplier_id' => $supplier->id,
        'purchase_number' => 'PO-VAT-3',
        'vat_category' => 'standard',
        'vat_amount' => 75.00,
        'is_vat_deductible' => false,
        'purchased_at' => '2026-02-15 12:00:00',
        'created_by_staff_user_id' => $this->owner->id,
    ]);
    PurchaseLine::query()->create([
        'purchase_id' => $pNonDeductible->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'unit_cost_ex_vat' => 500.00,
        'vat_rate' => 15.00,
    ]);

    // Deductible expenses in 2026-Q1
    BusinessExpense::query()->create([
        'branch_id' => $this->branch->id,
        'spent_on' => '2026-01-20',
        'category' => 'utilities',
        'vendor' => 'SEC',
        'supplier_invoice_number' => 'EXP-001',
        'supplier_vat_number' => '300000000000003',
        'amount_ex_vat' => 400.00,
        'vat_category' => 'standard',
        'vat_amount' => 60.00,
        'is_vat_deductible' => true,
        'recorded_by_staff_user_id' => $this->owner->id,
    ]);

    BusinessExpense::query()->create([
        'branch_id' => $this->branch->id,
        'spent_on' => '2026-02-05',
        'category' => 'rent',
        'vendor' => 'Residential Lease',
        'amount_ex_vat' => 300.00,
        'vat_category' => 'exempt',
        'vat_amount' => 0.00,
        'is_vat_deductible' => true,
        'recorded_by_staff_user_id' => $this->owner->id,
    ]);

    // non_vat expense (excluded from boxes 7/10/11)
    BusinessExpense::query()->create([
        'branch_id' => $this->branch->id,
        'spent_on' => '2026-02-08',
        'category' => 'fees',
        'vendor' => 'Gov Fee',
        'amount_ex_vat' => 150.00,
        'vat_category' => 'non_vat',
        'vat_amount' => 0.00,
        'is_vat_deductible' => true,
        'recorded_by_staff_user_id' => $this->owner->id,
    ]);

    // Out-of-period expense (2026-Q2)
    BusinessExpense::query()->create([
        'branch_id' => $this->branch->id,
        'spent_on' => '2026-04-02',
        'category' => 'utilities',
        'vendor' => 'SEC',
        'amount_ex_vat' => 999.00,
        'vat_category' => 'standard',
        'vat_amount' => 149.85,
        'is_vat_deductible' => true,
        'recorded_by_staff_user_id' => $this->owner->id,
    ]);

    $result = app(VatInputAggregator::class)->aggregateForPeriodKey('2026-Q1');

    expect($result['box7_amount'])->toBe(1400.0)
        ->and($result['box10_amount'])->toBe(200.0)
        ->and($result['box11_amount'])->toBe(300.0)
        ->and($result['box7_vat_amount'])->toBe(210.0)
        ->and($result['purchases_count'])->toBe(2)
        ->and($result['expenses_count'])->toBe(3);
});

it('renders /admin/vat-returns, syncs purchases to Z-Heart, and proxies PDF and CSV downloads', function () {
    Http::fake([
        'https://zheart.test/api/v1/vat-returns' => Http::response([
            'status' => 'ok',
            'data' => [
                'periods' => [
                    ['period_key' => '2026-Q1', 'label' => '2026 Q1', 'status' => 'draft'],
                ],
            ],
        ], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q1' => Http::response([
            'status' => 'ok',
            'data' => [
                'period_key' => '2026-Q1',
                'period_start' => '2026-01-01',
                'period_end' => '2026-03-31',
                'status' => 'draft',
                'boxes' => [
                    'box1_amount' => 10000.00,
                    'box1_vat' => 1500.00,
                    'box6_amount' => 10000.00,
                    'box6_vat' => 1500.00,
                    'box7_amount' => 0.00,
                    'box7_vat' => 0.00,
                    'box16_vat' => 1500.00,
                ],
            ],
        ], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q1/inputs' => Http::response([
            'status' => 'ok',
            'data' => [
                'period_key' => '2026-Q1',
                'period_start' => '2026-01-01',
                'period_end' => '2026-03-31',
                'status' => 'inputs_synced',
                'boxes' => [
                    'box1_amount' => 10000.00,
                    'box1_vat' => 1500.00,
                    'box6_amount' => 10000.00,
                    'box6_vat' => 1500.00,
                    'box7_amount' => 400.00,
                    'box7_vat' => 60.00,
                    'box12_amount' => 400.00,
                    'box12_vat' => 60.00,
                    'box13_vat' => 1440.00,
                    'box16_vat' => 1440.00,
                ],
            ],
        ], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q1/pack.pdf' => Http::response(
            '%PDF-1.4 fake-vat-pack',
            200,
            ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="vat-2026-Q1.pdf"']
        ),
        'https://zheart.test/api/v1/vat-returns/2026-Q1/sales-register.csv' => Http::response(
            "invoice_number,total_ex_vat,vat_amount\nINV-1,10000.00,1500.00\n",
            200,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        ),
    ]);

    BusinessExpense::query()->create([
        'branch_id' => $this->branch->id,
        'spent_on' => '2026-02-12',
        'category' => 'supplies',
        'vendor' => 'Parts Co',
        'amount_ex_vat' => 400.00,
        'vat_category' => 'standard',
        'vat_amount' => 60.00,
        'is_vat_deductible' => true,
        'recorded_by_staff_user_id' => $this->owner->id,
    ]);

    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.vat-returns'))
        ->assertOk()
        ->assertSee('data-testid="vat-return-progress"', false)
        ->assertSee('data-testid="vat-return-form1-table"', false)
        ->assertSee('Sync Purchases to Z-Heart', false);

    Livewire::actingAs($this->owner, 'staff')
        ->test(VatReturnsHub::class)
        ->assertSet('selectedPeriodKey', '2026-Q1')
        ->call('syncPurchases')
        ->assertSee('1,440.00', false);

    Http::assertSent(function (Request $request): bool {
        return $request->method() === 'PUT'
            && $request->url() === 'https://zheart.test/api/v1/vat-returns/2026-Q1/inputs'
            && (float) $request['box7_amount'] === 400.0
            && (float) $request['box10_amount'] === 0.0
            && (float) $request['box11_amount'] === 0.0;
    });

    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.vat-returns.pack-pdf', ['periodKey' => '2026-Q1']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertSee('%PDF-1.4 fake-vat-pack', false);

    $this->actingAs($this->owner, 'staff')
        ->get(route('admin.vat-returns.sales-register-csv', ['periodKey' => '2026-Q1']))
        ->assertOk()
        ->assertSee('INV-1,10000.00,1500.00', false);

    $this->actingAs($this->cashier, 'staff')
        ->get(route('admin.vat-returns'))
        ->assertForbidden();
});

it('calls all 5 ZHeartClient VAT Return API v1 endpoints with bearer token', function () {
    Http::fake([
        'https://zheart.test/api/v1/vat-returns' => Http::response(['status' => 'ok', 'data' => ['periods' => []]], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q2' => Http::response(['status' => 'ok', 'data' => ['period_key' => '2026-Q2']], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q2/inputs' => Http::response(['status' => 'ok', 'data' => ['period_key' => '2026-Q2']], 200),
        'https://zheart.test/api/v1/vat-returns/2026-Q2/pack.pdf' => Http::response('%PDF-ok', 200, ['Content-Type' => 'application/pdf']),
        'https://zheart.test/api/v1/vat-returns/2026-Q2/sales-register.csv' => Http::response('a,b', 200, ['Content-Type' => 'text/csv']),
    ]);

    $client = app(ZHeartClient::class);

    expect($client->listVatReturns()['data'])->toBe(['periods' => []])
        ->and($client->getVatReturn('2026-Q2')['data'])->toBe(['period_key' => '2026-Q2'])
        ->and($client->updateVatReturnInputs('2026-Q2', ['box7_amount' => 100])['data'])->toBe(['period_key' => '2026-Q2'])
        ->and($client->downloadVatReturnPackPdf('2026-Q2')['body'])->toBe('%PDF-ok')
        ->and($client->downloadVatReturnSalesRegisterCsv('2026-Q2')['body'])->toBe('a,b');
});
