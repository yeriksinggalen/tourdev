<?php

namespace App\Http\Controllers;

use App\Models\ImprovementAction;
use App\Models\MarketAnalysis;
use App\Models\ProductDesign;
use App\Models\Risk;
use App\Models\SopItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    public function download(Request $request, string $type, int $id): StreamedResponse
    {
        $user = $request->user();

        [$product, $filePath] = match ($type) {
            'market-analysis' => (function () use ($id) {
                $item = MarketAnalysis::with('version.product')->findOrFail($id);

                return [$item->version->product, $item->evidence_file];
            })(),
            'prototype' => (function () use ($id) {
                $item = ProductDesign::with('version.product')->findOrFail($id);

                return [$item->version->product, $item->prototype_file];
            })(),
            'sop' => (function () use ($id) {
                $item = SopItem::with('package.version.product')->findOrFail($id);

                return [$item->package->version->product, $item->evidence_file];
            })(),
            'risk' => (function () use ($id) {
                $item = Risk::with('package.version.product')->findOrFail($id);

                return [$item->package->version->product, $item->evidence_file];
            })(),
            'improvement' => (function () use ($id) {
                $item = ImprovementAction::with('version.product')->findOrFail($id);

                return [$item->version->product, $item->evidence_file];
            })(),
            default => abort(404),
        };

        if (! $user->canAccessProduct($product)) {
            abort(403, 'Anda tidak memiliki akses ke dokumen bukti produk ini.');
        }

        if (! $filePath || ! Storage::disk('local')->exists($filePath)) {
            abort(404, 'Berkas bukti tidak ditemukan.');
        }

        return Storage::disk('local')->download($filePath);
    }
}
