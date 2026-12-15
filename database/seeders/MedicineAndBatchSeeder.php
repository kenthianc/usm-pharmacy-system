<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MedicineAndBatchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Cleanup demo naming if already in database
        Medicine::where('name', 'Azithromycin 500mg (Out of Stock Demo)')
            ->update(['name' => 'Azithromycin 500mg', 'code' => 'AZI-500-TAB', 'barcode' => '4800016644081']);

        $catalog = [
            [
                'code' => 'PAR-500-TAB',
                'barcode' => '4800016644012',
                'name' => 'Paracetamol 500mg',
                'generic_name' => 'Paracetamol',
                'category' => 'Analgesic / Antipyretic',
                'unit' => 'tablet',
                'unit_price' => 5.00,
                'reorder_level' => 50,
                'daily_consumption_rate' => 15.0,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-PCM-2026A',
                        'quantity_received' => 500,
                        'quantity_remaining' => 250,
                        'expiry_date' => Carbon::now()->addMonths(8)->toDateString(),
                        'received_date' => Carbon::now()->subMonths(1)->toDateString(),
                        'supplier' => 'Unilab Corp.',
                    ],
                    [
                        'batch_no' => 'BATCH-PCM-2026B',
                        'quantity_received' => 500,
                        'quantity_remaining' => 500,
                        'expiry_date' => Carbon::now()->addMonths(18)->toDateString(),
                        'received_date' => Carbon::now()->subDays(10)->toDateString(),
                        'supplier' => 'Unilab Corp.',
                    ],
                ],
            ],
            [
                'code' => 'AMX-500-CAP',
                'barcode' => '4800016644029',
                'name' => 'Amoxicillin 500mg',
                'generic_name' => 'Amoxicillin Trihydrate',
                'category' => 'Antibiotic',
                'unit' => 'capsule',
                'unit_price' => 5.00,
                'reorder_level' => 30,
                'daily_consumption_rate' => 8.2,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-AMX-2026A',
                        'quantity_received' => 300,
                        'quantity_remaining' => 8,
                        'expiry_date' => Carbon::now()->addMonths(6)->toDateString(),
                        'received_date' => Carbon::now()->subMonths(2)->toDateString(),
                        'supplier' => 'Rhea Generics',
                    ],
                ],
            ],
            [
                'code' => 'AMX-CLV-625',
                'barcode' => '4800016644030',
                'name' => 'Co-Amoxiclav 625 mg',
                'generic_name' => 'Amoxicillin + Potassium Clavulanate',
                'category' => 'Antibiotic',
                'unit' => 'tablet',
                'unit_price' => 42.00,
                'reorder_level' => 30,
                'daily_consumption_rate' => 1.0,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-AMXCLV-2026A',
                        'quantity_received' => 200,
                        'quantity_remaining' => 150,
                        'expiry_date' => Carbon::now()->addDays(10)->toDateString(),
                        'received_date' => Carbon::now()->subWeeks(2)->toDateString(),
                        'supplier' => 'GSK / RiteMed',
                    ],
                ],
            ],
            [
                'code' => 'MEF-500-CAP',
                'barcode' => '4800016644036',
                'name' => 'Mefenamic Acid 500mg',
                'generic_name' => 'Mefenamic Acid',
                'category' => 'NSAID / Pain Relief',
                'unit' => 'capsule',
                'unit_price' => 10.00,
                'reorder_level' => 30,
                'daily_consumption_rate' => 4.5,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-MEF-2026A',
                        'quantity_received' => 250,
                        'quantity_remaining' => 35,
                        'expiry_date' => Carbon::now()->addMonths(12)->toDateString(),
                        'received_date' => Carbon::now()->subWeeks(3)->toDateString(),
                        'supplier' => 'RiteMed',
                    ],
                ],
            ],
            [
                'code' => 'CET-010-TAB',
                'barcode' => '4800016644043',
                'name' => 'Cetirizine 10mg',
                'generic_name' => 'Cetirizine Dihydrochloride',
                'category' => 'Antihistamine',
                'unit' => 'tablet',
                'unit_price' => 10.00,
                'reorder_level' => 40,
                'daily_consumption_rate' => 2.0,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-CET-2026A',
                        'quantity_received' => 200,
                        'quantity_remaining' => 140,
                        'expiry_date' => Carbon::now()->addMonths(14)->toDateString(),
                        'received_date' => Carbon::now()->subMonth()->toDateString(),
                        'supplier' => 'RiteMed',
                    ],
                    [
                        'batch_no' => 'BATCH-CET-2026EXP',
                        'quantity_received' => 100,
                        'quantity_remaining' => 85,
                        'expiry_date' => Carbon::now()->addDays(25)->toDateString(),
                        'received_date' => Carbon::now()->subMonths(6)->toDateString(),
                        'supplier' => 'RiteMed',
                    ],
                ],
            ],
            [
                'code' => 'SLB-002-SYR',
                'barcode' => '4800016644067',
                'name' => 'Salbutamol 2mg/5ml Syrup 60ml',
                'generic_name' => 'Salbutamol Sulfate',
                'category' => 'Bronchodilator',
                'unit' => 'bottle',
                'unit_price' => 85.00,
                'reorder_level' => 15,
                'daily_consumption_rate' => 1.0,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-SLB-2026A',
                        'quantity_received' => 50,
                        'quantity_remaining' => 22,
                        'expiry_date' => Carbon::now()->addMonths(9)->toDateString(),
                        'received_date' => Carbon::now()->subMonth()->toDateString(),
                        'supplier' => 'GSK Philippines',
                    ],
                    [
                        'batch_no' => 'BATCH-SLB-2026EXP',
                        'quantity_received' => 100,
                        'quantity_remaining' => 95,
                        'expiry_date' => Carbon::now()->addDays(10)->toDateString(),
                        'received_date' => Carbon::now()->subMonths(11)->toDateString(),
                        'supplier' => 'GSK Philippines',
                    ],
                ],
            ],
            [
                'code' => 'ORS-000-SAC',
                'barcode' => '4800016644074',
                'name' => 'Oral Rehydration Salts Powder 5.575 g',
                'generic_name' => 'Sodium Chloride + Potassium Chloride + Sodium Citrate + Glucose',
                'category' => 'Electrolytes',
                'unit' => 'sachet',
                'unit_price' => 6.00,
                'reorder_level' => 50,
                'daily_consumption_rate' => 3.0,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-ORS-2026A',
                        'quantity_received' => 400,
                        'quantity_remaining' => 310,
                        'expiry_date' => Carbon::now()->addMonths(24)->toDateString(),
                        'received_date' => Carbon::now()->subWeeks(2)->toDateString(),
                        'supplier' => 'Abbott Nutrition',
                    ],
                ],
            ],
            [
                'code' => 'AZI-500-TAB',
                'barcode' => '4800016644081',
                'name' => 'Azithromycin 500mg',
                'generic_name' => 'Azithromycin',
                'category' => 'Antibiotic',
                'unit' => 'tablet',
                'unit_price' => 76.00,
                'reorder_level' => 20,
                'daily_consumption_rate' => 12.0,
                'batches' => [
                    [
                        'batch_no' => 'BATCH-AZI-2026A',
                        'quantity_received' => 50,
                        'quantity_remaining' => 0,
                        'expiry_date' => Carbon::now()->addMonths(5)->toDateString(),
                        'received_date' => Carbon::now()->subMonths(3)->toDateString(),
                        'supplier' => 'Unilab Corp.',
                    ],
                ],
            ],
        ];

        $stockUserId = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['stock_manager', 'admin', 'pharmacist']))->value('id')
            ?? User::value('id')
            ?? 1;

        foreach ([...$catalog, ...$this->hospitalCatalog()] as $item) {
            $batches = $item['batches'];
            unset($item['batches']);

            $medicine = Medicine::updateOrCreate(
                ['code' => $item['code']],
                $item
            );

            foreach ($batches as $batch) {
                $batchModel = StockBatch::firstOrCreate(
                    [
                        'medicine_id' => $medicine->id,
                        'batch_no' => $batch['batch_no'],
                    ],
                    $batch
                );

                // Seed realistic stock movements if units were dispensed
                $dispensed = $batchModel->quantity_received - $batchModel->quantity_remaining;
                if ($dispensed > 0 && $batchModel->wasRecentlyCreated) {
                    $chunks = 4;
                    $chunkQty = (int) floor($dispensed / $chunks);
                    $remainder = $dispensed % $chunks;

                    for ($i = 0; $i < $chunks; $i++) {
                        $qty = $chunkQty + ($i === $chunks - 1 ? $remainder : 0);
                        if ($qty <= 0) {
                            continue;
                        }

                        $daysAgo = ($chunks - $i) * 5;
                        StockMovement::create([
                            'medicine_id' => $medicine->id,
                            'batch_id' => $batchModel->id,
                            'type' => 'out',
                            'quantity' => $qty,
                            'reference_type' => 'Prescription Dispense',
                            'created_by' => $stockUserId,
                            'created_at' => Carbon::now()->subDays($daysAgo),
                            'updated_at' => Carbon::now()->subDays($daysAgo),
                        ]);
                    }
                }
            }
        }
    }

    /**
     * The opening quantities are demo estimates in the listed selling units.
     * Zero quantity marks source entries whose strength or formulation needs verification.
     *
     * @return list<array<string, mixed>>
     */
    private function hospitalCatalog(): array
    {
        // Code, generic name, strength/pack description, selling unit, price, opening quantity.
        $groups = [
            'Antibiotic' => [
                ['CEF-100-DRP', 'Cefalexin', '100 mg/mL 10 mL', 'bottle', 39.00, 32],
                ['CEF-250-SUS', 'Cefalexin', '250 mg/5 mL 60 mL', 'bottle', 50.00, 42],
                ['CEF-500-CAP', 'Cefalexin', '500 mg', 'capsule', 6.00, 360],
                ['CFX-125-SUS', 'Cefuroxime', '125 mg/5 mL 70 mL Suspension', 'bottle', 175.00, 30],
                ['CFX-250-SUS', 'Cefuroxime', '250 mg/5 mL 120 mL', 'bottle', 200.00, 26],
                ['CFX-500-TAB', 'Cefuroxime', '500 mg', 'tablet', 44.00, 280],
                ['CIP-500-TAB', 'Ciprofloxacin', '500 mg', 'tablet', 25.00, 240],
                ['CLR-250-SUS', 'Clarithromycin', '250 mg/5 mL', 'bottle', 610.00, 14],
                ['CLR-500-TAB', 'Clarithromycin', '500 mg', 'tablet', 56.00, 120],
                ['CLR-125-SUS', 'Clarithromycin', '125 mg/5 mL Suspension', 'bottle', 283.00, 22],
                ['CLI-300-CAP', 'Clindamycin', '300 mg', 'capsule', 16.00, 180],
                ['CLX-500-CAP', 'Cloxacillin', '500 mg', 'capsule', 10.00, 220],
                ['AMX-CLV-200-SUS', 'Co-Amoxiclav', '200 mg/28.5 mg per 5 mL, 70 mL', 'bottle', 255.00, 36],
                ['AMX-CLV-400-SUS', 'Co-Amoxiclav', '400 mg/57 mg per 5 mL, 70 mL Suspension', 'bottle', 312.00, 30],
                ['AMX-CLV-1G-TAB', 'Co-Amoxiclav', '1 g', 'tablet', 43.00, 180],
                ['CTX-400-TAB', 'Cotrimoxazole', '400 mg', 'tablet', 3.00, 200],
                ['CTX-800-TAB', 'Cotrimoxazole', '800 mg', 'tablet', 4.00, 180],
                ['DOX-100-CAP', 'Doxycycline', '100 mg', 'capsule', 10.00, 240],
                ['MTZ-500-TAB', 'Metronidazole', '500 mg', 'tablet', 20.25, 280],
            ],
            'Injectable' => [
                ['AMI-050-AMP', 'Amiodarone', '50 mg/mL 3 mL', 'ampoule', 460.00, 16],
                ['PAR-150-AMP', 'Paracetamol', '150 mg/mL 2 mL', 'ampoule', 25.00, 48],
                ['NAL-010-AMP', 'Nalbuphine Hydrochloride', '10 mg/mL 1 mL', 'ampoule', 81.00, 22],
            ],
            'Antihypertensive' => [
                ['AML-005-TAB', 'Amlodipine Besilate', '5 mg', 'tablet', 4.50, 720],
                ['AML-010-TAB', 'Amlodipine Besilate', '10 mg', 'tablet', 6.00, 420],
                ['CPT-025-TAB', 'Captopril', '25 mg', 'tablet', 2.90, 180],
                ['CAR-025-TAB', 'Carvedilol', '25 mg', 'tablet', 15.00, 160],
                ['CAR-625-TAB', 'Carvedilol', '6.25 mg', 'tablet', 5.00, 220],
                ['CLN-150-TAB', 'Clonidine', '150 mg (verify source strength)', 'tablet', 35.00, 0],
                ['CLN-075-TAB', 'Clonidine', '75 mg (verify source strength)', 'tablet', 32.00, 0],
                ['LOS-100-TAB', 'Losartan', '100 mg', 'tablet', 15.00, 360],
                ['LOS-050-TAB', 'Losartan', '50 mg', 'tablet', 7.00, 680],
                ['METO-100-TAB', 'Metoprolol Tartrate', '100 mg', 'tablet', 3.00, 180],
                ['METO-050-TAB', 'Metoprolol Tartrate', '50 mg', 'tablet', 2.00, 300],
                ['MDP-250-TAB', 'Methyldopa', '250 mg', 'tablet', 15.00, 140],
                ['NIF-010-CAP', 'Nifedipine', '10 mg', 'capsule', 7.00, 120],
                ['PRO-040-TAB', 'Propranolol', '40 mg', 'tablet', 20.00, 150],
                ['SPI-050-TAB', 'Spironolactone', '50 mg', 'tablet', 30.00, 180],
                ['TEL-040-TAB', 'Telmisartan', '40 mg', 'tablet', 17.00, 300],
                ['TEL-080-TAB', 'Telmisartan', '80 mg', 'tablet', 35.00, 180],
            ],
            'Cardiovascular' => [
                ['ASP-080-TAB', 'Aspirin', '80 mg', 'tablet', 4.00, 500],
                ['ATV-040-TAB', 'Atorvastatin', '40 mg', 'tablet', 3.00, 560],
                ['ATV-080-TAB', 'Atorvastatin', '80 mg', 'tablet', 29.50, 140],
                ['CLO-075-TAB', 'Clopidogrel', '75 mg', 'tablet', 15.00, 320],
                ['DIG-250-TAB', 'Digoxin', '250 mcg', 'tablet', 7.00, 90],
                ['ISD-005-SL', 'Isosorbide Dinitrate', '5 mg Sublingual', 'bottle', 18.00, 20],
                ['ISM-060-TAB', 'Isosorbide-5-Mononitrate', '60 mg', 'tablet', 12.00, 150],
                ['SIM-040-TAB', 'Simvastatin', '40 mg', 'tablet', 6.00, 260],
                ['TRI-035-TAB', 'Trimetazidine', '35 mg', 'tablet', 14.00, 220],
            ],
            'Antidiabetic' => [
                ['GLI-030-TAB', 'Gliclazide', '30 mg', 'tablet', 6.60, 360],
                ['GLI-060-TAB', 'Gliclazide', '60 mg', 'tablet', 11.58, 240],
                ['MET-500-TAB', 'Metformin', '500 mg', 'tablet', 8.00, 850],
            ],
            'Antiviral' => [
                ['ACI-800-TAB', 'Aciclovir', '800 mg', 'tablet', 43.00, 100],
            ],
            'Gout / CKD' => [
                ['ALL-300-TAB', 'Allopurinol', '300 mg', 'tablet', 9.50, 240],
                ['COL-500-TAB', 'Colchicine', '500 mcg', 'tablet', 3.95, 180],
                ['SBC-650-TAB', 'Sodium Bicarbonate', '650 mg', 'tablet', 3.38, 240],
            ],
            'Anthelmintic' => [
                ['MEB-500-TAB', 'Mebendazole', '500 mg', 'tablet', 3.00, 120],
                ['MEB-100-SUS', 'Mebendazole', '100 mg/5 mL 60 mL Suspension', 'bottle', 40.32, 24],
            ],
            'Corticosteroid' => [
                ['BUD-250-NEB', 'Budesonide', 'Nebule (verify source strength)', 'piece', 85.00, 0],
                ['PRD-020-TAB', 'Prednisone', '20 mg', 'tablet', 6.50, 260],
            ],
            'Respiratory' => [
                ['BUT-050-TAB', 'Butamirate Citrate', '50 mg', 'tablet', 20.75, 180],
                ['IPR-SLB-NEB', 'Ipratropium + Salbutamol', '2 mg/mL 2.5 mL Nebule (verify component strengths)', 'piece', 32.50, 0],
                ['LAG-300-SYR', 'Lagundi', '300 mg/5 mL 60 mL Syrup', 'bottle', 79.00, 44],
                ['LAG-600-TAB', 'Lagundi', '600 mg', 'tablet', 4.00, 340],
                ['MON-010-TAB', 'Montelukast', '10 mg', 'tablet', 10.00, 260],
                ['NAC-600-EFF', 'N-Acetylcysteine', '600 mg Effervescent', 'tablet', 35.00, 120],
                ['SLB-002-NEB', 'Salbutamol', '2 mg/mL 2.5 mL Nebule (verify source strength)', 'piece', 28.35, 0],
            ],
            'Obstetric' => [
                ['ISO-010-TAB', 'Isoxsuprine', '10 mg', 'tablet', 19.50, 100],
            ],
            'Antihistamine' => [
                ['CET-055-DRP', 'Cetirizine', '5.5 mg/mL 10 mL Oral Drops (verify source strength)', 'bottle', 68.80, 0],
                ['CET-005-BOT', 'Cetirizine', '5 mg/5 mL 30 mL', 'bottle', 80.00, 38],
            ],
            'Vitamin / Supplement' => [
                ['ASC-500-TAB', 'Ascorbic Acid', '500 mg', 'tablet', 3.50, 600],
                ['FER-CAP', 'Ferrous Sulfate', '', 'capsule', 3.75, 360],
                ['FOL-400-BOT', 'Folic Acid', '400 mcg', 'bottle', 5.00, 36],
                ['MVT-TAB', 'Multivitamins', '', 'tablet', 4.00, 450],
                ['VIT-B-TAB', 'Vitamin B1 + B12 + B6', '100 mg (verify component strengths)', 'tablet', 18.00, 0],
                ['ZIN-030-TAB', 'Zinc', '30 mg Elemental Zinc', 'tablet', 6.50, 240],
                ['ZIN-070-SYR', 'Zinc', '70 mg/5 mL 60 mL Syrup', 'bottle', 62.00, 30],
            ],
            'NSAID / Pain Relief' => [
                ['CEL-200-CAP', 'Celecoxib', '200 mg', 'capsule', 29.00, 180],
                ['CEL-400-CAP', 'Celecoxib', '400 mg', 'capsule', 18.00, 100],
                ['IBU-400-TAB', 'Ibuprofen', '400 mg', 'tablet', 3.15, 400],
                ['MEF-250-CAP', 'Mefenamic Acid', '250 mg', 'capsule', 3.00, 300],
            ],
            'Analgesic / Antipyretic' => [
                ['PAR-125-SYR', 'Paracetamol', '125 mg/5 mL 60 mL Syrup', 'bottle', 26.00, 60],
                ['PAR-250-SYR', 'Paracetamol', '250 mg/5 mL 60 mL Syrup', 'bottle', 40.00, 50],
                ['TRA-050-CAP', 'Tramadol', '50 mg', 'capsule', 18.00, 100],
            ],
            'Topical' => [
                ['MUP-002-TUB', 'Mupirocin', '2% 5 g (verify cream or ointment)', 'tube', 179.00, 0],
                ['SSD-001-TUB', 'Silver Sulfadiazine', '1% 20 g Cream', 'tube', 250.00, 18],
            ],
            'Gastrointestinal' => [
                ['DIC-010-TAB', 'Dicycloverine', '10 mg', 'tablet', 3.00, 180],
                ['DIC-010-BOT', 'Dicycloverine', '10 mg/5 mL 60 mL', 'bottle', 62.00, 24],
                ['DOM-010-TAB', 'Domperidone', '10 mg', 'tablet', 23.50, 180],
                ['HYO-TAB', 'Hyoscine N-Butylbromide', '', 'tablet', 5.00, 220],
                ['LAC-330-SYR', 'Lactulose', '3.3 g/5 mL 120 mL Syrup', 'bottle', 230.00, 26],
                ['MCP-010-TAB', 'Metoclopramide', '10 mg', 'tablet', 5.00, 220],
                ['OMP-020-TAB', 'Omeprazole', '20 mg Tablet', 'tablet', 25.00, 340],
                ['OMP-040-TAB', 'Omeprazole', '40 mg', 'tablet', 35.00, 200],
                ['RAN-150-TAB', 'Ranitidine', '150 mg', 'tablet', 3.25, 120],
            ],
            'Other' => [
                ['BET-016-TAB', 'Betahistine', '16 mg', 'tablet', 20.10, 170],
                ['BET-008-TAB', 'Betahistine', '8 mg', 'tablet', 14.40, 140],
                ['KCL-750-TAB', 'Potassium Chloride', '750 mg', 'tablet', 30.60, 160],
                ['KCT-010-TAB', 'Potassium Citrate', '1080 (10 mEq)', 'tablet', 12.00, 160],
                ['TXA-500-CAP', 'Tranexamic Acid', '500 mg', 'capsule', 45.00, 120],
            ],
        ];

        $catalog = [];

        foreach ($groups as $category => $medicines) {
            foreach ($medicines as [$code, $genericName, $description, $unit, $price, $quantity]) {
                $reorderLevel = (int) ceil($quantity / 7);

                $catalog[] = [
                    'code' => $code,
                    'name' => trim($genericName.' '.$description),
                    'generic_name' => $genericName === 'Co-Amoxiclav' ? 'Amoxicillin + Potassium Clavulanate' : $genericName,
                    'category' => $category,
                    'unit' => $unit,
                    'unit_price' => $price,
                    'reorder_level' => $reorderLevel,
                    'daily_consumption_rate' => round($quantity / 45, 2),
                    'is_active' => $quantity > 0,
                    'batches' => $quantity > 0 ? [[
                        'batch_no' => 'DEMO-'.$code,
                        'quantity_received' => $quantity,
                        'quantity_remaining' => $quantity,
                        'expiry_date' => now()->addMonths(12)->toDateString(),
                        'received_date' => now()->subDays(7)->toDateString(),
                        'supplier' => 'Demo Pharmacy Supplier',
                    ]] : [],
                ];
            }
        }

        return $catalog;
    }
}
