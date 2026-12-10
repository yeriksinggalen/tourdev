<?php

namespace App\Services;

use App\Models\Benchmark;
use App\Models\Campaign;
use App\Models\CostItem;
use App\Models\ItineraryItem;
use App\Models\MarketAnalysis;
use App\Models\Package;
use App\Models\PricingScenario;
use App\Models\ProductDesign;
use App\Models\ProductVersion;
use App\Models\Risk;
use App\Models\ServiceStep;
use App\Models\SopItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductVersionService
{
    /**
     * Clone draft facts from an existing version into a new draft version.
     * Approvals, readiness checks, market tests, tokens, and feedback are NEVER inherited.
     */
    public function createRevision(ProductVersion $source, User $actor): ProductVersion
    {
        return DB::transaction(function () use ($source, $actor) {
            $source->loadMissing([
                'marketAnalyses',
                'design',
                'packages.itineraryItems',
                'packages.costItems',
                'packages.pricingScenarios',
                'packages.campaigns',
                'packages.serviceSteps',
                'packages.sopItems',
                'packages.risks',
                'benchmarks',
            ]);

            $nextNo = (int) ProductVersion::where('product_id', $source->product_id)->max('version_no') + 1;

            $newVersion = ProductVersion::create([
                'product_id' => $source->product_id,
                'version_no' => $nextNo,
                'status' => 'draft',
                'created_by' => $actor->id,
                'submitted_at' => null,
            ]);

            foreach ($source->marketAnalyses as $analysis) {
                MarketAnalysis::create([
                    'version_id' => $newVersion->id,
                    'segment_id' => $analysis->segment_id,
                    'needs' => $analysis->needs,
                    'demand_assumptions' => $analysis->demand_assumptions,
                    'source_type' => $analysis->source_type,
                    'evidence_ref' => $analysis->evidence_ref,
                    'evidence_file' => $analysis->evidence_file,
                ]);
            }

            if ($source->design) {
                ProductDesign::create([
                    'version_id' => $newVersion->id,
                    'concept' => $source->design->concept,
                    'usp' => $source->design->usp,
                    'value_proposition' => $source->design->value_proposition,
                    'journey' => $source->design->journey,
                    'innovation' => $source->design->innovation,
                    'prototype_ref' => $source->design->prototype_ref,
                    'prototype_file' => $source->design->prototype_file,
                    'prototype_image' => $source->design->prototype_image,
                    'resource_analysis' => $source->design->resource_analysis,
                ]);
            }

            foreach ($source->packages as $pkg) {
                $newPkg = Package::create([
                    'version_id' => $newVersion->id,
                    'name' => $pkg->name,
                    'duration_min' => $pkg->duration_min,
                    'planned_pax' => $pkg->planned_pax,
                    'service_inclusions' => $pkg->service_inclusions,
                ]);

                $itineraryMap = [];
                foreach ($pkg->itineraryItems as $item) {
                    $newItem = ItineraryItem::create([
                        'package_id' => $newPkg->id,
                        'stakeholder_id' => $item->stakeholder_id,
                        'sequence' => $item->sequence,
                        'activity' => $item->activity,
                        'duration_min' => $item->duration_min,
                        'capacity_limit' => $item->capacity_limit,
                        'location' => $item->location,
                    ]);
                    $itineraryMap[$item->id] = $newItem->id;
                }

                foreach ($pkg->costItems as $cost) {
                    CostItem::create([
                        'package_id' => $newPkg->id,
                        'stakeholder_id' => $cost->stakeholder_id,
                        'label' => $cost->label,
                        'cost_type' => $cost->cost_type,
                        'unit_cost' => $cost->unit_cost,
                        'quantity' => $cost->quantity,
                        'unit' => $cost->unit,
                    ]);
                }

                foreach ($pkg->pricingScenarios as $scenario) {
                    PricingScenario::create([
                        'package_id' => $newPkg->id,
                        'name' => $scenario->name,
                        'pax' => $scenario->pax,
                        'selling_price' => $scenario->selling_price,
                        'commission_rate' => $scenario->commission_rate,
                        'promo_cost' => $scenario->promo_cost,
                        'assumptions' => $scenario->assumptions,
                    ]);
                }

                foreach ($pkg->campaigns as $campaign) {
                    Campaign::create([
                        'package_id' => $newPkg->id,
                        'channel' => $campaign->channel,
                        'budget' => $campaign->budget,
                        'commission_rate' => $campaign->commission_rate,
                        'impressions' => $campaign->impressions,
                        'clicks' => $campaign->clicks,
                        'booking_interests' => $campaign->booking_interests,
                        'source_type' => $campaign->source_type,
                    ]);
                }

                $stepMap = [];
                foreach ($pkg->serviceSteps as $step) {
                    $newStep = ServiceStep::create([
                        'package_id' => $newPkg->id,
                        'itinerary_item_id' => $step->itinerary_item_id ? ($itineraryMap[$step->itinerary_item_id] ?? null) : null,
                        'sequence' => $step->sequence,
                        'touchpoint' => $step->touchpoint,
                        'frontstage' => $step->frontstage,
                        'backstage' => $step->backstage,
                        'support' => $step->support,
                    ]);
                    $stepMap[$step->id] = $newStep->id;
                }

                $sopMap = [];
                foreach ($pkg->sopItems as $sop) {
                    $newSop = SopItem::create([
                        'package_id' => $newPkg->id,
                        'service_step_id' => $sop->service_step_id ? ($stepMap[$sop->service_step_id] ?? null) : null,
                        'title' => $sop->title,
                        'mandatory' => $sop->mandatory,
                        'status' => $sop->status === 'verified' ? 'completed' : $sop->status,
                        'evidence_ref' => $sop->evidence_ref,
                        'evidence_file' => $sop->evidence_file,
                        'verified_at' => null,
                        'verified_by' => null,
                    ]);
                    $sopMap[$sop->id] = $newSop->id;
                }

                foreach ($pkg->risks as $risk) {
                    Risk::create([
                        'package_id' => $newPkg->id,
                        'sop_item_id' => $risk->sop_item_id ? ($sopMap[$risk->sop_item_id] ?? null) : null,
                        'description' => $risk->description,
                        'likelihood' => $risk->likelihood,
                        'impact' => $risk->impact,
                        'mitigation' => $risk->mitigation,
                        'residual_likelihood' => $risk->residual_likelihood,
                        'residual_impact' => $risk->residual_impact,
                        'contingency' => $risk->contingency,
                        'status' => $risk->status,
                        'evidence_ref' => $risk->evidence_ref,
                        'evidence_file' => $risk->evidence_file,
                    ]);
                }
            }

            foreach ($source->benchmarks as $bench) {
                Benchmark::create([
                    'version_id' => $newVersion->id,
                    'case_name' => $bench->case_name,
                    'source_ref' => $bench->source_ref,
                    'criteria_scores' => $bench->criteria_scores,
                    'gap_summary' => $bench->gap_summary,
                    'source_type' => $bench->source_type,
                ]);
            }

            AuditLogger::log(
                $actor,
                $newVersion->id,
                'version.revision_created',
                'ProductVersion',
                $newVersion->id,
                ['from_version_no' => $source->version_no, 'new_version_no' => $newVersion->version_no]
            );

            return $newVersion;
        });
    }
}
