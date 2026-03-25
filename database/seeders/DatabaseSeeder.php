<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,  // 1ro: roles y permisos
            CompanySeeder::class,               // 2do: empresas
            UserSeeder::class,                  // 3ro: usuarios (necesita empresas)
            ShiftSeeder::class,                 // 4to: turnos (necesita empresas)
            EmployeeSeeder::class,              // 5to: empleados (necesita empresas y turnos)
        ]);

        $this->command->info('');
        $this->command->info('🎉 Base de datos lista con datos de prueba.');
    }
}