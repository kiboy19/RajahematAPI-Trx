<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    protected $fillable = [
        'transaction_id',
        'product_id',
        'service_id',
        'service_name',
        'qty',
        'content_count',
        'unit_price',
        'subtotal',
        // kolom biaya (jika ada di DB)
        'unit_cost',
        'cost_subtotal',
    ];

    protected $casts = [
        'qty'            => 'integer',
        'content_count'  => 'integer',
        'unit_price'     => 'float',
        'subtotal'       => 'float',
        'unit_cost'      => 'float',
        'cost_subtotal'  => 'float',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
