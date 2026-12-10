<?php

namespace App\Http\Controllers;

use App\Models\ProductVersion;
use App\Services\AuditLogger;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected ReportExportService $exportService
    ) {}

    public function show(Request $request, ProductVersion $version): View
    {
        if (! $request->user()->canAccessProduct($version->product)) {
            abort(403, 'Anda tidak memiliki akses ke laporan produk ini.');
        }

        $dataset = $this->exportService->buildVersionDataset($version);

        return view('reports.show', $dataset);
    }

    public function pdf(Request $request, ProductVersion $version)
    {
        if (! $request->user()->canAccessProduct($version->product)) {
            abort(403);
        }

        AuditLogger::log($request->user(), $version->id, 'report.exported_pdf', 'ProductVersion', $version->id);

        return $this->exportService->downloadPdf($version);
    }

    public function xlsx(Request $request, ProductVersion $version)
    {
        if (! $request->user()->canAccessProduct($version->product)) {
            abort(403);
        }

        AuditLogger::log($request->user(), $version->id, 'report.exported_xlsx', 'ProductVersion', $version->id);

        return $this->exportService->downloadXlsx($version);
    }
}
