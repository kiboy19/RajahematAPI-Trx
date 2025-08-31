<?php // database/migrations/2025_08_31_000002_create_products_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('products', function (Blueprint $table) {
      $table->id();
      $table->string('service_id');   // id layanan
      $table->string('server_id');    // id server
      $table->foreignId('category_id')->constrained()->cascadeOnDelete();
      $table->string('name');         // nama layanan
      $table->decimal('cost_price', 15, 2); // harga modal
      $table->decimal('sale_price', 15, 2); // harga jual
      $table->integer('qty')->default(0);   // jumlah
      $table->date('date')->nullable();     // tanggal (opsional)
      $table->enum('status', ['active','inactive'])->default('active');
      $table->timestamps();

      $table->index(['name', 'category_id']);
      $table->index(['sale_price']);
    });
  }
  public function down(): void {
    Schema::dropIfExists('products');
  }
};
