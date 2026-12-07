<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $demoUsers = [
            ['name' => 'Demo Administrator', 'email' => 'demo.admin@usm.edu.ph', 'password' => 'admin123', 'role' => 'admin'],
            ['name' => 'Demo Admission Officer', 'email' => 'demo.admission@usm.edu.ph', 'password' => 'admission123', 'role' => 'admission'],
            ['name' => 'Demo Nurse', 'email' => 'demo.nurse@usm.edu.ph', 'password' => 'nurse123', 'role' => 'nurse'],
            ['name' => 'Demo Pharmacist', 'email' => 'demo.pharmacist@usm.edu.ph', 'password' => 'pharmacist123', 'role' => 'pharmacist'],
            ['name' => 'Demo Stock Manager', 'email' => 'demo.stock@usm.edu.ph', 'password' => 'stock123', 'role' => 'stock_manager'],
            ['name' => 'Demo Patient', 'email' => 'demo.patient@student.usm.edu.ph', 'password' => 'patient123', 'role' => 'patient'],
        ];

        foreach ($demoUsers as $demoUser) {
            $role = Role::findByName($demoUser['role']);

            $user = User::updateOrCreate(
                ['email' => $demoUser['email']],
                [
                    'name' => $demoUser['name'],
                    'password' => Hash::make($demoUser['password']),
                    'role_id' => $role->id,
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );

            $user->syncRoles([$role]);

            if ($demoUser['role'] === 'patient') {
                Patient::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'name' => $demoUser['name'],
                        'id_number' => 'DEMO-STUDENT-001',
                        'patient_type' => 'student',
                        'contact_number' => '09170000001',
                        'emergency_contact' => 'Demo Parent - 09170000002',
                        'address' => 'USM Student Dormitory, Kabacan, Cotabato',
                        'date_of_birth' => now()->subYears(20)->toDateString(),
                        'sex' => 'prefer not to say',
                        'allergies' => 'None known',
                        'medical_notes' => 'Demo account for patient portal walkthroughs.',
                    ]
                );
            }
        }
    }
}
