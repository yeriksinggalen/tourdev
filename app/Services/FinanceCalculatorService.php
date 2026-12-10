<?php

namespace App\Services;

use App\Models\Package;
use App\Models\PricingScenario;

class FinanceCalculatorService
{
    public function summarizePackageCosts(Package $package): array
    {
        $items = $package->costItems;
        $fixedTotal = 0.0;
        $variablePerPax = 0.0;

        foreach ($items as $item) {
            $line = round($item->unit_cost * $item->quantity, 2);
            if ($item->cost_type === 'fixed') {
                $fixedTotal += $line;
            } else {
                $variablePerPax += $line;
            }
        }

        return [
            'fixed_cost_total' => round($fixedTotal, 2),
            'variable_cost_per_pax' => round($variablePerPax, 2),
            'item_count' => $items->count(),
        ];
    }

    public function evaluateScenario(Package $package, PricingScenario $scenario): array
    {
        $costs = $this->summarizePackageCosts($package);
        $fixed = $costs['fixed_cost_total'];
        $varPerPax = $costs['variable_cost_per_pax'];
        $pax = max(1, (int) $scenario->pax);

        $sellingPrice = (float) $scenario->selling_price;
        $commissionRate = (float) $scenario->commission_rate;
        $promoCost = (float) $scenario->promo_cost;

        $grossRevenue = round($sellingPrice * $pax, 2);
        $commissionAmount = round($grossRevenue * ($commissionRate / 100), 2);
        $netPricePerPax = round($sellingPrice * (1 - $commissionRate / 100), 2);
        $contributionPerPax = round($netPricePerPax - $varPerPax, 2);

        $totalFixedWithPromo = round($fixed + $promoCost, 2);
        $totalVariable = round($varPerPax * $pax, 2);
        $totalCost = round($totalFixedWithPromo + $totalVariable + $commissionAmount, 2);
        $netProfit = round($grossRevenue - $totalCost, 2);

        $marginPct = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 2) : 0.0;
        $roiPct = $totalCost > 0 ? round(($netProfit / $totalCost) * 100, 2) : 0.0;

        $bepPax = $contributionPerPax > 0 ? (int) ceil($totalFixedWithPromo / $contributionPerPax) : null;
        $bepRevenue = $bepPax !== null ? round($bepPax * $sellingPrice, 2) : null;

        return [
            'scenario_id' => $scenario->id,
            'name' => $scenario->name,
            'pax' => $pax,
            'selling_price' => $sellingPrice,
            'commission_rate' => $commissionRate,
            'promo_cost' => $promoCost,
            'fixed_cost_total' => $fixed,
            'total_fixed_with_promo' => $totalFixedWithPromo,
            'variable_cost_per_pax' => $varPerPax,
            'net_price_per_pax' => $netPricePerPax,
            'contribution_per_pax' => $contributionPerPax,
            'gross_revenue' => $grossRevenue,
            'commission_amount' => $commissionAmount,
            'total_variable_cost' => $totalVariable,
            'total_cost' => $totalCost,
            'net_profit' => $netProfit,
            'margin_pct' => $marginPct,
            'roi_pct' => $roiPct,
            'bep_pax' => $bepPax,
            'bep_revenue' => $bepRevenue,
        ];
    }

    public function buildBepChartSeries(Package $package, ?PricingScenario $scenario): array
    {
        if (! $scenario) {
            return ['labels' => [], 'revenue' => [], 'total_cost' => [], 'fixed_cost' => []];
        }

        $eval = $this->evaluateScenario($package, $scenario);
        $maxPax = max(
            10,
            (int) ceil($scenario->pax * 1.5),
            (int) ceil(($package->planned_pax ?: 10) * 1.5),
            (int) ceil(($eval['bep_pax'] ?? 10) * 1.4)
        );
        $step = max(1, (int) ceil($maxPax / 8));

        $labels = [];
        $revenue = [];
        $totalCost = [];
        $fixedCost = [];

        for ($p = 0; $p <= $maxPax; $p += $step) {
            $labels[] = $p.' pax';
            $rev = round($eval['selling_price'] * $p, 2);
            $comm = round($rev * ($eval['commission_rate'] / 100), 2);
            $tc = round($eval['total_fixed_with_promo'] + ($eval['variable_cost_per_pax'] * $p) + $comm, 2);
            $revenue[] = $rev;
            $totalCost[] = $tc;
            $fixedCost[] = $eval['total_fixed_with_promo'];
        }

        return [
            'labels' => $labels,
            'revenue' => $revenue,
            'total_cost' => $totalCost,
            'fixed_cost' => $fixedCost,
            'bep_pax' => $eval['bep_pax'],
            'planned_pax' => $package->planned_pax,
        ];
    }

    public function summarizeCampaigns(Package $package): array
    {
        $campaigns = $package->campaigns;
        $totalBudget = (float) $campaigns->sum('budget');
        $impressions = (int) $campaigns->sum('impressions');
        $clicks = (int) $campaigns->sum('clicks');
        $interests = (int) $campaigns->sum('booking_interests');

        return [
            'total_budget' => round($totalBudget, 2),
            'impressions' => $impressions,
            'clicks' => $clicks,
            'booking_interests' => $interests,
            'ctr_pct' => $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0,
            'conversion_pct' => $clicks > 0 ? round(($interests / $clicks) * 100, 2) : 0.0,
            'cost_per_interest' => $interests > 0 ? round($totalBudget / $interests, 2) : 0.0,
        ];
    }
}
