<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('suppliers')) {
            Schema::table('suppliers', function (Blueprint $table): void {
                if (! Schema::hasColumn('suppliers', 'vat_number')) {
                    $table->string('vat_number', 32)->nullable()->after('name');
                }
            });
        }

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table): void {
                if (! Schema::hasColumn('purchases', 'supplier_invoice_number')) {
                    $table->string('supplier_invoice_number', 64)->nullable()->after('purchase_number');
                }
                if (! Schema::hasColumn('purchases', 'vat_category')) {
                    $table->string('vat_category', 16)->default('standard')->after('supplier_invoice_number');
                }
                if (! Schema::hasColumn('purchases', 'vat_amount')) {
                    $table->decimal('vat_amount', 12, 2)->default(0)->after('vat_category');
                }
                if (! Schema::hasColumn('purchases', 'is_vat_deductible')) {
                    $table->boolean('is_vat_deductible')->default(true)->after('vat_amount');
                }
            });
        }

        if (Schema::hasTable('business_expenses')) {
            Schema::table('business_expenses', function (Blueprint $table): void {
                if (! Schema::hasColumn('business_expenses', 'supplier_invoice_number')) {
                    $table->string('supplier_invoice_number', 64)->nullable()->after('vendor');
                }
                if (! Schema::hasColumn('business_expenses', 'supplier_vat_number')) {
                    $table->string('supplier_vat_number', 32)->nullable()->after('supplier_invoice_number');
                }
                if (! Schema::hasColumn('business_expenses', 'vat_category')) {
                    $table->string('vat_category', 16)->default('standard')->after('amount_ex_vat');
                }
                if (! Schema::hasColumn('business_expenses', 'vat_amount')) {
                    $table->decimal('vat_amount', 12, 2)->default(0)->after('vat_category');
                }
                if (! Schema::hasColumn('business_expenses', 'is_vat_deductible')) {
                    $table->boolean('is_vat_deductible')->default(true)->after('vat_amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('business_expenses')) {
            Schema::table('business_expenses', function (Blueprint $table): void {
                foreach (['supplier_invoice_number', 'supplier_vat_number', 'vat_category', 'vat_amount', 'is_vat_deductible'] as $column) {
                    if (Schema::hasColumn('business_expenses', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table): void {
                foreach (['supplier_invoice_number', 'vat_category', 'vat_amount', 'is_vat_deductible'] as $column) {
                    if (Schema::hasColumn('purchases', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
