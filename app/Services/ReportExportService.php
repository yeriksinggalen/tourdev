<?php

namespace App\Services;

use App\Models\ProductVersion;
use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportService
{
    public function __construct(
        protected FinanceCalculatorService $finance,
        protected ReadinessService $readiness,
        protected TestingAnalyticsService $testing
    ) {}

    public function buildVersionDataset(ProductVersion $version): array
    {
        $version->loadMissing([
            'product.destination',
            'product.owner',
            'marketAnalyses.segment',
            'design',
            'packages.itineraryItems.stakeholder',
            'packages.costItems.stakeholder',
            'packages.pricingScenarios',
            'packages.campaigns',
            'packages.serviceSteps',
            'packages.sopItems',
            'packages.risks',
            'packages.marketTests.responses.answers',
            'benchmarks',
            'improvementActions.assignee',
            'reviews.evaluator',
        ]);

        $package = $version->packages->first();
        $scenarios = [];
        $costsSummary = null;
        $campaignSummary = null;
        $readinessPilot = null;
        $readinessLaunch = null;
        $testingAnalytics = null;

        if ($package) {
            $costsSummary = $this->finance->summarizePackageCosts($package);
            $campaignSummary = $this->finance->summarizeCampaigns($package);
            foreach ($package->pricingScenarios as $sc) {
                $scenarios[] = $this->finance->evaluateScenario($package, $sc);
            }
            $readinessPilot = $this->readiness->evaluatePackage($package, 'pilot');
            $readinessLaunch = $this->readiness->evaluatePackage($package, 'launch');

            $latestTest = $package->marketTests->sortByDesc('id')->first();
            if ($latestTest) {
                $testingAnalytics = $this->testing->analyzeMarketTest($latestTest);
            }
        }

        return [
            'version' => $version,
            'product' => $version->product,
            'package' => $package,
            'costsSummary' => $costsSummary,
            'scenarios' => $scenarios,
            'campaignSummary' => $campaignSummary,
            'readinessPilot' => $readinessPilot,
            'readinessLaunch' => $readinessLaunch,
            'testingAnalytics' => $testingAnalytics,
        ];
    }

    public function downloadPdf(ProductVersion $version)
    {
        $data = $this->buildVersionDataset($version);
        $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'portrait');
        $slug = str()->slug($version->product->name.'-v'.$version->version_no);

        return $pdf->download("tourdev-report-{$slug}.pdf");
    }

    public function downloadXlsx(ProductVersion $version): BinaryFileResponse
    {
        $data = $this->buildVersionDataset($version);
        $slug = str()->slug($version->product->name.'-v'.$version->version_no);
        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $filePath = "{$dir}/tourdev-report-{$slug}.xlsx";

        $writer = new Writer();
        $writer->openToFile($filePath);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Ringkasan Produk');

        $rows = [
            ['TOURDEV - Laporan Pengembangan Produk Wisata'],
            ['Produk', $data['product']->name],
            ['Destinasi', $data['product']->destination->name.' ('.$data['product']->destination->region.')'],
            ['Versi', 'v'.$version->version_no],
            ['Status Versi', $version->statusMeta()['label']],
            ['Pemilik', $data['product']->owner->name],
            ['Diekspor Pada', now()->format('Y-m-d H:i:s')],
            [],
            ['Skenario Harga & BEP', 'Pax', 'Harga Jual (Rp)', 'Total Biaya (Rp)', 'Laba Bersih (Rp)', 'Margin (%)', 'ROI (%)', 'BEP (Pax)'],
        ];

        foreach ($data['scenarios'] as $sc) {
            $rows[] = [
                $sc['name'],
                $sc['pax'],
                $sc['selling_price'],
                $sc['total_cost'],
                $sc['net_profit'],
                $sc['margin_pct'],
                $sc['roi_pct'],
                $sc['bep_pax'] ?? 'N/A',
            ];
        }

        if ($data['package']) {
            $rows[] = [];
            $rows[] = ['Checklist SOP & Risiko'];
            $rows[] = ['SOP', 'Wajib', 'Status', 'Bukti'];
            foreach ($data['package']->sopItems as $sop) {
                $rows[] = [$sop->title, $sop->mandatory ? 'Ya' : 'Tidak', $sop->status, $sop->evidence_ref ?? '-'];
            }
        }

        if ($data['testingAnalytics']) {
            $rows[] = [];
            $rows[] = ['Ringkasan Market Testing', 'Jumlah Responden', 'Avg Satisfaction', 'Avg Perceived Value', 'Avg Revisit'];
            $rows[] = [
                'Hasil Survei',
                $data['testingAnalytics']['response_count'],
                $data['testingAnalytics']['avg_satisfaction'],
                $data['testingAnalytics']['avg_perceived_value'],
                $data['testingAnalytics']['avg_revisit_intention'],
            ];
        }

        foreach ($rows as $rowValues) {
            $writer->addRow(Row::fromValues($rowValues));
        }

        $writer->close();

        return response()->download($filePath, "tourdev-report-{$slug}.xlsx")->deleteFileAfterSend(true);
    }
}
