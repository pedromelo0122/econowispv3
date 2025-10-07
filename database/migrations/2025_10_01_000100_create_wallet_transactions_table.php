<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_account_id')->constrained('wallet_accounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('currency_code', 3);
            $table->foreignId('escrow_transaction_id')->nullable()->constrained('escrow_transactions')->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->string('type');
            $table->string('direction');
            $table->decimal('amount', 18, 8);
            $table->string('status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('provider_reference')->nullable();
            $table->json('meta')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies');
            $table->index(['user_id', 'status']);
            $table->index(['wallet_account_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};