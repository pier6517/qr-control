<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar caché de permisos
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ── PERMISOS ──────────────────────────────────────────────
        $permissions = [
            // Empresas
            'companies.view', 'companies.create', 'companies.edit', 'companies.delete',

            // Usuarios
            'users.view', 'users.create', 'users.edit', 'users.delete',

            // Empleados
            'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
            'employees.qr.view', 'employees.qr.regenerate',

            // Turnos
            'shifts.view', 'shifts.create', 'shifts.edit', 'shifts.delete',

            // Asistencia
            'attendance.view', 'attendance.manual', 'attendance.delete',

            // Reportes
            'reports.view', 'reports.generate', 'reports.download',

            // Dashboard
            'dashboard.view',

            // Auditoría
            'audit.view',

            // Configuración
            'settings.view', 'settings.edit',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // ── ROLES ─────────────────────────────────────────────────

        // Super Admin — acceso total al sistema
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo(Permission::all());

        // Admin Empresa — gestión completa de su empresa
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->givePermissionTo([
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
            'employees.qr.view', 'employees.qr.regenerate',
            'shifts.view', 'shifts.create', 'shifts.edit', 'shifts.delete',
            'attendance.view', 'attendance.manual', 'attendance.delete',
            'reports.view', 'reports.generate', 'reports.download',
            'dashboard.view',
            'audit.view',
            'settings.view', 'settings.edit',
        ]);

        // RRHH — gestión de empleados y asistencia
        $hr = Role::firstOrCreate(['name' => 'hr', 'guard_name' => 'web']);
        $hr->givePermissionTo([
            'employees.view', 'employees.create', 'employees.edit',
            'employees.qr.view',
            'shifts.view',
            'attendance.view', 'attendance.manual',
            'reports.view', 'reports.generate', 'reports.download',
            'dashboard.view',
        ]);

        // Viewer — solo lectura
        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->givePermissionTo([
            'employees.view',
            'shifts.view',
            'attendance.view',
            'reports.view', 'reports.download',
            'dashboard.view',
        ]);

        $this->command->info('✅ Roles y permisos creados correctamente.');
    }
}