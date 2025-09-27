<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class TimeEntries extends Model
{
    //
    use HasFactory, SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'schedule_id',
        'time_in',
        'time_out',
        'break_in',
        'break_out',
        'on_leave',
        'leave_type',
        'is_approved',
        'with_dtr_corrected',
        'source',
        'status',
        'accomplishment_report',
        'remarks',
        'created_by',
        'updated_by',
    ];
}
