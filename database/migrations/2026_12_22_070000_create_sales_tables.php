<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            // Dibuat browser sekali per transaksi. Kiriman ulang dengan kunci sama tidak membuat penjualan baru.
            $table->uuid('client_ref')->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            // Tanggal menurut jam toko (config pos.timezone); created_at tetap UTC.
            $table->date('sale_date');
            $table->decimal('subtotal', 15, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2);
            $table->enum('payment_method', ['cash', 'qris', 'transfer']);
            $table->decimal('paid_amount', 15, 2);
            $table->decimal('change_amount', 15, 2)->default(0);
            $table->enum('status', ['completed', 'cancelled'])->default('completed');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['sale_date', 'status']);
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            // Salinan saat transaksi: struk dan laba lama tidak berubah walau data produk berubah.
            $table->string('product_name');
            $table->string('sku')->nullable();
            $table->string('unit')->nullable();
            $table->integer('qty');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('cost_price', 15, 2);
            $table->decimal('total', 15, 2);
            // Disiapkan untuk promo: nama promo yang dipakai dan baris bonus seharga 0.
            $table->string('promo_name')->nullable();
            $table->boolean('is_bonus')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
