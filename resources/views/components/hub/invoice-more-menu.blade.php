@props([
    'invoiceId' => null,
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
    'draftToolbar' => false,
    'includePrimary' => false,
    'menuViewport' => 'table',
])

@php
    $isDraftEdit = (bool) ($actions['edit'] ?? false);
    $hasDraftSecondary = ($actions['authorize_draft'] ?? false)
        || ($actions['issue_draft'] ?? false)
        || ($actions['delete_draft'] ?? false);

    $hasIssuedPrimary = ($actions['view'] ?? false)
        || ($actions['download'] ?? false)
        || ($actions['awaiting_clearance'] ?? false);

    $hasRecordPaymentOnPage = ($actions['record_payment'] ?? false) && $recordPaymentOnPage;
    $hasRecordPaymentLink = ($actions['record_payment'] ?? false) && ! $recordPaymentOnPage && filled($more['record_payment'] ?? null);
    $canIssueCreditNote = (bool) ($actions['can_issue_credit_note'] ?? false);
    $hasIssuedSecondary = ($actions['resend_zatca'] ?? false)
        || ($actions['show_simplified_correction_guidance'] ?? false)
        || ($actions['correct_rejected'] ?? false)
        || $hasRecordPaymentOnPage
        || $hasRecordPaymentLink
        || filled($more['credit_note'] ?? null)
        || $canIssueCreditNote
        || filled($more['duplicate'] ?? null);

    $hasMenu = $includePrimary
        ? ($isDraftEdit ? true : ($hasIssuedPrimary || $hasIssuedSecondary))
        : ($draftToolbar
            ? $hasDraftSecondary
            : (($actions['record_payment'] ?? false)
                || filled($more['credit_note'] ?? null)
                || $canIssueCreditNote
                || filled($more['duplicate'] ?? null)
                || ($actions['delete_draft'] ?? false)
                || ($actions['edit'] ?? false)
                || ($actions['issue_draft'] ?? false)
                || ($actions['preview_draft'] ?? false)
                || ($actions['authorize_draft'] ?? false)
                || (($actions['resend_zatca'] ?? false) && ($actions['resend_zatca_enabled'] ?? false) && $canResubmitZatca)));

    $viewPdfUrl = ($actions['awaiting_clearance'] ?? false)
        ? $downloadUrl
        : (($actions['download'] ?? false) ? $downloadUrl : null);
@endphp

@if ($hasMenu)
    <x-hub.more-menu :menu-id="'invoice-'.$invoiceId.'-'.$menuViewport">
        @if ($includePrimary)
            @if ($isDraftEdit)
                <a
                    class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                    role="menuitem"
                    href="{{ $actions['edit_url'] ?? null }}"
                    data-testid="hub-row-action-edit"
                >
                    <x-hub.action-icon icon="edit" />
                    <span>{{ __('invoices.action_continue_editing') }}</span>
                </a>
                @if (($actions['preview_draft'] ?? false) && filled($actions['preview_draft_url'] ?? null))
                    <a
                        class="hub-doc-table__more-item"
                        role="menuitem"
                        href="{{ $actions['preview_draft_url'] }}"
                        target="_blank"
                        rel="noopener"
                        data-testid="hub-row-action-preview-draft"
                    >
                        <x-hub.action-icon icon="view" />
                        <span>{{ __('invoices.action_preview_draft') }}</span>
                    </a>
                @endif
                @if (($actions['print'] ?? false) && filled($printUrl))
                    <button
                        type="button"
                        class="hub-doc-table__more-item"
                        role="menuitem"
                        data-admin-print-open
                        data-print-src="{{ $printUrl }}"
                        @if ($printA4Url) data-print-a4="{{ $printA4Url }}" @endif
                        @if ($printCashUrl) data-print-cash="{{ $printCashUrl }}" @endif
                        data-print-can-download="0"
                        data-print-layout="{{ $printLayout }}"
                        data-print-back="{{ $printBackUrl }}"
                        data-testid="hub-row-action-print"
                    >
                        <x-hub.action-icon icon="print" />
                        <span>{{ __('invoices.action_print') }}</span>
                    </button>
                @endif
                @if ($hasDraftSecondary)
                    <div class="hub-doc-table__more-divider" role="separator"></div>
                @endif
                @if ($actions['authorize_draft'] ?? false)
                    <button
                        type="button"
                        class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                        role="menuitem"
                        wire:click="authorizeDraft({{ $invoiceId }})"
                        wire:confirm="{{ __('invoices.authorize_draft_confirm') }}"
                        wire:loading.attr="disabled"
                        wire:target="authorizeDraft({{ $invoiceId }})"
                        data-testid="hub-draft-action-authorize"
                    >
                        <x-hub.action-icon icon="check" />
                        <span>{{ __('invoices.action_authorize_draft') }}</span>
                    </button>
                @endif
                @if ($actions['issue_draft'] ?? false)
                    <button
                        type="button"
                        class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                        role="menuitem"
                        wire:click="issueDraft({{ $invoiceId }})"
                        wire:confirm="{{ __('invoices.issue_draft_confirm') }}"
                        wire:loading.attr="disabled"
                        wire:target="issueDraft({{ $invoiceId }})"
                        data-testid="hub-draft-action-issue"
                    >
                        <x-hub.action-icon icon="document" />
                        <span>{{ __('invoices.action_issue_draft') }}</span>
                    </button>
                @endif
                @if ($actions['delete_draft'] ?? false)
                    <button
                        type="button"
                        class="hub-doc-table__more-item text-red-700"
                        role="menuitem"
                        wire:click="deleteDraft({{ $invoiceId }})"
                        wire:confirm="{{ __('invoices.delete_draft_confirm') }}"
                        data-testid="hub-draft-action-delete"
                    >
                        <x-hub.action-icon icon="trash" />
                        <span>{{ __('invoices.action_delete_draft') }}</span>
                    </button>
                @endif
            @else
                @if ($actions['view'] ?? false)
                    <button
                        type="button"
                        class="hub-doc-table__more-item"
                        role="menuitem"
                        data-admin-print-open
                        data-print-src="{{ $viewUrl }}"
                        @if ($printA4Url) data-print-a4="{{ $printA4Url }}" @endif
                        @if ($printCashUrl) data-print-cash="{{ $printCashUrl }}" @endif
                        @if ($viewPdfUrl) data-print-pdf="{{ $viewPdfUrl }}" @endif
                        data-print-can-download="{{ (bool) ($actions['download'] ?? false) && filled($viewPdfUrl) ? '1' : '0' }}"
                        data-print-layout="{{ $printLayout }}"
                        data-print-back="{{ $printBackUrl }}"
                        data-testid="hub-row-action-view"
                    >
                        <x-hub.action-icon icon="view" />
                        <span>{{ __('invoices.action_view') }}</span>
                    </button>
                @endif
                @if ($actions['download'] ?? false)
                    <a
                        class="hub-doc-table__more-item"
                        role="menuitem"
                        href="{{ $downloadUrl }}"
                        data-testid="hub-row-action-download"
                    >
                        <x-hub.action-icon icon="download" />
                        <span>{{ __('invoices.action_download_pdf') }}</span>
                    </a>
                @elseif ($actions['awaiting_clearance'] ?? false)
                    <span
                        class="hub-doc-table__more-item hub-doc-table__more-item--disabled"
                        role="menuitem"
                        aria-disabled="true"
                        title="{{ __('invoices.pdf_available_after_clearance') }}"
                        data-testid="hub-row-action-download-disabled"
                    >
                        <x-hub.action-icon icon="download" />
                        <span>{{ __('invoices.action_download_pdf') }}</span>
                    </span>
                @endif
                @if (($actions['print'] ?? false) && filled($printUrl))
                    <button
                        type="button"
                        class="hub-doc-table__more-item"
                        role="menuitem"
                        data-admin-print-open
                        data-print-src="{{ $printUrl }}"
                        @if ($printA4Url) data-print-a4="{{ $printA4Url }}" @endif
                        @if ($printCashUrl) data-print-cash="{{ $printCashUrl }}" @endif
                        @if ($viewPdfUrl) data-print-pdf="{{ $viewPdfUrl }}" @endif
                        data-print-can-download="{{ (bool) ($actions['download'] ?? false) && filled($viewPdfUrl) ? '1' : '0' }}"
                        data-print-layout="{{ $printLayout }}"
                        data-print-back="{{ $printBackUrl }}"
                        data-testid="hub-row-action-print"
                    >
                        <x-hub.action-icon icon="print" />
                        <span>{{ __('invoices.action_print') }}</span>
                    </button>
                @endif
                @if ($hasIssuedPrimary && $hasIssuedSecondary)
                    <div class="hub-doc-table__more-divider" role="separator"></div>
                @endif
                @if ($actions['resend_zatca'] ?? false)
                    @if (($canResubmitZatca ?? false) && ($actions['resend_zatca_enabled'] ?? false))
                        <button
                            type="button"
                            class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                            role="menuitem"
                            wire:click="resubmitInvoice({{ $invoiceId }})"
                            wire:loading.attr="disabled"
                            wire:target="resubmitInvoice({{ $invoiceId }})"
                            data-testid="hub-row-action-zatca-resubmit"
                        >
                            <x-hub.action-icon icon="resend" />
                            <span>{{ $actions['resend_zatca_label'] ?? __('invoices.action_resend_zatca') }}</span>
                        </button>
                    @else
                        <span
                            class="hub-doc-table__more-item hub-doc-table__more-item--disabled"
                            role="menuitem"
                            aria-disabled="true"
                            title="{{ __('invoices.zatca_resubmit_disabled_no_zheart') }}"
                            data-testid="hub-row-action-zatca-resubmit-disabled"
                        >
                            <x-hub.action-icon icon="resend" />
                            <span>{{ $actions['resend_zatca_label'] ?? __('invoices.action_resend_zatca') }}</span>
                        </span>
                    @endif
                @endif
                @if ($actions['show_simplified_correction_guidance'] ?? false)
                    <button
                        type="button"
                        class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                        role="menuitem"
                        wire:click="issueCorrectiveCreditNote({{ $invoiceId }})"
                        wire:loading.attr="disabled"
                        wire:target="issueCorrectiveCreditNote({{ $invoiceId }})"
                        data-testid="hub-row-action-issue-credit"
                    >
                        <x-hub.action-icon icon="credit" />
                        <span>{{ __('invoices.correction.issue_credit') }}</span>
                    </button>
                @endif
                @if ($actions['correct_rejected'] ?? false)
                    <button
                        type="button"
                        class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                        role="menuitem"
                        wire:click="issueCorrectedInvoice({{ $invoiceId }})"
                        wire:loading.attr="disabled"
                        wire:target="issueCorrectedInvoice({{ $invoiceId }})"
                        data-testid="hub-row-action-issue-corrected"
                    >
                        <x-hub.action-icon icon="document" />
                        <span>{{ __('invoices.correction.issue_new') }}</span>
                    </button>
                @endif
                @if ($hasRecordPaymentOnPage)
                    <button
                        type="button"
                        class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                        role="menuitem"
                        wire:click="prepareRecordPayment({{ $invoiceId }})"
                        data-testid="hub-row-action-record-payment"
                    >
                        <x-hub.action-icon icon="payment" />
                        <span>{{ __('invoices.more_record_payment') }}</span>
                    </button>
                @elseif ($hasRecordPaymentLink)
                    <a class="hub-doc-table__more-item" role="menuitem" href="{{ $more['record_payment'] }}">
                        <x-hub.action-icon icon="payment" />
                        <span>{{ __('invoices.more_record_payment') }}</span>
                    </a>
                @endif
                @if (filled($more['credit_note'] ?? null))
                    <a class="hub-doc-table__more-item" role="menuitem" href="{{ $more['credit_note'] }}">
                        <x-hub.action-icon icon="credit" />
                        <span>{{ __('invoices.more_credit_note') }}</span>
                    </a>
                @elseif ($actions['can_issue_credit_note'] ?? false)
                    <button
                        type="button"
                        class="hub-doc-table__more-item"
                        role="menuitem"
                        wire:click="issueCreditNote({{ $invoiceId }})"
                        wire:confirm="{{ __('invoices.confirm_issue_credit_note', ['number' => $invoiceId]) }}"
                        wire:loading.attr="disabled"
                        wire:target="issueCreditNote({{ $invoiceId }})"
                        data-testid="hub-row-action-issue-credit-note"
                    >
                        <x-hub.action-icon icon="credit" />
                        <span>{{ __('invoices.more_credit_note') }}</span>
                    </button>
                @endif
                @if (filled($more['duplicate'] ?? null))
                    <a class="hub-doc-table__more-item" role="menuitem" href="{{ $more['duplicate'] }}">
                        <x-hub.action-icon icon="document" />
                        <span>{{ __('invoices.more_duplicate') }}</span>
                    </a>
                @endif
            @endif
        @elseif ($draftToolbar)
            @if ($actions['authorize_draft'] ?? false)
                <button
                    type="button"
                    class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                    role="menuitem"
                    wire:click="authorizeDraft({{ $invoiceId }})"
                    wire:confirm="{{ __('invoices.authorize_draft_confirm') }}"
                    wire:loading.attr="disabled"
                    wire:target="authorizeDraft({{ $invoiceId }})"
                    data-testid="hub-draft-action-authorize"
                >
                    {{ __('invoices.action_authorize_draft') }}
                </button>
            @endif
            @if ($actions['issue_draft'] ?? false)
                <button
                    type="button"
                    class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                    role="menuitem"
                    wire:click="issueDraft({{ $invoiceId }})"
                    wire:confirm="{{ __('invoices.issue_draft_confirm') }}"
                    wire:loading.attr="disabled"
                    wire:target="issueDraft({{ $invoiceId }})"
                    data-testid="hub-draft-action-issue"
                >
                    {{ __('invoices.action_issue_draft') }}
                </button>
            @endif
            @if ($actions['delete_draft'] ?? false)
                <button
                    type="button"
                    class="hub-doc-table__more-item text-red-700"
                    role="menuitem"
                    wire:click="deleteDraft({{ $invoiceId }})"
                    wire:confirm="{{ __('invoices.delete_draft_confirm') }}"
                    data-testid="hub-draft-action-delete"
                >
                    {{ __('invoices.action_delete_draft') }}
                </button>
            @endif
        @else
            @if ($actions['preview_draft'] ?? false && filled($actions['preview_draft_url'] ?? null))
                <a
                    class="hub-doc-table__more-item"
                    role="menuitem"
                    href="{{ $actions['preview_draft_url'] }}"
                    target="_blank"
                    rel="noopener"
                    data-testid="hub-draft-action-preview"
                >{{ __('invoices.action_preview_draft') }}</a>
            @endif
            @if ($actions['authorize_draft'] ?? false)
                <button
                    type="button"
                    class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                    role="menuitem"
                    wire:click="authorizeDraft({{ $invoiceId }})"
                    wire:confirm="{{ __('invoices.authorize_draft_confirm') }}"
                    wire:loading.attr="disabled"
                    wire:target="authorizeDraft({{ $invoiceId }})"
                    data-testid="hub-draft-action-authorize"
                >
                    {{ __('invoices.action_authorize_draft') }}
                </button>
            @endif
            @if ($actions['issue_draft'] ?? false)
                <button
                    type="button"
                    class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                    role="menuitem"
                    wire:click="issueDraft({{ $invoiceId }})"
                    wire:confirm="{{ __('invoices.issue_draft_confirm') }}"
                    wire:loading.attr="disabled"
                    wire:target="issueDraft({{ $invoiceId }})"
                    data-testid="hub-draft-action-issue"
                >
                    {{ __('invoices.action_issue_draft') }}
                </button>
            @endif
            @if ($actions['edit'] ?? false)
                <a class="hub-doc-table__more-item" role="menuitem" href="{{ $actions['edit_url'] }}" data-testid="hub-draft-action-edit">{{ __('invoices.action_edit') }}</a>
            @endif
            @if (($actions['record_payment'] ?? false) && filled($more['record_payment'] ?? null))
                <a class="hub-doc-table__more-item" role="menuitem" href="{{ $more['record_payment'] }}">{{ __('invoices.more_record_payment') }}</a>
            @endif
            @if (filled($more['credit_note'] ?? null))
                <a class="hub-doc-table__more-item" role="menuitem" href="{{ $more['credit_note'] }}">{{ __('invoices.more_credit_note') }}</a>
            @elseif ($actions['can_issue_credit_note'] ?? false)
                <button
                    type="button"
                    class="hub-doc-table__more-item"
                    role="menuitem"
                    wire:click="issueCreditNote({{ $invoiceId }})"
                    wire:confirm="{{ __('invoices.confirm_issue_credit_note', ['number' => $invoiceId]) }}"
                    wire:loading.attr="disabled"
                    wire:target="issueCreditNote({{ $invoiceId }})"
                    data-testid="hub-row-action-issue-credit-note-mobile"
                >
                    {{ __('invoices.more_credit_note') }}
                </button>
            @endif
            @if (filled($more['duplicate'] ?? null))
                <a class="hub-doc-table__more-item" role="menuitem" href="{{ $more['duplicate'] }}">{{ __('invoices.more_duplicate') }}</a>
            @endif
            @if (($actions['resend_zatca'] ?? false) && ($actions['resend_zatca_enabled'] ?? false) && $canResubmitZatca)
                <button
                    type="button"
                    class="hub-doc-table__more-item hub-doc-table__more-item--accent"
                    role="menuitem"
                    wire:click="resubmitInvoice({{ $invoiceId }})"
                    wire:loading.attr="disabled"
                    wire:target="resubmitInvoice({{ $invoiceId }})"
                >
                    {{ $actions['resend_zatca_label'] ?? __('invoices.action_resend_zatca') }}
                </button>
            @endif
            @if ($actions['delete_draft'] ?? false)
                <button
                    type="button"
                    class="hub-doc-table__more-item text-red-700"
                    role="menuitem"
                    wire:click="deleteDraft({{ $invoiceId }})"
                    wire:confirm="{{ __('invoices.delete_draft_confirm') }}"
                    data-testid="hub-draft-action-delete"
                >
                    {{ __('invoices.action_delete_draft') }}
                </button>
            @endif
        @endif
    </x-hub.more-menu>
@endif
