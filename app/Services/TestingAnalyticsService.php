<?php

namespace App\Services;

use App\Models\MarketTest;
use App\Models\ProductVersion;
use App\Models\SystemParameter;

class TestingAnalyticsService
{
    public function analyzeMarketTest(MarketTest $marketTest): array
    {
        $marketTest->loadMissing(['responses.answers']);
        $responses = $marketTest->responses;

        $count = $responses->count();
        $avgSatisfaction = $count > 0 ? round((float) $responses->avg('satisfaction'), 2) : 0.0;
        $avgValue = $count > 0 ? round((float) $responses->avg('perceived_value'), 2) : 0.0;
        $avgRevisit = $count > 0 ? round((float) $responses->avg('revisit_intention'), 2) : 0.0;

        $ipaParams = SystemParameter::getValue('ipa_thresholds', [
            'importance_threshold' => 3.5,
            'performance_threshold' => 3.5,
        ]);
        $impCut = (float) ($ipaParams['importance_threshold'] ?? 3.5);
        $perfCut = (float) ($ipaParams['performance_threshold'] ?? 3.5);

        $attributesSchema = collect($marketTest->instrument_schema['attributes'] ?? [])
            ->keyBy('key');

        $grouped = [];
        foreach ($responses as $response) {
            foreach ($response->answers as $answer) {
                $grouped[$answer->attribute_key]['importance'][] = $answer->importance;
                $grouped[$answer->attribute_key]['performance'][] = $answer->performance;
            }
        }

        $ipaPoints = [];
        foreach ($grouped as $key => $scores) {
            $avgImp = round(array_sum($scores['importance']) / count($scores['importance']), 2);
            $avgPerf = round(array_sum($scores['performance']) / count($scores['performance']), 2);

            if ($avgImp >= $impCut && $avgPerf < $perfCut) {
                $quadrant = 'Concentrate Here (Prioritas Utama)';
                $badge = 'danger';
            } elseif ($avgImp >= $impCut && $avgPerf >= $perfCut) {
                $quadrant = 'Keep Up the Good Work';
                $badge = 'success';
            } elseif ($avgImp < $impCut && $avgPerf < $perfCut) {
                $quadrant = 'Low Priority';
                $badge = 'secondary';
            } else {
                $quadrant = 'Possible Overkill';
                $badge = 'info';
            }

            $label = $attributesSchema->get($key)['label'] ?? ucwords(str_replace('_', ' ', $key));
            $ipaPoints[] = [
                'key' => $key,
                'label' => $label,
                'importance' => $avgImp,
                'performance' => $avgPerf,
                'gap' => round($avgPerf - $avgImp, 2),
                'quadrant' => $quadrant,
                'badge' => $badge,
            ];
        }

        return [
            'response_count' => $count,
            'avg_satisfaction' => $avgSatisfaction,
            'avg_perceived_value' => $avgValue,
            'avg_revisit_intention' => $avgRevisit,
            'importance_threshold' => $impCut,
            'performance_threshold' => $perfCut,
            'ipa_points' => $ipaPoints,
        ];
    }

    public function buildBenchmarkChart(ProductVersion $version): array
    {
        $benchmarks = $version->benchmarks;
        $criteria = ['uniqueness', 'sustainability', 'operational_readiness', 'financial_margin', 'guest_experience'];
        $labels = ['Uniqueness & USP', 'Sustainability', 'Ops Readiness', 'Financial Margin', 'Guest Experience'];

        $datasets = [];
        $colors = [
            ['border' => '#EA580C', 'bg' => 'rgba(234, 88, 12, 0.18)'],
            ['border' => '#2563EB', 'bg' => 'rgba(37, 99, 235, 0.14)'],
            ['border' => '#0F766E', 'bg' => 'rgba(15, 118, 110, 0.14)'],
            ['border' => '#64748B', 'bg' => 'rgba(100, 116, 139, 0.14)'],
        ];

        foreach ($benchmarks as $idx => $bench) {
            $c = $colors[$idx % count($colors)];
            $data = [];
            foreach ($criteria as $key) {
                $data[] = (float) ($bench->criteria_scores[$key] ?? 0);
            }
            $datasets[] = [
                'label' => $bench->case_name,
                'data' => $data,
                'borderColor' => $c['border'],
                'backgroundColor' => $c['bg'],
                'borderWidth' => 2,
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }
}
