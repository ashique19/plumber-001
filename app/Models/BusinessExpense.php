<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessExpense extends Model
{
    public const VAT_CATEGORIES = ['standard', 'zero', 'exempt', 'non_vat'];

    protected $fillable = [
        'branch_id',
        'spent_on',
        'category',
        'vendor',
        'supplier_invoice_number',
        'supplier_vat_number',
        'description',
        'amount_ex_vat',
        'vat_category',
        'vat_amount',
        'is_vat_deductible',
        'recorded_by_staff_user_id',
    ];

    protected function casts(): array
    {
        return [
            'spent_on' => 'date',
            'amount_ex_vat' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'is_vat_deductible' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'recorded_by_staff_user_id');
    }
}
