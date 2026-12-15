<?php

use App\Models\Medicine;
use App\Models\StockBatch;
use App\Models\User;
use Database\Seeders\MedicineAndBatchSeeder;

it('seeds the hospital catalog with selling units, prices, and opening stock', function () {
    User::factory()->create();

    $this->seed(MedicineAndBatchSeeder::class);

    $this->assertDatabaseCount('medicines', 107);
    foreach ([
        ['AMX-500-CAP', 'capsule', '5.00'],
        ['AZI-500-TAB', 'tablet', '76.00'],
        ['AMX-CLV-625', 'tablet', '42.00'],
        ['AMI-050-AMP', 'ampoule', '460.00'],
        ['GLI-060-TAB', 'tablet', '11.58'],
        ['CET-005-BOT', 'bottle', '80.00'],
        ['SSD-001-TUB', 'tube', '250.00'],
        ['ORS-000-SAC', 'sachet', '6.00'],
        ['OMP-020-TAB', 'tablet', '25.00'],
    ] as [$code, $unit, $price]) {
        $this->assertDatabaseHas('medicines', ['code' => $code, 'unit' => $unit, 'unit_price' => $price]);
    }

    $this->assertDatabaseHas('stock_batches', [
        'batch_no' => 'DEMO-MET-500-TAB',
        'quantity_received' => 850,
        'quantity_remaining' => 850,
    ]);
    $this->assertDatabaseHas('stock_batches', [
        'batch_no' => 'DEMO-CET-005-BOT',
        'quantity_received' => 38,
        'quantity_remaining' => 38,
    ]);

    $clonidine = Medicine::where('code', 'CLN-150-TAB')->firstOrFail();
    expect($clonidine->is_active)->toBeFalse();
    $this->assertDatabaseMissing('stock_batches', ['medicine_id' => $clonidine->id]);
});

it('preserves existing batch balances and movement history when reseeded', function () {
    User::factory()->create();
    $this->seed(MedicineAndBatchSeeder::class);
    $batch = StockBatch::where('batch_no', 'DEMO-MET-500-TAB')->firstOrFail();
    $batch->update(['quantity_remaining' => 812]);
    $openingMovementCount = DB::table('stock_movements')->count();
    $openingBatchCount = StockBatch::count();

    $this->seed(MedicineAndBatchSeeder::class);

    $this->assertDatabaseCount('medicines', 107);
    $this->assertDatabaseCount('stock_batches', $openingBatchCount);
    $this->assertDatabaseCount('stock_movements', $openingMovementCount);
    $this->assertDatabaseHas('stock_batches', ['id' => $batch->id, 'quantity_remaining' => 812]);
});
