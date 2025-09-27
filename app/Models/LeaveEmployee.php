<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveEmployee extends Model
{
    /** @use HasFactory<\Database\Factories\LeaveEmployeeFactory> */
    use HasFactory, SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'total_leave',
        'used_leave',
        'remaining_leave',
        'created_by',
        'updated_by',
    ];
}
