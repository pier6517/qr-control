<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'generated_by', 'report_date',
        'type', 'excel_path', 'pdf_path', 'sent_at', 'filters',
    ];

    protected $casts = [
        'report_date' => 'date',
        'sent_at'     => 'datetime',
        'filters'     => 'array',
    ];

    // ── Relaciones ────────────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    // ── Helpers ───────────────────────────────────────────────

    public function getExcelUrlAttribute(): ?string
    {
        return $this->excel_path ? asset('storage/' . $this->excel_path) : null;
    }

    public function getPdfUrlAttribute(): ?string
    {
        return $this->pdf_path ? asset('storage/' . $this->pdf_path) : null;
    }

    public function wasSent(): bool
    {
        return !is_null($this->sent_at);
    }
}