<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'branch_name',
        'branch_code',
        'managers_can_add_staff',   // ticked: this branch's managers may open staff accounts
    ];

    protected $casts = ['managers_can_add_staff' => 'boolean'];

    public function companies()
    {
        return $this->hasMany('App\Models\Company');
    }
}
