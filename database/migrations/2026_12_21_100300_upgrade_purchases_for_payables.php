<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengubah purchases agar supplier menjadi entitas sendiri (tabel suppliers),
 * serta menambah kolom yang dibutuhkan hutang dan stok.
 *
 * Migrasi data sengaja tidak dilakukan: pemilik proyek memastikan belum ada data
 * pembelian di produksi. Bila purchases ternyata berisi baris, migrasi berhenti
 * dengan pesan jelas agar tidak ada data yang rusak diam-diam, karena
 * purchases.supplier_id lama mengacu ke users, bukan suppliers.
 *
 * Kolom yang dibuat nullable di database (warehouse_id, invoice_number, created_by)
 * diwajibkan oleh aplikasi; SQLite tidak bisa menambah kolom NOT NULL tanpa default.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('purchases')->exists()) {
            throw new RuntimeException(
                'Tabel purchases sudah berisi data. supplier_id lama mengacu ke users, bukan suppliers. '.
                'Pindahkan atau kosongkan data pembelian secara manual sebelum menjalankan migrasi ini.'
            );
        }

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->renameColumn('total_amount', 'total');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->foreign('supplier_id')->references('id')->on('suppliers')->restrictOnDelete();
            $table->string('invoice_number', 50)->nullable()->unique()->after('id');
            $table->foreignId('warehouse_id')->nullable()->after('supplier_id')->constrained('warehouses')->restrictOnDelete();
            $table->decimal('subtotal', 15, 2)->default(0)->after('purchase_date');
            $table->decimal('discount', 15, 2)->default(0)->after('subtotal');
            $table->decimal('tax', 15, 2)->default(0)->after('discount');
            $table->date('due_date')->nullable()->after('tax');
            // Diturunkan dan diperbarui oleh service, tidak pernah diisi klien.
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid')->after('status');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['status', 'payment_status']);
            $table->index('due_date');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->renameColumn('quantity', 'qty');
            $table->renameColumn('unit_price', 'cost_price');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('total', 15, 2)->default(0)->after('cost_price');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('total');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->renameColumn('qty', 'quantity');
            $table->renameColumn('cost_price', 'unit_price');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex(['status', 'payment_status']);
            $table->dropIndex(['due_date']);
            $table->dropForeign(['supplier_id']);
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['created_by']);
            $table->dropUnique(['invoice_number']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['invoice_number', 'warehouse_id', 'subtotal', 'discount', 'tax', 'due_date', 'payment_status', 'created_by']);
            $table->renameColumn('total', 'total_amount');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->foreign('supplier_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
