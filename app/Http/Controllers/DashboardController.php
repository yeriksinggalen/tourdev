<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\FeedbackResponse;
use App\Models\MarketTest;
use App\Models\Product;
use App\Models\ProductVersion;
use App\Services\FinanceCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected FinanceCalculatorService $finance
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load('role');

        $productsQuery = Product::with([
            'destination',
            'owner',
            'members.user.role',
            'latestVersion.packages.costItems',
            'latestVersion.packages.pricingScenarios',
            'latestVersion.packages.campaigns',
            'latestVersion.packages.marketTests.responses',
            'latestVersion.reviews',
        ])->whereNull('archived_at');

        if ($user->isDeveloper()) {
            $productsQuery->where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id)->where('assignment_type', 'developer'));
            });
        } elseif ($user->isEvaluator()) {
            $productsQuery->whereHas('members', fn ($m) => $m->where('user_id', $user->id)->where('assignment_type', 'evaluator'));
        }

        $products = $productsQuery->latest()->get();

        // Status distribution for Doughnut Chart
        $statusCounts = [
            'draft' => 0,
            'in_review' => 0,
            'pilot_approved' => 0,
            'approved' => 0,
            'revision' => 0,
        ];

        $financeChart = ['labels' => [], 'margins' => [], 'bep_ratios' => []];
        $campaignFunnel = ['impressions' => 0, 'clicks' => 0, 'interests' => 0];
        $satisfactionScores = [];

        foreach ($products as $product) {
            $ver = $product->latestVersion;
            if (! $ver) {
                continue;
            }
            match ($ver->status) {
                'draft' => $statusCounts['draft']++,
                'pilot_submitted', 'final_submitted' => $statusCounts['in_review']++,
                'pilot_approved' => $statusCounts['pilot_approved']++,
                'approved' => $statusCounts['approved']++,
                default => $statusCounts['revision']++,
            };

            $pkg = $ver->packages->first();
            if ($pkg) {
                $bestEval = null;
                foreach ($pkg->pricingScenarios as $sc) {
                    $ev = $this->finance->evaluateScenario($pkg, $sc);
                    if ($bestEval === null || $ev['margin_pct'] > $bestEval['margin_pct']) {
                        $bestEval = $ev;
                    }
                }
                if ($bestEval) {
                    $financeChart['labels'][] = str()->limit($product->name, 22);
                    $financeChart['margins'][] = $bestEval['margin_pct'];
                    $bepRatio = ($pkg->planned_pax > 0 && $bestEval['bep_pax'] !== null)
                        ? round(($bestEval['bep_pax'] / $pkg->planned_pax) * 100, 1)
                        : 0;
                    $financeChart['bep_ratios'][] = $bepRatio;
                }

                $cs = $this->finance->summarizeCampaigns($pkg);
                $campaignFunnel['impressions'] += $cs['impressions'];
                $campaignFunnel['clicks'] += $cs['clicks'];
                $campaignFunnel['interests'] += $cs['booking_interests'];

                foreach ($pkg->marketTests as $mt) {
                    foreach ($mt->responses as $resp) {
                        $satisfactionScores[] = $resp->satisfaction;
                    }
                }
            }
        }

        $avgSatisfaction = count($satisfactionScores) > 0
            ? round(array_sum($satisfactionScores) / count($satisfactionScores), 2)
            : 0.0;

        $avgMargin = count($financeChart['margins']) > 0
            ? round(array_sum($financeChart['margins']) / count($financeChart['margins']), 1)
            : 0.0;

        $pendingReviewCount = ProductVersion::whereIn('id', $products->pluck('latestVersion.id')->filter())
            ->whereIn('status', ['pilot_submitted', 'final_submitted'])
            ->count();

        $openTests = MarketTest::with('package.version.product')
            ->where('status', 'open')
            ->get();

        $destinations = Destination::withCount('products')->get();

        $recentLogs = AuditLog::with('user')
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('version_id', $products->pluck('latestVersion.id')->filter())->orWhere('user_id', $user->id))
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'user' => $user,
            'products' => $products,
            'statusCounts' => $statusCounts,
            'financeChart' => $financeChart,
            'campaignFunnel' => $campaignFunnel,
            'avgSatisfaction' => $avgSatisfaction,
            'avgMargin' => $avgMargin,
            'pendingReviewCount' => $pendingReviewCount,
            'responseCount' => count($satisfactionScores),
            'openTests' => $openTests,
            'destinations' => $destinations,
            'recentLogs' => $recentLogs,
        ]);
    }
}
