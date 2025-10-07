<?php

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
                Schema::table('posts', function (Blueprint $table) {
                        if (!Schema::hasColumn('posts', 'is_sold')) {
                                $table->boolean('is_sold')->default(false)->after('featured');
                        }

                        if (!Schema::hasColumn('posts', 'sold_at')) {
                                $table->timestamp('sold_at')->nullable()->after('is_sold');
                        }
                });
        }

        /**
         * Reverse the migrations.
         */
        public function down(): void
        {
                Schema::table('posts', function (Blueprint $table) {
                        if (Schema::hasColumn('posts', 'sold_at')) {
                                $table->dropColumn('sold_at');
                        }

                        if (Schema::hasColumn('posts', 'is_sold')) {
                                $table->dropColumn('is_sold');
                        }
                });
        }
};