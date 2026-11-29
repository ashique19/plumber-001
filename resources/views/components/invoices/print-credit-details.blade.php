@props([
    'creditDetails' => [],
])

@if (! empty($creditDetails))
    @php
        $isCredit = $creditDetails['is_credit_note'] ?? true;
        $titleEn = $isCredit ? 'Credit Details' : 'Debit Details';
        $titleAr = $isCredit ? 'تفاصيل الإشعار الدائن' : 'تفاصيل الإشعار المدين';
    @endphp
    <div class="print-credit-details" data-testid="print-credit-details-table">
        <table class="print-credit-details__header-table" width="100%" role="presentation">
            <tr>
                <td class="print-credit-details__title-en" align="left">{{ $titleEn }}</td>
                <td class="print-credit-details__title-ar invoice-print-ar" align="right" dir="rtl">{{ $titleAr }}</td>
            </tr>
        </table>
        <table class="invoice-a4__buyer-table print-credit-details__table" role="presentation">
            <tbody>
                @if (! empty($creditDetails['referenced_invoice_number']))
                    <tr>
                        <td class="invoice-a4__buyer-table-label"><span class="invoice-pdf-sans-label">Original Invoice No.</span></td>
                        <td class="invoice-a4__buyer-table-value invoice-a4__buyer-table-value--nowrap" dir="ltr">
                            <span class="invoice-pdf-sans-value font-semibold">{{ $creditDetails['referenced_invoice_number'] }}</span>
                        </td>
                        <td class="invoice-a4__buyer-table-label ar invoice-print-ar" dir="rtl">رقم الفاتورة الأصلية</td>
                    </tr>
                @endif
                @if (! empty($creditDetails['referenced_invoice_date']))
                    <tr>
                        <td class="invoice-a4__buyer-table-label"><span class="invoice-pdf-sans-label">Original Invoice Date</span></td>
                        <td class="invoice-a4__buyer-table-value invoice-a4__buyer-table-value--nowrap" dir="ltr">
                            <span class="invoice-pdf-sans-value">{{ $creditDetails['referenced_invoice_date'] }}</span>
                        </td>
                        <td class="invoice-a4__buyer-table-label ar invoice-print-ar" dir="rtl">تاريخ الفاتورة الأصلية</td>
                    </tr>
                @endif
                @if (! empty($creditDetails['reason']))
                    <tr>
                        <td class="invoice-a4__buyer-table-label"><span class="invoice-pdf-sans-label">Reason for Return / Credit</span></td>
                        <td class="invoice-a4__buyer-table-value" dir="auto">
                            <span class="invoice-pdf-sans-value">{{ $creditDetails['reason'] }}</span>
                        </td>
                        <td class="invoice-a4__buyer-table-label ar invoice-print-ar" dir="rtl">سبب الإرجاع / الإشعار</td>
                    </tr>
                @endif
                @if (isset($creditDetails['amount_credited']))
                    <tr>
                        <td class="invoice-a4__buyer-table-label"><span class="invoice-pdf-sans-label">Total Credited Amount</span></td>
                        <td class="invoice-a4__buyer-table-value invoice-a4__buyer-table-value--nowrap" dir="ltr">
                            <span class="invoice-pdf-sans-value font-semibold"><span class="invoice-sar-symbol">SAR</span> {{ number_format($creditDetails['amount_credited'], 2) }}</span>
                        </td>
                        <td class="invoice-a4__buyer-table-label ar invoice-print-ar" dir="rtl">إجمالي المبلغ الدائن (ر.س)</td>
                    </tr>
                @endif
                <tr>
                    <td class="invoice-a4__buyer-table-label"><span class="invoice-pdf-sans-label">Adjustment Status</span></td>
                    <td class="invoice-a4__buyer-table-value" dir="auto">
                        <span class="invoice-pdf-sans-value">Credited to customer &amp; stock restored</span>
                    </td>
                    <td class="invoice-a4__buyer-table-label ar invoice-print-ar" dir="rtl">تم قيد المبلغ واستعادة المخزون</td>
                </tr>
            </tbody>
        </table>
    </div>
@endif
