<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'discount_percent')) {
                $table->unsignedTinyInteger('discount_percent')->default(0)->after('status');
            }
        });
        Schema::table('transaction_items', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_items', 'content_count')) {
                $table->unsignedInteger('content_count')->default(1)->after('qty');
            }
        });
    }
    public function down(): void {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
        });
        Schema::table('transaction_items', function (Blueprint $table) {
            if (Schema::hasColumn('transaction_items', 'content_count')) {
                $table->dropColumn('content_count');
            }
        });
    }
};
