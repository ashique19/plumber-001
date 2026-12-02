<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    public const VAT_CATEGORIES = ['standard', 'zero', 'exempt', 'non_vat'];

    protected $fillable = [
        'branch_id',
        'supplier_id',
        'purchase_number',
        'supplier_invoice_number',
        'vat_category',
        'vat_amount',
        'is_vat_deductible',
        'purchased_at',
        'notes',
        'created_by_staff_user_id',
    ];

    protected function casts(): array
    {
        return [
            'purchased_at' => 'datetime',
            'vat_amount' => 'decimal:2',
            'is_vat_deductible' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseLine::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'created_by_staff_user_id');
    }
}
