<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            [
                'name'      => 'Empresa Demo S.A.',
                'ruc'       => '20123456789',
                'email'     => 'admin@empresademo.com',
                'phone'     => '01-4567890',
                'address'   => 'Av. Principal 123, Lima',
                'timezone'  => 'America/Lima',
                'active'    => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name'      => 'Corporación Ejemplo S.R.L.',
                'ruc'       => '20987654321',
                'email'     => 'contacto@corpejemplo.com',
                'phone'     => '01-7654321',
                'address'   => 'Jr. Comercio 456, Lima',
                'timezone'  => 'America/Lima',
                'active'    => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('companies')->insert($companies);

        // Crear configuración de asistencia para cada empresa
        foreach (DB::table('companies')->pluck('id') as $companyId) {
            DB::table('attendance_settings')->insert([
                'company_id'             => $companyId,
                'auto_absence_enabled'   => true,
                'absence_check_time'     => '23:59:00',
                'report_auto_send'       => true,
                'report_send_time'       => '23:50:00',
                'report_recipient_email' => DB::table('companies')->find($companyId)->email,
                'created_at'             => now(),
                'updated_at'             => now(),
            ]);
        }

        $this->command->info('✅ Empresas y configuraciones creadas.');
    }
}