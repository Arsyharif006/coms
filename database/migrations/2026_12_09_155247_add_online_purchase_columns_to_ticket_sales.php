<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautkan transaksi ke pelanggan (pembelian online) dan perluas
     * metode pembayaran dengan metode pembayaran online.
     */
    public function up(): void
    {
        Schema::table('ticket_sales', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->nullable()
                ->after('employee_id')
                ->constrained('customers')
                ->nullOnDelete();
        });

        Schema::table('ticket_sales', function (Blueprint $table) {
            $table->enum('payment_method', ['Cash', 'Debit', 'Other', 'QRIS', 'GoPay', 'Dana', 'Virtual Account'])
                ->default('Cash')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });

        Schema::table('ticket_sales', function (Blueprint $table) {
            $table->enum('payment_method', ['Cash', 'Debit', 'Other'])
                ->default('Cash')
                ->change();
        });
    }
};
