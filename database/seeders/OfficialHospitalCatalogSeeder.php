<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\StockBatch;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OfficialHospitalCatalogSeeder extends Seeder
{
    /**
     * Seed the official USM Hospital List of Drugs, Medicines, and Unit Prices.
     */
    public function run(): void
    {
        $catalog = [
            // ── ANTIBIOTICS IV (ADULT AND PEDIA) ─────────────────────────────────
            ['code' => 'AMX-500-CAP', 'name' => 'Amoxicillin 500mg', 'generic_name' => 'Amoxicillin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'capsule', 'unit_price' => 5.00],
            ['code' => 'AZI-500-TAB', 'name' => 'Azithromycin 500mg', 'generic_name' => 'Azithromycin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 76.00],
            ['code' => 'CFX-100-DRP', 'name' => 'Cefalexin 100mg/ml 10ml Drops', 'generic_name' => 'Cefalexin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 39.00],
            ['code' => 'CFX-250-SYR', 'name' => 'Cefalexin 250mg/5ml 60ml', 'generic_name' => 'Cefalexin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 50.00],
            ['code' => 'CFX-500-CAP', 'name' => 'Cefalexin 500mg', 'generic_name' => 'Cefalexin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'capsule', 'unit_price' => 6.00],
            ['code' => 'CFU-125-SUS', 'name' => 'Cefuroxime 125mg/5ml 70ml Suspension', 'generic_name' => 'Cefuroxime', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 175.00],
            ['code' => 'CFU-250-SUS', 'name' => 'Cefuroxime 250mg/5ml 120ml', 'generic_name' => 'Cefuroxime', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 200.00],
            ['code' => 'CFU-500-TAB', 'name' => 'Cefuroxime 500mg', 'generic_name' => 'Cefuroxime', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 44.00],
            ['code' => 'CIP-500-TAB', 'name' => 'Ciprofloxacin 500mg', 'generic_name' => 'Ciprofloxacin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 25.00],
            ['code' => 'CLR-250-SUS', 'name' => 'Clarithromycin 250mg/5ml', 'generic_name' => 'Clarithromycin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 610.00],
            ['code' => 'CLR-500-TAB', 'name' => 'Clarithromycin 500mg', 'generic_name' => 'Clarithromycin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 56.00],
            ['code' => 'CLR-125-SUS', 'name' => 'Clarithromycin 125mg/5ml Suspension', 'generic_name' => 'Clarithromycin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 283.00],
            ['code' => 'CLI-300-CAP', 'name' => 'Clindamycin 300mg', 'generic_name' => 'Clindamycin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'capsule', 'unit_price' => 16.00],
            ['code' => 'CLX-500-CAP', 'name' => 'Cloxacillin 500mg', 'generic_name' => 'Cloxacillin', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'capsule', 'unit_price' => 10.00],
            ['code' => 'AMX-CLV-200', 'name' => 'Co-Amoxiclav 200mg/28.5mg/5ml 70ml', 'generic_name' => 'Amoxicillin + Potassium Clavulanate', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 255.00],
            ['code' => 'AMX-CLV-400', 'name' => 'Co-Amoxiclav 400mg/57mg/5ml 70ml Suspension', 'generic_name' => 'Amoxicillin + Potassium Clavulanate', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'bottle', 'unit_price' => 312.00],
            ['code' => 'AMX-CLV-625', 'name' => 'Co-Amoxiclav 625mg (Amoxyclav)', 'generic_name' => 'Amoxicillin + Potassium Clavulanate', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 42.00],
            ['code' => 'AMX-CLV-1G', 'name' => 'Co-Amoxiclav 1g', 'generic_name' => 'Amoxicillin + Potassium Clavulanate', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 43.00],
            ['code' => 'COT-400-TAB', 'name' => 'Cotrimoxazole 400mg', 'generic_name' => 'Sulfamethoxazole + Trimethoprim', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 3.00],
            ['code' => 'COT-800-TAB', 'name' => 'Cotrimoxazole 800mg', 'generic_name' => 'Sulfamethoxazole + Trimethoprim', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 4.00],
            ['code' => 'DOX-100-CAP', 'name' => 'Doxycycline 100mg', 'generic_name' => 'Doxycycline', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'capsule', 'unit_price' => 10.00],
            ['code' => 'MET-500-TAB', 'name' => 'Metronidazole 500mg', 'generic_name' => 'Metronidazole', 'category' => 'Antibiotics IV (Adult and Pedia)', 'unit' => 'tablet', 'unit_price' => 20.25],

            // ── CARDIO MEDS ──────────────────────────────────────────────────────
            ['code' => 'AMD-050-AMP', 'name' => 'Amiodarone 50mg/ml 3ml Ampule', 'generic_name' => 'Amiodarone', 'category' => 'Cardio Meds', 'unit' => 'ampule', 'unit_price' => 460.00],
            ['code' => 'AML-005-TAB', 'name' => 'Amlodipine Besilate 5mg', 'generic_name' => 'Amlodipine Besilate', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 4.50],
            ['code' => 'AML-010-TAB', 'name' => 'Amlodipine Besilate 10mg', 'generic_name' => 'Amlodipine Besilate', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 6.00],
            ['code' => 'ASP-080-TAB', 'name' => 'Aspirin 80mg', 'generic_name' => 'Acetylsalicylic Acid', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 4.00],
            ['code' => 'ATV-040-TAB', 'name' => 'Atorvastatin 40mg', 'generic_name' => 'Atorvastatin', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 3.00],
            ['code' => 'ATV-080-TAB', 'name' => 'Atorvastatin 80mg', 'generic_name' => 'Atorvastatin', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 29.50],
            ['code' => 'CPT-025-TAB', 'name' => 'Captopril 25mg', 'generic_name' => 'Captopril', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 2.90],
            ['code' => 'CRV-025-TAB', 'name' => 'Carvedilol 25mg', 'generic_name' => 'Carvedilol', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 15.00],
            ['code' => 'CRV-006-TAB', 'name' => 'Carvedilol 6.25mg', 'generic_name' => 'Carvedilol', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 5.00],
            ['code' => 'CLN-150-TAB', 'name' => 'Clonidine 150mcg', 'generic_name' => 'Clonidine', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 35.00],
            ['code' => 'CLN-075-TAB', 'name' => 'Clonidine 75mcg', 'generic_name' => 'Clonidine', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 32.00],
            ['code' => 'CLP-075-TAB', 'name' => 'Clopidogrel 75mg', 'generic_name' => 'Clopidogrel', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 15.00],
            ['code' => 'DIG-250-TAB', 'name' => 'Digoxin 250mcg', 'generic_name' => 'Digoxin', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 7.00],
            ['code' => 'ISD-005-BOT', 'name' => 'Isosorbide Dinitrate 5mg SL', 'generic_name' => 'Isosorbide Dinitrate', 'category' => 'Cardio Meds', 'unit' => 'bottle', 'unit_price' => 18.00],
            ['code' => 'ISM-060-TAB', 'name' => 'Isosorbide-5-Mononitrate 60mg', 'generic_name' => 'Isosorbide Mononitrate', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 12.00],
            ['code' => 'LOS-100-TAB', 'name' => 'Losartan 100mg', 'generic_name' => 'Losartan Potassium', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 15.00],
            ['code' => 'LOS-050-TAB', 'name' => 'Losartan 50mg', 'generic_name' => 'Losartan Potassium', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 7.00],
            ['code' => 'MTP-100-TAB', 'name' => 'Metoprolol Tartrate 100mg', 'generic_name' => 'Metoprolol Tartrate', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 3.00],
            ['code' => 'MTP-050-TAB', 'name' => 'Metoprolol Tartrate 50mg', 'generic_name' => 'Metoprolol Tartrate', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 2.00],
            ['code' => 'MTD-250-TAB', 'name' => 'Methyldopa 250mg', 'generic_name' => 'Methyldopa', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 15.00],
            ['code' => 'NIF-010-CAP', 'name' => 'Nifedipine 10mg', 'generic_name' => 'Nifedipine', 'category' => 'Cardio Meds', 'unit' => 'capsule', 'unit_price' => 7.00],
            ['code' => 'PRP-040-TAB', 'name' => 'Propranolol 40mg', 'generic_name' => 'Propranolol', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 20.00],
            ['code' => 'SMV-040-TAB', 'name' => 'Simvastatin 40mg', 'generic_name' => 'Simvastatin', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 6.00],
            ['code' => 'SPR-050-TAB', 'name' => 'Spironolactone 50mg', 'generic_name' => 'Spironolactone', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 30.00],
            ['code' => 'TLM-040-TAB', 'name' => 'Telmisartan 40mg', 'generic_name' => 'Telmisartan', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 17.00],
            ['code' => 'TLM-080-TAB', 'name' => 'Telmisartan 80mg', 'generic_name' => 'Telmisartan', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 35.00],
            ['code' => 'TMZ-035-TAB', 'name' => 'Trimetazidine 35mg', 'generic_name' => 'Trimetazidine', 'category' => 'Cardio Meds', 'unit' => 'tablet', 'unit_price' => 14.00],

            // ── DIABETICS MEDS ───────────────────────────────────────────────────
            ['code' => 'GLZ-030-TAB', 'name' => 'Gliclazide 30mg', 'generic_name' => 'Gliclazide', 'category' => 'Diabetics Meds', 'unit' => 'tablet', 'unit_price' => 6.60],
            ['code' => 'GLZ-060-TAB', 'name' => 'Gliclazide 60mg', 'generic_name' => 'Gliclazide', 'category' => 'Diabetics Meds', 'unit' => 'tablet', 'unit_price' => 11.58],
            ['code' => 'MTF-500-TAB', 'name' => 'Metformin 500mg', 'generic_name' => 'Metformin Hydrochloride', 'category' => 'Diabetics Meds', 'unit' => 'tablet', 'unit_price' => 8.00],

            // ── ANTIVIRAL ────────────────────────────────────────────────────────
            ['code' => 'ACV-800-TAB', 'name' => 'Aciclovir 800mg', 'generic_name' => 'Aciclovir', 'category' => 'Antiviral', 'unit' => 'tablet', 'unit_price' => 43.00],

            // ── GOUT / CKD ───────────────────────────────────────────────────────
            ['code' => 'ALL-300-TAB', 'name' => 'Allopurinol 300mg', 'generic_name' => 'Allopurinol', 'category' => 'Gout / CKD', 'unit' => 'tablet', 'unit_price' => 9.50],
            ['code' => 'COL-500-TAB', 'name' => 'Colchicine 500mcg', 'generic_name' => 'Colchicine', 'category' => 'Gout / CKD', 'unit' => 'tablet', 'unit_price' => 3.95],
            ['code' => 'SBC-650-TAB', 'name' => 'Sodium Bicarbonate 650mg', 'generic_name' => 'Sodium Bicarbonate', 'category' => 'Gout / CKD', 'unit' => 'tablet', 'unit_price' => 3.38],

            // ── ANTI-HELMINTHICS ─────────────────────────────────────────────────
            ['code' => 'MBZ-500-TAB', 'name' => 'Mebendazole 500mg', 'generic_name' => 'Mebendazole', 'category' => 'Anti-Helminthics', 'unit' => 'tablet', 'unit_price' => 3.00],
            ['code' => 'MBZ-100-SUS', 'name' => 'Mebendazole 100mg/5ml Suspension 60ml', 'generic_name' => 'Mebendazole', 'category' => 'Anti-Helminthics', 'unit' => 'bottle', 'unit_price' => 40.32],

            // ── RESPIRATORY MEDS ─────────────────────────────────────────────────
            ['code' => 'BUD-250-NEB', 'name' => 'Budesonide 250mcg/ml Nebule', 'generic_name' => 'Budesonide', 'category' => 'Respiratory Meds', 'unit' => 'pcs', 'unit_price' => 85.00],
            ['code' => 'BTM-050-TAB', 'name' => 'Butamirate Citrate 50mg', 'generic_name' => 'Butamirate Citrate', 'category' => 'Respiratory Meds', 'unit' => 'tablet', 'unit_price' => 20.75],
            ['code' => 'IPR-SLB-NEB', 'name' => 'Ipratropium + Salbutamol 2mg/ml 2.5ml Nebule', 'generic_name' => 'Ipratropium Bromide + Salbutamol', 'category' => 'Respiratory Meds', 'unit' => 'pcs', 'unit_price' => 32.50],
            ['code' => 'LAG-300-SYR', 'name' => 'Lagundi 300mg/5ml Syrup 60ml', 'generic_name' => 'Vitex Negundo (Lagundi)', 'category' => 'Respiratory Meds', 'unit' => 'bottle', 'unit_price' => 79.00],
            ['code' => 'LAG-600-TAB', 'name' => 'Lagundi 600mg', 'generic_name' => 'Vitex Negundo (Lagundi)', 'category' => 'Respiratory Meds', 'unit' => 'tablet', 'unit_price' => 4.00],
            ['code' => 'MTL-010-TAB', 'name' => 'Montelukast 10mg', 'generic_name' => 'Montelukast Sodium', 'category' => 'Respiratory Meds', 'unit' => 'tablet', 'unit_price' => 10.00],
            ['code' => 'NAC-600-TAB', 'name' => 'N-Acetylcysteine 600mg Effervescent Tablet', 'generic_name' => 'Acetylcysteine', 'category' => 'Respiratory Meds', 'unit' => 'tablet', 'unit_price' => 35.00],
            ['code' => 'SLB-002-NEB', 'name' => 'Salbutamol 2mg/ml 2.5ml Nebule', 'generic_name' => 'Salbutamol Sulfate', 'category' => 'Respiratory Meds', 'unit' => 'pcs', 'unit_price' => 28.35],

            // ── OB MEDS ──────────────────────────────────────────────────────────
            ['code' => 'ISO-010-TAB', 'name' => 'Isoxsuprine 10mg', 'generic_name' => 'Isoxsuprine Hydrochloride', 'category' => 'OB Meds', 'unit' => 'tablet', 'unit_price' => 19.50],

            // ── ANTIHISTAMINE / STEROIDS ─────────────────────────────────────────
            ['code' => 'CET-010-TAB', 'name' => 'Cetirizine 10mg', 'generic_name' => 'Cetirizine Dihydrochloride', 'category' => 'Antihistamine / Steroids', 'unit' => 'tablet', 'unit_price' => 10.00],
            ['code' => 'CET-005-DRP', 'name' => 'Cetirizine 5.5mg/ml 10ml Oral Drops', 'generic_name' => 'Cetirizine Dihydrochloride', 'category' => 'Antihistamine / Steroids', 'unit' => 'bottle', 'unit_price' => 68.80],
            ['code' => 'CET-005-SYR', 'name' => 'Cetirizine 5mg/5ml 30ml Bottle', 'generic_name' => 'Cetirizine Dihydrochloride', 'category' => 'Antihistamine / Steroids', 'unit' => 'bottle', 'unit_price' => 80.00],
            ['code' => 'PRD-020-TAB', 'name' => 'Prednisone 20mg', 'generic_name' => 'Prednisone', 'category' => 'Antihistamine / Steroids', 'unit' => 'tablet', 'unit_price' => 6.50],

            // ── VITAMINS ─────────────────────────────────────────────────────────
            ['code' => 'ASC-500-TAB', 'name' => 'Ascorbic Acid 500mg', 'generic_name' => 'Ascorbic Acid (Vitamin C)', 'category' => 'Vitamins', 'unit' => 'tablet', 'unit_price' => 3.50],
            ['code' => 'FER-000-CAP', 'name' => 'Ferrous Sulfate', 'generic_name' => 'Ferrous Sulfate', 'category' => 'Vitamins', 'unit' => 'capsule', 'unit_price' => 3.75],
            ['code' => 'FOL-400-BOT', 'name' => 'Folic Acid 400mcg', 'generic_name' => 'Folic Acid', 'category' => 'Vitamins', 'unit' => 'bottle', 'unit_price' => 5.00],
            ['code' => 'MTV-000-TAB', 'name' => 'Multivitamins Tablet', 'generic_name' => 'Multivitamins', 'category' => 'Vitamins', 'unit' => 'tablet', 'unit_price' => 4.00],
            ['code' => 'VTB-100-TAB', 'name' => 'Vitamin B1 + B12 + B6 100mg', 'generic_name' => 'Vitamin B-Complex', 'category' => 'Vitamins', 'unit' => 'tablet', 'unit_price' => 18.00],
            ['code' => 'ZNC-030-TAB', 'name' => 'Zinc 30mg Elemental Zinc', 'generic_name' => 'Zinc Sulfate', 'category' => 'Vitamins', 'unit' => 'tablet', 'unit_price' => 6.50],
            ['code' => 'ZNC-070-SYR', 'name' => 'Zinc 70mg/5ml Syrup 60ml', 'generic_name' => 'Zinc Sulfate', 'category' => 'Vitamins', 'unit' => 'bottle', 'unit_price' => 62.00],

            // ── ANALGESIC AND ANTI-PYRETICS ──────────────────────────────────────
            ['code' => 'CLX-200-CAP', 'name' => 'Celecoxib 200mg', 'generic_name' => 'Celecoxib', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'capsule', 'unit_price' => 29.00],
            ['code' => 'CLX-400-CAP', 'name' => 'Celecoxib 400mg', 'generic_name' => 'Celecoxib', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'capsule', 'unit_price' => 18.00],
            ['code' => 'IBU-400-TAB', 'name' => 'Ibuprofen 400mg', 'generic_name' => 'Ibuprofen', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'tablet', 'unit_price' => 3.15],
            ['code' => 'MEF-250-CAP', 'name' => 'Mefenamic Acid 250mg', 'generic_name' => 'Mefenamic Acid', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'capsule', 'unit_price' => 3.00],
            ['code' => 'MEF-500-CAP', 'name' => 'Mefenamic Acid 500mg', 'generic_name' => 'Mefenamic Acid', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'capsule', 'unit_price' => 10.00],
            ['code' => 'PAR-125-SYR', 'name' => 'Paracetamol 125mg/5ml 60ml Syrup', 'generic_name' => 'Paracetamol', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'bottle', 'unit_price' => 26.00],
            ['code' => 'PAR-150-AMP', 'name' => 'Paracetamol 150mg/ml 2ml Ampule', 'generic_name' => 'Paracetamol', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'ampule', 'unit_price' => 25.00],
            ['code' => 'PAR-250-SYR', 'name' => 'Paracetamol 250mg/5ml 60ml Syrup', 'generic_name' => 'Paracetamol', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'bottle', 'unit_price' => 40.00],
            ['code' => 'PAR-500-TAB', 'name' => 'Paracetamol 500mg', 'generic_name' => 'Paracetamol', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'tablet', 'unit_price' => 5.00],
            ['code' => 'TRM-050-CAP', 'name' => 'Tramadol 50mg', 'generic_name' => 'Tramadol Hydrochloride', 'category' => 'Analgesic and Anti-Pyretics', 'unit' => 'capsule', 'unit_price' => 18.00],

            // ── TOPICALS ─────────────────────────────────────────────────────────
            ['code' => 'MUP-002-TUB', 'name' => 'Mupirocin Cream 2% 5g Ointment Tube', 'generic_name' => 'Mupirocin', 'category' => 'Topicals', 'unit' => 'tube', 'unit_price' => 179.00],
            ['code' => 'SLV-001-TUB', 'name' => 'Silver Sulfadiazine Cream 1% 20g', 'generic_name' => 'Silver Sulfadiazine', 'category' => 'Topicals', 'unit' => 'tube', 'unit_price' => 250.00],

            // ── GI (H2 BLOCKERS AND PROTON PUMP INHIBITORS) ──────────────────────
            ['code' => 'DCV-010-TAB', 'name' => 'Dicycloverine 10mg', 'generic_name' => 'Dicycloverine Hydrochloride', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'tablet', 'unit_price' => 3.00],
            ['code' => 'DCV-010-BOT', 'name' => 'Dicycloverine 10mg/5ml 60ml Bottle', 'generic_name' => 'Dicycloverine Hydrochloride', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'bottle', 'unit_price' => 62.00],
            ['code' => 'DMP-010-TAB', 'name' => 'Domperidone 10mg', 'generic_name' => 'Domperidone', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'tablet', 'unit_price' => 23.50],
            ['code' => 'HYO-010-TAB', 'name' => 'Hyoscine N-Butylbromide', 'generic_name' => 'Hyoscine-N-Butylbromide', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'tablet', 'unit_price' => 5.00],
            ['code' => 'LAC-330-SYR', 'name' => 'Lactulose 3.3g/5ml Syrup 120ml', 'generic_name' => 'Lactulose', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'bottle', 'unit_price' => 230.00],
            ['code' => 'MTC-010-TAB', 'name' => 'Metoclopramide 10mg', 'generic_name' => 'Metoclopramide', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'tablet', 'unit_price' => 5.00],
            ['code' => 'ORS-000-SAC', 'name' => 'Oral Rehydration Salts (ORS) Powder 75mg Sachet 5.575g', 'generic_name' => 'Sodium Chloride + Potassium Chloride + Sodium Citrate + Glucose', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'sachet', 'unit_price' => 6.00],
            ['code' => 'OMP-020-CAP', 'name' => 'Omeprazole 20mg', 'generic_name' => 'Omeprazole', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'tablet', 'unit_price' => 25.00],
            ['code' => 'OMP-040-TAB', 'name' => 'Omeprazole 40mg', 'generic_name' => 'Omeprazole', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'tablet', 'unit_price' => 35.00],
            ['code' => 'RAN-150-TAB', 'name' => 'Ranitidine 150mg', 'generic_name' => 'Ranitidine', 'category' => 'GI (H2 Blockers and Proton Pump Inhibitors)', 'unit' => 'tablet', 'unit_price' => 3.25],

            // ── OTHERS ───────────────────────────────────────────────────────────
            ['code' => 'BTH-016-TAB', 'name' => 'Betahistine 16mg', 'generic_name' => 'Betahistine', 'category' => 'Others', 'unit' => 'tablet', 'unit_price' => 20.10],
            ['code' => 'BTH-008-TAB', 'name' => 'Betahistine 8mg', 'generic_name' => 'Betahistine', 'category' => 'Others', 'unit' => 'tablet', 'unit_price' => 14.40],
            ['code' => 'KCL-750-TAB', 'name' => 'Potassium Chloride 750mg', 'generic_name' => 'Potassium Chloride', 'category' => 'Others', 'unit' => 'tablet', 'unit_price' => 30.60],
            ['code' => 'KCT-108-TAB', 'name' => 'Potassium Citrate 1080mg (10 mEq)', 'generic_name' => 'Potassium Citrate', 'category' => 'Others', 'unit' => 'tablet', 'unit_price' => 12.00],
            ['code' => 'TXA-500-CAP', 'name' => 'Tranexamic Acid 500mg', 'generic_name' => 'Tranexamic Acid', 'category' => 'Others', 'unit' => 'capsule', 'unit_price' => 45.00],
            ['code' => 'NLB-010-AMP', 'name' => 'Nalbuphine Hydrochloride 10mg/ml 1ml Ampule', 'generic_name' => 'Nalbuphine Hydrochloride', 'category' => 'Others', 'unit' => 'ampule', 'unit_price' => 81.00],
        ];

        foreach ($catalog as $index => $item) {
            $medicine = Medicine::where('code', $item['code'])
                ->orWhere('name', $item['name'])
                ->first();

            $payload = [
                'code' => $item['code'],
                'name' => $item['name'],
                'generic_name' => $item['generic_name'],
                'category' => $item['category'],
                'unit' => $item['unit'],
                'unit_price' => $item['unit_price'],
                'purchase_price' => round($item['unit_price'] * 0.70, 2),
                'is_active' => true,
            ];

            if ($medicine) {
                $medicine->update($payload);
            } else {
                $barcode = '480001665'.str_pad((string) ($index + 100), 4, '0', STR_PAD_LEFT);
                $medicine = Medicine::create(array_merge($payload, [
                    'barcode' => $barcode,
                    'reorder_level' => 20,
                    'daily_consumption_rate' => 1.0,
                ]));
            }

            // Seed a healthy initial batch only if this medicine has no batches yet
            if ($medicine->stockBatches()->count() === 0) {
                StockBatch::create([
                    'medicine_id' => $medicine->id,
                    'batch_no' => 'BATCH-'.$item['code'].'-2026',
                    'quantity_received' => 150,
                    'quantity_remaining' => 150,
                    'status' => 'received',
                    'expiry_date' => Carbon::now()->addMonths(18)->toDateString(),
                    'received_date' => Carbon::now()->subWeeks(2)->toDateString(),
                    'supplier' => 'USM Central Pharmacy Supply',
                ]);
            }
        }
    }
}
