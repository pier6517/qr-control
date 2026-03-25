<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            // Empresa 1 — Turno Mañana (shift_id: 1)
            ['company_id' => 1, 'shift_id' => 1, 'internal_id' => 'EMP-001', 'dni' => '12345678', 'full_name' => 'Carlos Ramírez Torres',    'area' => 'Sistemas',       'position' => 'Desarrollador Senior'],
            ['company_id' => 1, 'shift_id' => 1, 'internal_id' => 'EMP-002', 'dni' => '23456789', 'full_name' => 'María González López',     'area' => 'Sistemas',       'position' => 'Analista QA'],
            ['company_id' => 1, 'shift_id' => 1, 'internal_id' => 'EMP-003', 'dni' => '34567890', 'full_name' => 'Luis Fernández Quispe',    'area' => 'Contabilidad',   'position' => 'Contador'],
            ['company_id' => 1, 'shift_id' => 2, 'internal_id' => 'EMP-004', 'dni' => '45678901', 'full_name' => 'Ana Martínez Díaz',        'area' => 'Contabilidad',   'position' => 'Asistente Contable'],
            ['company_id' => 1, 'shift_id' => 2, 'internal_id' => 'EMP-005', 'dni' => '56789012', 'full_name' => 'Pedro Sánchez Vargas',     'area' => 'Ventas',         'position' => 'Ejecutivo de Ventas'],
            ['company_id' => 1, 'shift_id' => 2, 'internal_id' => 'EMP-006', 'dni' => '67890123', 'full_name' => 'Laura Huanca Mamani',      'area' => 'Ventas',         'position' => 'Supervisora de Ventas'],
            ['company_id' => 1, 'shift_id' => 3, 'internal_id' => 'EMP-007', 'dni' => '78901234', 'full_name' => 'Roberto Chávez Flores',   'area' => 'Operaciones',    'position' => 'Operador'],
            ['company_id' => 1, 'shift_id' => 3, 'internal_id' => 'EMP-008', 'dni' => '89012345', 'full_name' => 'Carmen Quispe Apaza',     'area' => 'RRHH',           'position' => 'Analista RRHH'],
            ['company_id' => 1, 'shift_id' => 1, 'internal_id' => 'EMP-009', 'dni' => '90123456', 'full_name' => 'Jorge Torres Medina',     'area' => 'Gerencia',       'position' => 'Gerente General'],
            ['company_id' => 1, 'shift_id' => 1, 'internal_id' => 'EMP-010', 'dni' => '01234567', 'full_name' => 'Sofía Ramos Castillo',    'area' => 'Marketing',      'position' => 'Diseñadora Gráfica'],

            // Empresa 2 — Jornada Completa (shift_id: 4)
            ['company_id' => 2, 'shift_id' => 4, 'internal_id' => 'CORP-001', 'dni' => '11223344', 'full_name' => 'Diego Valenzuela Cruz',  'area' => 'Tecnología',     'position' => 'CTO'],
            ['company_id' => 2, 'shift_id' => 4, 'internal_id' => 'CORP-002', 'dni' => '22334455', 'full_name' => 'Patricia Molina Vera',   'area' => 'Administración', 'position' => 'Administradora'],
            ['company_id' => 2, 'shift_id' => 4, 'internal_id' => 'CORP-003', 'dni' => '33445566', 'full_name' => 'Miguel Ángel Reyes',     'area' => 'Finanzas',       'position' => 'CFO'],
        ];

        foreach ($employees as $emp) {
            DB::table('employees')->insert([
                'company_id'       => $emp['company_id'],
                'shift_id'         => $emp['shift_id'],
                'internal_id'      => $emp['internal_id'],
                'dni'              => $emp['dni'],
                'full_name'        => $emp['full_name'],
                'area'             => $emp['area'],
                'position'         => $emp['position'],
                'email'            => strtolower(explode(' ', $emp['full_name'])[0]) . '@empresa.com',
                'phone'            => '9' . rand(10000000, 99999999),
                'active'           => true,
                'qr_token'         => Str::random(40),
                'qr_generated_at'  => now(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }

        $this->command->info('✅ ' . count($employees) . ' empleados creados con tokens QR.');
    }
}