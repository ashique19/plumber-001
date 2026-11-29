@if ($showProductActionModal && $productAction)
    @php
        $priceInc = number_format(
            \App\Support\VatPricing::incFromEx((float) $productAction->price_ex_vat, (float) $productAction->vat_rate),
            2,
        );
        $canInvoice = auth('staff')->user()?->can('invoices.issue') ?? false;
    @endphp
    <x-modal
        :show="true"
        :title="$productAction->displayName()"
        close-wire="closeProductActions"
        size="md"
        data-testid="catalog-product-action-modal"
    >
        <div class="space-y-4">
            {{-- Product Overview Hero Card --}}
            <div class="catalog-action-hero">
                <div class="catalog-action-hero__avatar">
                    @if ($productAction->image_url)
                        <img src="{{ asset($productAction->image_url) }}" alt="" class="catalog-action-hero__img" loading="lazy">
                    @else
                        <div class="catalog-action-hero__placeholder">
                            <span class="catalog-action-hero__initials">{{ \App\Support\Catalog\ProductGallery::initials($productAction) }}</span>
                        </div>
                    @endif
                </div>

                <div class="catalog-action-hero__content">
                    <div class="catalog-action-hero__badges">
                        <span class="catalog-action-badge catalog-action-badge--type">
                            {{ $productAction->itemType()->label() }}
                        </span>
                        @if ($productAction->is_active)
                            <span class="catalog-action-badge catalog-action-badge--active">
                                {{ __('catalog.active') }}
                            </span>
                        @else
                            <span class="catalog-action-badge catalog-action-badge--inactive">
                                {{ __('catalog.inactive') }}
                            </span>
                        @endif
                    </div>

                    <div class="catalog-action-hero__stats">
                        <div class="catalog-action-stat">
                            <span class="catalog-action-stat__label">{{ __('catalog.price') }}</span>
                            <span class="catalog-action-stat__value">{{ $priceInc }} {{ __('dashboard.sar') }}</span>
                        </div>

                        @if (($productStockReady ?? false) && $productAction->track_stock)
                            <div class="catalog-action-stat">
                                <span class="catalog-action-stat__label">{{ __('catalog.stock_on_hand') }}</span>
                                <span class="catalog-action-stat__value">{{ number_format((float) $productAction->stock_quantity, 0) }}</span>
                            </div>
                        @else
                            <div class="catalog-action-stat">
                                <span class="catalog-action-stat__label">{{ __('catalog.category') }}</span>
                                <span class="catalog-action-stat__value truncate text-xs">{{ $productAction->category?->displayName() ?? '—' }}</span>
                            </div>
                        @endif
                    </div>

                    @if (filled($productAction->displayDescription()))
                        <p class="catalog-action-hero__desc" dir="auto">{{ \Illuminate\Support\Str::limit($productAction->displayDescription(), 120) }}</p>
                    @endif
                </div>
            </div>

            {{-- Primary Action: Add to invoice --}}
            @if ($canInvoice)
                <div>
                    @if ($productAction->is_active)
                        <a
                            class="catalog-action-primary-btn"
                            href="{{ route('admin.invoices.issue', ['mode' => 'simplified', 'add_product' => $productAction->id, 'locale' => app()->getLocale()]) }}"
                        >
                            <x-hub.action-icon icon="cart" />
                            <span>{{ __('catalog.action_add_to_invoice') }}</span>
                        </a>
                    @else
                        <button
                            type="button"
                            class="catalog-action-primary-btn catalog-action-primary-btn--disabled cursor-not-allowed opacity-50 shadow-none pointer-events-none"
                            disabled
                            aria-disabled="true"
                        >
                            <x-hub.action-icon icon="cart" />
                            <span>{{ __('catalog.action_add_to_invoice') }}</span>
                        </button>
                    @endif
                </div>
            @endif

            {{-- Management Actions: Edit and Delete on the same line --}}
            @if ($canWrite)
                <div class="grid grid-cols-2 gap-2.5">
                    {{-- Edit Product --}}
                    <button
                        type="button"
                        class="catalog-action-btn catalog-action-btn--secondary"
                        wire:click="startProduct({{ $productAction->id }})"
                    >
                        <x-hub.action-icon icon="edit" />
                        <span>{{ __('catalog.edit') }}</span>
                    </button>

                    {{-- Delete Product --}}
                    <button
                        type="button"
                        class="catalog-action-btn catalog-action-btn--danger"
                        wire:click="deleteProduct({{ $productAction->id }})"
                        wire:confirm="{{ __('catalog.confirm_delete_product') }}"
                    >
                        <x-hub.action-icon icon="trash" />
                        <span>{{ __('catalog.delete') }}</span>
                    </button>
                </div>
            @endif
        </div>
    </x-modal>
@endif