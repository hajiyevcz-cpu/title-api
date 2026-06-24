<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'orders';

    public $timestamps = false;

    protected $fillable = [
        'hash',
        'user_id',
        'token',
        'number',
        'status',
        'email',
        'name',
        'locale',
        'currency',
        'measure',
        'create_date',
        'update_date',
    ];

    protected $casts = [
        'create_date' => 'datetime',
        'update_date' => 'datetime',
    ];

    public function articles(): HasMany
    {
        return $this->hasMany(OrderArticle::class, 'orders_id');
    }
}
