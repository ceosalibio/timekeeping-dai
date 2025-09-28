<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    
    /** @use HasFactory<\Database\Factories\ScheduleFactory> */
    use HasFactory, SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'shift_id',
        'employee_id',
        'schedule_date',
        'holiday',
        'work_suspended',
        'remarks',
        'created_by',
        'updated_by',
    ];

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function workSuspension()
    {
        return $this->belongsTo(WorkSuspension::class, 'work_suspended', 'id');
    }

    public function holiday()
    {
        return $this->belongsTo(Holiday::class, 'holiday', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }

    /**
     * Get the time entries for the schedule.
     */
    public function timeEntries()
    {
        return $this->hasMany(TimeEntry::class);
    }
}
