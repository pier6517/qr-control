<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollPeriod extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'period_start', 'period_end', 'period_type',
        'ordinary_hours', 'extra_day_hours', 'extra_night_hours', 'night_hours',
        'sunday_hours', 'extra_sunday_hours', 'base_salary',
        'ordinary_value', 'extra_day_value', 'extra_night_value',
        'night_value', 'sunday_value', 'extra_sunday_value',
        'total_value', 'status', 'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end'   => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}