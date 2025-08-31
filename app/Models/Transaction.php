<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        'invoice_no','project','customer','status','total_amount','discount_percent',
    ];

    protected $casts = [
        'total_amount'     => 'float',
        'discount_percent' => 'integer',
    ];

    public function items(): HasMany {
        return $this->hasMany(TransactionItem::class);
    }
}
