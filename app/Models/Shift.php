<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'name', 'start_time',
        'end_time', 'tolerance_minutes', 'days_of_week', 'active',
    ];

    protected $casts = [
        'days_of_week'      => 'array',
        'active'            => 'boolean',
        'tolerance_minutes' => 'integer',
    ];

    // ── Relaciones ────────────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    // ── Scopes ────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeForCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    // ── Helpers ───────────────────────────────────────────────

    public function isWorkingDay(int $dayOfWeek): bool
    {
        return in_array($dayOfWeek, $this->days_of_week);
    }

    public function getDayNamesAttribute(): string
    {
        $names = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        return implode(', ', array_map(fn($d) => $names[$d], $this->days_of_week));
    }
}