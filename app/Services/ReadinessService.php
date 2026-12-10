<?php

namespace App\Services;

use App\Models\Package;
use App\Models\SystemParameter;

class ReadinessService
{
    public function __construct(
        protected FinanceCalculatorService $finance
    ) {}

    public function evaluatePackage(Package $package, string $scope = 'pilot'): array
    {
        $package->loadMissing([
            'itineraryItems',
            'costItems',
            'pricingScenarios',
            'sopItems',
            'risks',
            'marketTests.responses',
            'reviews',
        ]);

        $financialParams = SystemParameter::getValue('financial_thresholds', [
            'min_margin_pct' => 15,
            'max_bep_ratio' => 0.85,
            'min_roi_pct' => 10,
        ]);
        $capacityParams = SystemParameter::getValue('capacity_limits', [
            'max_utilization_pct' => 90,
        ]);
        $readinessParams = SystemParameter::getValue('readiness_gates', [
            'max_high_residual_score' => 11,
            'require_evidence_for_sop' => true,
            'min_pilot_responses_for_launch' => 3,
        ]);

        $gates = [];

        // 1. Capacity gate
        $itineraries = $package->itineraryItems;
        $minCap = $itineraries->min('capacity_limit');
        $utilizationPct = ($minCap && $minCap > 0)
            ? round(($package->planned_pax / $minCap) * 100, 1)
            : null;
        $maxUtil = (float) ($capacityParams['max_utilization_pct'] ?? 90);
        $capacityPass = $itineraries->isNotEmpty()
            && $minCap >= $package->planned_pax
            && $utilizationPct !== null
            && $utilizationPct <= $maxUtil;

        $gates['capacity'] = [
            'label' => 'Capacity & Bottleneck Gate',
            'passed' => $capacityPass,
            'detail' => $itineraries->isEmpty()
                ? 'Belum ada item itinerary.'
                : "Planned {$package->planned_pax} pax vs min bottleneck {$minCap} pax (utilisasi {$utilizationPct}%, batas <= {$maxUtil}%).",
        ];

        // 2. Financial gate
        $minMargin = (float) ($financialParams['min_margin_pct'] ?? 15);
        $maxBepRatio = (float) ($financialParams['max_bep_ratio'] ?? 0.85);
        $minRoi = (float) ($financialParams['min_roi_pct'] ?? 10);

        $bestScenario = null;
        $financialPass = false;
        foreach ($package->pricingScenarios as $scenario) {
            $eval = $this->finance->evaluateScenario($package, $scenario);
            if ($bestScenario === null || $eval['margin_pct'] > $bestScenario['margin_pct']) {
                $bestScenario = $eval;
            }
            $bepWithinLimit = $eval['bep_pax'] !== null && $eval['bep_pax'] <= ($package->planned_pax * $maxBepRatio);
            if ($eval['margin_pct'] >= $minMargin && $eval['roi_pct'] >= $minRoi && $bepWithinLimit) {
                $financialPass = true;
            }
        }

        $gates['financial'] = [
            'label' => 'Financial Viability & BEP Gate',
            'passed' => $financialPass,
            'detail' => $bestScenario
                ? "Margin terbaik {$bestScenario['margin_pct']}% (min {$minMargin}%), ROI {$bestScenario['roi_pct']}% (min {$minRoi}%), BEP {$bestScenario['bep_pax']} pax (maks ".floor($package->planned_pax * $maxBepRatio).' pax).'
                : 'Belum ada skenario harga.',
        ];

        // 3. Mandatory SOP gate
        $mandatorySops = $package->sopItems->where('mandatory', true);
        $requireEvidence = (bool) ($readinessParams['require_evidence_for_sop'] ?? true);
        $allowedStatuses = $scope === 'launch' ? ['verified'] : ['completed', 'verified'];

        $incompleteSops = $mandatorySops->filter(function ($sop) use ($allowedStatuses, $requireEvidence) {
            $statusOk = in_array($sop->status, $allowedStatuses, true);
            $evidenceOk = ! $requireEvidence || ! empty($sop->evidence_ref);

            return ! ($statusOk && $evidenceOk);
        });

        $sopPass = $mandatorySops->isNotEmpty() && $incompleteSops->isEmpty();
        $gates['sop'] = [
            'label' => 'Mandatory SOP & Evidence Gate',
            'passed' => $sopPass,
            'detail' => $mandatorySops->isEmpty()
                ? 'Belum ada SOP wajib.'
                : ($sopPass
                    ? "Semua {$mandatorySops->count()} SOP wajib terpenuhi (".implode('/', $allowedStatuses).') dengan bukti.'
                    : "{$incompleteSops->count()} dari {$mandatorySops->count()} SOP wajib belum ".($scope === 'launch' ? 'diverifikasi' : 'selesai').'/berbukti.'),
        ];

        // 4. Residual Risk gate
        $maxAllowedScore = (int) ($readinessParams['max_high_residual_score'] ?? 11);
        $highRisks = $package->risks->filter(function ($risk) use ($maxAllowedScore) {
            return $risk->residualScore() > $maxAllowedScore && $risk->status === 'open';
        });
        $anyHighUnmitigated = $package->risks->filter(fn ($r) => $r->residualScore() > $maxAllowedScore);
        $riskPass = $package->risks->isNotEmpty() && $highRisks->isEmpty() && $anyHighUnmitigated->isEmpty();

        $gates['risk'] = [
            'label' => 'Residual Risk Register Gate',
            'passed' => $riskPass,
            'detail' => $package->risks->isEmpty()
                ? 'Risk register masih kosong.'
                : ($riskPass
                    ? "Semua {$package->risks->count()} risiko memiliki residual score <= {$maxAllowedScore}."
                    : "{$anyHighUnmitigated->count()} risiko masih memiliki residual score tinggi (> {$maxAllowedScore})."),
        ];

        // 5. Market Test Evidence gate (required for launch)
        if ($scope === 'launch') {
            $minResponses = (int) ($readinessParams['min_pilot_responses_for_launch'] ?? 3);
            $approvedPilot = $package->reviews
                ->where('scope', 'pilot')
                ->where('decision', 'approved')
                ->isNotEmpty();
            $responseCount = $package->marketTests->sum(fn ($mt) => $mt->responses->count());
            $testingPass = $approvedPilot && $responseCount >= $minResponses;

            $gates['market_testing'] = [
                'label' => 'Pilot & Market Testing Evidence Gate',
                'passed' => $testingPass,
                'detail' => $testingPass
                    ? "Pilot disetujui dan terkumpul {$responseCount} respons market testing (min {$minResponses})."
                    : "Butuh pilot review disetujui & minimal {$minResponses} respons market testing (saat ini {$responseCount}).",
            ];
        }

        $allPassed = collect($gates)->every(fn ($g) => $g['passed'] === true);

        return [
            'scope' => $scope,
            'passed' => $allPassed,
            'gates' => $gates,
            'parameters_snapshot' => [
                'financial_thresholds' => $financialParams,
                'capacity_limits' => $capacityParams,
                'readiness_gates' => $readinessParams,
            ],
            'evaluated_at' => now()->toIso8601String(),
        ];
    }
}
