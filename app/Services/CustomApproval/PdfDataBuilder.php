<?php

namespace App\Services\CustomApproval;

use App\Models\BaAppCustomFlow;
use App\Models\ProjectPO;
use Illuminate\Support\Collection;

/**
 * Menyusun data untuk template PDF final approval.
 *
 * Menghitung ulang nilai (progress, tagihan, retensi, potongan) dengan cara
 * yang sama dengan UpdateWfsController::uploadFile(), karena logic sana inline
 * di controller dan tidak boleh disentuh.
 *
 * Pemisahan daftar approval (req 3):
 *   - $baAppWfs   = baris ba_app_wfs (alur lama) -> KOSONG untuk alur kustom
 *   - $customSteps = baris step alur kustom -> dirender tabel terpisah
 *     (pdf.partials.custom-approval-table) sehingga dua daftar tidak
 *     pernah dicampur dalam satu tabel.
 */
class PdfDataBuilder
{
    public function build(BaAppCustomFlow $flow): array
    {
        $flow->loadMissing('beritaAcara.worksheetBa', 'project.projectPos', 'project.vendor');

        $beritaAcara = $flow->beritaAcara;
        $project = $flow->project;

        if (! $beritaAcara || ! $project) {
            throw new \RuntimeException('Data Berita Acara atau Project tidak lengkap.');
        }

        $baApp = $flow->baApp;
        $steps = $this->approverRows($flow);

        // --- Total nilai dari PO yang dirujuk worksheet ---
        $poNums = $beritaAcara->worksheetBa->pluck('PONum')->filter()->unique()->values();
        $poNumsString = $poNums->isEmpty() ? '-' : $poNums->implode(', ');

        $totalMatchedValue = 0;
        if ($poNums->isNotEmpty()) {
            $totalMatchedValue = ProjectPO::where('project_id', $beritaAcara->project_id)
                ->whereIn('PONum', $poNums)
                ->sum('TotalValue');
        }

        if ($totalMatchedValue == 0) {
            $totalMatchedValue = $project->ProjectValue;
        }

        $totalProgressValue = $beritaAcara->project_id
            ? \App\Models\BeritaAcara::where('project_id', $project->id)->sum('ProgressValue')
            : 0;

        $percentageKumulatif = $totalMatchedValue > 0
            ? ($totalProgressValue / $totalMatchedValue) * 100
            : 0;

        // --- Nilai tagihan & potongan ---
        $currency = $project->Currency ?? 'IDR';
        $rawNilaiTagihan = (float) $beritaAcara->NilaiTagihan;
        $isActiveAdjustment = $beritaAcara->isAdjusmentActive;

        if ($isActiveAdjustment == 1) {
            $formattedIDR = number_format($rawNilaiTagihan, 0, ',', '.');
            $nilaiTagihan = $formattedIDR;

            $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
            $beritaAcara['terbilangNilaiTagihan'] = convertCurrencyToWords($rawNilaiTagihan, $currency);
        } else {
            $rawProgress = (float) $beritaAcara->ProgressValue;
            $formattedIDR = number_format($rawProgress, 0, ',', '.');
            $nilaiTagihan = $formattedIDR;

            $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
            $beritaAcara['terbilangNilaiTagihan'] = convertCurrencyToWords($rawProgress, $currency);
        }

        $nilaiPekerjaan = number_format((float) $totalMatchedValue, 0, ',', '.');
        $project['nilaiPekerjaan'] = $nilaiPekerjaan;
        $project['terbilangNilaPekerjaan'] = convertCurrencyToWords((float) $totalMatchedValue, $currency);

        $TotalPotonganUangMuka = $rawNilaiTagihan * ((float) $beritaAcara->PotonganUangMuka / 100);
        $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
        $beritaAcara['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords($TotalPotonganUangMuka, $currency);

        $TotalPotonganRetensi = 0.0;
        if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {
            $TotalPotonganRetensi = $rawNilaiTagihan * ((float) $beritaAcara->PotonganRetensi / 100);
            $beritaAcara['TotalPotonganRetensi'] = number_format($TotalPotonganRetensi, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganRetensi'] = convertCurrencyToWords($TotalPotonganRetensi, $currency);
        }

        $nilaiTagihan1 = $rawNilaiTagihan - $TotalPotonganUangMuka - $TotalPotonganRetensi;

        $beritaAcara['NilaiTagihan'] = number_format($nilaiTagihan1, 0, ',', '.');
        $beritaAcara['terbilangNilaiTagihan1'] = convertCurrencyToWords($nilaiTagihan1, $currency);

        $rawCurrentInvoice = $isActiveAdjustment == 1 ? (float) $nilaiTagihan1 : $rawNilaiTagihan;
        $invoicePosition = calculateCumulativeInvoicePosition($beritaAcara, (float) $totalMatchedValue, $rawCurrentInvoice, $currency);

        // --- Turunan khusus BAST ---
        if ($beritaAcara->BAType === 'BAST') {
            $retency = $project->WithRetency == 1 ? $project->PercentRetency : 0;
            $rawNilaiWithRetency = ($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100;

            $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
            $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
            $beritaAcara['nilaiTagihanWithRetency'] = number_format($rawNilaiWithRetency, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertCurrencyToWords($rawNilaiWithRetency, $currency);
        }

        // --- Turunan khusus BAPP ---
        if ($beritaAcara->BAType === 'BAPP') {
            $persentase = $totalMatchedValue > 0
                ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
                : 0;
            $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentase, 2, '.', '.');
        }

        return [
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'percentageKumulatif' => $percentageKumulatif,
            'baApps' => $baApp,
            // Alur kustom TIDAK menulis baris ke ba_app_wfs, jadi tabel legacy
            // harus kosong; daftar approver kustom dikirim lewat $customSteps.
            'baAppWfs' => collect(),
            'poNumsString' => $poNumsString,
            'totalMatchedValue' => $totalMatchedValue,
            'invoicePosition' => $invoicePosition,
            'customSteps' => $steps,
            'isCustomApproval' => true,
        ];
    }

    /**
     * Baris approval alur kustom dengan shape yang sama dengan BaAppWf
     * ($item->ApprovalLevel / LevelLabel / ApproverName / ActionDate / Action)
     * sehingga partial & template bisa memakai properti yang sama.
     */
    public function approverRows(BaAppCustomFlow $flow): Collection
    {
        return $flow->steps()
            ->orderBy('sequence')
            ->get()
            ->map(function ($step) {
                return (object) [
                    'id' => $step->id,
                    'Approver' => $step->approver_email,
                    'ApproverName' => $step->approver_name ?: $step->approver_email,
                    // Level code diteruskan apa adanya. Slot custom (Depthead2 /
                    // Divhead2) dirender oleh @default di template sehingga tetap
                    // terbaca berbeda dari slot pertama.
                    'ApprovalLevel' => $step->level_code,
                    'LevelLabel' => $step->level_label,
                    'Action' => $step->action,
                    'ActionDate' => $step->action_at,
                    'Comment' => $step->comment,
                    'sequence' => $step->sequence,
                ];
            })
            ->values();
    }
}
