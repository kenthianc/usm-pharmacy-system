<?php

use App\Models\Patient;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('creates one reusable demo account for every application role', function () {
    $this->seed(DemoUserSeeder::class);

    $demoUsers = User::where('email', 'like', 'demo.%@%')->get();

    expect($demoUsers)->toHaveCount(6);

    foreach (['admin', 'admission', 'nurse', 'pharmacist', 'stock_manager', 'patient'] as $role) {
        $user = $demoUsers->first(fn (User $demoUser): bool => $demoUser->hasRole($role));

        expect($user)->not->toBeNull()
            ->and($user->is_active)->toBeTrue()
            ->and($user->email_verified_at)->not->toBeNull();
    }

    $patient = User::where('email', 'demo.patient@student.usm.edu.ph')->firstOrFail();

    expect(Patient::where('user_id', $patient->id)->exists())->toBeTrue()
        ->and(Hash::check('patient123', $patient->password))->toBeTrue();
});

it('is idempotent when the demo seeder is run repeatedly', function () {
    $this->seed(DemoUserSeeder::class);
    $this->seed(DemoUserSeeder::class);

    expect(User::where('email', 'like', 'demo.%@%')->count())->toBe(6)
        ->and(Patient::where('id_number', 'DEMO-STUDENT-001')->count())->toBe(1);
});
