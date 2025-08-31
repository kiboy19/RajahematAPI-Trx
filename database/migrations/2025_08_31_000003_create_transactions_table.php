<?php // database/migrations/2025_08_31_000003_create_transactions_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('transactions', function (Blueprint $table) {
      $table->id();
      $table->string('invoice_no')->unique();
      $table->string('project')->nullable();
      $table->string('customer')->nullable();
      $table->enum('status', ['Paid','Unpaid','Canceled'])->default('Unpaid');
      $table->decimal('total_amount', 15, 2)->default(0);
      $table->timestamps();

      $table->index(['created_at','status']);
      $table->index(['invoice_no']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('transactions');
  }
};
