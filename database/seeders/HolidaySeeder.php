<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            // Fijos
            ['date' => '2026-01-01', 'name' => 'Año Nuevo',                    'is_recurring' => true],
            ['date' => '2026-05-01', 'name' => 'Día del Trabajo',              'is_recurring' => true],
            ['date' => '2026-07-20', 'name' => 'Día de la Independencia',      'is_recurring' => true],
            ['date' => '2026-08-07', 'name' => 'Batalla de Boyacá',            'is_recurring' => true],
            ['date' => '2026-12-08', 'name' => 'Inmaculada Concepción',        'is_recurring' => true],
            ['date' => '2026-12-25', 'name' => 'Navidad',                      'is_recurring' => true],

            // Emiliani (se trasladan al lunes siguiente)
            ['date' => '2026-01-12', 'name' => 'Reyes Magos',                  'is_recurring' => false],
            ['date' => '2026-03-23', 'name' => 'San José',                     'is_recurring' => false],
            ['date' => '2026-06-29', 'name' => 'San Pedro y San Pablo',        'is_recurring' => false],
            ['date' => '2026-08-17', 'name' => 'Asunción de la Virgen',        'is_recurring' => false],
            ['date' => '2026-10-12', 'name' => 'Día de la Raza',               'is_recurring' => false],
            ['date' => '2026-11-02', 'name' => 'Todos los Santos',             'is_recurring' => false],
            ['date' => '2026-11-16', 'name' => 'Independencia de Cartagena',   'is_recurring' => false],

            // Semana Santa 2026
            ['date' => '2026-04-02', 'name' => 'Jueves Santo',                 'is_recurring' => false],
            ['date' => '2026-04-03', 'name' => 'Viernes Santo',                'is_recurring' => false],

            // Corpus Christi y Sagrado Corazón
            ['date' => '2026-06-04', 'name' => 'Ascensión del Señor',          'is_recurring' => false],
            ['date' => '2026-06-25', 'name' => 'Corpus Christi',               'is_recurring' => false],
            ['date' => '2026-07-02', 'name' => 'Sagrado Corazón',              'is_recurring' => false],
        ];

        foreach ($holidays as $holiday) {
            DB::table('holidays')->updateOrInsert(
                ['date' => $holiday['date']],
                array_merge($holiday, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}