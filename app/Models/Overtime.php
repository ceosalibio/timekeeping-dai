<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Overtime extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'overtime_date',
        'time_in',
        'time_out',
        'total_hours',
        'approval_status',
        'approved_by',
        'reason',
        'created_by',
        'updated_by',
    ];
}
