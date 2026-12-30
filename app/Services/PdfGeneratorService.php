<?php

namespace App\Services;

use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\Project;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Service untuk generate PDF Berita Acara
 */
class PdfGeneratorService
{
    /**
     * Generate PDF untuk Berita Acara dengan data lengkap
     */
    public function generateBeritaAcaraPdf(BeritaAcara $beritaAcara, Project $project): array
    {
        // Tentukan tipe dokumen (BAPP atau BAST)
        $documentType = $beritaAcara->BAType === 'BAST' ? 'bast' : 'bapp';

        // Determine language: USD* = English, otherwise Indonesian
        $isEnglish = isEnglishProject($project);
        $viewSuffix = $isEnglish ? "{$documentType}_en" : $documentType;

        // Determine view path based on ContractSign
        $viewPath = $project->ContractSign == 1
            ? "pdf.withcontract.{$viewSuffix}"
            : "pdf.withoutcontract.{$viewSuffix}";

        // Generate QR Code
        $certificateUrl = rtrim(config('app.url'), '/') . '/check-bast/'.$beritaAcara->id.'/'.$project->key_protect;
        $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

        // Get approved workflows
        $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
        $baAppWfs = BaAppWf::where('ba_app_id', $baApps->id)
            ->where('Action', 'APP')
            ->orderBy('id', 'asc')
            ->get();

        // Calculate cumulative percentage
        $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
        $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');
        $percentageKumulatif = ($totalProgressValue / $project->ProjectValue) * 100;

        // Extract PO numbers from worksheetBa
        $worksheetBa = $beritaAcara->worksheetBa;
        $poNums = $worksheetBa->pluck('PONum')->filter()->unique()->values();
        $poNumsString = $poNums->isEmpty() ? '-' : $poNums->implode(', ');

        // Prepare/format project and beritaAcara values
        $totalMatchedValue = 0;
        if ($worksheetBa && $worksheetBa->isNotEmpty()) {
            $worksheetPONums = $worksheetBa->pluck('PONum')->unique()->filter()->toArray();
            if (!empty($worksheetPONums)) {
                $totalMatchedValue = \App\Models\ProjectPO::where('project_id', $beritaAcara->project_id)
                    ->whereIn('PONum', $worksheetPONums)
                    ->sum('TotalValue');
            }
        }
        if ($totalMatchedValue == 0) {
            $totalMatchedValue = $project->ProjectValue;
        }

        // Format values using currency-aware words
        $currency = $project->Currency ?? 'IDR';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawNilaiTagihan = (float) $beritaAcara->NilaiTagihan;

        $nilaiTagihan = number_format($rawProgressValue, 0, ',', '.');
        $terbilangNilaiTagihan = convertCurrencyToWords($rawProgressValue, $currency);

        $nilaiPekerjaan = number_format($totalMatchedValue ?? 0, 0, ',', '.');
        $terbilangNilaPekerjaan = convertCurrencyToWords($totalMatchedValue ?? 0, $currency);

        // Add formatted values to project and beritaAcara
        $project['nilaiPekerjaan'] = $nilaiPekerjaan;
        $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

        $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
        $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

        $nilaiTagihan1 = number_format($rawNilaiTagihan, 0, ',', '.');
        $terbilangNilaiTagihan1 = convertCurrencyToWords($rawNilaiTagihan, $currency);

        $TotalPotonganUangMuka = $rawNilaiTagihan * ($beritaAcara->PotonganUangMuka / 100);
        $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
        $beritaAcara['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords($TotalPotonganUangMuka, $currency);

        if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {
            $TotalPotonganRetensi = $rawNilaiTagihan * ($beritaAcara->PotonganRetensi / 100);
            $beritaAcara['TotalPotonganRetensi'] = number_format($TotalPotonganRetensi, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganRetensi'] = convertCurrencyToWords($TotalPotonganRetensi, $currency);
        }

        $beritaAcara['NilaiTagihan'] = $nilaiTagihan1;
        $beritaAcara['terbilangNilaiTagihan1'] = $terbilangNilaiTagihan1;

        if ($beritaAcara->BAType == 'BAST') {
            if ($project->WithRetency == 1) {
                $retency = $project->PercentRetency;
            } else {
                $retency = 0;
            }
            $rawNilaiWithRetency = ($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100;
            $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
            $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
            $beritaAcara['nilaiTagihanWithRetency'] = number_format($rawNilaiWithRetency, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertCurrencyToWords($rawNilaiWithRetency, $currency);
        } elseif ($beritaAcara->BAType == 'BAPP') {
            $persentaseNilaiPeriodik = $totalMatchedValue > 0
                ? ($rawProgressValue / $totalMatchedValue) * 100
                : 0;
            $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

            $nilaiPerkiraan = number_format($totalMatchedValue, 0, ',', '.');
            $project['TotalValuePO'] = $nilaiPerkiraan;
            $project['terbilangTotalValuePO'] = convertCurrencyToWords($totalMatchedValue, $currency);
        }

        $invoicePosition = calculateCumulativeInvoicePosition($beritaAcara, (float) $totalMatchedValue, $rawNilaiTagihan, $currency);

        // Prepare data untuk view
        $data = [
            'certificateUrl' => $certificateUrl,
            'qrcode64' => $qrcode64,
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'percentageKumulatif' => $percentageKumulatif,
            'baApps' => $baApps,
            'baAppWfs' => $baAppWfs,
            'poNumsString' => $poNumsString,
            'invoicePosition' => $invoicePosition,
        ];

        // Generate PDF
        $pdf = Pdf::loadView($viewPath, $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        // Save PDF
        $filePath = $this->savePdf($pdf, $beritaAcara);

        return [
            'filePath' => $filePath,
            'baAppWfs' => $baAppWfs,
        ];
    }

    /**
     * Tentukan tipe dokumen berdasarkan data
     */
    private function determineDocumentType(BeritaAcara $beritaAcara): string
    {
        // Logic untuk menentukan BAPP atau BAST
        return $beritaAcara->BAType === 'BAST' ? 'bast' : 'bapp';
    }

    /**
     * Generate QR Code untuk dokumen
     */
    private function generateQrCode(BeritaAcara $beritaAcara, Project $project): string
    {
        // Gunakan URL hardcode seperti di UpdateWfsController dan ExportDocumentController
        $certificateUrl = rtrim(config('app.url'), '/') . '/check-bast/'.$beritaAcara->id.'/'.$project->key_protect;

        return base64_encode(
            QrCode::format('png')
                ->size(200)
                ->generate($certificateUrl)
        );
    }

    /**
     * Prepare data untuk PDF
     */
    private function prepareDataForPdf(
        BeritaAcara $beritaAcara,
        Project $project,
    ): array {
        return [
            'beritaAcara' => $beritaAcara,
            'project' => $project,
            // 'qrCode' => $qrCode,
            'worksheets' => $beritaAcara->worksheetBa,
            'projectPos' => $project->projectPos,
            'totalTagihan' => $this->calculateTotalTagihan($beritaAcara),
            'potonganRetency' => $this->calculatePotonganRetency($beritaAcara, $project),
            'nilaiDibayar' => $this->calculateNilaiDibayar($beritaAcara, $project),
        ];
    }

    /**
     * Calculate total tagihan
     */
    private function calculateTotalTagihan(BeritaAcara $beritaAcara): float
    {
        // Implementasi perhitungan total tagihan
        return $beritaAcara->worksheetBa->sum('total_tagihan') ?? 0;
    }

    /**
     * Calculate potongan retency
     */
    private function calculatePotonganRetency(
        BeritaAcara $beritaAcara,
        Project $project
    ): float {
        if (!$project->WithRetency) {
            return 0;
        }

        $totalTagihan = $this->calculateTotalTagihan($beritaAcara);
        $percentRetency = $project->PercentRetency ?? 0;

        return $totalTagihan * ($percentRetency / 100);
    }

    /**
     * Calculate nilai yang dibayar
     */
    private function calculateNilaiDibayar(
        BeritaAcara $beritaAcara,
        Project $project
    ): float {
        $totalTagihan = $this->calculateTotalTagihan($beritaAcara);
        $potonganRetency = $this->calculatePotonganRetency($beritaAcara, $project);

        return $totalTagihan - $potonganRetency;
    }

    /**
     * Save PDF ke storage
     */
    private function savePdf($pdf, BeritaAcara $beritaAcara): string
    {
        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        $fileName = 'BAPPBAST - '.strtoupper($modifiedString).'_FullApprove.pdf';
        $filePath = 'pdf/'.$beritaAcara->id.'/'.$fileName;

        // Save to storage
        Storage::disk('public')->put($filePath, $pdf->output());

        return storage_path('app/public/'.$filePath);
    }

    /**
     * Generate file name
     */
    private function generateFileName(BeritaAcara $beritaAcara, string $documentType): string
    {
        $timestamp = now()->format('YmdHis');
        return "{$documentType}_{$beritaAcara->DocNumber}_{$timestamp}.pdf";
    }

    /**
     * Format currency
     */
    public function formatCurrency(float $value, string $currency = 'IDR'): string
    {
        if ($currency === 'IDR') {
            return 'Rp ' . number_format($value, 0, ',', '.');
        }

        return number_format($value, 2, '.', ',');
    }
}
