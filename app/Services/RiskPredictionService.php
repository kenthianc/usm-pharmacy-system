<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\StockBatch;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RiskPredictionService
{
    /**
     * Default supplier lead time in days.
     */
    public const DEFAULT_LEAD_TIME_DAYS = 7;

    /**
     * Default consumption analysis window in days.
     */
    public const DEFAULT_WINDOW_DAYS = 30;

    /**
     * Triage risk thresholds.
     */
    public const THRESHOLD_LOW = 25.0;

    public const THRESHOLD_HIGH = 70.0;

    /**
     * Calculate average daily consumption rate (Dc) over a given window in days.
     */
    public function calculateDailyConsumptionRate(Medicine $medicine, int $windowDays = self::DEFAULT_WINDOW_DAYS): float
    {
        $days = $this->dailyDispensedUnits($medicine, $windowDays);

        return round(array_sum($days) / max(1, $windowDays), 4);
    }

    /** @return list<int> */
    private function dailyDispensedUnits(Medicine $medicine, int $windowDays): array
    {
        $today = Carbon::today();
        $start = $today->copy()->subDays(max(1, $windowDays) - 1);
        $totals = StockMovement::query()
            ->where('medicine_id', $medicine->id)
            ->where('type', 'out')
            ->whereBetween('created_at', [$start, $today->copy()->endOfDay()])
            ->selectRaw('DATE(created_at) as dispense_date, SUM(quantity) as units')
            ->groupByRaw('DATE(created_at)')
            ->pluck('units', 'dispense_date');

        $days = [];
        for ($day = $start; $day->lte($today); $day->addDay()) {
            $days[] = (int) ($totals[$day->toDateString()] ?? 0);
        }

        return $days;
    }

    /**
     * Calculate Stockout Risk Score (Sr).
     *
     * Formula:
     * Reorder point is lead-time demand plus safety stock. The score expresses
     * the proportion of that reorder point missing from usable stock.
     *
     * @return array{
     *     score: float,
     *     category: string,
     *     label: string,
     *     badge_class: string,
     *     action: string,
     *     current_stock: int,
     *     daily_consumption: float,
     *     lead_time_days: int,
     *     buffer_stock: float,
     *     reorder_point: float
     * }
     */
    public function calculateStockoutRisk(
        Medicine $medicine,
        ?int $leadTimeDays = null,
        ?float $dailyConsumption = null,
    ): array {
        $leadTime = max(1, $leadTimeDays ?? self::DEFAULT_LEAD_TIME_DAYS);
        $days = $this->dailyDispensedUnits($medicine, self::DEFAULT_WINDOW_DAYS);
        $mean = array_sum($days) / count($days);
        $dc = $dailyConsumption ?? $mean;
        $ic = (int) $medicine->available_stock;
        $variance = array_sum(array_map(fn (int $units): float => ($units - $mean) ** 2, $days)) / count($days);
        $bs = 1.65 * sqrt($variance * $leadTime);
        $leadDemand = $dc * $leadTime;
        $targetThreshold = $leadDemand + $bs;

        if ($targetThreshold <= 0) {
            $score = $ic > 0 ? 0.0 : 100.0;
        } elseif ($ic >= $targetThreshold) {
            $score = 0.0;
        } else {
            $rawScore = (1.0 - ($ic / $targetThreshold)) * 100.0;
            $score = round(max(0.0, min(100.0, $rawScore)), 2);
        }

        $tierScore = match (true) {
            $ic === 0, $dc > 0 && $ic <= $leadDemand => self::THRESHOLD_HIGH + 1,
            $dc > 0 && $ic <= $targetThreshold => self::THRESHOLD_LOW,
            default => 0,
        };
        $triage = $this->categorizeScore($tierScore);

        return [
            'score' => $score,
            'category' => $triage['category'],
            'label' => $dc <= 0 && $ic > 0 ? 'No Recent Usage' : $triage['label'],
            'badge_class' => $triage['badge_class'],
            'action' => $triage['action'],
            'current_stock' => $ic,
            'daily_consumption' => round($dc, 4),
            'lead_time_days' => $leadTime,
            'buffer_stock' => round($bs, 2),
            'reorder_point' => round($targetThreshold, 2),
            'days_until_depletion' => $dc > 0 ? round($ic / $dc, 1) : null,
        ];
    }

    /**
     * Calculate FEFO queue-aware expiry risk for an individual stock batch.
     *
     * @return array{
     *     score: float,
     *     category: string,
     *     label: string,
     *     badge_class: string,
     *     action: string,
     *     remaining_stock: int,
     *     days_until_expiry: int,
     *     daily_consumption: float,
     *     projected_consumption: float,
     *     projected_loss_units: float,
     *     q_prior: int,
     *     days_to_depletion: ?float,
     *     expiry_risk_ratio: ?float
     * }
     */
    public function calculateExpiryRisk(
        StockBatch $batch,
        ?float $dailyConsumption = null,
        int $priorUsableStock = 0
    ): array {
        $ic = max(0, (int) $batch->quantity_remaining);
        $today = Carbon::today();
        $te = (int) $today->diffInDays($batch->expiry_date, false);

        $dc = $dailyConsumption ?? ($batch->medicine ? $this->calculateDailyConsumptionRate($batch->medicine) : 0.0);
        $qPrior = max(0, $priorUsableStock);
        $daysToDepletion = $dc > 0.0 ? ($qPrior + $ic) / $dc : null;
        $expiryRiskRatio = $daysToDepletion !== null && $te > 0
            ? $daysToDepletion / $te
            : null;
        $projectedDemand = $dc * $te;
        $projectedLossUnits = min(
            (float) $ic,
            max(0.0, round($qPrior + $ic - $projectedDemand, 2))
        );
        $score = $ic > 0
            ? round(min(100.0, ($projectedLossUnits / $ic) * 100.0), 2)
            : 0.0;

        if ($ic <= 0) {
            $category = 'low';
        } elseif ($te <= 0 || $dc <= 0.0 || $expiryRiskRatio === null || $expiryRiskRatio > 1.0) {
            $category = 'high';
        } elseif ($te <= 60) {
            $category = 'moderate';
        } else {
            $category = 'low';
        }

        $triageScore = match ($category) {
            'high' => self::THRESHOLD_HIGH + 0.01,
            'moderate' => self::THRESHOLD_LOW,
            default => 0.0,
        };
        $triage = $this->categorizeScore($triageScore);
        $action = match ($category) {
            'high' => 'Prioritize FEFO dispensing and review supplier return options',
            'moderate' => 'Monitor the FEFO queue and prioritize before expiry',
            default => 'Standard FEFO dispensing',
        };
        $projectedConsumption = round($dc * max(0, $te), 2);

        return [
            'score' => $score,
            'category' => $category,
            'label' => $triage['label'],
            'badge_class' => $triage['badge_class'],
            'action' => $action,
            'remaining_stock' => $ic,
            'days_until_expiry' => $te,
            'daily_consumption' => round($dc, 2),
            'projected_consumption' => $projectedConsumption,
            'projected_loss_units' => $projectedLossUnits,
            'q_prior' => $qPrior,
            'days_to_depletion' => $daysToDepletion !== null ? round($daysToDepletion, 2) : null,
            'expiry_risk_ratio' => $expiryRiskRatio !== null ? round($expiryRiskRatio, 4) : null,
        ];
    }

    /**
     * Calculate queue-aware expiry risks for a medicine's batches in FEFO order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function calculateExpiryRisksForMedicine(Medicine $medicine, float $dailyConsumption): array
    {
        $medicine->loadMissing('stockBatches');

        $batches = $medicine->stockBatches
            ->sort(function (StockBatch $firstBatch, StockBatch $secondBatch): int {
                return ($firstBatch->expiry_date <=> $secondBatch->expiry_date)
                    ?: ($firstBatch->id <=> $secondBatch->id);
            })
            ->values();

        $today = Carbon::today();
        $priorUsableStock = 0;
        $expiryRisks = [];

        foreach ($batches as $batch) {
            $expiryRisks[$batch->id] = $this->calculateExpiryRisk(
                $batch,
                $dailyConsumption,
                $priorUsableStock
            );

            if (
                $batch->status === 'received'
                && $batch->expiry_date->greaterThanOrEqualTo($today)
                && $batch->quantity_remaining > 0
            ) {
                $priorUsableStock += (int) $batch->quantity_remaining;
            }
        }

        return $expiryRisks;
    }

    /**
     * Map a numerical risk score (0-100) to clinical triage metadata.
     *
     * @return array{
     *     category: string,
     *     label: string,
     *     badge_class: string,
     *     action: string
     * }
     */
    public function categorizeScore(float $score): array
    {
        if ($score < self::THRESHOLD_LOW) {
            return [
                'category' => 'low',
                'level' => 1,
                'level_name' => 'Level 1',
                'level_label' => 'Level 1 (Low)',
                'label' => 'Low Risk',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                'action' => 'Normal FEFO rotation',
            ];
        }

        if ($score <= self::THRESHOLD_HIGH) {
            return [
                'category' => 'moderate',
                'level' => 2,
                'level_name' => 'Level 2',
                'level_label' => 'Level 2 (Moderate)',
                'label' => 'Moderate Risk',
                'badge_class' => 'bg-amber-50 text-amber-800 border border-amber-200',
                'action' => 'Monitor, plan PO restock or flag near-expiry batches',
            ];
        }

        return [
            'category' => 'high',
            'level' => 3,
            'level_name' => 'Level 3',
            'level_label' => 'Level 3 (High)',
            'label' => 'High Risk',
            'badge_class' => 'bg-orange-50 text-orange-800 border border-orange-200',
            'action' => 'Urgent restock PO trigger or batch return/disposal action',
        ];
    }

    /**
     * Recalculate and persist risk metrics for all medicines and stock batches.
     *
     * @return array{
     *     medicines_processed: int,
     *     batches_processed: int,
     *     high_stockout_count: int,
     *     high_expiry_count: int
     * }
     */
    public function recalculateAllRisks(int $leadTimeDays = self::DEFAULT_LEAD_TIME_DAYS): array
    {
        $medicinesProcessed = 0;
        $batchesProcessed = 0;
        $highStockoutCount = 0;
        $highExpiryCount = 0;

        $medicines = Medicine::with(['stockBatches'])->get();

        DB::transaction(function () use (
            $medicines,
            $leadTimeDays,
            &$medicinesProcessed,
            &$batchesProcessed,
            &$highStockoutCount,
            &$highExpiryCount
        ) {
            foreach ($medicines as $medicine) {
                $stockoutRisk = $this->calculateStockoutRisk($medicine, $leadTimeDays);
                $dailyConsumption = $stockoutRisk['daily_consumption'];

                $medicine->update([
                    'stockout_risk_score' => $stockoutRisk['score'],
                    'stockout_risk_category' => $stockoutRisk['category'],
                    'daily_consumption_rate' => $dailyConsumption,
                ]);

                $medicinesProcessed++;
                if ($stockoutRisk['category'] === 'high') {
                    $highStockoutCount++;
                }

                $expiryRisks = $this->calculateExpiryRisksForMedicine($medicine, $dailyConsumption);

                // Update batches associated with this medicine
                foreach ($medicine->stockBatches as $batch) {
                    $expiryRisk = $expiryRisks[$batch->id];

                    $batch->update([
                        'expiry_risk_score' => $expiryRisk['score'],
                        'expiry_risk_category' => $expiryRisk['category'],
                    ]);

                    $batchesProcessed++;
                    if ($expiryRisk['category'] === 'high') {
                        $highExpiryCount++;
                    }
                }
            }
        });

        return [
            'medicines_processed' => $medicinesProcessed,
            'batches_processed' => $batchesProcessed,
            'high_stockout_count' => $highStockoutCount,
            'high_expiry_count' => $highExpiryCount,
        ];
    }

    /**
     * Generate comprehensive dual-engine telemetry, diagnostic narratives, and financial risk forecasts.
     *
     * @return array{
     *     telemetry: array<string, mixed>,
     *     stockout_insights: array<int, array<string, mixed>>,
     *     expiry_insights: array<int, array<string, mixed>>,
     *     paired_insights: array<int, array<string, mixed>>,
     *     total_alerts_count: int
     * }
     */
    public function getDualEngineInsights(int $leadTimeDays = self::DEFAULT_LEAD_TIME_DAYS, bool $includeLow = false): array
    {
        $medicines = Medicine::with(['stockBatches'])->get();

        $stockoutInsights = [];
        $expiryInsights = [];
        $totalLossAtRisk = 0.0;
        $highStockout = 0;
        $modStockout = 0;
        $highExpiry = 0;
        $modExpiry = 0;
        $totalBatches = 0;

        // First pass: identify medicines with stockout risks and batches with expiry risks
        $rawStockout = [];
        $rawExpiry = [];
        $medsWithStockout = [];
        $medsWithExpiry = [];

        foreach ($medicines as $med) {
            $stockout = $this->calculateStockoutRisk($med, $leadTimeDays);
            $dc = $stockout['daily_consumption'];
            $expiryRisks = $this->calculateExpiryRisksForMedicine($med, $dc);

            $availableStock = (int) $med->available_stock;
            $unit = $med->unit ?? 'units';

            $daysUntilDepleted = $dc > 0 ? round($availableStock / $dc, 1) : ($availableStock === 0 ? 0.0 : null);
            $supplyDeficitDays = ($daysUntilDepleted !== null && $daysUntilDepleted < $leadTimeDays)
                ? round($leadTimeDays - $daysUntilDepleted, 1)
                : 0.0;

            if ($stockout['category'] === 'high') {
                $highStockout++;
            } elseif ($stockout['category'] === 'moderate') {
                $modStockout++;
            }

            if ($stockout['category'] !== 'low') {
                $medsWithStockout[$med->id] = true;
            }
            if ($includeLow || isset($medsWithStockout[$med->id])) {
                $rawStockout[] = [
                    'medicine' => $med,
                    'stockout' => $stockout,
                    'available_stock' => $availableStock,
                    'unit' => $unit,
                    'dc' => $dc,
                    'days_until_depleted' => $daysUntilDepleted,
                    'supply_deficit_days' => $supplyDeficitDays,
                ];
            }

            foreach ($med->stockBatches as $batch) {
                $totalBatches++;
                $expiry = $expiryRisks[$batch->id];
                $remaining = (int) $batch->quantity_remaining;
                $te = (int) Carbon::today()->diffInDays($batch->expiry_date, false);
                $unitCost = (float) $med->cost_price;
                $financialLoss = round($expiry['projected_loss_units'] * $unitCost, 2);

                if ($expiry['category'] === 'high') {
                    $highExpiry++;
                } elseif ($expiry['category'] === 'moderate') {
                    $modExpiry++;
                }

                if ($remaining > 0 && $expiry['category'] !== 'low') {
                    $totalLossAtRisk += $financialLoss;
                    $medsWithExpiry[$med->id] = true;
                }
                if ($remaining > 0 && ($includeLow || $expiry['category'] !== 'low')) {
                    $rawExpiry[] = [
                        'medicine' => $med,
                        'batch' => $batch,
                        'expiry' => $expiry,
                        'daily_consumption' => $dc,
                        'remaining' => $remaining,
                        'te' => $te,
                        'unit_cost' => $unitCost,
                        'financial_loss' => $financialLoss,
                    ];
                }
            }
        }

        // Second pass: build finalized insights with dual-risk detection and color coding
        foreach ($rawStockout as $entry) {
            $med = $entry['medicine'];
            $stockout = $entry['stockout'];
            $isDualRisk = isset($medsWithExpiry[$med->id]);
            $level = $stockout['level'] ?? ($stockout['category'] === 'high' ? 3 : ($stockout['category'] === 'moderate' ? 2 : 1));
            $scorePercent = (int) round($stockout['score']);

            if ($isDualRisk) {
                $badgeClass = 'bg-rose-50 text-rose-700 border border-rose-300 font-bold';
                $scoreChip = "Dual · L{$level} - {$scorePercent}%";
                $levelDisplay = "Dual Risk · Level {$level}";
                $riskCount = 2;
            } elseif ($level === 3) {
                $badgeClass = 'bg-orange-50 text-orange-700 border border-orange-200 font-semibold';
                $scoreChip = "L{$level} - {$scorePercent}%";
                $levelDisplay = 'Level 3 (High)';
                $riskCount = 1;
            } elseif ($level === 2) {
                $badgeClass = 'bg-amber-50 text-amber-800 border border-amber-200 font-semibold';
                $scoreChip = "L{$level} - {$scorePercent}%";
                $levelDisplay = 'Level 2 (Moderate)';
                $riskCount = 1;
            } else {
                $badgeClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium';
                $scoreChip = "L{$level} - {$scorePercent}%";
                $levelDisplay = 'Level 1 (Low)';
                $riskCount = 0;
            }

            $unitLower = strtolower($entry['unit']);
            $unitShort = match ($unitLower) {
                'tablet', 'tablets' => 'tabs',
                'capsule', 'capsules' => 'caps',
                'bottle', 'bottles' => 'bottles',
                'sachet', 'sachets' => 'sachets',
                'vial', 'vials' => 'vials',
                default => $entry['unit'],
            };

            $targetThreshold = ($entry['dc'] * $leadTimeDays) + (int) $med->reorder_level;
            $deficit = max(0, $targetThreshold - $entry['available_stock']);
            $recommendedReorderQty = $deficit > 0 ? max(10, (int) ceil($deficit / 10) * 10) : 0;

            if ($stockout['score'] >= 70 || $stockout['category'] === 'high') {
                $recommendedAction = "Order {$recommendedReorderQty} {$unitShort} now";
                $urgencyBadge = 'bg-rose-50 text-rose-700 border border-rose-200 font-bold';
                $urgencyLabel = 'High Risk';
            } elseif ($stockout['score'] >= 40 || $stockout['category'] === 'moderate') {
                $recommendedAction = "Plan reorder ({$recommendedReorderQty} {$unitShort})";
                $urgencyBadge = 'bg-amber-50 text-amber-800 border border-amber-200 font-semibold';
                $urgencyLabel = 'Moderate Risk';
            } else {
                $recommendedAction = 'Maintain buffer';
                $urgencyBadge = 'bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium';
                $urgencyLabel = 'Low Risk';
            }

            if ($entry['available_stock'] === 0) {
                $dosrLabel = '0d (Depleted)';
                $stockoutNarrative = 'Out of stock — immediate reorder recommended';
            } elseif ($entry['dc'] <= 0.0) {
                $dosrLabel = 'Stagnant (0 run rate)';
                $stockoutNarrative = "Below buffer ({$med->reorder_level} {$entry['unit']}), no observed velocity";
            } else {
                $dosrLabel = round($entry['days_until_depleted'], 1).'d';
                if ($entry['supply_deficit_days'] > 0) {
                    $stockoutNarrative = "Depletes in ~{$dosrLabel} ({$entry['supply_deficit_days']}d delivery gap)";
                } elseif ($stockout['category'] === 'moderate') {
                    $stockoutNarrative = "Buffer reached ({$med->reorder_level} {$entry['unit']})";
                } else {
                    $stockoutNarrative = "Adequate stock (~{$dosrLabel} supply)";
                }
            }
            $crLabel = number_format($entry['dc'], 1).'/d';

            $stockoutInsights[] = [
                'medicine_id' => $med->id,
                'code' => $med->item_code,
                'barcode' => $med->barcode,
                'medicine_name' => trim(str_replace('(Out of Stock Demo)', '', $med->name)),
                'generic_name' => $med->generic_name,
                'category' => $med->category,
                'unit' => $entry['unit'],
                'unit_short' => $unitShort,
                'current_stock' => $entry['available_stock'],
                'buffer_stock' => $stockout['buffer_stock'],
                'reorder_level' => (int) $med->reorder_level,
                'reorder_point' => (float) $stockout['reorder_point'],
                'daily_consumption' => round($entry['dc'], 2),
                'cr_label' => $crLabel,
                'lead_time_days' => $leadTimeDays,
                'days_until_depleted' => $entry['days_until_depleted'],
                'doh_label' => $dosrLabel,
                'dosr_label' => $dosrLabel,
                'supply_deficit_days' => $entry['supply_deficit_days'],
                'score' => $stockout['score'],
                'risk_category' => $stockout['category'],
                'level' => $level,
                'level_name' => "Level {$level}",
                'level_display' => $levelDisplay,
                'score_chip' => $scoreChip,
                'urgency_badge' => $urgencyBadge,
                'urgency_label' => $urgencyLabel,
                'recommended_reorder_qty' => $recommendedReorderQty,
                'recommended_action' => $recommendedAction,
                'is_dual_risk' => $isDualRisk,
                'risk_count' => $riskCount,
                'label' => $stockout['label'],
                'badge_class' => $badgeClass,
                'action' => $recommendedAction,
                'narrative' => $stockoutNarrative,
            ];
        }

        foreach ($rawExpiry as $entry) {
            $med = $entry['medicine'];
            $batch = $entry['batch'];
            $expiry = $entry['expiry'];
            $isDualRisk = isset($medsWithStockout[$med->id]);
            $level = $expiry['level'] ?? ($expiry['category'] === 'high' ? 3 : ($expiry['category'] === 'moderate' ? 2 : 1));
            $scorePercent = (int) round($expiry['score']);

            if ($isDualRisk) {
                $badgeClass = 'bg-rose-50 text-rose-700 border border-rose-300 font-bold';
                $scoreChip = "Dual · L{$level} - {$scorePercent}%";
                $levelDisplay = "Dual Risk · Level {$level}";
                $riskCount = 2;
            } elseif ($level === 3) {
                $badgeClass = 'bg-orange-50 text-orange-700 border border-orange-200 font-semibold';
                $scoreChip = "L{$level} - {$scorePercent}%";
                $levelDisplay = 'Level 3 (High)';
                $riskCount = 1;
            } elseif ($level === 2) {
                $badgeClass = 'bg-amber-50 text-amber-800 border border-amber-200 font-semibold';
                $scoreChip = "L{$level} - {$scorePercent}%";
                $levelDisplay = 'Level 2 (Moderate)';
                $riskCount = 1;
            } else {
                $badgeClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium';
                $scoreChip = "L{$level} - {$scorePercent}%";
                $levelDisplay = 'Level 1 (Low)';
                $riskCount = 0;
            }

            $shelfLifeLabel = $entry['te'] <= 0 ? '0d (Expired)' : $entry['te'].'d left';

            $unitLower = strtolower($med->unit ?? 'unit');
            $unitShort = match ($unitLower) {
                'tablet', 'tablets' => 'tabs',
                'capsule', 'capsules' => 'caps',
                'bottle', 'bottles' => 'bottles',
                'sachet', 'sachets' => 'sachets',
                'vial', 'vials' => 'vials',
                default => $med->unit ?? 'units',
            };

            $dte = $entry['te'];
            $erScore = $expiry['score'];
            if ($dte <= 0) {
                $fefoAction = 'Quarantine & Review Supplier Return';
                $urgencyBadge = 'bg-rose-50 text-rose-700 border border-rose-200 font-bold';
                $urgencyLabel = 'Expired';
            } elseif ($erScore >= 70 || $expiry['category'] === 'high') {
                $fefoAction = $dte <= 15 ? 'Review for Supplier Return' : 'Prioritize FEFO / Inter-ward rotation';
                $urgencyBadge = 'bg-rose-50 text-rose-700 border border-rose-200 font-bold';
                $urgencyLabel = 'High Risk';
            } elseif ($erScore >= 40 || $expiry['category'] === 'moderate') {
                $fefoAction = 'Monitor FEFO queue';
                $urgencyBadge = 'bg-amber-50 text-amber-800 border border-amber-200 font-semibold';
                $urgencyLabel = 'Moderate Risk';
            } else {
                $fefoAction = 'Standard FEFO dispensing';
                $urgencyBadge = 'bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium';
                $urgencyLabel = 'Low Risk';
            }

            if ($entry['te'] <= 0) {
                $expiryNarrative = "Expired ({$entry['remaining']} {$med->unit}) — quarantine";
            } elseif ($expiry['projected_loss_units'] > 0) {
                $expiryNarrative = "{$expiry['projected_loss_units']} {$med->unit} at risk ({$shelfLifeLabel})";
            } else {
                $expiryNarrative = "Expected depletion before expiry ({$shelfLifeLabel})";
            }

            $expiryInsights[] = [
                'batch_id' => $batch->id,
                'batch_no' => $batch->batch_no,
                'medicine_id' => $med->id,
                'code' => $med->item_code,
                'medicine_name' => trim(str_replace('(Out of Stock Demo)', '', $med->name)),
                'supplier' => $batch->supplier ?? 'Primary Supplier',
                'unit' => $med->unit ?? 'units',
                'unit_short' => $unitShort,
                'remaining_stock' => $entry['remaining'],
                'expiry_date' => $batch->expiry_date->format('M d, Y'),
                'days_until_expiry' => $entry['te'],
                'shelf_life_label' => $shelfLifeLabel,
                'daily_consumption' => round($entry['daily_consumption'], 2),
                'projected_consumption' => $expiry['projected_consumption'],
                'projected_loss_units' => $expiry['projected_loss_units'],
                'q_prior' => $expiry['q_prior'],
                'days_to_depletion' => $expiry['days_to_depletion'],
                'expiry_risk_ratio' => $expiry['expiry_risk_ratio'],
                'unit_cost' => $entry['unit_cost'],
                'financial_loss' => $entry['financial_loss'],
                'at_risk_qty' => $expiry['projected_loss_units'],
                'at_risk_val' => $entry['financial_loss'],
                'at_risk_display' => number_format($expiry['projected_loss_units']).' '.$unitShort.' (₱'.number_format($entry['financial_loss'], 2).')',
                'score' => $expiry['score'],
                'risk_category' => $expiry['category'],
                'level' => $level,
                'level_name' => "Level {$level}",
                'level_display' => $levelDisplay,
                'score_chip' => $scoreChip,
                'urgency_badge' => $urgencyBadge,
                'urgency_label' => $urgencyLabel,
                'recommended_action' => $fefoAction,
                'is_dual_risk' => $isDualRisk,
                'risk_count' => $riskCount,
                'label' => $expiry['label'],
                'badge_class' => $badgeClass,
                'action' => $fefoAction,
                'narrative' => $expiryNarrative,
            ];
        }

        // Sort by risk score descending
        usort($stockoutInsights, fn ($a, $b) => $b['score'] <=> $a['score']);
        usort($expiryInsights, fn ($a, $b) => $b['score'] <=> $a['score']);

        $totalAlertsCount = count(array_filter($stockoutInsights, fn ($row) => $row['risk_category'] !== 'low'))
            + count(array_filter($expiryInsights, fn ($row) => $row['risk_category'] !== 'low'));

        // Formulate actionable Decision Support Summary
        $formattedLoss = number_format($totalLossAtRisk, 2);
        if ($highStockout > 0 && $highExpiry > 0) {
            $decisionSummary = "Priority Actions: Restock {$highStockout} critical item".($highStockout > 1 ? 's' : '')." immediately; prioritize FEFO rotation for {$highExpiry} batch".($highExpiry > 1 ? 'es' : '')." to prevent up to ₱{$formattedLoss} in projected wastage.";
        } elseif ($highStockout > 0) {
            $decisionSummary = "Priority Actions: Restock {$highStockout} critical item".($highStockout > 1 ? 's' : '').' immediately; batch expiration horizons remain within safe dispensing thresholds.';
        } elseif ($highExpiry > 0) {
            $decisionSummary = "Priority Actions: Stock levels adequate; prioritize FEFO rotation for {$highExpiry} batch".($highExpiry > 1 ? 'es' : '')." to prevent up to ₱{$formattedLoss} in projected wastage.";
        } else {
            $decisionSummary = 'Priority Actions: All stock levels and batch expiration horizons are within nominal thresholds. No immediate reorders required.';
        }

        // Aggregate Global Risk calculation
        // High FEFO risk is determined by the queue-aware category, not by the share of one lot at risk.
        $maxSr = ! empty($stockoutInsights) ? max(array_column($stockoutInsights, 'score')) : 0.0;
        $maxEr = ! empty($expiryInsights) ? max(array_column($expiryInsights, 'score')) : 0.0;

        $hasCriticalDosr = false;
        foreach ($stockoutInsights as $si) {
            if ($si['days_until_depleted'] !== null && $si['days_until_depleted'] <= $leadTimeDays) {
                $hasCriticalDosr = true;
                break;
            }
        }

        if ($maxSr > self::THRESHOLD_HIGH || $highExpiry > 0 || $hasCriticalDosr) {
            $globalRisk = [
                'status' => 'danger',
                'level' => 3,
                'label' => 'Risk Summary · Critical',
                'badge_class' => 'border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100',
                'dot_class' => 'bg-rose-500 animate-pulse',
                'pill_title' => 'Critical risks active: Immediate stock replenishment or batch action needed',
            ];
        } elseif ($maxSr >= self::THRESHOLD_LOW || $modExpiry > 0) {
            $globalRisk = [
                'status' => 'warning',
                'level' => 2,
                'label' => 'Risk Summary · Attention',
                'badge_class' => 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100',
                'dot_class' => 'bg-amber-500',
                'pill_title' => 'Moderate risks flagged: Inventory monitoring recommended',
            ];
        } else {
            $globalRisk = [
                'status' => 'nominal',
                'level' => 1,
                'label' => 'Risk Summary · Nominal',
                'badge_class' => 'border-emerald-400 bg-emerald-50/70 text-emerald-800 hover:bg-emerald-100',
                'dot_class' => 'bg-emerald-500',
                'pill_title' => 'All inventory levels within safe clinical thresholds',
            ];
        }

        return [
            'telemetry' => [
                'status' => 'ONLINE',
                'mode' => 'DUAL_PREDICTIVE_CORE',
                'analyzed_medicines_count' => $medicines->count(),
                'analyzed_batches_count' => $totalBatches,
                'high_stockout_count' => $highStockout,
                'moderate_stockout_count' => $modStockout,
                'high_expiry_count' => $highExpiry,
                'moderate_expiry_count' => $modExpiry,
                'max_stockout_score' => $maxSr,
                'max_expiry_score' => $maxEr,
                'total_financial_loss_at_risk' => round($totalLossAtRisk, 2),
                'lead_time_days' => $leadTimeDays,
                'velocity_window_days' => self::DEFAULT_WINDOW_DAYS,
                'evaluated_at' => Carbon::now()->format('M d, Y h:i A'),
                'sync_status' => 'Sync: Real-time (Stock Movement) • Daily EOD',
                'decision_summary' => $decisionSummary,
            ],
            'decision_summary' => $decisionSummary,
            'sync_status' => 'Sync: Real-time (Stock Movement) • Daily EOD',
            'global_risk' => $globalRisk,
            'stockout_insights' => $stockoutInsights,
            'expiry_insights' => $expiryInsights,
            'total_alerts_count' => $totalAlertsCount,
        ];
    }

    /**
     * Get standalone aggregated global risk status for header pills and widgets.
     *
     * @return array{
     *     status: string,
     *     level: int,
     *     label: string,
     *     badge_class: string,
     *     dot_class: string,
     *     pill_title: string
     * }
     */
    public function getGlobalRiskStatus(int $leadTimeDays = self::DEFAULT_LEAD_TIME_DAYS): array
    {
        $insights = $this->getDualEngineInsights($leadTimeDays);

        return $insights['global_risk'];
    }
}
