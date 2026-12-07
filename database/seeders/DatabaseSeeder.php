<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $this->call([
            DemoUserSeeder::class,
            MedicineAndBatchSeeder::class,
        ]);
        $this->callWith(HospitalWardAndBedSeeder::class, ['seedSampleAdmissions' => false]);
        $this->call(ComprehensiveDemoDataSeeder::class);
    }
}
