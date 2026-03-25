<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id', 'shift_id', 'internal_id', 'dni',
        'full_name', 'area', 'position', 'email', 'phone',
        'active', 'qr_token', 'qr_url', 'qr_image_path',
        'qr_generated_at', 'qr_invalidated_at',
         'base_salary', 'salary_type',
    ];

    protected $casts = [
        'active'             => 'boolean',
        'qr_generated_at'    => 'datetime',
        'qr_invalidated_at'  => 'datetime',
    ];

    protected $hidden = ['qr_token'];

    // ── Global Scope Multi-tenant ─────────────────────────────

   protected static function booted(): void
{
    static::addGlobalScope('company', function (Builder $builder) {
        if (auth()->check() && !auth()->user()->isSuperAdmin()) {
            $builder->where('company_id', auth()->user()->company_id);
        }
    });

    static::creating(function (Employee $employee) {
        $employee->qr_token      = \Illuminate\Support\Str::random(40);
        $employee->qr_generated_at = now();
    });
}
    // ── Relaciones ────────────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function todayAttendances()
    {
        return $this->hasMany(Attendance::class)
                    ->whereDate('timestamp', today());
    }

    // ── Scopes ────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeForCompany($query, int $companyId)
    {
        return $query->withoutGlobalScope('company')
                     ->where('company_id', $companyId);
    }

    public function scopeByArea($query, string $area)
    {
        return $query->where('area', $area);
    }

    public function scopeByShift($query, int $shiftId)
    {
        return $query->where('shift_id', $shiftId);
    }

    // ── Helpers ───────────────────────────────────────────────

    public function isQrValid(): bool
    {
        return $this->active && is_null($this->qr_invalidated_at);
    }

    public function invalidateQr(): void
    {
        $this->update(['qr_invalidated_at' => now()]);
    }

    public function getQrImageUrlAttribute(): ?string
    {
        return $this->qr_image_path
            ? asset('storage/' . $this->qr_image_path)
            : null;
    }

    public function getFirstNameAttribute(): string
    {
        return explode(' ', $this->full_name)[0];
    }
}