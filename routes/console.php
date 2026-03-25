<?php

use App\Jobs\GenerateDailyReports;
use App\Jobs\ProcessAutoAbsences;
use Illuminate\Support\Facades\Schedule;

// Generar reportes diarios a las 11:50 PM
Schedule::job(new GenerateDailyReports)->dailyAt('23:50');

// Procesar faltas automáticas a las 11:59 PM
Schedule::job(new ProcessAutoAbsences)->dailyAt('23:59');

// Limpiar logs antiguos cada mes
Schedule::command('queue:prune-failed --hours=720')->monthly();