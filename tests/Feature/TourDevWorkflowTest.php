<?php

namespace Tests\Feature;

use App\Models\MarketTest;
use App\Models\Product;
use App\Models\ProductVersion;
use App\Models\SystemParameter;
use App\Models\TestToken;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourDevWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_users_can_login_with_username_and_default_password(): void
    {
        foreach (['admin', 'developer', 'dev_budi', 'evaluator', 'eval_nadia'] as $username) {
            $response = $this->post('/login', [
                'login' => $username,
                'password' => '1234567890',
            ]);

            $response->assertRedirect('/dashboard');
            $this->assertAuthenticated();
            $this->post('/logout');
        }
    }

    public function test_user_can_update_profile_and_change_password(): void
    {
        $devSari = User::where('username', 'developer')->firstOrFail();

        $this->actingAs($devSari)
            ->post(route('profile.password'), [
                'current_password' => '1234567890',
                'password' => 'NewProdPass#2026',
                'password_confirmation' => 'NewProdPass#2026',
            ])
            ->assertRedirect();

        $this->post('/logout');

        $this->post('/login', [
            'login' => 'developer',
            'password' => 'NewProdPass#2026',
        ])->assertRedirect('/dashboard');
    }

    public function test_product_scoped_authorization_blocks_unassigned_developer(): void
    {
        $devSari = User::where('username', 'developer')->firstOrFail();
        $budiProduct = Product::where('name', 'like', '%Wae Rebo%')->firstOrFail();

        $this->actingAs($devSari)
            ->get(route('products.show', $budiProduct))
            ->assertStatus(403);
    }

    public function test_private_evidence_upload_and_authorized_download(): void
    {
        Storage::fake('local');
        $devSari = User::where('username', 'developer')->firstOrFail();
        $devBudi = User::where('username', 'dev_budi')->firstOrFail();
        $ijen = Product::where('name', 'like', '%Ijen%')->firstOrFail();
        $pkg = $ijen->latestVersion->packages->first();

        $file = UploadedFile::fake()->create('sop-bukti.pdf', 120, 'application/pdf');

        $this->actingAs($devSari)
            ->post(route('packages.sops.store', $pkg), [
                'title' => 'SOP Verifikasi Peralatan Kopi',
                'mandatory' => '1',
                'status' => 'completed',
                'evidence_file' => $file,
            ])
            ->assertRedirect();

        $sop = $pkg->sopItems()->where('title', 'SOP Verifikasi Peralatan Kopi')->firstOrFail();
        $this->assertNotNull($sop->evidence_file);

        // Authorized developer can download
        $this->actingAs($devSari)
            ->get(route('evidence.download', ['type' => 'sop', 'id' => $sop->id]))
            ->assertOk();

        // Unassigned developer gets 403
        $this->actingAs($devBudi)
            ->get(route('evidence.download', ['type' => 'sop', 'id' => $sop->id]))
            ->assertStatus(403);
    }

    public function test_draft_crud_delete_and_itinerary_renumbering(): void
    {
        $devBudi = User::where('username', 'dev_budi')->firstOrFail();
        $waerebo = Product::where('name', 'like', '%Wae Rebo%')->firstOrFail();
        $pkg = $waerebo->latestVersion->packages->first();

        $firstItem = $pkg->itineraryItems()->orderBy('sequence')->firstOrFail();
        $this->actingAs($devBudi)
            ->delete(route('itinerary.destroy', $firstItem))
            ->assertRedirect();

        $remaining = $pkg->itineraryItems()->orderBy('sequence')->get();
        $this->assertCount(1, $remaining);
        $this->assertEquals(1, $remaining->first()->sequence);
    }

    public function test_admin_can_manage_users_parameters_and_cannot_approve_reviews(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $product = Product::where('name', 'like', '%Wae Rebo%')->firstOrFail();
        $version = $product->latestVersion;

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/masters')->assertOk();
        $this->actingAs($admin)->get('/admin/parameters')->assertOk();

        $param = SystemParameter::where('code', 'financial_thresholds')->firstOrFail();
        $oldVer = $param->version;
        $this->actingAs($admin)
            ->post(route('admin.parameters.update', $param), [
                'values' => ['min_margin_pct' => 18, 'max_bep_ratio' => 0.85, 'min_roi_pct' => 10],
            ])
            ->assertRedirect();
        $this->assertEquals($oldVer + 1, $param->fresh()->version);

        $this->actingAs($admin)
            ->post(route('versions.review', $version), [
                'package_id' => $version->packages->first()->id,
                'scope' => 'pilot',
                'decision' => 'approved',
                'notes' => 'Attempt by admin',
            ])
            ->assertStatus(403);
    }

    public function test_non_compensable_hard_gate_blocks_launch_approval_when_sop_unverified(): void
    {
        $devSari = User::where('username', 'developer')->firstOrFail();
        $evalHendra = User::where('username', 'evaluator')->firstOrFail();
        $ijen = Product::where('name', 'like', '%Ijen%')->firstOrFail();
        $version = $ijen->latestVersion;
        $pkg = $version->packages->first();

        $this->actingAs($devSari)
            ->post(route('versions.submit', $version), ['scope' => 'launch'])
            ->assertRedirect();

        $version->refresh();
        $this->assertEquals('final_submitted', $version->status);

        $this->actingAs($evalHendra)
            ->post(route('versions.review', $version), [
                'package_id' => $pkg->id,
                'scope' => 'launch',
                'decision' => 'approved',
                'notes' => 'Trying to override hard gate',
            ])
            ->assertSessionHasErrors('review');

        $this->assertEquals('final_submitted', $version->fresh()->status);
    }

    public function test_respondent_can_submit_feedback_once_per_token_and_csv_export_works(): void
    {
        $devSari = User::where('username', 'developer')->firstOrFail();
        $mt = MarketTest::where('status', 'open')->firstOrFail();

        $this->actingAs($devSari)
            ->get(route('market-tests.tokens.csv', $mt))
            ->assertOk();

        $tokenModel = TestToken::where('market_test_id', $mt->id)
            ->whereNull('used_at')
            ->whereNull('revoked_at')
            ->firstOrFail();

        $plain = $tokenModel->getPlainToken();
        $this->assertNotNull($plain);

        $this->get(route('respondent.show', $plain))->assertOk();

        $this->post(route('respondent.submit', $plain), [
            'satisfaction' => 4.8,
            'perceived_value' => 4.7,
            'revisit_intention' => 4.9,
            'comments' => 'Sangat berkesan!',
            'attributes' => [
                'jeep_safety' => ['importance' => 5, 'performance' => 5],
                'coffee_story' => ['importance' => 5, 'performance' => 5],
                'cupping_session' => ['importance' => 5, 'performance' => 5],
                'breakfast_quality' => ['importance' => 4, 'performance' => 4],
                'price_value' => ['importance' => 4, 'performance' => 4],
            ],
        ])->assertOk()->assertSee('Terima Kasih');

        $this->get(route('respondent.show', $plain))
            ->assertOk()
            ->assertSee('Token ini sudah pernah digunakan');
    }

    public function test_approved_version_is_immutable_and_revision_does_not_inherit_approvals(): void
    {
        $devSari = User::where('username', 'developer')->firstOrFail();
        $penglipuran = Product::where('name', 'like', '%Penglipuran%')->firstOrFail();
        $v1 = $penglipuran->latestVersion;

        $this->assertEquals('approved', $v1->status);

        $this->actingAs($devSari)
            ->post(route('versions.design.update', $v1), [
                'concept' => 'Modified',
                'usp' => 'Modified',
                'value_proposition' => 'Modified',
            ])
            ->assertStatus(422);

        $this->actingAs($devSari)
            ->post(route('versions.revision', $v1))
            ->assertRedirect();

        $v2 = ProductVersion::where('product_id', $penglipuran->id)->where('version_no', 2)->firstOrFail();
        $this->assertEquals('draft', $v2->status);
        $this->assertCount(0, $v2->reviews);
        $this->assertGreaterThan(0, $v2->packages->count());
    }

    public function test_reports_exports_and_all_workspace_tabs_render_cleanly(): void
    {
        $devSari = User::where('username', 'developer')->firstOrFail();
        $penglipuran = Product::where('name', 'like', '%Penglipuran%')->firstOrFail();
        $v1 = $penglipuran->latestVersion;

        $this->actingAs($devSari)->get(route('dashboard'))->assertOk();
        $this->actingAs($devSari)->get(route('products.index'))->assertOk();
        $this->actingAs($devSari)->get(route('profile.show'))->assertOk();
        $this->get(route('respondent.entry'))->assertOk();

        foreach (['overview', 'package', 'finance', 'operations', 'testing', 'review'] as $tab) {
            $this->actingAs($devSari)
                ->get(route('products.show', [$penglipuran, 'tab' => $tab]))
                ->assertOk();
        }

        $this->actingAs($devSari)->get(route('reports.show', $v1))->assertOk();
        $pdfRes = $this->actingAs($devSari)->get(route('reports.pdf', $v1));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->actingAs($devSari)->get(route('reports.xlsx', $v1))->assertOk();
    }
}
