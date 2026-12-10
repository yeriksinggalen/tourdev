<?php

namespace App\Http\Controllers;

use App\Models\FeedbackAnswer;
use App\Models\FeedbackResponse;
use App\Models\MarketTest;
use App\Models\TestToken;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RespondentController extends Controller
{
    public function entry(): View
    {
        $openTestsCount = MarketTest::where('status', 'open')->count();

        return view('respondent.entry', compact('openTestsCount'));
    }

    public function redirectToken(Request $request): RedirectResponse
    {
        $token = trim((string) $request->validate(['token' => ['required', 'string', 'max:100']])['token']);

        return redirect()->route('respondent.show', ['token' => $token]);
    }

    public function show(string $token): View
    {
        $tokenModel = TestToken::with([
            'marketTest.pilotReview',
            'marketTest.package.version.product.destination',
            'marketTest.package.version.design',
            'marketTest.package.itineraryItems',
        ])->where('token_hash', hash('sha256', trim($token)))->first();

        if (! $tokenModel || ! $tokenModel->isValid()) {
            return view('respondent.invalid', [
                'reason' => ! $tokenModel
                    ? 'Token tidak ditemukan di sistem.'
                    : ($tokenModel->used_at ? 'Token ini sudah pernah digunakan untuk mengirim feedback.' : 'Token telah dicabut, kedaluwarsa, atau pengujian sudah ditutup.'),
            ]);
        }

        $marketTest = $tokenModel->marketTest;
        $package = $marketTest->package;
        $version = $package->version;
        $product = $version->product;
        $design = $version->design;

        return view('respondent.show', [
            'plainToken' => $token,
            'tokenModel' => $tokenModel,
            'marketTest' => $marketTest,
            'package' => $package,
            'product' => $product,
            'design' => $design,
        ]);
    }

    public function submit(Request $request, string $token): RedirectResponse|View
    {
        $data = $request->validate([
            'satisfaction' => ['required', 'numeric', 'between:1,5'],
            'perceived_value' => ['required', 'numeric', 'between:1,5'],
            'revisit_intention' => ['required', 'numeric', 'between:1,5'],
            'comments' => ['nullable', 'string', 'max:1000'],
            'attributes' => ['required', 'array', 'min:1'],
            'attributes.*.importance' => ['required', 'integer', 'between:1,5'],
            'attributes.*.performance' => ['required', 'integer', 'between:1,5'],
            'attributes.*.answer_text' => ['nullable', 'string', 'max:500'],
        ]);

        $hash = hash('sha256', trim($token));

        $result = DB::transaction(function () use ($hash, $data) {
            $tokenModel = TestToken::with('marketTest.package.version')
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();

            if (! $tokenModel || ! $tokenModel->isValid()) {
                return null;
            }

            $marketTest = $tokenModel->marketTest;
            $tokenModel->update(['used_at' => now()]);

            $response = FeedbackResponse::create([
                'market_test_id' => $marketTest->id,
                'token_id' => $tokenModel->id,
                'source_type' => $marketTest->source_type,
                'submitted_at' => now(),
                'satisfaction' => $data['satisfaction'],
                'perceived_value' => $data['perceived_value'],
                'revisit_intention' => $data['revisit_intention'],
                'comments' => $data['comments'] ?? null,
            ]);

            foreach ($data['attributes'] as $key => $scores) {
                FeedbackAnswer::create([
                    'response_id' => $response->id,
                    'attribute_key' => (string) $key,
                    'importance' => (int) $scores['importance'],
                    'performance' => (int) $scores['performance'],
                    'answer_text' => $scores['answer_text'] ?? null,
                ]);
            }

            AuditLogger::log(null, $marketTest->package->version_id, 'feedback.submitted', 'FeedbackResponse', $response->id, [
                'source_type' => $marketTest->source_type,
                'satisfaction' => $data['satisfaction'],
            ]);

            return $response;
        });

        if (! $result) {
            return view('respondent.invalid', ['reason' => 'Token sudah digunakan, dicabut, atau pengujian telah ditutup.']);
        }

        return view('respondent.thanks', ['response' => $result]);
    }
}
