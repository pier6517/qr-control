<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = [
        'company_id', 'auto_absence_enabled', 'absence_check_time',
        'report_auto_send', 'report_send_time', 'report_recipient_email',
    ];

    protected $casts = [
        'auto_absence_enabled' => 'boolean',
        'report_auto_send'     => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}