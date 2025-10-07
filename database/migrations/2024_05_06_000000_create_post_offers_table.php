<?php

use App\Enums\PostOfferStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
        /**
         * Run the migrations.
         */
        public function up(): void
        {
                Schema::create('post_offers', function (Blueprint $table) {
                        $table->id();
                        $table->foreignId('post_id')->constrained()->cascadeOnDelete();
                        $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
                        $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
                        $table->decimal('amount', 15, 2);
                        $table->string('currency_code', 3);
                        $table->text('message')->nullable();
                        $table->string('status')->default(PostOfferStatus::Pending->value);
                        $table->timestamps();

                        $table->foreign('currency_code')->references('code')->on('currencies');
                        $table->index(['post_id', 'buyer_id']);
                        $table->index(['seller_id']);
                        $table->index(['status']);
                });
        }

        /**
         * Reverse the migrations.
         */
        public function down(): void
        {
                Schema::dropIfExists('post_offers');
        }
};