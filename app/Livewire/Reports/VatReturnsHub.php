<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\DispatchesToasts;
use App\Livewire\Concerns\ResolvesBusinessContext;
use App\Services\Invoicing\ZHeart\ZHeartApiException;
use App\Services\Invoicing\ZHeart\ZHeartClient;
use App\Services\Vat\VatInputAggregator;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.pos')]
class VatReturnsHub extends Component
{
    use DispatchesToasts;
    use ResolvesBusinessContext;

    #[Url(as: 'period')]
    public string $selectedPeriodKey = '';

    /** @var list<array<string, mixed>> */
    public array $periods = [];

    /** @var array<string, mixed>|null */
    public ?array $activeReturn = null;

    /** @var array{box7_amount: float, box10_amount: float, box11_amount: float, box7_vat_amount: float, purchases_count: int, expenses_count: int, period_start: string, period_end: string}|null */
    public ?array $localInputPreview = null;

    public ?string $errorMessage = null;

    public ?string $syncMessage = null;

    public function mount(ZHeartClient $client, VatInputAggregator $aggregator): void
    {
        $this->loadPeriods($client, $aggregator);
    }

    public function selectPeriod(string $periodKey, ZHeartClient $client, VatInputAggregator $aggregator): void
    {
        $this->selectedPeriodKey = $periodKey;
        $this->syncMessage = null;
        $this->loadActiveReturn($client, $aggregator);
    }

    public function syncPurchases(ZHeartClient $client, VatInputAggregator $aggregator): void
    {
        abort_unless(auth('staff')->user()?->can('reports.view'), 403);

        if ($this->selectedPeriodKey === '') {
            return;
        }

        $this->errorMessage = null;
        $this->syncMessage = null;

        try {
            $periodStart = is_string($this->activeReturn['period_start'] ?? null)
                ? $this->activeReturn['period_start']
                : null;
            $periodEnd = is_string($this->activeReturn['period_end'] ?? null)
                ? $this->activeReturn['period_end']
                : null;

            $aggregated = $aggregator->aggregateForPeriodKey($this->selectedPeriodKey, $periodStart, $periodEnd);
            $this->localInputPreview = $aggregated;

            $response = $client->updateVatReturnInputs($this->selectedPeriodKey, [
                'box7_amount' => $aggregated['box7_amount'],
                'box10_amount' => $aggregated['box10_amount'],
                'box11_amount' => $aggregated['box11_amount'],
            ]);

            $this->activeReturn = is_array($response['data'] ?? null) && $response['data'] !== []
                ? $response['data']
                : $this->activeReturn;

            $this->syncMessage = "Synced {$aggregated['purchases_count']} purchases & {$aggregated['expenses_count']} expenses to Z-Heart.";
            $this->toastSuccess($this->syncMessage);
        } catch (ZHeartApiException $e) {
            $this->errorMessage = $e->getMessage();
            $this->toastError($this->errorMessage);
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
            $this->toastError($this->errorMessage);
        }
    }

    public function refreshReturn(ZHeartClient $client, VatInputAggregator $aggregator): void
    {
        $this->syncMessage = null;
        $this->loadPeriods($client, $aggregator);
    }

    /**
     * @return list<array{step: int, key: string, label: string, completed: bool, current: bool}>
     */
    public function progressSteps(): array
    {
        $status = strtolower((string) ($this->activeReturn['status'] ?? 'draft'));
        $currentStep = match ($status) {
            'filed', 'submitted', 'completed' => 5,
            'pack_ready', 'ready_to_file', 'ready' => 4,
            'reviewed', 'calculated' => 3,
            'inputs_synced', 'synced' => 2,
            default => $this->hasSyncedInputs() ? 2 : 1,
        };

        $definitions = [
            ['step' => 1, 'key' => 'collect_sales', 'label' => 'Collect ZATCA Sales'],
            ['step' => 2, 'key' => 'sync_inputs', 'label' => 'Sync Purchases & Expenses'],
            ['step' => 3, 'key' => 'review_form1', 'label' => 'Review 16-Box Form-1'],
            ['step' => 4, 'key' => 'download_pack', 'label' => 'Download Filing Pack'],
            ['step' => 5, 'key' => 'file_zatca', 'label' => 'File on ZATCA Portal'],
        ];

        $steps = [];
        foreach ($definitions as $def) {
            $steps[] = [
                'step' => $def['step'],
                'key' => $def['key'],
                'label' => $def['label'],
                'completed' => $def['step'] < $currentStep || $status === 'filed' || $status === 'completed',
                'current' => $def['step'] === $currentStep && $status !== 'filed' && $status !== 'completed',
            ];
        }

        return $steps;
    }

    /**
     * @return list<array{box: int, section: 'sales'|'purchases'|'net', label: string, amount: float|null, adjustment: float|null, vat: float|null}>
     */
    public function form1Boxes(): array
    {
        $ret = $this->activeReturn ?? [];
        $boxes = is_array($ret['boxes'] ?? null) ? $ret['boxes'] : $ret;

        $val = static function (string $key) use ($boxes): ?float {
            if (! array_key_exists($key, $boxes) || $boxes[$key] === null) {
                return null;
            }

            return (float) $boxes[$key];
        };

        return [
            ['box' => 1, 'section' => 'sales', 'label' => 'Standard rated sales (15%)', 'amount' => $val('box1_amount'), 'adjustment' => $val('box1_adjustment'), 'vat' => $val('box1_vat')],
            ['box' => 2, 'section' => 'sales', 'label' => 'Private healthcare / education sales to citizens', 'amount' => $val('box2_amount'), 'adjustment' => $val('box2_adjustment'), 'vat' => $val('box2_vat')],
            ['box' => 3, 'section' => 'sales', 'label' => 'Zero-rated domestic sales', 'amount' => $val('box3_amount'), 'adjustment' => $val('box3_adjustment'), 'vat' => $val('box3_vat')],
            ['box' => 4, 'section' => 'sales', 'label' => 'Exports', 'amount' => $val('box4_amount'), 'adjustment' => $val('box4_adjustment'), 'vat' => $val('box4_vat')],
            ['box' => 5, 'section' => 'sales', 'label' => 'Exempt sales', 'amount' => $val('box5_amount'), 'adjustment' => $val('box5_adjustment'), 'vat' => $val('box5_vat')],
            ['box' => 6, 'section' => 'sales', 'label' => 'Total sales', 'amount' => $val('box6_amount'), 'adjustment' => $val('box6_adjustment'), 'vat' => $val('box6_vat')],
            ['box' => 7, 'section' => 'purchases', 'label' => 'Standard rated domestic purchases (15%)', 'amount' => $val('box7_amount'), 'adjustment' => $val('box7_adjustment'), 'vat' => $val('box7_vat')],
            ['box' => 8, 'section' => 'purchases', 'label' => 'Imports subject to VAT paid at customs', 'amount' => $val('box8_amount'), 'adjustment' => $val('box8_adjustment'), 'vat' => $val('box8_vat')],
            ['box' => 9, 'section' => 'purchases', 'label' => 'Imports subject to VAT through reverse charge', 'amount' => $val('box9_amount'), 'adjustment' => $val('box9_adjustment'), 'vat' => $val('box9_vat')],
            ['box' => 10, 'section' => 'purchases', 'label' => 'Zero-rated purchases', 'amount' => $val('box10_amount'), 'adjustment' => $val('box10_adjustment'), 'vat' => $val('box10_vat')],
            ['box' => 11, 'section' => 'purchases', 'label' => 'Exempt purchases', 'amount' => $val('box11_amount'), 'adjustment' => $val('box11_adjustment'), 'vat' => $val('box11_vat')],
            ['box' => 12, 'section' => 'purchases', 'label' => 'Total purchases', 'amount' => $val('box12_amount'), 'adjustment' => $val('box12_adjustment'), 'vat' => $val('box12_vat')],
            ['box' => 13, 'section' => 'net', 'label' => 'Total VAT due for current period', 'amount' => null, 'adjustment' => null, 'vat' => $val('box13_vat') ?? $val('box13_amount')],
            ['box' => 14, 'section' => 'net', 'label' => 'Corrections from previous period (between SAR ±5,000)', 'amount' => null, 'adjustment' => null, 'vat' => $val('box14_vat') ?? $val('box14_amount')],
            ['box' => 15, 'section' => 'net', 'label' => 'VAT credit carried forward from previous period(s)', 'amount' => null, 'adjustment' => null, 'vat' => $val('box15_vat') ?? $val('box15_amount')],
            ['box' => 16, 'section' => 'net', 'label' => 'Net VAT due (or reclaimed)', 'amount' => null, 'adjustment' => null, 'vat' => $val('box16_vat') ?? $val('box16_amount')],
        ];
    }

    public function render(): View
    {
        return view('livewire.reports.vat-returns-hub', [
            'steps' => $this->progressSteps(),
            'form1Boxes' => $this->form1Boxes(),
        ])->layout('layouts.pos', [
            'pageTitle' => 'VAT Returns',
        ]);
    }

    private function loadPeriods(ZHeartClient $client, VatInputAggregator $aggregator): void
    {
        $this->errorMessage = null;

        try {
            $response = $client->listVatReturns();
            $data = $response['data'];
            $items = isset($data['periods']) && is_array($data['periods'])
                ? $data['periods']
                : (array_is_list($data) ? $data : []);

            $this->periods = array_values(array_filter($items, 'is_array'));

            if ($this->selectedPeriodKey === '' && $this->periods !== []) {
                $first = $this->periods[0];
                $this->selectedPeriodKey = (string) ($first['period_key'] ?? $first['periodKey'] ?? '');
            }

            if ($this->selectedPeriodKey !== '') {
                $this->loadActiveReturn($client, $aggregator);
            }
        } catch (ZHeartApiException $e) {
            $this->errorMessage = $e->getMessage();
            $this->periods = [];
            $this->activeReturn = null;
        }
    }

    private function loadActiveReturn(ZHeartClient $client, VatInputAggregator $aggregator): void
    {
        $this->errorMessage = null;

        try {
            $response = $client->getVatReturn($this->selectedPeriodKey);
            $this->activeReturn = $response['data'];

            $periodStart = is_string($this->activeReturn['period_start'] ?? null)
                ? $this->activeReturn['period_start']
                : null;
            $periodEnd = is_string($this->activeReturn['period_end'] ?? null)
                ? $this->activeReturn['period_end']
                : null;

            try {
                $this->localInputPreview = $aggregator->aggregateForPeriodKey($this->selectedPeriodKey, $periodStart, $periodEnd);
            } catch (\Throwable) {
                $this->localInputPreview = null;
            }
        } catch (ZHeartApiException $e) {
            $this->errorMessage = $e->getMessage();
            $this->activeReturn = null;
        }
    }

    private function hasSyncedInputs(): bool
    {
        $ret = $this->activeReturn ?? [];
        $boxes = is_array($ret['boxes'] ?? null) ? $ret['boxes'] : $ret;

        return (float) ($boxes['box7_amount'] ?? 0) > 0
            || (float) ($boxes['box10_amount'] ?? 0) > 0
            || (float) ($boxes['box11_amount'] ?? 0) > 0;
    }
}
