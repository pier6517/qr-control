<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin — sin empresa (gestiona todo el sistema)
        $superAdmin = User::create([
            'name'       => 'Super Administrador',
            'email'      => 'superadmin@qrcontrol.com',
            'password'   => Hash::make('SuperAdmin2024!'),
            'company_id' => null,
            'active'     => true,
        ]);
        $superAdmin->assignRole('super_admin');

        // Admin Empresa Demo
        $adminDemo = User::create([
            'name'       => 'Admin Empresa Demo',
            'email'      => 'admin@empresademo.com',
            'password'   => Hash::make('Admin2024!'),
            'company_id' => 1,
            'active'     => true,
        ]);
        $adminDemo->assignRole('admin');

        // RRHH Empresa Demo
        $hrDemo = User::create([
            'name'       => 'Recursos Humanos Demo',
            'email'      => 'rrhh@empresademo.com',
            'password'   => Hash::make('RRHH2024!'),
            'company_id' => 1,
            'active'     => true,
        ]);
        $hrDemo->assignRole('hr');

        // Admin Corporación Ejemplo
        $adminCorp = User::create([
            'name'       => 'Admin Corporación',
            'email'      => 'admin@corpejemplo.com',
            'password'   => Hash::make('Admin2024!'),
            'company_id' => 2,
            'active'     => true,
        ]);
        $adminCorp->assignRole('admin');

        $this->command->info('✅ Usuarios creados:');
        $this->command->table(
            ['Email', 'Password', 'Rol'],
            [
                ['superadmin@qrcontrol.com', 'SuperAdmin2024!', 'super_admin'],
                ['admin@empresademo.com',    'Admin2024!',      'admin'],
                ['rrhh@empresademo.com',     'RRHH2024!',       'hr'],
                ['admin@corpejemplo.com',    'Admin2024!',      'admin'],
            ]
        );
    }
}