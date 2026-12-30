<?php

namespace Modules\ProjectVendor\Services;

use App\Models\BaApp;
use App\Models\BeritaAcara;
use App\Models\Project;
use App\Models\ProjectPO;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DocumentDraftService
{
    public function renderDraftPdf(BeritaAcara $beritaAcara, Project $project): string
    {
        $project->loadMissing('vendor', 'projectPos');
        $beritaAcara->loadMissing('worksheetBa');

        $documentType = $beritaAcara->BAType === 'BAST' ? 'bast' : 'bapp';
        $viewSuffix = isEnglishProject($project) ? "{$documentType}_en" : $documentType;
        $viewPath = $project->ContractSign == 1
            ? "pdf.withcontract.{$viewSuffix}"
            : "pdf.withoutcontract.{$viewSuffix}";

        $certificateUrl = rtrim(config('app.url'), '/') . '/check-bast/' . $beritaAcara->id . '/' . $project->key_protect;
        $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

        $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
        $totalProgressValue = (float) BeritaAcara::where('project_id', $project->id)->sum('ProgressValue');
        $projectValue = (float) ($project->ProjectValue ?? 0);
        $percentageKumulatif = $projectValue > 0 ? ($totalProgressValue / $projectValue) * 100 : 0;

        $worksheetBa = $beritaAcara->worksheetBa ?? collect();
        $poNums = $worksheetBa->pluck('PONum')->filter()->unique()->values();
        $poNumsString = $poNums->isEmpty() ? '-' : $poNums->implode(', ');

        $totalMatchedValue = 0.0;
        if ($poNums->isNotEmpty()) {
            $totalMatchedValue = (float) ProjectPO::where('project_id', $beritaAcara->project_id)
                ->whereIn('PONum', $poNums->all())
                ->sum('TotalValue');
        }
        if ($totalMatchedValue == 0.0) {
            $totalMatchedValue = $projectValue;
        }

        $currency = $project->Currency ?? 'IDR';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawNilaiTagihan = (float) $beritaAcara->NilaiTagihan;

        $project['nilaiPekerjaan'] = number_format($totalMatchedValue, 0, ',', '.');
        $project['terbilangNilaPekerjaan'] = convertCurrencyToWords($totalMatchedValue, $currency);

        $totalPotonganUangMuka = $rawNilaiTagihan * ((float) $beritaAcara->PotonganUangMuka / 100);
        $beritaAcara['TotalPotonganUangMuka'] = number_format($totalPotonganUangMuka, 0, ',', '.');
        $beritaAcara['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords($totalPotonganUangMuka, $currency);

        $totalPotonganRetensi = 0.0;
        if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {
            $totalPotonganRetensi = $rawNilaiTagihan * ((float) $beritaAcara->PotonganRetensi / 100);
            $beritaAcara['TotalPotonganRetensi'] = number_format($totalPotonganRetensi, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganRetensi'] = convertCurrencyToWords($totalPotonganRetensi, $currency);
        }

        if ($beritaAcara->isAdjusmentActive == 1) {
            $baNilaiTagihan = 0.0;
            if ($beritaAcara->adjusment) {
                $baNilaiTagihan = $beritaAcara->adjusmentMode == 'plus'
                    ? $rawNilaiTagihan + (float) $beritaAcara->adjusment
                    : $rawNilaiTagihan - (float) $beritaAcara->adjusment;
            }
            $nilaiTagihan1 = $beritaAcara->adjusment
                ? $baNilaiTagihan
                : $rawNilaiTagihan - $totalPotonganUangMuka - $totalPotonganRetensi;

            $beritaAcara['nilaiTagihan'] = number_format($baNilaiTagihan, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan'] = convertCurrencyToWords($baNilaiTagihan, $currency);
            $beritaAcara['NilaiTagihan'] = number_format($nilaiTagihan1, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan1'] = convertCurrencyToWords($nilaiTagihan1, $currency);
            $rawCurrentInvoice = $nilaiTagihan1;
        } else {
            $beritaAcara['nilaiTagihan'] = number_format($rawProgressValue, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan'] = convertCurrencyToWords($rawProgressValue, $currency);
            $beritaAcara['NilaiTagihan'] = number_format($rawNilaiTagihan, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan1'] = convertCurrencyToWords($rawNilaiTagihan, $currency);
            $rawCurrentInvoice = $rawNilaiTagihan;
        }

        if ($beritaAcara->BAType === 'BAST') {
            $retency = $project->WithRetency == 1 ? (float) $project->PercentRetency : 0.0;
            $rawNilaiWithRetency = ($projectValue * ((float) $beritaAcara->WorkProgressPercent - $retency)) / 100;
            $beritaAcara['WorkProgressPercentWithRetency'] = (float) $beritaAcara->WorkProgressPercent - $retency;
            $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
            $beritaAcara['nilaiTagihanWithRetency'] = number_format($rawNilaiWithRetency, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertCurrencyToWords($rawNilaiWithRetency, $currency);
        } elseif ($beritaAcara->BAType === 'BAPP') {
            $persentaseNilaiPeriodik = $totalMatchedValue > 0
                ? ($rawProgressValue / $totalMatchedValue) * 100
                : 0;
            $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');
            $project['TotalValuePO'] = number_format($totalMatchedValue, 0, ',', '.');
            $project['terbilangTotalValuePO'] = convertCurrencyToWords($totalMatchedValue, $currency);
        }

        $invoicePosition = calculateCumulativeInvoicePosition($beritaAcara, $totalMatchedValue, $rawCurrentInvoice, $currency);

        return Pdf::loadView($viewPath, [
            'certificateUrl' => $certificateUrl,
            'qrcode64' => $qrcode64,
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'percentageKumulatif' => $percentageKumulatif,
            'baApps' => $baApps,
            'baAppWfs' => collect(),
            'customSteps' => collect(),
            'poNumsString' => $poNumsString,
            'invoicePosition' => $invoicePosition,
            'isDraft' => true,
        ])
            ->setPaper('a4', 'portrait')
            ->output();
    }

    public function draftFileName(BeritaAcara $beritaAcara): string
    {
        $type = strtoupper($beritaAcara->BAType ?: 'BA');
        $docNum = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($beritaAcara->DocNum ?: $beritaAcara->id));

        return "DRAFT_{$type}_{$docNum}.pdf";
    }
}
