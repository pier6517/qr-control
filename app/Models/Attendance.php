<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id', 'company_id', 'type', 'timestamp',
        'day_of_week', 'is_late', 'delay_minutes', 'is_auto',
        'qr_token_used', 'ip_address', 'registered_by', 'notes',
    ];

    protected $casts = [
        'timestamp'     => 'datetime',
        'is_late'       => 'boolean',
        'is_auto'       => 'boolean',
        'delay_minutes' => 'integer',
        'day_of_week'   => 'integer',
    ];

    // ── Relaciones ────────────────────────────────────────────

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // ── Scopes ────────────────────────────────────────────────

    public function scopeForCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeToday($query)
    {
        $start = Carbon::now('America/Bogota')->startOfDay()->utc();
        $end   = Carbon::now('America/Bogota')->endOfDay()->utc();
        return $query->whereBetween('timestamp', [$start, $end]);
    }

    public function scopeByDate($query, string $date)
    {
        $start = Carbon::parse($date, 'America/Bogota')->startOfDay()->utc();
        $end   = Carbon::parse($date, 'America/Bogota')->endOfDay()->utc();
        return $query->whereBetween('timestamp', [$start, $end]);
    }

    public function scopeByDateRange($query, string $from, string $to)
    {
        $start = Carbon::parse($from, 'America/Bogota')->startOfDay()->utc();
        $end   = Carbon::parse($to, 'America/Bogota')->endOfDay()->utc();
        return $query->whereBetween('timestamp', [$start, $end]);
    }

    public function scopeEntries($query)
    {
        return $query->where('type', 'in');
    }

    public function scopeExits($query)
    {
        return $query->where('type', 'out');
    }

    public function scopeLate($query)
    {
        return $query->where('is_late', true);
    }

    public function scopeAbsences($query)
    {
        return $query->where('type', 'absence');
    }

    public function scopeByArea($query, string $area)
    {
        return $query->whereHas('employee', fn($q) => $q->where('area', $area));
    }

    // ── Helpers ───────────────────────────────────────────────

    public function getTypeLabel(): string
    {
        return match($this->type) {
            'in'      => '🟢 Entrada',
            'out'     => '🔴 Salida',
            'absence' => '⚫ Falta',
            default   => $this->type,
        };
    }

    public function getDelayText(): string
    {
        if (!$this->is_late || $this->delay_minutes === 0) {
            return 'A tiempo';
        }
        $h = intdiv($this->delay_minutes, 60);
        $m = $this->delay_minutes % 60;
        return $h > 0 ? "{$h}h {$m}m de retraso" : "{$m}m de retraso";
    }
}