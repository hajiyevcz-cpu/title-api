<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderArticle extends Model
{
    protected $table = 'orders_article';

    public $timestamps = false;

    protected $fillable = [
        'orders_id',
        'article_id',
        'amount',
        'price',
        'price_eur',
        'currency',
        'measure',
        'weight',
        'packaging_count',
        'pallet',
        'packaging',
        'swimming_pool',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'orders_id');
    }
}
