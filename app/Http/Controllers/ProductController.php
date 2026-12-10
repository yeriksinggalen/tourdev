<?php

namespace App\Http\Controllers;

use App\Models\Benchmark;
use App\Models\Campaign;
use App\Models\CostItem;
use App\Models\Destination;
use App\Models\ImprovementAction;
use App\Models\ItineraryItem;
use App\Models\MarketAnalysis;
use App\Models\MarketTest;
use App\Models\Package;
use App\Models\PricingScenario;
use App\Models\Product;
use App\Models\ProductDesign;
use App\Models\ProductMember;
use App\Models\ProductVersion;
use App\Models\ReadinessCheck;
use App\Models\Review;
use App\Models\Risk;
use App\Models\Segment;
use App\Models\ServiceStep;
use App\Models\SopItem;
use App\Models\Stakeholder;
use App\Models\TestToken;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FinanceCalculatorService;
use App\Services\ProductVersionService;
use App\Services\ReadinessService;
use App\Services\TestingAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(
        protected FinanceCalculatorService $finance,
        protected ReadinessService $readiness,
        protected TestingAnalyticsService $testing,
        protected ProductVersionService $versionService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load('role');
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $destFilter = $request->query('destination_id');
        $showArchived = $request->boolean('archived');

        $query = Product::with(['destination', 'owner', 'latestVersion', 'members.user.role']);

        if ($showArchived) {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        if ($user->isDeveloper()) {
            $query->where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id)->where('assignment_type', 'developer'));
            });
        } elseif ($user->isEvaluator()) {
            $query->whereHas('members', fn ($m) => $m->where('user_id', $user->id)->where('assignment_type', 'evaluator'));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($destFilter) {
            $query->where('destination_id', $destFilter);
        }

        if ($statusFilter !== '') {
            $query->whereHas('latestVersion', fn ($v) => $v->where('status', $statusFilter));
        }

        $products = $query->latest()->get();
        $destinations = Destination::orderBy('name')->get();
        $evaluators = User::whereHas('role', fn ($q) => $q->where('code', 'evaluator'))->where('is_active', true)->get();

        return view('products.index', compact(
            'products',
            'destinations',
            'evaluators',
            'user',
            'search',
            'statusFilter',
            'destFilter',
            'showArchived'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isDeveloper() && ! $user->isAdmin()) {
            abort(403, 'Hanya Product Developer atau Admin yang dapat membuat produk.');
        }

        $data = $request->validate([
            'destination_id' => ['required', 'exists:destinations,id'],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string'],
            'planned_pax' => ['required', 'integer', 'min:1', 'max:200'],
            'duration_min' => ['required', 'integer', 'min:30', 'max:10080'],
            'evaluator_id' => ['nullable', 'exists:users,id'],
            'cover_image' => ['nullable', 'image', 'max:3072'],
        ]);

        $dest = Destination::findOrFail($data['destination_id']);
        $coverImage = $dest->image_path ?: '/images/prototypes/ecotrail.jpg';
        if ($request->hasFile('cover_image')) {
            $coverImage = '/storage/'.$request->file('cover_image')->store('products', 'public');
        }

        $product = DB::transaction(function () use ($data, $user, $coverImage) {
            $ownerId = $user->isDeveloper() ? $user->id : (User::whereHas('role', fn ($q) => $q->where('code', 'developer'))->value('id') ?? $user->id);

            $product = Product::create([
                'destination_id' => $data['destination_id'],
                'owner_id' => $ownerId,
                'name' => $data['name'],
                'description' => $data['description'],
                'cover_image' => $coverImage,
            ]);

            ProductMember::create([
                'product_id' => $product->id,
                'user_id' => $ownerId,
                'assignment_type' => 'developer',
            ]);

            if (! empty($data['evaluator_id'])) {
                ProductMember::updateOrCreate(
                    ['product_id' => $product->id, 'user_id' => $data['evaluator_id']],
                    ['assignment_type' => 'evaluator']
                );
            }

            $version = ProductVersion::create([
                'product_id' => $product->id,
                'version_no' => 1,
                'status' => 'draft',
                'created_by' => $user->id,
            ]);

            ProductDesign::create([
                'version_id' => $version->id,
                'concept' => 'Konsep awal untuk '.$data['name'],
                'usp' => 'Keunikan berbasis komunitas lokal',
                'value_proposition' => 'Nilai tambah pengalaman autentik & berkelanjutan',
                'prototype_image' => $coverImage,
                'journey' => [],
            ]);

            Package::create([
                'version_id' => $version->id,
                'name' => $data['name'].' — Paket Utama',
                'duration_min' => $data['duration_min'],
                'planned_pax' => $data['planned_pax'],
                'service_inclusions' => ['Pemandu lokal', 'Asuransi kegiatan'],
            ]);

            AuditLogger::log($user, $version->id, 'product.created', 'Product', $product->id, ['name' => $product->name]);

            return $product;
        });

        return redirect()->route('products.show', $product)->with('status', "Produk '{$product->name}' berhasil dibuat dengan versi v1 (Draft).");
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        if (! $user->canEditProduct($product) && ! $user->isAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'max:3072'],
        ]);

        $cover = $product->cover_image;
        if ($request->hasFile('cover_image')) {
            $cover = '/storage/'.$request->file('cover_image')->store('products', 'public');
        }

        $product->update([
            'name' => $data['name'],
            'description' => $data['description'],
            'cover_image' => $cover,
        ]);

        AuditLogger::log($user, null, 'product.updated', 'Product', $product->id, ['name' => $product->name]);

        return back()->with('status', 'Informasi utama produk berhasil diperbarui.');
    }

    public function toggleArchive(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        if (! $user->canEditProduct($product) && ! $user->isAdmin()) {
            abort(403);
        }

        $product->update(['archived_at' => $product->archived_at ? null : now()]);
        AuditLogger::log($user, null, $product->archived_at ? 'product.archived' : 'product.restored', 'Product', $product->id);

        return redirect()->route('products.index')->with('status', $product->archived_at ? 'Produk diarsipkan.' : 'Produk dipulihkan dari arsip.');
    }

    public function show(Request $request, Product $product): View
    {
        $user = $request->user();
        if (! $user->canAccessProduct($product)) {
            abort(403, 'Anda tidak ditugaskan pada produk ini.');
        }

        $product->load(['destination.stakeholders', 'owner', 'members.user.role', 'versions']);

        $versionId = $request->query('version');
        $version = $versionId
            ? $product->versions()->where('id', $versionId)->firstOrFail()
            : $product->versions()->firstOrFail();

        $version->load([
            'creator',
            'marketAnalyses.segment',
            'design',
            'packages.itineraryItems.stakeholder',
            'packages.costItems.stakeholder',
            'packages.pricingScenarios',
            'packages.campaigns',
            'packages.serviceSteps.itineraryItem',
            'packages.sopItems.verifier',
            'packages.risks.sopItem',
            'packages.readinessChecks.checker',
            'packages.reviews.evaluator',
            'packages.marketTests.pilotReview',
            'packages.marketTests.tokens',
            'packages.marketTests.responses.answers',
            'benchmarks',
            'improvementActions.assignee',
            'reviews.evaluator',
            'auditLogs.user',
        ]);

        $package = $version->packages->first();
        $activeTab = $request->query('tab', 'overview');

        $costsSummary = $package ? $this->finance->summarizePackageCosts($package) : ['fixed_cost_total' => 0, 'variable_cost_per_pax' => 0, 'item_count' => 0];
        $scenariosEval = [];
        $bepSeriesByScenario = [];
        $bepChart = ['labels' => [], 'revenue' => [], 'total_cost' => [], 'fixed_cost' => []];
        $campaignSummary = ['total_budget' => 0, 'impressions' => 0, 'clicks' => 0, 'booking_interests' => 0, 'ctr_pct' => 0, 'conversion_pct' => 0, 'cost_per_interest' => 0];
        $pilotReadiness = null;
        $launchReadiness = null;
        $testingAnalytics = null;
        $approvedPilotReview = null;

        if ($package) {
            foreach ($package->pricingScenarios as $sc) {
                $scenariosEval[] = $this->finance->evaluateScenario($package, $sc);
                $bepSeriesByScenario[$sc->id] = $this->finance->buildBepChartSeries($package, $sc);
            }
            $firstScenario = $package->pricingScenarios->first();
            $bepChart = $this->finance->buildBepChartSeries($package, $firstScenario);
            $campaignSummary = $this->finance->summarizeCampaigns($package);
            $pilotReadiness = $this->readiness->evaluatePackage($package, 'pilot');
            $launchReadiness = $this->readiness->evaluatePackage($package, 'launch');

            $approvedPilotReview = $package->reviews
                ->where('scope', 'pilot')
                ->where('decision', 'approved')
                ->first();

            $latestTest = $package->marketTests->sortByDesc('id')->first();
            if ($latestTest) {
                $testingAnalytics = $this->testing->analyzeMarketTest($latestTest);
            }
        }

        $benchmarkChart = $this->testing->buildBenchmarkChart($version);
        $segments = Segment::orderBy('name')->get();
        $stakeholders = Stakeholder::where('destination_id', $product->destination_id)->orderBy('name')->get();
        $teamUsers = User::where('is_active', true)->orderBy('name')->get();

        $canEdit = $user->canEditProduct($product) && ! $version->isLocked();
        $canEvaluate = $user->canEvaluateProduct($product);

        return view('products.show', compact(
            'product',
            'version',
            'package',
            'activeTab',
            'costsSummary',
            'scenariosEval',
            'bepSeriesByScenario',
            'bepChart',
            'campaignSummary',
            'pilotReadiness',
            'launchReadiness',
            'testingAnalytics',
            'approvedPilotReview',
            'benchmarkChart',
            'segments',
            'stakeholders',
            'teamUsers',
            'canEdit',
            'canEvaluate',
            'user'
        ));
    }

    protected function authorizeDraftEdit(Request $request, ProductVersion $version): void
    {
        $user = $request->user();
        if (! $user->canEditProduct($version->product)) {
            abort(403, 'Anda tidak memiliki izin mengubah produk ini.');
        }
        if ($version->isLocked()) {
            abort(422, 'Versi berstatus '.$version->status.' bersifat immutable. Buat versi revisi baru untuk mengubah fakta produk.');
        }
    }

    protected function storePrivateEvidence(Request $request, string $inputName, string $folder): ?string
    {
        if (! $request->hasFile($inputName)) {
            return null;
        }

        return $request->file($inputName)->store($folder, 'local');
    }

    public function storeMarketAnalysis(Request $request, ProductVersion $version): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $version);

        $data = $request->validate([
            'segment_id' => ['required', 'exists:segments,id'],
            'needs' => ['required', 'string'],
            'monthly_departures' => ['required', 'integer', 'min:1'],
            'avg_group_pax' => ['required', 'integer', 'min:1'],
            'source_type' => ['required', Rule::in(['actual', 'pilot', 'secondary', 'simulation'])],
            'evidence_ref' => ['nullable', 'string', 'max:200'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx,xlsx', 'max:5120'],
        ]);

        $evidenceFile = $this->storePrivateEvidence($request, 'evidence_file', 'evidence/market');

        $analysis = MarketAnalysis::create([
            'version_id' => $version->id,
            'segment_id' => $data['segment_id'],
            'needs' => $data['needs'],
            'demand_assumptions' => [
                'monthly_departures' => (int) $data['monthly_departures'],
                'avg_group_pax' => (int) $data['avg_group_pax'],
            ],
            'source_type' => $data['source_type'],
            'evidence_ref' => $data['evidence_ref'] ?? null,
            'evidence_file' => $evidenceFile,
        ]);

        AuditLogger::log($request->user(), $version->id, 'market_analysis.created', 'MarketAnalysis', $analysis->id);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'overview'])
            ->with('status', 'Analisis pasar berhasil disimpan.');
    }

    public function destroyMarketAnalysis(Request $request, MarketAnalysis $analysis): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $analysis->version);
        $version = $analysis->version;
        if ($analysis->evidence_file) {
            Storage::disk('local')->delete($analysis->evidence_file);
        }
        $analysis->delete();
        AuditLogger::log($request->user(), $version->id, 'market_analysis.deleted', 'MarketAnalysis', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'overview'])
            ->with('status', 'Analisis pasar dihapus.');
    }

    public function updateDesign(Request $request, ProductVersion $version): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $version);

        $data = $request->validate([
            'concept' => ['required', 'string'],
            'usp' => ['required', 'string'],
            'value_proposition' => ['required', 'string'],
            'prototype_ref' => ['nullable', 'string', 'max:200'],
            'innovation_model' => ['nullable', 'string', 'max:250'],
            'innovation_sustainability' => ['nullable', 'string', 'max:250'],
            'prototype_image' => ['nullable', 'image', 'max:3072'],
            'prototype_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:5120'],
        ]);

        $design = $version->design;
        $imagePath = $design?->prototype_image ?? $version->product->cover_image;
        if ($request->hasFile('prototype_image')) {
            $imagePath = '/storage/'.$request->file('prototype_image')->store('prototypes', 'public');
        }

        $protoFile = $design?->prototype_file;
        if ($request->hasFile('prototype_file')) {
            if ($protoFile) {
                Storage::disk('local')->delete($protoFile);
            }
            $protoFile = $this->storePrivateEvidence($request, 'prototype_file', 'prototypes');
        }

        ProductDesign::updateOrCreate(
            ['version_id' => $version->id],
            [
                'concept' => $data['concept'],
                'usp' => $data['usp'],
                'value_proposition' => $data['value_proposition'],
                'prototype_ref' => $data['prototype_ref'] ?? $design?->prototype_ref,
                'prototype_file' => $protoFile,
                'prototype_image' => $imagePath,
                'innovation' => [
                    'model' => $data['innovation_model'] ?? '',
                    'sustainability' => $data['innovation_sustainability'] ?? '',
                ],
                'journey' => $design?->journey ?? [],
            ]
        );

        AuditLogger::log($request->user(), $version->id, 'design.updated', 'ProductDesign', $version->id);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'overview'])
            ->with('status', 'Experience design & prototype berhasil diperbarui.');
    }

    public function storeJourneyStep(Request $request, ProductVersion $version): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $version);

        $data = $request->validate([
            'stage' => ['required', 'string', 'max:100'],
            'experience' => ['required', 'string', 'max:300'],
        ]);

        $design = $version->design;
        if (! $design) {
            return back()->withErrors(['design' => 'Simpan Experience Design terlebih dahulu.']);
        }

        $journey = $design->journey ?? [];
        $journey[] = ['stage' => $data['stage'], 'experience' => $data['experience']];
        $design->update(['journey' => $journey]);

        AuditLogger::log($request->user(), $version->id, 'design.journey_added', 'ProductDesign', $design->id);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'overview'])
            ->with('status', 'Tahapan Customer Journey ditambahkan.');
    }

    public function destroyJourneyStep(Request $request, ProductVersion $version, int $index): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $version);
        $design = $version->design;
        $journey = $design?->journey ?? [];
        if (isset($journey[$index])) {
            array_splice($journey, $index, 1);
            $design->update(['journey' => array_values($journey)]);
            AuditLogger::log($request->user(), $version->id, 'design.journey_removed', 'ProductDesign', $design->id);
        }

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'overview'])
            ->with('status', 'Tahapan Customer Journey dihapus.');
    }

    public function updatePackage(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'duration_min' => ['required', 'integer', 'min:30'],
            'planned_pax' => ['required', 'integer', 'min:1', 'max:500'],
            'inclusions_text' => ['nullable', 'string'],
        ]);

        $inclusions = array_values(array_filter(array_map('trim', explode(',', $data['inclusions_text'] ?? ''))));

        $package->update([
            'name' => $data['name'],
            'duration_min' => $data['duration_min'],
            'planned_pax' => $data['planned_pax'],
            'service_inclusions' => $inclusions,
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'package.updated', 'Package', $package->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'package'])
            ->with('status', 'Detail paket & kapasitas target diperbarui.');
    }

    public function storeItinerary(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'stakeholder_id' => ['nullable', 'exists:stakeholders,id'],
            'activity' => ['required', 'string', 'max:200'],
            'duration_min' => ['required', 'integer', 'min:5'],
            'capacity_limit' => ['required', 'integer', 'min:1'],
            'location' => ['required', 'string', 'max:180'],
        ]);

        $nextSeq = (int) $package->itineraryItems()->max('sequence') + 1;
        $item = ItineraryItem::create([
            'package_id' => $package->id,
            'stakeholder_id' => $data['stakeholder_id'] ?: null,
            'sequence' => $nextSeq,
            'activity' => $data['activity'],
            'duration_min' => $data['duration_min'],
            'capacity_limit' => $data['capacity_limit'],
            'location' => $data['location'],
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'itinerary.added', 'ItineraryItem', $item->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'package'])
            ->with('status', 'Aktivitas itinerary ditambahkan.');
    }

    public function destroyItinerary(Request $request, ItineraryItem $item): RedirectResponse
    {
        $package = $item->package;
        $this->authorizeDraftEdit($request, $package->version);

        DB::transaction(function () use ($item, $package, $request) {
            $item->delete();
            $remaining = $package->itineraryItems()->orderBy('sequence')->get();
            foreach ($remaining as $idx => $row) {
                $row->update(['sequence' => $idx + 1]);
            }
            AuditLogger::log($request->user(), $package->version_id, 'itinerary.deleted', 'ItineraryItem', null);
        });

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'package'])
            ->with('status', 'Aktivitas itinerary dihapus.');
    }

    public function storeCostItem(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'stakeholder_id' => ['nullable', 'exists:stakeholders,id'],
            'label' => ['required', 'string', 'max:180'],
            'cost_type' => ['required', Rule::in(['fixed', 'variable'])],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['required', 'string', 'max:40'],
        ]);

        $cost = CostItem::create([
            'package_id' => $package->id,
            'stakeholder_id' => $data['stakeholder_id'] ?: null,
            'label' => $data['label'],
            'cost_type' => $data['cost_type'],
            'unit_cost' => $data['unit_cost'],
            'quantity' => $data['quantity'],
            'unit' => $data['unit'],
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'cost_item.added', 'CostItem', $cost->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'finance'])
            ->with('status', 'Komponen biaya berhasil ditambahkan dan BEP dihitung ulang.');
    }

    public function destroyCostItem(Request $request, CostItem $cost): RedirectResponse
    {
        $version = $cost->package->version;
        $this->authorizeDraftEdit($request, $version);
        $cost->delete();
        AuditLogger::log($request->user(), $version->id, 'cost_item.deleted', 'CostItem', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'finance'])
            ->with('status', 'Komponen biaya dihapus.');
    }

    public function storePricingScenario(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'pax' => ['required', 'integer', 'min:1'],
            'selling_price' => ['required', 'numeric', 'min:1000'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:70'],
            'promo_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $sc = PricingScenario::create([
            'package_id' => $package->id,
            'name' => $data['name'],
            'pax' => $data['pax'],
            'selling_price' => $data['selling_price'],
            'commission_rate' => $data['commission_rate'],
            'promo_cost' => $data['promo_cost'],
            'assumptions' => ['created_by' => $request->user()->username],
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'pricing_scenario.added', 'PricingScenario', $sc->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'finance'])
            ->with('status', "Skenario harga '{$sc->name}' berhasil dihitung.");
    }

    public function destroyPricingScenario(Request $request, PricingScenario $scenario): RedirectResponse
    {
        $version = $scenario->package->version;
        $this->authorizeDraftEdit($request, $version);
        $scenario->delete();
        AuditLogger::log($request->user(), $version->id, 'pricing_scenario.deleted', 'PricingScenario', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'finance'])
            ->with('status', 'Skenario harga dihapus.');
    }

    public function storeCampaign(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'channel' => ['required', 'string', 'max:120'],
            'budget' => ['required', 'numeric', 'min:0'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:70'],
            'impressions' => ['required', 'integer', 'min:0'],
            'clicks' => ['required', 'integer', 'min:0'],
            'booking_interests' => ['required', 'integer', 'min:0'],
            'source_type' => ['required', Rule::in(['actual', 'pilot', 'projection', 'simulation'])],
        ]);

        $camp = Campaign::create([
            'package_id' => $package->id,
            ...$data,
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'campaign.added', 'Campaign', $camp->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'finance'])
            ->with('status', 'Rencana promosi & distribusi ditambahkan.');
    }

    public function destroyCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $version = $campaign->package->version;
        $this->authorizeDraftEdit($request, $version);
        $campaign->delete();
        AuditLogger::log($request->user(), $version->id, 'campaign.deleted', 'Campaign', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'finance'])
            ->with('status', 'Kanal promosi dihapus.');
    }

    public function storeServiceStep(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'itinerary_item_id' => ['nullable', 'exists:itinerary_items,id'],
            'touchpoint' => ['required', 'string', 'max:150'],
            'frontstage' => ['required', 'string'],
            'backstage' => ['required', 'string'],
            'support' => ['nullable', 'string'],
        ]);

        $seq = (int) $package->serviceSteps()->max('sequence') + 1;
        $step = ServiceStep::create([
            'package_id' => $package->id,
            'itinerary_item_id' => $data['itinerary_item_id'] ?: null,
            'sequence' => $seq,
            'touchpoint' => $data['touchpoint'],
            'frontstage' => $data['frontstage'],
            'backstage' => $data['backstage'],
            'support' => $data['support'],
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'service_step.added', 'ServiceStep', $step->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'operations'])
            ->with('status', 'Tahap service blueprint ditambahkan.');
    }

    public function destroyServiceStep(Request $request, ServiceStep $step): RedirectResponse
    {
        $package = $step->package;
        $this->authorizeDraftEdit($request, $package->version);

        DB::transaction(function () use ($step, $package, $request) {
            $step->delete();
            foreach ($package->serviceSteps()->orderBy('sequence')->get() as $idx => $row) {
                $row->update(['sequence' => $idx + 1]);
            }
            AuditLogger::log($request->user(), $package->version_id, 'service_step.deleted', 'ServiceStep', null);
        });

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'operations'])
            ->with('status', 'Touchpoint service blueprint dihapus.');
    }

    public function storeSopItem(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'service_step_id' => ['nullable', 'exists:service_steps,id'],
            'title' => ['required', 'string', 'max:200'],
            'mandatory' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['pending', 'completed'])],
            'evidence_ref' => ['nullable', 'string', 'max:200'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx,xlsx', 'max:5120'],
        ]);

        $evidenceFile = $this->storePrivateEvidence($request, 'evidence_file', 'evidence/sop');
        $ref = ($data['evidence_ref'] ?? null) ?: ($evidenceFile ? basename($evidenceFile) : null);

        $sop = SopItem::create([
            'package_id' => $package->id,
            'service_step_id' => ($data['service_step_id'] ?? null) ?: null,
            'title' => $data['title'],
            'mandatory' => $request->boolean('mandatory'),
            'status' => $data['status'],
            'evidence_ref' => $ref,
            'evidence_file' => $evidenceFile,
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'sop.added', 'SopItem', $sop->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'operations'])
            ->with('status', 'Item SOP berhasil ditambahkan.');
    }

    public function completeSop(Request $request, SopItem $sop): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $sop->package->version);

        $data = $request->validate([
            'evidence_ref' => ['nullable', 'string', 'max:200'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx,xlsx', 'max:5120'],
        ]);

        if (empty($data['evidence_ref']) && ! $request->hasFile('evidence_file')) {
            return back()->withErrors(['sop' => 'Sertakan nomor referensi bukti atau unggah berkas bukti SOP.']);
        }

        $evidenceFile = $this->storePrivateEvidence($request, 'evidence_file', 'evidence/sop') ?? $sop->evidence_file;
        $ref = ($data['evidence_ref'] ?? null) ?: ($evidenceFile ? basename($evidenceFile) : $sop->evidence_ref);

        $sop->update([
            'status' => 'completed',
            'evidence_ref' => $ref,
            'evidence_file' => $evidenceFile,
        ]);

        AuditLogger::log($request->user(), $sop->package->version_id, 'sop.completed', 'SopItem', $sop->id, ['evidence_ref' => $ref]);

        return redirect()->route('products.show', [$sop->package->version->product_id, 'version' => $sop->package->version_id, 'tab' => 'operations'])
            ->with('status', "SOP '{$sop->title}' ditandai selesai dengan bukti.");
    }

    public function verifySop(Request $request, SopItem $sop): RedirectResponse
    {
        $user = $request->user();
        $product = $sop->package->version->product;
        if (! $user->canEvaluateProduct($product)) {
            abort(403, 'Hanya Evaluator yang ditugaskan yang dapat memverifikasi SOP.');
        }

        if (empty($sop->evidence_ref) && empty($sop->evidence_file)) {
            return back()->withErrors(['sop' => 'SOP tidak dapat diverifikasi sebelum bukti diunggah oleh developer.']);
        }

        $sop->update([
            'status' => 'verified',
            'verified_at' => now(),
            'verified_by' => $user->id,
        ]);

        AuditLogger::log($user, $sop->package->version_id, 'sop.verified', 'SopItem', $sop->id);

        return redirect()->route('products.show', [$product->id, 'version' => $sop->package->version_id, 'tab' => 'operations'])
            ->with('status', "SOP '{$sop->title}' telah diverifikasi oleh Evaluator.");
    }

    public function destroySopItem(Request $request, SopItem $sop): RedirectResponse
    {
        $version = $sop->package->version;
        $this->authorizeDraftEdit($request, $version);
        if ($sop->evidence_file) {
            Storage::disk('local')->delete($sop->evidence_file);
        }
        $sop->delete();
        AuditLogger::log($request->user(), $version->id, 'sop.deleted', 'SopItem', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'operations'])
            ->with('status', 'Item SOP dihapus.');
    }

    public function storeRisk(Request $request, Package $package): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $package->version);

        $data = $request->validate([
            'sop_item_id' => ['nullable', 'exists:sop_items,id'],
            'description' => ['required', 'string'],
            'likelihood' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'mitigation' => ['required', 'string'],
            'residual_likelihood' => ['required', 'integer', 'between:1,5'],
            'residual_impact' => ['required', 'integer', 'between:1,5'],
            'contingency' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['open', 'mitigated', 'accepted'])],
            'evidence_ref' => ['nullable', 'string', 'max:200'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:5120'],
        ]);

        $evidenceFile = $this->storePrivateEvidence($request, 'evidence_file', 'evidence/risks');

        $risk = Risk::create([
            'package_id' => $package->id,
            'sop_item_id' => ($data['sop_item_id'] ?? null) ?: null,
            'description' => $data['description'],
            'likelihood' => $data['likelihood'],
            'impact' => $data['impact'],
            'mitigation' => $data['mitigation'],
            'residual_likelihood' => $data['residual_likelihood'],
            'residual_impact' => $data['residual_impact'],
            'contingency' => $data['contingency'] ?? null,
            'status' => $data['status'],
            'evidence_ref' => $data['evidence_ref'] ?? ($evidenceFile ? basename($evidenceFile) : null),
            'evidence_file' => $evidenceFile,
        ]);

        AuditLogger::log($request->user(), $package->version_id, 'risk.added', 'Risk', $risk->id);

        return redirect()->route('products.show', [$package->version->product_id, 'version' => $package->version_id, 'tab' => 'operations'])
            ->with('status', 'Risiko operasional dicatat pada Risk Register.');
    }

    public function destroyRisk(Request $request, Risk $risk): RedirectResponse
    {
        $version = $risk->package->version;
        $this->authorizeDraftEdit($request, $version);
        if ($risk->evidence_file) {
            Storage::disk('local')->delete($risk->evidence_file);
        }
        $risk->delete();
        AuditLogger::log($request->user(), $version->id, 'risk.deleted', 'Risk', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'operations'])
            ->with('status', 'Entri risiko dihapus.');
    }

    public function createMarketTest(Request $request, Package $package): RedirectResponse
    {
        $user = $request->user();
        $version = $package->version;
        if (! $user->canEditProduct($version->product) && ! $user->isAdmin()) {
            abort(403);
        }

        $pilotReview = Review::where('package_id', $package->id)
            ->where('version_id', $version->id)
            ->where('scope', 'pilot')
            ->where('decision', 'approved')
            ->latest('reviewed_at')
            ->first();

        if (! $pilotReview) {
            return back()->withErrors(['testing' => 'Market test hanya dapat dibuka setelah Evaluator menyetujui Pilot Review untuk paket & versi ini.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'source_type' => ['required', Rule::in(['pilot', 'actual', 'simulation'])],
            'token_count' => ['required', 'integer', 'min:1', 'max:50'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        DB::transaction(function () use ($package, $pilotReview, $data, $user, $version) {
            $mt = MarketTest::create([
                'package_id' => $package->id,
                'pilot_review_id' => $pilotReview->id,
                'title' => $data['title'],
                'status' => 'open',
                'source_type' => $data['source_type'],
                'opens_at' => now(),
                'closes_at' => now()->addDays((int) $data['valid_days']),
                'instrument_schema' => [
                    'attributes' => [
                        ['key' => 'experience_uniqueness', 'label' => 'Keunikan & Keautentikan Pengalaman'],
                        ['key' => 'guide_quality', 'label' => 'Kualitas Pemandu & Interpretasi'],
                        ['key' => 'safety_comfort', 'label' => 'Keamanan & Kenyamanan Operasional'],
                        ['key' => 'price_value', 'label' => 'Kesesuaian Harga vs Nilai'],
                        ['key' => 'sustainability', 'label' => 'Praktik Keberlanjutan'],
                    ],
                ],
            ]);

            for ($i = 1; $i <= (int) $data['token_count']; $i++) {
                $plain = strtoupper('TD-'.Str::random(4).'-'.Str::random(4));
                TestToken::create([
                    'market_test_id' => $mt->id,
                    'token_hash' => hash('sha256', $plain),
                    'token_encrypted' => Crypt::encryptString($plain),
                    'expires_at' => now()->addDays((int) $data['valid_days']),
                ]);
            }

            AuditLogger::log($user, $version->id, 'market_test.opened', 'MarketTest', $mt->id, ['tokens' => $data['token_count']]);
        });

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', "Gelombang pengujian dibuka dengan {$data['token_count']} token responden.");
    }

    public function closeMarketTest(Request $request, MarketTest $marketTest): RedirectResponse
    {
        $user = $request->user();
        $version = $marketTest->package->version;
        if (! $user->canEditProduct($version->product) && ! $user->isAdmin()) {
            abort(403);
        }

        $newStatus = $marketTest->status === 'open' ? 'closed' : 'open';
        $marketTest->update(['status' => $newStatus]);
        AuditLogger::log($user, $version->id, "market_test.{$newStatus}", 'MarketTest', $marketTest->id);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', $newStatus === 'closed' ? 'Gelombang pengujian ditutup.' : 'Gelombang pengujian dibuka kembali.');
    }

    public function exportTokensCsv(Request $request, MarketTest $marketTest): StreamedResponse
    {
        $user = $request->user();
        $product = $marketTest->package->version->product;
        if (! $user->canAccessProduct($product)) {
            abort(403);
        }

        $tokens = $marketTest->tokens()->get();
        $filename = 'tokens-market-test-'.$marketTest->id.'.csv';

        return response()->streamDownload(function () use ($tokens) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Token', 'Status', 'URL Responden', 'Kedaluwarsa']);
            foreach ($tokens as $tok) {
                $plain = $tok->getPlainToken() ?? 'HASHED';
                $status = $tok->used_at ? 'used' : ($tok->revoked_at ? 'revoked' : ($tok->isValid() ? 'active' : 'expired'));
                $url = $plain !== 'HASHED' ? route('respondent.show', $plain) : '-';
                fputcsv($out, [$plain, $status, $url, $tok->expires_at?->format('Y-m-d H:i')]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function generateMoreTokens(Request $request, MarketTest $marketTest): RedirectResponse
    {
        $user = $request->user();
        $version = $marketTest->package->version;
        if (! $user->canEditProduct($version->product) && ! $user->isAdmin()) {
            abort(403);
        }

        if (! $marketTest->isOpenForResponse()) {
            return back()->withErrors(['testing' => 'Market test sudah ditutup atau pilot review belum aktif.']);
        }

        $count = (int) $request->validate(['token_count' => ['required', 'integer', 'min:1', 'max:30']])['token_count'];
        for ($i = 1; $i <= $count; $i++) {
            $plain = strtoupper('TD-'.Str::random(4).'-'.Str::random(4));
            TestToken::create([
                'market_test_id' => $marketTest->id,
                'token_hash' => hash('sha256', $plain),
                'token_encrypted' => Crypt::encryptString($plain),
                'expires_at' => $marketTest->closes_at ?? now()->addDays(14),
            ]);
        }

        AuditLogger::log($user, $version->id, 'market_test.tokens_generated', 'MarketTest', $marketTest->id, ['count' => $count]);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', "{$count} token responden baru berhasil diterbitkan.");
    }

    public function revokeToken(Request $request, TestToken $token): RedirectResponse
    {
        $user = $request->user();
        $version = $token->marketTest->package->version;
        if (! $user->canEditProduct($version->product) && ! $user->isAdmin()) {
            abort(403);
        }

        $token->update(['revoked_at' => now()]);
        AuditLogger::log($user, $version->id, 'market_test.token_revoked', 'TestToken', $token->id);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', 'Token responden dicabut.');
    }

    public function storeBenchmark(Request $request, ProductVersion $version): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $version);

        $data = $request->validate([
            'case_name' => ['required', 'string', 'max:180'],
            'source_ref' => ['nullable', 'string', 'max:200'],
            'source_type' => ['required', Rule::in(['actual', 'secondary', 'pilot', 'simulation'])],
            'uniqueness' => ['required', 'numeric', 'between:1,5'],
            'sustainability' => ['required', 'numeric', 'between:1,5'],
            'operational_readiness' => ['required', 'numeric', 'between:1,5'],
            'financial_margin' => ['required', 'numeric', 'between:1,5'],
            'guest_experience' => ['required', 'numeric', 'between:1,5'],
            'gap_summary' => ['required', 'string'],
        ]);

        $bench = Benchmark::create([
            'version_id' => $version->id,
            'case_name' => $data['case_name'],
            'source_ref' => $data['source_ref'],
            'source_type' => $data['source_type'],
            'criteria_scores' => [
                'uniqueness' => (float) $data['uniqueness'],
                'sustainability' => (float) $data['sustainability'],
                'operational_readiness' => (float) $data['operational_readiness'],
                'financial_margin' => (float) $data['financial_margin'],
                'guest_experience' => (float) $data['guest_experience'],
            ],
            'gap_summary' => $data['gap_summary'],
        ]);

        AuditLogger::log($request->user(), $version->id, 'benchmark.added', 'Benchmark', $bench->id);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', "Benchmark '{$bench->case_name}' ditambahkan.");
    }

    public function destroyBenchmark(Request $request, Benchmark $benchmark): RedirectResponse
    {
        $version = $benchmark->version;
        $this->authorizeDraftEdit($request, $version);
        $benchmark->delete();
        AuditLogger::log($request->user(), $version->id, 'benchmark.deleted', 'Benchmark', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', 'Data benchmark dihapus.');
    }

    public function storeImprovementAction(Request $request, ProductVersion $version): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $version);

        $data = $request->validate([
            'source_type' => ['required', Rule::in(['feedback', 'benchmark', 'audit'])],
            'source_ref' => ['nullable', 'string', 'max:180'],
            'action' => ['required', 'string'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'due_date' => ['nullable', 'date'],
        ]);

        $act = ImprovementAction::create([
            'version_id' => $version->id,
            'assigned_to' => $request->user()->id,
            ...$data,
            'status' => 'open',
        ]);

        AuditLogger::log($request->user(), $version->id, 'improvement_action.added', 'ImprovementAction', $act->id);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', 'Rencana aksi perbaikan ditambahkan ke roadmap.');
    }

    public function updateImprovementAction(Request $request, ImprovementAction $action): RedirectResponse
    {
        $this->authorizeDraftEdit($request, $action->version);

        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'done'])],
            'evidence_ref' => ['nullable', 'string', 'max:200'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:5120'],
        ]);

        $evidenceFile = $this->storePrivateEvidence($request, 'evidence_file', 'evidence/improvements') ?? $action->evidence_file;

        $action->update([
            'status' => $data['status'],
            'evidence_ref' => $data['evidence_ref'] ?? $action->evidence_ref,
            'evidence_file' => $evidenceFile,
        ]);

        AuditLogger::log($request->user(), $action->version_id, 'improvement_action.updated', 'ImprovementAction', $action->id, ['status' => $data['status']]);

        return redirect()->route('products.show', [$action->version->product_id, 'version' => $action->version_id, 'tab' => 'testing'])
            ->with('status', 'Status aksi perbaikan diperbarui.');
    }

    public function destroyImprovementAction(Request $request, ImprovementAction $action): RedirectResponse
    {
        $version = $action->version;
        $this->authorizeDraftEdit($request, $version);
        if ($action->evidence_file) {
            Storage::disk('local')->delete($action->evidence_file);
        }
        $action->delete();
        AuditLogger::log($request->user(), $version->id, 'improvement_action.deleted', 'ImprovementAction', null);

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'testing'])
            ->with('status', 'Aksi perbaikan dihapus.');
    }

    public function submitForReview(Request $request, ProductVersion $version): RedirectResponse
    {
        $user = $request->user();
        if (! $user->canEditProduct($version->product)) {
            abort(403, 'Hanya Product Developer yang ditugaskan yang dapat mengajukan review.');
        }

        $data = $request->validate([
            'scope' => ['required', Rule::in(['pilot', 'launch'])],
            'evidence_ref' => ['nullable', 'string', 'max:200'],
        ]);

        $package = $version->packages()->first();
        if (! $package) {
            return back()->withErrors(['review' => 'Versi harus memiliki minimal 1 paket sebelum diajukan.']);
        }

        if ($data['scope'] === 'pilot' && ! in_array($version->status, ['draft', 'pilot_rejected'], true)) {
            return back()->withErrors(['review' => 'Pengajuan Pilot hanya tersedia dari status Draft atau Pilot Revision Needed.']);
        }

        if ($data['scope'] === 'launch' && ! in_array($version->status, ['pilot_approved', 'revision_required'], true)) {
            return back()->withErrors(['review' => 'Pengajuan Final Launch hanya tersedia setelah Pilot Approved.']);
        }

        $evaluation = $this->readiness->evaluatePackage($package, $data['scope']);

        DB::transaction(function () use ($version, $package, $data, $evaluation, $user) {
            ReadinessCheck::create([
                'package_id' => $package->id,
                'scope' => $data['scope'],
                'result' => $evaluation['passed'] ? 'pass' : 'fail',
                'criteria_snapshot' => $evaluation,
                'checked_by' => $user->id,
                'checked_at' => now(),
                'evidence_ref' => $data['evidence_ref'] ?? 'SUBMISSION-'.now()->format('YmdHis'),
            ]);

            $version->update([
                'status' => $data['scope'] === 'pilot' ? 'pilot_submitted' : 'final_submitted',
                'submitted_at' => now(),
            ]);

            AuditLogger::log($user, $version->id, "version.{$data['scope']}_submitted", 'ProductVersion', $version->id, [
                'readiness_passed' => $evaluation['passed'],
            ]);
        });

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'review'])
            ->with('status', 'Pengajuan review '.strtoupper($data['scope']).' berhasil dikirim ke Product Evaluator.');
    }

    public function submitReview(Request $request, ProductVersion $version): RedirectResponse
    {
        $user = $request->user();
        if (! $user->canEvaluateProduct($version->product)) {
            abort(403, 'Hanya Product Evaluator yang ditugaskan yang dapat memberikan keputusan review.');
        }

        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'scope' => ['required', Rule::in(['pilot', 'launch'])],
            'decision' => ['required', Rule::in(['approved', 'rejected', 'revoked'])],
            'notes' => ['required', 'string'],
            'max_respondents' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $package = Package::where('id', $data['package_id'])->where('version_id', $version->id)->firstOrFail();

        if ($data['scope'] === 'pilot' && $data['decision'] !== 'revoked' && $version->status !== 'pilot_submitted') {
            return back()->withErrors(['review' => 'Versi belum berstatus Pilot Review Pending.']);
        }
        if ($data['scope'] === 'launch' && $version->status !== 'final_submitted') {
            return back()->withErrors(['review' => 'Versi belum berstatus Final Review Pending.']);
        }

        $evaluation = $this->readiness->evaluatePackage($package, $data['scope']);

        if ($data['decision'] === 'approved' && ! $evaluation['passed']) {
            return back()->withErrors([
                'review' => 'Keputusan APPROVE diblokir oleh sistem: satu atau lebih Hard Gate gagal. Skor kepuasan tidak boleh mengompensasi Hard Gate yang gagal.',
            ]);
        }

        DB::transaction(function () use ($version, $package, $data, $evaluation, $user) {
            ReadinessCheck::create([
                'package_id' => $package->id,
                'scope' => $data['scope'],
                'result' => $evaluation['passed'] ? 'pass' : 'fail',
                'criteria_snapshot' => $evaluation,
                'checked_by' => $user->id,
                'checked_at' => now(),
                'evidence_ref' => 'EVAL-GATE-'.now()->format('YmdHis'),
            ]);

            $review = Review::create([
                'version_id' => $version->id,
                'package_id' => $package->id,
                'evaluator_id' => $user->id,
                'scope' => $data['scope'],
                'decision' => $data['decision'],
                'notes' => $data['notes'],
                'scope_limits' => $data['scope'] === 'pilot'
                    ? ['max_respondents' => (int) ($data['max_respondents'] ?? 20)]
                    : ['max_pax_per_trip' => $package->planned_pax],
                'criteria_snapshot' => $evaluation,
                'reviewed_at' => now(),
            ]);

            if ($data['scope'] === 'pilot') {
                if ($data['decision'] === 'approved') {
                    $version->update(['status' => 'pilot_approved']);
                } else {
                    $version->update(['status' => 'pilot_rejected']);
                    MarketTest::where('package_id', $package->id)->update(['status' => 'closed']);
                }
            } else {
                $version->update([
                    'status' => $data['decision'] === 'approved' ? 'approved' : 'revision_required',
                ]);
            }

            AuditLogger::log($user, $version->id, "review.{$data['scope']}_{$data['decision']}", 'Review', $review->id, [
                'decision' => $data['decision'],
                'notes' => $data['notes'],
            ]);
        });

        return redirect()->route('products.show', [$version->product_id, 'version' => $version->id, 'tab' => 'review'])
            ->with('status', 'Keputusan review berhasil disimpan secara transaksional ke audit log.');
    }

    public function createRevision(Request $request, ProductVersion $version): RedirectResponse
    {
        $user = $request->user();
        if (! $user->canEditProduct($version->product)) {
            abort(403, 'Hanya Product Developer yang ditugaskan yang dapat membuat versi revisi.');
        }

        $newVersion = $this->versionService->createRevision($version, $user);

        return redirect()->route('products.show', [$version->product_id, 'version' => $newVersion->id, 'tab' => 'overview'])
            ->with('status', "Versi revisi v{$newVersion->version_no} (Draft) berhasil dibuat dari v{$version->version_no}. Persetujuan dan token lama tidak diwariskan.");
    }
}
