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
        'managers_can_approve_advance', // Yes: this branch's managers may approve staff advances
        'managers_can_view_company_report', // Yes: this branch's managers may open the Company Report (own branch only)
        'managers_can_approve_expense', // Yes: this branch's managers may approve expenses
        'managers_can_approve_refund',  // Yes: this branch's managers may approve refunds
        'managers_can_approve_damage',  // Yes: this branch's managers may approve damage reports
    ];

    protected $casts = [
        'managers_can_add_staff'       => 'boolean',
        'managers_can_approve_advance' => 'boolean',
        'managers_can_view_company_report' => 'boolean',
        'managers_can_approve_expense' => 'boolean',
        'managers_can_approve_refund'  => 'boolean',
        'managers_can_approve_damage'  => 'boolean',
    ];

    public function companies()
    {
        return $this->hasMany('App\Models\Company');
    }
}
