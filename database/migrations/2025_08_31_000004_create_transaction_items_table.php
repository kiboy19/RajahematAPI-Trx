<?php // database/migrations/2025_08_31_000004_create_transaction_items_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('transaction_items', function (Blueprint $table) {
      $table->id();
      $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
      $table->foreignId('product_id')->constrained()->cascadeOnDelete();
      $table->string('service_id');
      $table->string('service_name');
      $table->integer('qty');
      $table->decimal('unit_cost', 15, 2);
      $table->decimal('unit_price', 15, 2);
      $table->decimal('subtotal', 15, 2);
      $table->timestamps();

      $table->index(['transaction_id','product_id']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('transaction_items');
  }
};
