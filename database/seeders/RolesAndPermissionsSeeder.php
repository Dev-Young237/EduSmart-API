<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ── Define granular permissions ────────────────────────────────────────
        $permissions = [
            // User management (super_admin only)
            'users.view', 'users.suspend', 'users.activate', 'users.delete',
            'admins.create', 'admins.revoke',

            // Content management (academic_admin)
            'subjects.manage',
            'past-papers.upload', 'past-papers.publish', 'past-papers.delete',
            'questions.manage',
            'courses.manage',

            // AI monitoring (super_admin)
            'ai.monitor', 'ai.configure',

            // Student capabilities
            'ai.chat',
            'past-papers.download',
            'exam-simulator.use',
            'courses.view',
            'analytics.view.own',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // ── Define roles and assign permissions ────────────────────────────────

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all()); // Super Admin gets everything

        $academicAdmin = Role::firstOrCreate(['name' => 'academic_admin', 'guard_name' => 'web']);
        $academicAdmin->syncPermissions([
            'subjects.manage',
            'past-papers.upload', 'past-papers.publish', 'past-papers.delete',
            'questions.manage',
            'courses.manage',
        ]);

        $student = Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
        $student->syncPermissions([
            'ai.chat',
            'past-papers.download',
            'exam-simulator.use',
            'courses.view',
            'analytics.view.own',
        ]);

        $this->command->info('✅ Roles and permissions seeded: super_admin, academic_admin, student');
    }
}
