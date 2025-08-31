<?php // app/Models/Product.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model {
  protected $fillable = [
    'service_id','server_id','category_id','name',
    'cost_price','sale_price','qty','date','status'
  ];
  protected $casts = [
    'date' => 'date',
    'cost_price' => 'decimal:2',
    'sale_price' => 'decimal:2',
  ];
  public function category(): BelongsTo {
    return $this->belongsTo(Category::class);
  }
}
