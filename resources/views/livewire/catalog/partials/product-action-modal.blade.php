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
                    <a
                        class="catalog-action-primary-btn"
                        href="{{ route('admin.invoices.issue', ['mode' => 'simplified', 'add_product' => $productAction->id, 'locale' => app()->getLocale()]) }}"
                    >
                        <x-hub.action-icon icon="cart" />
                        <span>{{ __('catalog.action_add_to_invoice') }}</span>
                    </a>
                </div>
            @endif

            {{-- Management Actions Group --}}
            @if ($canWrite)
                <div class="catalog-action-group">
                    <span class="catalog-action-group__title">{{ __('catalog.view_actions') }}</span>
                    <div class="catalog-action-list">
                        {{-- Edit Product Details --}}
                        <button type="button" class="catalog-action-row group" wire:click="startProduct({{ $productAction->id }})">
                            <span class="flex items-center gap-3">
                                <span class="catalog-action-row__icon-wrap">
                                    <x-hub.action-icon icon="edit" />
                                </span>
                                <span>{{ __('catalog.action_edit') }}</span>
                            </span>
                            <x-app.icon name="chevron" class="catalog-action-row__arrow" />
                        </button>

                        {{-- Adjust Price --}}
                        <button type="button" class="catalog-action-row group" wire:click="startProduct({{ $productAction->id }})">
                            <span class="flex items-center gap-3">
                                <span class="catalog-action-row__icon-wrap">
                                    <x-hub.action-icon icon="price" />
                                </span>
                                <span>{{ __('catalog.action_adjust_price') }}</span>
                            </span>
                            <x-app.icon name="chevron" class="catalog-action-row__arrow" />
                        </button>

                        {{-- Adjust Stock --}}
                        @if ($productStockReady ?? false)
                            <button type="button" class="catalog-action-row group" wire:click="startProduct({{ $productAction->id }})">
                                <span class="flex items-center gap-3">
                                    <span class="catalog-action-row__icon-wrap">
                                        <x-hub.action-icon icon="stock" />
                                    </span>
                                    <span>{{ __('catalog.action_adjust_stock') }}</span>
                                </span>
                                <x-app.icon name="chevron" class="catalog-action-row__arrow" />
                            </button>
                        @endif

                        {{-- Duplicate Product --}}
                        <button type="button" class="catalog-action-row group" wire:click="duplicateProduct({{ $productAction->id }})">
                            <span class="flex items-center gap-3">
                                <span class="catalog-action-row__icon-wrap">
                                    <x-hub.action-icon icon="duplicate" />
                                </span>
                                <span>{{ __('catalog.action_duplicate') }}</span>
                            </span>
                            <x-app.icon name="chevron" class="catalog-action-row__arrow" />
                        </button>

                        {{-- Archive Product (if active) --}}
                        @if ($productAction->is_active)
                            <button type="button" class="catalog-action-row group" wire:click="archiveProduct({{ $productAction->id }})">
                                <span class="flex items-center gap-3">
                                    <span class="catalog-action-row__icon-wrap">
                                        <x-hub.action-icon icon="archive" />
                                    </span>
                                    <span>{{ __('catalog.action_archive') }}</span>
                                </span>
                                <x-app.icon name="chevron" class="catalog-action-row__arrow" />
                            </button>
                        @endif

                        {{-- Delete Product --}}
                        <button
                            type="button"
                            class="catalog-action-row catalog-action-row--danger group"
                            wire:click="deleteProduct({{ $productAction->id }})"
                            wire:confirm="{{ __('catalog.confirm_delete_product') }}"
                        >
                            <span class="flex items-center gap-3">
                                <span class="catalog-action-row__icon-wrap">
                                    <x-hub.action-icon icon="trash" />
                                </span>
                                <span>{{ __('catalog.delete') }}</span>
                            </span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </x-modal>
@endif