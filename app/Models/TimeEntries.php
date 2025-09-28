<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class TimeEntries extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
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

    /**
     * Get the employee that owns the time entry.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }

    /**
     * Get the schedule associated with the time entry.
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * Get the shift through the schedule.
     */
    public function shift(): HasOneThrough
    {
        return $this->hasOneThrough(
            Shift::class,
            Schedule::class,
            'id',
            'id',
            'schedule_id',
            'shift_id'
        );
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'time_in' => 'datetime',
        'time_out' => 'datetime',
        'break_in' => 'datetime',
        'break_out' => 'datetime',
        'on_leave' => 'boolean',
        'is_approved' => 'boolean',
        'with_dtr_corrected' => 'boolean'
    ];
}