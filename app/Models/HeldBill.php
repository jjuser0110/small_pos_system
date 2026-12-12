<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeldBill extends Model
{
    protected $fillable = [
        'user_id',
        'branch_id',
        'company_id',
        'label',
        'items',
        'total_item',
        'total_price',
    ];

    protected $casts = [
        'items' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
