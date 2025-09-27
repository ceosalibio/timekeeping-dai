<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveCard extends Model
{
    /** @use HasFactory<\Database\Factories\LeaveCardFactory> */
    use HasFactory, SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'leave_employee_id',
        'leave_date',
        'leave_type',
        'status',
        'reason',
        'remarks',
        'created_by',
        'updated_by',
    ];
}
