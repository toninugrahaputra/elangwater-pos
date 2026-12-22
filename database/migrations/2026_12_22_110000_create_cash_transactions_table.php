<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hanya catatan manual. Penjualan dan pembayaran supplier dibaca langsung dari tabelnya.
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('cash_number', 50)->unique();
            // transfer = pindah saldo dari `account` ke akun satunya.
            $table->enum('type', ['in', 'out', 'transfer']);
            $table->enum('account', ['cash', 'bank']);
            $table->string('category', 30);
            $table->date('transaction_date');
            $table->decimal('amount', 15, 2);
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
