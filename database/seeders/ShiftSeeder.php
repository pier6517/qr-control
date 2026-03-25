<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        $shifts = [
            // Empresa 1
            [
                'company_id'        => 1,
                'name'              => 'Turno Mañana',
                'start_time'        => '08:00:00',
                'end_time'          => '17:00:00',
                'tolerance_minutes' => 0,
                'days_of_week'      => json_encode([1, 2, 3, 4, 5]), // Lun-Vie
                'active'            => true,
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
            [
                'company_id'        => 1,
                'name'              => 'Turno Tarde',
                'start_time'        => '14:00:00',
                'end_time'          => '22:00:00',
                'tolerance_minutes' => 0,
                'days_of_week'      => json_encode([1, 2, 3, 4, 5]),
                'active'            => true,
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
            [
                'company_id'        => 1,
                'name'              => 'Turno Noche',
                'start_time'        => '22:00:00',
                'end_time'          => '06:00:00',
                'tolerance_minutes' => 0,
                'days_of_week'      => json_encode([1, 2, 3, 4, 5, 6]),
                'active'            => true,
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
            // Empresa 2
            [
                'company_id'        => 2,
                'name'              => 'Jornada Completa',
                'start_time'        => '09:00:00',
                'end_time'          => '18:00:00',
                'tolerance_minutes' => 0,
                'days_of_week'      => json_encode([1, 2, 3, 4, 5]),
                'active'            => true,
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
        ];

        DB::table('shifts')->insert($shifts);
        $this->command->info('✅ Turnos creados.');
    }
}