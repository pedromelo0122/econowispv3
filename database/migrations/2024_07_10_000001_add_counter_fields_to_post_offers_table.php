<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_offers', function (Blueprint $table) {
            if (!Schema::hasColumn('post_offers', 'counter_amount')) {
                $table->decimal('counter_amount', 15, 2)->nullable()->after('amount');
            }

            if (!Schema::hasColumn('post_offers', 'counter_message')) {
                $table->text('counter_message')->nullable()->after('counter_amount');
            }

            if (!Schema::hasColumn('post_offers', 'counter_sent_at')) {
                $table->timestamp('counter_sent_at')->nullable()->after('counter_message');
            }
        });

        // Ensure existing records have a currency assigned for formatting fallback
        if (Schema::hasColumn('post_offers', 'currency_code')) {
            $defaultCurrency = config('currency.code') ?? config('app.currency') ?? 'USD';

            DB::table('post_offers')
                ->whereNull('currency_code')
                ->update(['currency_code' => $defaultCurrency]);
        }
    }

    public function down(): void
    {
        Schema::table('post_offers', function (Blueprint $table) {
            if (Schema::hasColumn('post_offers', 'counter_sent_at')) {
                $table->dropColumn('counter_sent_at');
            }

            if (Schema::hasColumn('post_offers', 'counter_message')) {
                $table->dropColumn('counter_message');
            }

            if (Schema::hasColumn('post_offers', 'counter_amount')) {
                $table->dropColumn('counter_amount');
            }
        });
    }
};