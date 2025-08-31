<?php // database/migrations/2025_08_31_000005_add_user_seed_admin.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
  public function up(): void {
    DB::table('users')->insert([
      'name' => 'Admin',
      'email' => 'admin@rajahemat.my.id',
      'password' => Hash::make('antijebol19@'),
      'created_at' => now(),
      'updated_at' => now(),
    ]);
  }
  public function down(): void {
    DB::table('users')->where('email', 'admin@rajahemat.local')->delete();
  }
};
