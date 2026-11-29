@props([
    'invoiceId',
    'actions' => [],
    'more' => [],
    'viewUrl' => null,
    'downloadUrl' => null,
    'printUrl' => null,
    'printA4Url' => null,
    'printCashUrl' => null,
    'printLayout' => 'a4',
    'printBackUrl' => '',
    'canResubmitZatca' => false,
    'recordPaymentOnPage' => false,
    'menuViewport' => 'table',
    'menuOnly' => false,
])

<div {{ $attributes->class(['hub-doc-table__actions', 'hub-doc-table__actions--compact', 'hub-doc-table__actions--menu-only' => $menuOnly]) }} data-testid="hub-invoice-row-actions">
    @if ($menuOnly)
        <x-hub.invoice-more-menu
            :invoice-id="$invoiceId"
            :actions="$actions"
            :more="$more"
            :view-url="$viewUrl"
            :download-url="$downloadUrl"
            :print-url="$printUrl"
            :print-a4-url="$printA4Url"
            :print-cash-url="$printCashUrl"
            :print-layout="$printLayout"
            :print-back-url="$printBackUrl"
            :can-resubmit-zatca="$canResubmitZatca"
            :record-payment-on-page="$recordPaymentOnPage"
            :menu-viewport="$menuViewport"
            :include-primary="true"
        />
    @elseif ($actions['edit'] ?? false)
        <x-hub.row-action-icon
            icon="edit"
            accent
            :label="__('invoices.action_continue_editing')"
            :href="$actions['edit_url'] ?? null"
            test-id="hub-row-action-edit"
        />
        @if (($actions['preview_draft'] ?? false) && filled($actions['preview_draft_url'] ?? null))
            <x-hub.row-action-icon
                icon="view"
                :label="__('invoices.action_preview_draft')"
                :href="$actions['preview_draft_url']"
                target="_blank"
                rel="noopener"
                class="hub-doc-table__action--watermark"
                test-id="hub-row-action-preview-draft"
            />
        @endif
        <x-hub.invoice-more-menu
            :invoice-id="$invoiceId"
            :actions="$actions"
            :more="$more"
            :can-resubmit-zatca="$canResubmitZatca"
            :menu-viewport="$menuViewport"
            draft-toolbar
        />
    @else
        @if ($actions['view'] ?? false)
            <x-hub.print-preview-trigger
                icon="view"
                :label="__('invoices.action_view')"
                :src="$viewUrl"
                :a4-url="$printA4Url"
                :cash-url="$printCashUrl"
                :pdf-url="($actions['awaiting_clearance'] ?? false) ? $downloadUrl : (($actions['download'] ?? false) ? $downloadUrl : null)"
                :can-download-pdf="(bool) ($actions['download'] ?? false)"
                :layout="$printLayout"
                :back-url="$printBackUrl"
                test-id="hub-row-action-view"
            />
        @endif
        @if ($actions['download'] ?? false)
            <x-hub.row-action-icon
                icon="download"
                :label="__('invoices.action_download_pdf')"
                :href="$downloadUrl"
                test-id="hub-row-action-download"
            />
            <x-hub.print-preview-trigger
                icon="print"
                :label="__('invoices.action_print')"
                :src="$printUrl"
                :a4-url="$printA4Url"
                :cash-url="$printCashUrl"
                :pdf-url="$downloadUrl"
                :can-download-pdf="true"
                :layout="$printLayout"
                :back-url="$printBackUrl"
                test-id="hub-row-action-print"
            />
        @elseif ($actions['awaiting_clearance'] ?? false)
            <x-hub.row-action-icon
                icon="download"
                :label="__('invoices.action_download_pdf')"
                :disabled="true"
                :tooltip="__('invoices.pdf_available_after_clearance')"
                test-id="hub-row-action-download-disabled"
            />
            <x-hub.row-action-icon
                icon="print"
                :label="__('invoices.action_print')"
                :disabled="true"
                :tooltip="__('invoices.pdf_available_after_clearance')"
                test-id="hub-row-action-print-disabled"
            />
        @endif
        @if ($actions['resend_zatca'] ?? false)
            @if (($canResubmitZatca ?? false) && ($actions['resend_zatca_enabled'] ?? false))
                <x-hub.row-action-icon
                    icon="resend"
                    accent
                    :label="$actions['resend_zatca_label'] ?? __('invoices.action_resend_zatca')"
                    :tooltip="$actions['resend_zatca_label'] ?? __('invoices.action_resend_zatca')"
                    wire:click="resubmitInvoice({{ $invoiceId }})"
                    wire:loading.attr="disabled"
                    wire:target="resubmitInvoice({{ $invoiceId }})"
                    test-id="hub-row-action-zatca-resubmit"
                />
            @else
                <x-hub.row-action-icon
                    icon="resend"
                    :label="$actions['resend_zatca_label'] ?? __('invoices.action_resend_zatca')"
                    :tooltip="__('invoices.zatca_resubmit_disabled_no_zheart')"
                    :disabled="true"
                    test-id="hub-row-action-zatca-resubmit-disabled"
                />
            @endif
        @endif
        @if ($actions['show_simplified_correction_guidance'] ?? false)
            <x-hub.row-action-icon
                icon="credit"
                accent
                :label="__('invoices.correction.issue_credit')"
                :tooltip="__('invoices.correction.issue_credit')"
                wire:click="issueCorrectiveCreditNote({{ $invoiceId }})"
                wire:loading.attr="disabled"
                wire:target="issueCorrectiveCreditNote({{ $invoiceId }})"
                test-id="hub-row-action-issue-credit"
            />
        @endif
        @if ($actions['correct_rejected'] ?? false)
            <x-hub.row-action-icon
                icon="document"
                accent
                :label="__('invoices.correction.issue_new')"
                :tooltip="__('invoices.correction.issue_new')"
                wire:click="issueCorrectedInvoice({{ $invoiceId }})"
                wire:loading.attr="disabled"
                wire:target="issueCorrectedInvoice({{ $invoiceId }})"
                test-id="hub-row-action-issue-corrected"
            />
        @endif
        @if (($actions['record_payment'] ?? false) && $recordPaymentOnPage)
            <x-hub.row-action-icon
                icon="payment"
                :label="__('invoices.more_record_payment')"
                wire:click="prepareRecordPayment({{ $invoiceId }})"
                test-id="hub-row-action-record-payment"
                accent
            />
        @endif
        <x-hub.invoice-more-menu
            :invoice-id="$invoiceId"
            :actions="$actions"
            :more="$more"
            :can-resubmit-zatca="$canResubmitZatca"
            :menu-viewport="$menuViewport"
        />
    @endif
</div>