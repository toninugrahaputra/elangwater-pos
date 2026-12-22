<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_number', 50)->unique();
            // Satu penjualan paling banyak satu DO; semua barangnya dikirim sekaligus.
            $table->foreignId('sale_id')->unique()->constrained('sales')->restrictOnDelete();
            $table->enum('status', ['waiting', 'shipping', 'delivered', 'failed', 'cancelled'])->default('waiting');
            $table->string('recipient_name', 100);
            $table->string('phone', 30);
            $table->string('address', 500);
            $table->date('scheduled_date');
            $table->string('driver_name', 100)->nullable();
            $table->string('notes', 255)->nullable();
            $table->string('received_by', 100)->nullable();
            // Berkas di disk privat: foto bukti bisa memuat rumah dan wajah pelanggan.
            $table->string('proof_path')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'scheduled_date']);
        });

        // Riwayat status, termasuk alasan setiap kali pengiriman gagal.
        Schema::create('delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->restrictOnDelete();
            $table->string('status', 20);
            $table->string('note', 255)->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_logs');
        Schema::dropIfExists('deliveries');
    }
};
