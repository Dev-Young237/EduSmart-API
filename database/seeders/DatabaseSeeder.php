<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ExamSystemSeeder::class,
            SubjectSeeder::class,
        ]);

        // Create a demo Super Admin (development only)
        if (app()->isLocal()) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@edusmart.cm'],
                [
                    'name'             => 'Super Admin',
                    'password'         => Hash::make('EduSmart@2026!'),
                    'education_system' => 'Anglophone',
                    'level'            => 'GCE A Level',
                    'preferred_lang'   => 'en',
                    'email_verified_at'=> now(),
                ]
            );
            $admin->assignRole('super_admin');
            $this->command->info('✅ Super Admin created: admin@edusmart.cm / EduSmart@2026!');

            $academicAdmin = User::firstOrCreate(
                ['email' => 'academic@edusmart.cm'],
                [
                    'name'             => 'Academic Admin',
                    'password'         => Hash::make('EduSmart@2026!'),
                    'education_system' => 'Anglophone',
                    'level'            => 'GCE A Level',
                    'preferred_lang'   => 'en',
                    'email_verified_at'=> now(),
                ]
            );
            $academicAdmin->assignRole('academic_admin');
            $this->command->info('✅ Academic Admin created: academic@edusmart.cm / EduSmart@2026!');

            $student = User::firstOrCreate(
                ['email' => 'student@edusmart.cm'],
                [
                    'name'             => 'Samuel Peniel',
                    'password'         => Hash::make('EduSmart@2026!'),
                    'education_system' => 'Anglophone',
                    'level'            => 'GCE O Level',
                    'school'           => 'GBHS Bamenda',
                    'city'             => 'Bamenda, North West',
                    'preferred_lang'   => 'en',
                    'email_verified_at'=> now(),
                ]
            );
            $student->assignRole('student');
            $this->command->info('✅ Demo Student created: student@edusmart.cm / EduSmart@2026!');
        }
    }
}
