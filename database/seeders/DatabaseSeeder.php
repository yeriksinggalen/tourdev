<?php

namespace Database\Seeders;

use App\Models\Benchmark;
use App\Models\Campaign;
use App\Models\CostItem;
use App\Models\Destination;
use App\Models\FeedbackAnswer;
use App\Models\FeedbackResponse;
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
use App\Models\Role;
use App\Models\Segment;
use App\Models\ServiceStep;
use App\Models\SopItem;
use App\Models\Stakeholder;
use App\Models\SystemParameter;
use App\Models\TestToken;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ReadinessService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $adminRole = Role::create(['code' => 'admin', 'name' => 'Administrator']);
        $devRole = Role::create(['code' => 'developer', 'name' => 'Product Developer']);
        $evalRole = Role::create(['code' => 'evaluator', 'name' => 'Product Evaluator']);

        // 2. Users (default password: 1234567890)
        $defaultPassword = Hash::make('1234567890');

        $admin = User::create([
            'role_id' => $adminRole->id,
            'username' => 'admin',
            'name' => 'Raka Pratama',
            'email' => 'admin@tourdev.test',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        $devSari = User::create([
            'role_id' => $devRole->id,
            'username' => 'developer',
            'name' => 'Sari Wijaya',
            'email' => 'developer@tourdev.test',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        $devBudi = User::create([
            'role_id' => $devRole->id,
            'username' => 'dev_budi',
            'name' => 'Budi Santoso',
            'email' => 'budi@tourdev.test',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        $evalHendra = User::create([
            'role_id' => $evalRole->id,
            'username' => 'evaluator',
            'name' => 'Dr. Hendra Kusuma',
            'email' => 'evaluator@tourdev.test',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        $evalNadia = User::create([
            'role_id' => $evalRole->id,
            'username' => 'eval_nadia',
            'name' => 'Nadia Putri, M.Par',
            'email' => 'nadia@tourdev.test',
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        // 3. System Parameters
        $params = [
            [
                'code' => 'financial_thresholds',
                'label' => 'Parameter Kelayakan Finansial & BEP',
                'value' => ['min_margin_pct' => 15, 'max_bep_ratio' => 0.85, 'min_roi_pct' => 10],
            ],
            [
                'code' => 'capacity_limits',
                'label' => 'Batas Utilisasi Kapasitas Itinerary',
                'value' => ['max_utilization_pct' => 90, 'min_buffer_pct' => 10],
            ],
            [
                'code' => 'readiness_gates',
                'label' => 'Hard Gate Operasional & Residual Risk',
                'value' => ['max_high_residual_score' => 11, 'require_evidence_for_sop' => true, 'min_pilot_responses_for_launch' => 3],
            ],
            [
                'code' => 'ipa_thresholds',
                'label' => 'Ambang Kuadran IPA (Importance-Performance)',
                'value' => ['importance_threshold' => 3.5, 'performance_threshold' => 3.5],
            ],
        ];
        foreach ($params as $p) {
            SystemParameter::create([
                'code' => $p['code'],
                'label' => $p['label'],
                'value' => $p['value'],
                'version' => 1,
                'updated_by' => $admin->id,
            ]);
        }

        // 4. Destinations
        $penglipuran = Destination::create([
            'name' => 'Desa Wisata Penglipuran',
            'region' => 'Bangli, Bali',
            'latitude' => -8.4222000,
            'longitude' => 115.3594000,
            'description' => 'Desa adat lestari dengan arsitektur Angkul-Angkul seragam, hutan bambu seluas 45 hektare, dan tata kelola pariwisata berbasis masyarakat (CBT).',
            'image_path' => '/images/destinations/penglipuran.jpg',
            'resource_inventory' => ['cultural_compounds' => 76, 'bamboo_forest_ha' => 45, 'daily_carrying_capacity' => 600],
        ]);

        $ijen = Destination::create([
            'name' => 'Kawah Ijen & Agro Kopi Licin',
            'region' => 'Banyuwangi, Jawa Timur',
            'latitude' => -8.0585000,
            'longitude' => 114.2423000,
            'description' => 'Kawasan geowisata vulkanik lereng Ijen yang terintegrasi dengan perkebunan kopi rakyat arabika-robusta dan agrowisata berkelanjutan.',
            'image_path' => '/images/destinations/ijen.jpg',
            'resource_inventory' => ['coffee_estates_ha' => 120, 'certified_guides' => 18, 'elevation_m' => 1450],
        ]);

        $waerebo = Destination::create([
            'name' => 'Desa Adat Wae Rebo',
            'region' => 'Manggarai, Nusa Tenggara Timur',
            'latitude' => -8.7717000,
            'longitude' => 120.2836000,
            'description' => 'Permukiman tradisional Mbaru Niang di lembah pegunungan Flores dengan tradisi tenun ikat, kopi lokal, dan ekowisata jalur pendakian.',
            'image_path' => '/images/destinations/waerebo.jpg',
            'resource_inventory' => ['mbaru_niang_houses' => 7, 'max_overnight_guests' => 36, 'trek_distance_km' => 6.5],
        ]);

        // 5. Market Segments
        $segEco = Segment::create([
            'name' => 'Eco-Cultural Explorers (25-44 th)',
            'needs' => 'Interaksi autentik dengan komunitas lokal, workshop kerajinan, narasi pelestarian lingkungan, grup kecil <= 12 orang.',
            'characteristics' => ['avg_stay_days' => 3, 'willingness_to_pay_idr' => 950000, 'booking_channel' => 'Direct & Boutique DMCs'],
        ]);

        $segCoffee = Segment::create([
            'name' => 'Specialty Coffee & Agro Enthusiasts',
            'needs' => 'Pengalaman farm-to-cup, cupping langsung dengan petani, fotografi lanskap vulkanik pagi hari.',
            'characteristics' => ['avg_stay_days' => 2, 'willingness_to_pay_idr' => 850000, 'booking_channel' => 'Instagram & Specialty Communities'],
        ]);

        $segAcademic = Segment::create([
            'name' => 'Heritage & Slow Travelers',
            'needs' => 'Ritme perjalanan tenang, interpretasi budaya mendalam, transparansi dampak ekonomi bagi masyarakat desa.',
            'characteristics' => ['avg_stay_days' => 4, 'willingness_to_pay_idr' => 1650000, 'booking_channel' => 'University & Cultural Networks'],
        ]);

        // 6. Stakeholders
        $shPokdarwis = Stakeholder::create([
            'destination_id' => $penglipuran->id,
            'name' => 'Pokdarwis Penglipuran Lestari',
            'type' => 'Community Operator',
            'contact' => 'pokdarwis@penglipuran.sim',
            'services' => ['Local Storytelling Guide', 'Village Heritage Access'],
        ]);
        $shBamboo = Stakeholder::create([
            'destination_id' => $penglipuran->id,
            'name' => 'Sanggar Anyaman Bambu Banjar',
            'type' => 'Artisan Workshop',
            'contact' => 'sanggar.bambu@penglipuran.sim',
            'services' => ['Bamboo Weaving Class', 'Zero-Waste Refreshment'],
        ]);
        $shKopi = Stakeholder::create([
            'destination_id' => $ijen->id,
            'name' => 'Koperasi Kopi Rakyat Licin',
            'type' => 'Agro Cooperative',
            'contact' => 'kopi.licin@ijen.sim',
            'services' => ['Roasting & Cupping Demo', 'Farm Tour'],
        ]);
        $shTransport = Stakeholder::create([
            'destination_id' => $ijen->id,
            'name' => 'Paguyuban Jeep Wisata Ijen',
            'type' => 'Local Transport',
            'contact' => 'jeep.ijen@ijen.sim',
            'services' => ['4x4 Mountain Transfer', 'Safety Briefing'],
        ]);
        $shWaeGuide = Stakeholder::create([
            'destination_id' => $waerebo->id,
            'name' => 'Lembaga Adat & Pemandu Wae Rebo',
            'type' => 'Indigenous Council',
            'contact' => 'adat@waerebo.sim',
            'services' => ['Waelu Ceremony', 'Mbaru Niang Hosting'],
        ]);
        $shTenun = Stakeholder::create([
            'destination_id' => $waerebo->id,
            'name' => 'Kelompok Penenun Ibu Manggarai',
            'type' => 'Artisan Group',
            'contact' => 'tenun@waerebo.sim',
            'services' => ['Ikat Weaving Session', 'Natural Dye Workshop'],
        ]);

        $readinessService = app(ReadinessService::class);

        // =========================================================================
        // PRODUCT 1: Approved for Launch (Complete End-to-End Case Study)
        // =========================================================================
        $p1 = Product::create([
            'destination_id' => $penglipuran->id,
            'owner_id' => $devSari->id,
            'name' => 'Penglipuran Bamboo Heritage & Craft Trail',
            'description' => 'Pengalaman setengah hari berkapasitas kecil memadukan interpretasi arsitektur adat Penglipuran, jalan kaki hutan bambu, dan lokakarya anyaman bambu zero-waste.',
            'cover_image' => '/images/prototypes/ecotrail.jpg',
        ]);
        ProductMember::create(['product_id' => $p1->id, 'user_id' => $devSari->id, 'assignment_type' => 'developer']);
        ProductMember::create(['product_id' => $p1->id, 'user_id' => $evalHendra->id, 'assignment_type' => 'evaluator']);

        $v1 = ProductVersion::create([
            'product_id' => $p1->id,
            'version_no' => 1,
            'status' => 'approved',
            'created_by' => $devSari->id,
            'submitted_at' => now()->subDays(5),
        ]);

        MarketAnalysis::create([
            'version_id' => $v1->id,
            'segment_id' => $segEco->id,
            'needs' => 'Wisatawan menginginkan interaksi autentik dengan pengrajin bambu tanpa keramaian wisata massal.',
            'demand_assumptions' => ['monthly_departures' => 12, 'avg_group_pax' => 10, 'seasonality_index' => 1.15],
            'source_type' => 'actual',
            'evidence_ref' => 'DOC-MKT-PGL-2026 (Survey Pra-Desain n=45)',
        ]);

        ProductDesign::create([
            'version_id' => $v1->id,
            'concept' => 'Slow-paced heritage walk dan lokakarya kriya bambu berbasis masyarakat dengan jejak karbon minimal.',
            'usp' => 'Akses eksklusif jalur konservasi hutan bambu pagi hari + membawa pulang produk anyaman buatan sendiri.',
            'value_proposition' => 'Menghubungkan wisatawan dengan filosofi Tri Hita Karana melalui pengalaman praktis yang langsung mendanai konservasi bambu desa.',
            'journey' => [
                ['stage' => 'Pre-Arrival', 'experience' => 'Briefing etika desa adat & peta digital rute.'],
                ['stage' => 'Arrival & Walk', 'experience' => 'Penyambutan di gerbang adat & tur arsitektur Angkul-Angkul.'],
                ['stage' => 'Immersive Craft', 'experience' => 'Lokakarya anyaman bambu dan sajian jamu loloh cemcem.'],
                ['stage' => 'Post-Trip', 'experience' => 'Sertifikat kontribusi konservasi 1 rumpun bambu.'],
            ],
            'innovation' => [
                'model' => 'Community Revenue-Share 65% langsung ke sanggar & pokdarwis',
                'sustainability' => '100% bebas plastik sekali pakai; gelas bambu guna ulang',
            ],
            'prototype_ref' => 'PROTO-PGL-v1.pdf',
            'prototype_image' => '/images/prototypes/ecotrail.jpg',
            'resource_analysis' => ['guide_ratio' => '1:6 pax', 'craft_stations' => 12],
        ]);

        $pkg1 = Package::create([
            'version_id' => $v1->id,
            'name' => 'Half-Day Bamboo & Heritage Immersion (Max 10 Pax)',
            'duration_min' => 240,
            'planned_pax' => 10,
            'service_inclusions' => ['Pemandu adat bersertifikat', 'Tiket konservasi hutan bambu', 'Kit bahan anyaman bambu', 'Snack tradisional & loloh cemcem', 'Asuransi mikro kegiatan'],
        ]);

        $it1 = ItineraryItem::create([
            'package_id' => $pkg1->id,
            'stakeholder_id' => $shPokdarwis->id,
            'sequence' => 1,
            'activity' => 'Penyambutan & Interpretasi Tata Ruang Desa Adat',
            'duration_min' => 60,
            'capacity_limit' => 15,
            'location' => 'Gerbang Utama & Bale Banjar Penglipuran',
        ]);
        $it2 = ItineraryItem::create([
            'package_id' => $pkg1->id,
            'stakeholder_id' => $shPokdarwis->id,
            'sequence' => 2,
            'activity' => 'Forest Bathing & Trail Konservasi Hutan Bambu',
            'duration_min' => 75,
            'capacity_limit' => 12,
            'location' => 'Kawasan Hutan Bambu Utara',
        ]);
        $it3 = ItineraryItem::create([
            'package_id' => $pkg1->id,
            'stakeholder_id' => $shBamboo->id,
            'sequence' => 3,
            'activity' => 'Workshop Anyaman Bambu & Jamuan Loloh Cemcem',
            'duration_min' => 105,
            'capacity_limit' => 12,
            'location' => 'Sanggar Anyaman Banjar',
        ]);

        CostItem::create(['package_id' => $pkg1->id, 'stakeholder_id' => $shPokdarwis->id, 'label' => 'Fee Pemandu Adat & Interpretasi', 'cost_type' => 'fixed', 'unit_cost' => 450000, 'quantity' => 1, 'unit' => 'trip']);
        CostItem::create(['package_id' => $pkg1->id, 'stakeholder_id' => $shBamboo->id, 'label' => 'Sewa Pendopo & Instruktur Sanggar', 'cost_type' => 'fixed', 'unit_cost' => 500000, 'quantity' => 1, 'unit' => 'sesi']);
        CostItem::create(['package_id' => $pkg1->id, 'stakeholder_id' => null, 'label' => 'Perlengkapan P3K & Kebersihan Trip', 'cost_type' => 'fixed', 'unit_cost' => 150000, 'quantity' => 1, 'unit' => 'paket']);
        CostItem::create(['package_id' => $pkg1->id, 'stakeholder_id' => $shPokdarwis->id, 'label' => 'Retribusi Konservasi & Tiket Masuk', 'cost_type' => 'variable', 'unit_cost' => 50000, 'quantity' => 1, 'unit' => 'pax']);
        CostItem::create(['package_id' => $pkg1->id, 'stakeholder_id' => $shBamboo->id, 'label' => 'Kit Bahan Anyaman & Kuliner Loloh', 'cost_type' => 'variable', 'unit_cost' => 145000, 'quantity' => 1, 'unit' => 'pax']);
        CostItem::create(['package_id' => $pkg1->id, 'stakeholder_id' => null, 'label' => 'Asuransi Mikro Wisatawan', 'cost_type' => 'variable', 'unit_cost' => 25000, 'quantity' => 1, 'unit' => 'pax']);

        PricingScenario::create([
            'package_id' => $pkg1->id,
            'name' => 'Skenario Optimal (Direct + Partner)',
            'pax' => 10,
            'selling_price' => 550000,
            'commission_rate' => 10,
            'promo_cost' => 250000,
            'assumptions' => ['discount' => '0%', 'channel_mix' => '70% Direct / 30% Boutique'],
        ]);
        PricingScenario::create([
            'package_id' => $pkg1->id,
            'name' => 'Skenario Early-Bird Komunitas',
            'pax' => 8,
            'selling_price' => 495000,
            'commission_rate' => 5,
            'promo_cost' => 150000,
            'assumptions' => ['discount' => '10% Early Bird', 'channel_mix' => '100% Direct'],
        ]);

        Campaign::create(['package_id' => $pkg1->id, 'channel' => 'Instagram Reels & Geo-Ads', 'budget' => 1200000, 'commission_rate' => 0, 'impressions' => 42000, 'clicks' => 1680, 'booking_interests' => 94, 'source_type' => 'actual']);
        Campaign::create(['package_id' => $pkg1->id, 'channel' => 'Boutique Eco-DMC Partnership', 'budget' => 600000, 'commission_rate' => 12, 'impressions' => 12500, 'clicks' => 740, 'booking_interests' => 62, 'source_type' => 'actual']);

        $ss1 = ServiceStep::create(['package_id' => $pkg1->id, 'itinerary_item_id' => $it1->id, 'sequence' => 1, 'touchpoint' => 'Gerbang Desa & Briefing', 'frontstage' => 'Pemandu menyambut tamu dengan selendang tenun & menjelaskan tata krama adat.', 'backstage' => 'Koordinasi daftar peserta & verifikasi tiket konservasi digital.', 'support' => 'SIM Pokdarwis & Radio HT']);
        $ss2 = ServiceStep::create(['package_id' => $pkg1->id, 'itinerary_item_id' => $it2->id, 'sequence' => 2, 'touchpoint' => 'Jalur Trekking Bambu', 'frontstage' => 'Pemandu memandu berjalan santai sambil interpretasi ekosistem bambu.', 'backstage' => 'Pengecekan jalur licin pascahujan oleh petugas hutan desa.', 'support' => 'Checklist Cuaca & P3K Lapangan']);
        $ss3 = ServiceStep::create(['package_id' => $pkg1->id, 'itinerary_item_id' => $it3->id, 'sequence' => 3, 'touchpoint' => 'Pendopo Sanggar Anyaman', 'frontstage' => 'Pengrajin mendampingi teknik anyam & penyajian loloh cemcem.', 'backstage' => 'Sterilisasi alat anyam & kesiapan bahan baku bambu kering.', 'support' => 'SOP Higiene Pangan & Alat']);

        $sop1 = SopItem::create(['package_id' => $pkg1->id, 'service_step_id' => $ss1->id, 'title' => 'Briefing Etika Adat & Keselamatan Jalur', 'mandatory' => true, 'status' => 'verified', 'evidence_ref' => 'DOC-SOP-PGL-01 (Signed)', 'verified_at' => now()->subDays(6), 'verified_by' => $evalHendra->id]);
        $sop2 = SopItem::create(['package_id' => $pkg1->id, 'service_step_id' => $ss2->id, 'title' => 'Inspeksi Harian Kondisi Jalur Bambu & P3K', 'mandatory' => true, 'status' => 'verified', 'evidence_ref' => 'LOG-TRAIL-PGL-02', 'verified_at' => now()->subDays(6), 'verified_by' => $evalHendra->id]);
        $sop3 = SopItem::create(['package_id' => $pkg1->id, 'service_step_id' => $ss3->id, 'title' => 'Sanitasi Peralatan Workshop & Higiene Kuliner', 'mandatory' => true, 'status' => 'verified', 'evidence_ref' => 'CERT-HYG-PGL-03', 'verified_at' => now()->subDays(6), 'verified_by' => $evalHendra->id]);

        Risk::create(['package_id' => $pkg1->id, 'sop_item_id' => $sop2->id, 'description' => 'Jalur batu hutan bambu licin saat hujan lebat.', 'likelihood' => 4, 'impact' => 4, 'mitigation' => 'Inspeksi pagi, penyediaan tongkat bambu anti-selip, dan pembatasan 12 pax.', 'residual_likelihood' => 2, 'residual_impact' => 3, 'contingency' => 'Alihkan ke rute teras desa beratap & tambah durasi lokakarya.', 'status' => 'mitigated', 'evidence_ref' => 'RISK-PGL-01']);
        Risk::create(['package_id' => $pkg1->id, 'sop_item_id' => $sop3->id, 'description' => 'Luka gores ringan akibat bilah bambu saat workshop.', 'likelihood' => 3, 'impact' => 3, 'mitigation' => 'Bilah bambu sudah dihaluskan sebelumnya + sarung tangan kain tipis.', 'residual_likelihood' => 2, 'residual_impact' => 2, 'contingency' => 'Penanganan kotak P3K oleh pemandu terlatih.', 'status' => 'mitigated', 'evidence_ref' => 'RISK-PGL-02']);

        $pilotEval = $readinessService->evaluatePackage($pkg1, 'pilot');
        ReadinessCheck::create([
            'package_id' => $pkg1->id,
            'scope' => 'pilot',
            'result' => $pilotEval['passed'] ? 'pass' : 'fail',
            'criteria_snapshot' => $pilotEval,
            'checked_by' => $evalHendra->id,
            'checked_at' => now()->subDays(12),
            'evidence_ref' => 'CHK-PILOT-PGL-01',
        ]);

        $pilotReview1 = Review::create([
            'version_id' => $v1->id,
            'package_id' => $pkg1->id,
            'evaluator_id' => $evalHendra->id,
            'scope' => 'pilot',
            'decision' => 'approved',
            'notes' => 'Kapasitas aman (utilisasi 83.3%), BEP 5 pax sangat sehat, seluruh SOP wajib berbukti. Disetujui untuk pilot testing terbatas 15 responden.',
            'scope_limits' => ['max_respondents' => 15, 'valid_days' => 14, 'supervision' => 'Pokdarwis Lead Guide'],
            'criteria_snapshot' => $pilotEval,
            'reviewed_at' => now()->subDays(11),
        ]);

        $mt1 = MarketTest::create([
            'package_id' => $pkg1->id,
            'pilot_review_id' => $pilotReview1->id,
            'title' => 'Uji Pasar Terbatas Prototype Penglipuran Bamboo Trail',
            'status' => 'closed',
            'source_type' => 'actual',
            'opens_at' => now()->subDays(11),
            'closes_at' => now()->subDays(6),
            'instrument_schema' => [
                'attributes' => [
                    ['key' => 'storytelling', 'label' => 'Kualitas Narasi & Storytelling Pemandu'],
                    ['key' => 'craft_workshop', 'label' => 'Lokakarya Anyaman Bambu'],
                    ['key' => 'trail_comfort', 'label' => 'Kenyamanan & Keamanan Jalur Hutan'],
                    ['key' => 'price_fairness', 'label' => 'Kesesuaian Harga vs Pengalaman'],
                    ['key' => 'zero_waste', 'label' => 'Konsistensi Konsep Ramah Lingkungan'],
                ],
            ],
        ]);

        $simResponses1 = [
            ['sat' => 4.6, 'val' => 4.5, 'rev' => 4.7, 'comment' => 'Pengalaman bambu sangat berkesan, signage di titik masuk hutan bisa lebih jelas.', 'scores' => ['storytelling' => [5, 5], 'craft_workshop' => [5, 4], 'trail_comfort' => [4, 3], 'price_fairness' => [4, 4], 'zero_waste' => [5, 5]]],
            ['sat' => 4.4, 'val' => 4.3, 'rev' => 4.5, 'comment' => 'Pemandu sangat informatif dan loloh cemcem segar sekali.', 'scores' => ['storytelling' => [5, 5], 'craft_workshop' => [4, 4], 'trail_comfort' => [5, 3], 'price_fairness' => [4, 4], 'zero_waste' => [4, 5]]],
            ['sat' => 4.8, 'val' => 4.6, 'rev' => 4.8, 'comment' => 'Suka sekali karena grup kecil dan tenang.', 'scores' => ['storytelling' => [5, 5], 'craft_workshop' => [5, 5], 'trail_comfort' => [4, 4], 'price_fairness' => [5, 4], 'zero_waste' => [5, 5]]],
            ['sat' => 4.5, 'val' => 4.4, 'rev' => 4.6, 'comment' => 'Durasi workshop pas, jalur butuh pegangan bambu di tanjakan kedua.', 'scores' => ['storytelling' => [4, 5], 'craft_workshop' => [5, 5], 'trail_comfort' => [5, 3], 'price_fairness' => [4, 4], 'zero_waste' => [4, 4]]],
        ];

        foreach ($simResponses1 as $idx => $respData) {
            $plain = 'PGL-SIM-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
            $tok = TestToken::create([
                'market_test_id' => $mt1->id,
                'token_hash' => hash('sha256', $plain),
                'token_encrypted' => Crypt::encryptString($plain),
                'expires_at' => now()->subDays(6),
                'used_at' => now()->subDays(8 - $idx),
            ]);
            $fr = FeedbackResponse::create([
                'market_test_id' => $mt1->id,
                'token_id' => $tok->id,
                'source_type' => 'actual',
                'submitted_at' => now()->subDays(8 - $idx),
                'satisfaction' => $respData['sat'],
                'perceived_value' => $respData['val'],
                'revisit_intention' => $respData['rev'],
                'comments' => $respData['comment'],
            ]);
            foreach ($respData['scores'] as $key => [$imp, $perf]) {
                FeedbackAnswer::create([
                    'response_id' => $fr->id,
                    'attribute_key' => $key,
                    'importance' => $imp,
                    'performance' => $perf,
                ]);
            }
        }

        Benchmark::create([
            'version_id' => $v1->id,
            'case_name' => 'Penglipuran Bamboo Trail (Produk Kami)',
            'source_ref' => 'Internal Audit v1',
            'criteria_scores' => ['uniqueness' => 4.6, 'sustainability' => 4.8, 'operational_readiness' => 4.5, 'financial_margin' => 4.3, 'guest_experience' => 4.6],
            'gap_summary' => 'Unggul di aspek keberlanjutan dan kepuasan narasi; perlu peningkatan minor pada signage jalur hutan.',
            'source_type' => 'actual',
        ]);
        Benchmark::create([
            'version_id' => $v1->id,
            'case_name' => 'Ubud Traditional Bamboo Walk (Kompetitor)',
            'source_ref' => 'Observasi Pasar Bali 2026',
            'criteria_scores' => ['uniqueness' => 3.8, 'sustainability' => 3.6, 'operational_readiness' => 4.2, 'financial_margin' => 4.0, 'guest_experience' => 4.1],
            'gap_summary' => 'Kompetitor lebih mapan secara distribusi OTA tetapi kepadatan grup tinggi (>25 pax) dan tanpa workshop kriya.',
            'source_type' => 'actual',
        ]);

        ImprovementAction::create([
            'version_id' => $v1->id,
            'assigned_to' => $devSari->id,
            'source_type' => 'feedback',
            'source_ref' => 'IPA Concentrate Here: trail_comfort',
            'action' => 'Pasang penanda arah berbahan bambu & pegangan tangan di segmen tanjakan hutan bambu.',
            'priority' => 'high',
            'due_date' => now()->subDays(7),
            'status' => 'done',
            'evidence_ref' => 'IMG-SIGNAGE-PGL-OK',
        ]);

        $launchEval = $readinessService->evaluatePackage($pkg1, 'launch');
        ReadinessCheck::create([
            'package_id' => $pkg1->id,
            'scope' => 'launch',
            'result' => $launchEval['passed'] ? 'pass' : 'fail',
            'criteria_snapshot' => $launchEval,
            'checked_by' => $evalHendra->id,
            'checked_at' => now()->subDays(5),
            'evidence_ref' => 'CHK-LAUNCH-PGL-01',
        ]);
        Review::create([
            'version_id' => $v1->id,
            'package_id' => $pkg1->id,
            'evaluator_id' => $evalHendra->id,
            'scope' => 'launch',
            'decision' => 'approved',
            'notes' => 'Seluruh 5 hard gate lulus. Aksi perbaikan signage jalur telah selesai dengan bukti foto. Produk APPROVED FOR LAUNCH.',
            'scope_limits' => ['max_pax_per_trip' => 10, 'daily_trips' => 2],
            'criteria_snapshot' => $launchEval,
            'reviewed_at' => now()->subDays(5),
        ]);

        // =========================================================================
        // PRODUCT 2: Pilot Approved + Open Market Testing (Live Respondent Demo!)
        // =========================================================================
        $p2 = Product::create([
            'destination_id' => $ijen->id,
            'owner_id' => $devSari->id,
            'name' => 'Ijen Sunrise Coffee Agro-Immersion',
            'description' => 'Tur edukasi kopi vulkanik lereng Ijen mulai dari panen ceri kopi di kebun rakyat Licin, proses pascapanen, hingga sesi cupping dengan pemandangan kaldera.',
            'cover_image' => '/images/prototypes/coffee.jpg',
        ]);
        ProductMember::create(['product_id' => $p2->id, 'user_id' => $devSari->id, 'assignment_type' => 'developer']);
        ProductMember::create(['product_id' => $p2->id, 'user_id' => $evalHendra->id, 'assignment_type' => 'evaluator']);

        $v2 = ProductVersion::create([
            'product_id' => $p2->id,
            'version_no' => 1,
            'status' => 'pilot_approved',
            'created_by' => $devSari->id,
            'submitted_at' => now()->subDays(3),
        ]);

        MarketAnalysis::create([
            'version_id' => $v2->id,
            'segment_id' => $segCoffee->id,
            'needs' => 'Penikmat kopi spesialti mencari pengalaman origin langsung ke petani tanpa mendaki ekstrem malam hari.',
            'demand_assumptions' => ['monthly_departures' => 16, 'avg_group_pax' => 8, 'seasonality_index' => 1.2],
            'source_type' => 'actual',
            'evidence_ref' => 'DOC-MKT-IJN-2026',
        ]);

        ProductDesign::create([
            'version_id' => $v2->id,
            'concept' => 'Morning agro-coffee journey yang memadukan panorama lereng Ijen dengan sensory cupping workshop.',
            'usp' => 'Single-origin volcanic tasting dipandu Q-grader lokal di paviliun kayu menghadap kaldera.',
            'value_proposition' => 'Diversifikasi ekonomi petani kopi Licin melalui wisata edukasi bernilai tambah tinggi.',
            'journey' => [
                ['stage' => 'Sunrise Transfer', 'experience' => 'Penjemputan jeep 4x4 menuju titik pandang lereng Ijen.'],
                ['stage' => 'Farm Walk', 'experience' => 'Edukasi varietas arabika vulkanik & petik ceri kopi.'],
                ['stage' => 'Cupping Lab', 'experience' => 'Sesi roasting mini & cupping 3 metode seduh.'],
            ],
            'innovation' => ['model' => 'Direct-Trade Bean Subscription pasca tur', 'sustainability' => 'Kompos kulit kopi organik'],
            'prototype_ref' => 'PROTO-IJN-COFFEE-v1.pdf',
            'prototype_image' => '/images/prototypes/coffee.jpg',
            'resource_analysis' => ['jeep_units' => 3, 'barista_stations' => 2],
        ]);

        $pkg2 = Package::create([
            'version_id' => $v2->id,
            'name' => 'Volcanic Coffee Origin & Cupping (8 Pax)',
            'duration_min' => 300,
            'planned_pax' => 8,
            'service_inclusions' => ['Transportasi Jeep 4x4 lokal', 'Sesi petik & roasting kopi', 'Cupping 3 single-origin Ijen', 'Sarapan tradisional Banyuwangi', 'Kemasan kopi sangrai 100g'],
        ]);

        $ij1 = ItineraryItem::create(['package_id' => $pkg2->id, 'stakeholder_id' => $shTransport->id, 'sequence' => 1, 'activity' => 'Sunrise Ridge Transfer via Jeep 4x4', 'duration_min' => 75, 'capacity_limit' => 12, 'location' => 'Pos Paltuding Bawah']);
        $ij2 = ItineraryItem::create(['package_id' => $pkg2->id, 'stakeholder_id' => $shKopi->id, 'sequence' => 2, 'activity' => 'Agro-Walk Kebun Kopi Vulkanik', 'duration_min' => 90, 'capacity_limit' => 10, 'location' => 'Kebun Kopi Rakyat Licin']);
        $ij3 = ItineraryItem::create(['package_id' => $pkg2->id, 'stakeholder_id' => $shKopi->id, 'sequence' => 3, 'activity' => 'Artisan Roasting & Sensory Cupping', 'duration_min' => 135, 'capacity_limit' => 10, 'location' => 'Paviliun Kopi Kaldera']);

        CostItem::create(['package_id' => $pkg2->id, 'stakeholder_id' => $shTransport->id, 'label' => 'Sewa 2 Unit Jeep 4x4 + Driver', 'cost_type' => 'fixed', 'unit_cost' => 650000, 'quantity' => 2, 'unit' => 'unit']);
        CostItem::create(['package_id' => $pkg2->id, 'stakeholder_id' => $shKopi->id, 'label' => 'Fee Barista & Alat Roasting Paviliun', 'cost_type' => 'fixed', 'unit_cost' => 550000, 'quantity' => 1, 'unit' => 'sesi']);
        CostItem::create(['package_id' => $pkg2->id, 'stakeholder_id' => $shKopi->id, 'label' => 'Biji Kopi Cupping & Souvenir 100g', 'cost_type' => 'variable', 'unit_cost' => 115000, 'quantity' => 1, 'unit' => 'pax']);
        CostItem::create(['package_id' => $pkg2->id, 'stakeholder_id' => null, 'label' => 'Sarapan Lokal & Asuransi Trek', 'cost_type' => 'variable', 'unit_cost' => 85000, 'quantity' => 1, 'unit' => 'pax']);

        PricingScenario::create(['package_id' => $pkg2->id, 'name' => 'Skenario Standar', 'pax' => 8, 'selling_price' => 690000, 'commission_rate' => 10, 'promo_cost' => 200000, 'assumptions' => ['channel' => 'Direct & Specialty Cafe Partners']]);
        PricingScenario::create(['package_id' => $pkg2->id, 'name' => 'Skenario Private Couple/Small', 'pax' => 6, 'selling_price' => 820000, 'commission_rate' => 8, 'promo_cost' => 150000, 'assumptions' => ['channel' => 'Direct Private']]);

        Campaign::create(['package_id' => $pkg2->id, 'channel' => 'Komunitas Kopi Nusantara', 'budget' => 900000, 'commission_rate' => 5, 'impressions' => 28500, 'clicks' => 1420, 'booking_interests' => 76, 'source_type' => 'actual']);

        $ijs1 = ServiceStep::create(['package_id' => $pkg2->id, 'itinerary_item_id' => $ij1->id, 'sequence' => 1, 'touchpoint' => 'Titik Kumpul Jeep Licin', 'frontstage' => 'Driver memeriksa sabuk pengaman & membagikan jaket hangat pinjam.', 'backstage' => 'Pengecekan tekanan ban dan rem jeep sebelum subuh.', 'support' => 'Log Kendaraan Harian']);
        $ijs2 = ServiceStep::create(['package_id' => $pkg2->id, 'itinerary_item_id' => $ij3->id, 'sequence' => 2, 'touchpoint' => 'Meja Cupping Paviliun', 'frontstage' => 'Barista memandu aroma, keasaman, dan teknik tuang gooseneck.', 'backstage' => 'Kalibrasi suhu air 93C dan kebersihan sendok cupping.', 'support' => 'SOP Sensory Hygiene']);

        $isop1 = SopItem::create(['package_id' => $pkg2->id, 'service_step_id' => $ijs1->id, 'title' => 'Inspeksi Rem & Sabuk Pengaman Jeep 4x4', 'mandatory' => true, 'status' => 'verified', 'evidence_ref' => 'CHK-JEEP-IJN-01', 'verified_at' => now()->subDays(2), 'verified_by' => $evalHendra->id]);
        $isop2 = SopItem::create(['package_id' => $pkg2->id, 'service_step_id' => $ijs2->id, 'title' => 'Protokol Kebersihan Alat Cupping & Air Seduh', 'mandatory' => true, 'status' => 'completed', 'evidence_ref' => 'SOP-CUP-IJN-02']);

        Risk::create(['package_id' => $pkg2->id, 'sop_item_id' => $isop1->id, 'description' => 'Jalan berbatu menuju titik pandang curam saat berkabut.', 'likelihood' => 3, 'impact' => 4, 'mitigation' => 'Wajib konvoi maks 3 jeep, lampu kabut LED, kecepatan maks 25 km/jam.', 'residual_likelihood' => 2, 'residual_impact' => 3, 'contingency' => 'Stop di pos kebun bawah jika jarak pandang < 15 meter.', 'status' => 'mitigated', 'evidence_ref' => 'RISK-IJN-01']);

        $pilotEval2 = $readinessService->evaluatePackage($pkg2, 'pilot');
        ReadinessCheck::create([
            'package_id' => $pkg2->id,
            'scope' => 'pilot',
            'result' => $pilotEval2['passed'] ? 'pass' : 'fail',
            'criteria_snapshot' => $pilotEval2,
            'checked_by' => $evalHendra->id,
            'checked_at' => now()->subDays(2),
            'evidence_ref' => 'CHK-PILOT-IJN-01',
        ]);

        $pilotReview2 = Review::create([
            'version_id' => $v2->id,
            'package_id' => $pkg2->id,
            'evaluator_id' => $evalHendra->id,
            'scope' => 'pilot',
            'decision' => 'approved',
            'notes' => 'Siap uji pasar terbatas (pilot). Catatan: sebelum final launch, pastikan SOP Cupping diverifikasi dan kuadran IPA dievaluasi.',
            'scope_limits' => ['max_respondents' => 20, 'valid_days' => 14],
            'criteria_snapshot' => $pilotEval2,
            'reviewed_at' => now()->subDays(2),
        ]);

        $mt2 = MarketTest::create([
            'package_id' => $pkg2->id,
            'pilot_review_id' => $pilotReview2->id,
            'title' => 'Pilot Market Testing: Ijen Coffee Agro-Immersion',
            'status' => 'open',
            'source_type' => 'actual',
            'opens_at' => now()->subDays(2),
            'closes_at' => now()->addDays(12),
            'instrument_schema' => [
                'attributes' => [
                    ['key' => 'jeep_safety', 'label' => 'Keamanan & Kenyamanan Jeep 4x4'],
                    ['key' => 'coffee_story', 'label' => 'Edukasi Proses Kopi Rakyat'],
                    ['key' => 'cupping_session', 'label' => 'Kualitas Sesi Roasting & Cupping'],
                    ['key' => 'breakfast_quality', 'label' => 'Kualitas Sarapan Tradisional'],
                    ['key' => 'price_value', 'label' => 'Kesesuaian Harga Paket'],
                ],
            ],
        ]);

        $simResponses2 = [
            ['sat' => 4.7, 'val' => 4.5, 'rev' => 4.8, 'comment' => 'Sesi cupping dengan pemandangan gunung luar biasa, sarapan bisa lebih hangat.', 'scores' => ['jeep_safety' => [5, 5], 'coffee_story' => [5, 5], 'cupping_session' => [5, 5], 'breakfast_quality' => [4, 3], 'price_value' => [4, 4]]],
            ['sat' => 4.3, 'val' => 4.2, 'rev' => 4.4, 'comment' => 'Edukasinya daging semua, waktu di kebun agak cepat.', 'scores' => ['jeep_safety' => [5, 4], 'coffee_story' => [5, 4], 'cupping_session' => [5, 5], 'breakfast_quality' => [4, 3], 'price_value' => [4, 4]]],
            ['sat' => 4.6, 'val' => 4.6, 'rev' => 4.7, 'comment' => 'Sangat layak direkomendasikan ke komunitas kopi!', 'scores' => ['jeep_safety' => [4, 5], 'coffee_story' => [5, 5], 'cupping_session' => [5, 5], 'breakfast_quality' => [4, 4], 'price_value' => [5, 4]]],
        ];
        foreach ($simResponses2 as $idx => $respData) {
            $plain = 'IJN-USED-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
            $tok = TestToken::create([
                'market_test_id' => $mt2->id,
                'token_hash' => hash('sha256', $plain),
                'token_encrypted' => Crypt::encryptString($plain),
                'expires_at' => now()->addDays(12),
                'used_at' => now()->subHours(24 - $idx * 4),
            ]);
            $fr = FeedbackResponse::create([
                'market_test_id' => $mt2->id,
                'token_id' => $tok->id,
                'source_type' => 'actual',
                'submitted_at' => now()->subHours(24 - $idx * 4),
                'satisfaction' => $respData['sat'],
                'perceived_value' => $respData['val'],
                'revisit_intention' => $respData['rev'],
                'comments' => $respData['comment'],
            ]);
            foreach ($respData['scores'] as $key => [$imp, $perf]) {
                FeedbackAnswer::create([
                    'response_id' => $fr->id,
                    'attribute_key' => $key,
                    'importance' => $imp,
                    'performance' => $perf,
                ]);
            }
        }

        // Active unused tokens for live Tourist/Respondent testing!
        foreach (['IJN-DEMO-2026', 'IJN-PILOT-002', 'IJN-PILOT-003'] as $openToken) {
            TestToken::create([
                'market_test_id' => $mt2->id,
                'token_hash' => hash('sha256', $openToken),
                'token_encrypted' => Crypt::encryptString($openToken),
                'expires_at' => now()->addDays(12),
            ]);
        }

        Benchmark::create([
            'version_id' => $v2->id,
            'case_name' => 'Ijen Coffee Agro-Immersion (Produk Kami)',
            'source_ref' => 'Internal v1',
            'criteria_scores' => ['uniqueness' => 4.7, 'sustainability' => 4.4, 'operational_readiness' => 4.2, 'financial_margin' => 4.1, 'guest_experience' => 4.5],
            'gap_summary' => 'Diferensiasi tinggi pada cupping lereng vulkanik; perlu standarisasi penyajian sarapan hangat.',
            'source_type' => 'actual',
        ]);
        Benchmark::create([
            'version_id' => $v2->id,
            'case_name' => 'Kintamani Coffee Day Tour (Kompetitor)',
            'source_ref' => 'Benchmark Regional 2026',
            'criteria_scores' => ['uniqueness' => 3.9, 'sustainability' => 3.7, 'operational_readiness' => 4.5, 'financial_margin' => 4.2, 'guest_experience' => 4.0],
            'gap_summary' => 'Kompetitor unggul di infrastruktur kafe permanen namun kurang intim dengan petani.',
            'source_type' => 'actual',
        ]);

        // =========================================================================
        // PRODUCT 3: Draft Mode (Assigned to dev_budi & eval_nadia)
        // =========================================================================
        $p3 = Product::create([
            'destination_id' => $waerebo->id,
            'owner_id' => $devBudi->id,
            'name' => 'Wae Rebo Living Heritage & Ikat Weaving',
            'description' => 'Ekspedisi 2 hari 1 malam berbasis daya dukung ketat di Desa Adat Wae Rebo dengan sesi pewarnaan alami dan tenun ikat Manggarai.',
            'cover_image' => '/images/prototypes/cultural.jpg',
        ]);
        ProductMember::create(['product_id' => $p3->id, 'user_id' => $devBudi->id, 'assignment_type' => 'developer']);
        ProductMember::create(['product_id' => $p3->id, 'user_id' => $evalNadia->id, 'assignment_type' => 'evaluator']);

        $v3 = ProductVersion::create([
            'product_id' => $p3->id,
            'version_no' => 1,
            'status' => 'draft',
            'created_by' => $devBudi->id,
        ]);

        MarketAnalysis::create([
            'version_id' => $v3->id,
            'segment_id' => $segAcademic->id,
            'needs' => 'Slow travelers yang menghargai konservasi budaya, pembatasan kuota tamu, dan akomodasi tradisional.',
            'demand_assumptions' => ['monthly_departures' => 6, 'avg_group_pax' => 8, 'seasonality_index' => 1.0],
            'source_type' => 'actual',
            'evidence_ref' => 'DRAFT-MKT-WRB-01',
        ]);

        ProductDesign::create([
            'version_id' => $v3->id,
            'concept' => 'Living heritage overnight expedition dengan pendampingan pemandu adat dan lokakarya tenun ikat.',
            'usp' => 'Menginap di Mbaru Niang dengan kuota ketat dan sesi eksklusif pewarnaan benang alami.',
            'value_proposition' => 'Menjaga kesakralan adat Wae Rebo sambil memberi kontribusi langsung kepada kelompok penenun.',
            'journey' => [
                ['stage' => 'Trekking', 'experience' => 'Pendakian dipandu porter & pemandu adat dari Denge.'],
                ['stage' => 'Waelu Ritual', 'experience' => 'Penyambutan adat resmi di rumah utama Niang Gendang.'],
                ['stage' => 'Weaving Workshop', 'experience' => 'Belajar motif tenun ikat bersama mama penenun.'],
            ],
            'innovation' => ['model' => 'Cultural Etiquette Pass', 'sustainability' => 'Carry-in carry-out waste policy'],
            'prototype_ref' => 'PROTO-WRB-DRAFT.pdf',
            'prototype_image' => '/images/prototypes/cultural.jpg',
            'resource_analysis' => ['max_group' => 8],
        ]);

        $pkg3 = Package::create([
            'version_id' => $v3->id,
            'name' => '2D1N Wae Rebo Cultural Immersion (8 Pax)',
            'duration_min' => 1440,
            'planned_pax' => 8,
            'service_inclusions' => ['Pemandu lokal Denge–Wae Rebo', 'Menginap 1 malam di Mbaru Niang', '3x makan tradisional', 'Workshop tenun ikat pewarna alami'],
        ]);

        ItineraryItem::create(['package_id' => $pkg3->id, 'stakeholder_id' => $shWaeGuide->id, 'sequence' => 1, 'activity' => 'Trekking Hutan Pegunungan Denge - Wae Rebo', 'duration_min' => 180, 'capacity_limit' => 10, 'location' => 'Jalur Denge']);
        ItineraryItem::create(['package_id' => $pkg3->id, 'stakeholder_id' => $shTenun->id, 'sequence' => 2, 'activity' => 'Upacara Waelu & Workshop Tenun Ikat', 'duration_min' => 180, 'capacity_limit' => 10, 'location' => 'Mbaru Niang & Bale Tenun']);

        CostItem::create(['package_id' => $pkg3->id, 'stakeholder_id' => $shWaeGuide->id, 'label' => 'Pemandu Adat & Porter Logistik', 'cost_type' => 'fixed', 'unit_cost' => 1400000, 'quantity' => 1, 'unit' => 'trip']);
        CostItem::create(['package_id' => $pkg3->id, 'stakeholder_id' => $shTenun->id, 'label' => 'Honorarium Instruktur Tenun', 'cost_type' => 'fixed', 'unit_cost' => 750000, 'quantity' => 1, 'unit' => 'sesi']);
        CostItem::create(['package_id' => $pkg3->id, 'stakeholder_id' => $shWaeGuide->id, 'label' => 'Donasi Adat, Akomodasi & Konsumsi', 'cost_type' => 'variable', 'unit_cost' => 450000, 'quantity' => 1, 'unit' => 'pax']);

        PricingScenario::create(['package_id' => $pkg3->id, 'name' => 'Skenario Simulasi Awal', 'pax' => 8, 'selling_price' => 1350000, 'commission_rate' => 10, 'promo_cost' => 300000, 'assumptions' => ['note' => 'Masih dalam tahap simulasi draft']]);

        SopItem::create(['package_id' => $pkg3->id, 'title' => 'SOP Pemeriksaan Fisik & Briefing Pendakian 6.5 km', 'mandatory' => true, 'status' => 'completed', 'evidence_ref' => 'DRAFT-SOP-WRB-01']);
        SopItem::create(['package_id' => $pkg3->id, 'title' => 'SOP Tata Krama Upacara Waelu & Fotografi Adat', 'mandatory' => true, 'status' => 'pending', 'evidence_ref' => null]);

        Risk::create(['package_id' => $pkg3->id, 'description' => 'Kelelahan atau hipotermia ringan saat hujan di jalur trekking pegunungan.', 'likelihood' => 3, 'impact' => 4, 'mitigation' => 'Wajib jaket hujan, batas pemberangkatan maks pukul 13.00 WITA.', 'residual_likelihood' => 2, 'residual_impact' => 3, 'contingency' => 'Evakuasi pos tengah dengan tandu lipat.', 'status' => 'open']);

        AuditLogger::log($admin, null, 'system.seeded', 'System', null, ['products_seeded' => 3, 'users_seeded' => 5]);
    }
}
