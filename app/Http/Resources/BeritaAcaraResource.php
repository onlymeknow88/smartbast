<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeritaAcaraResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'BAType' => $this->BAType,
            'WorkProgressPercent' => $this->WorkProgressPercent,
            'ProgressValue' => $this->ProgressValue,
            'WithDeviasi' => $this->WithDeviasi == '1' ? true : false,
            'KetDeviasi' => $this->KetDeviasi,
            'WithRetency' => $this->project->WithRetency,
            'PercentRetency' => $this->project->PercentRetency,
            'WithPotongDiakhir' => $this->project->WithPotongDiakhir,
            'WithPotongProposional' => $this->project->WithPotongProposional,
            'PotongDiakhir' => $this->project->PotongDiakhir,
            'PotongProposional' => $this->project->PotongProposional,
            'RealisasiSama' => $this->project->RealisasiSama == 'Y' ? true : false,
            'RealisasiTidakSama' => $this->project->RealisasiTidakSama == 'Y' ? true : false,
            'CustomMaxProgress' => $this->project->CustomMaxProgress,
            'DocStatus' => $this->DocStatus,
            'is_progress_pekerjaan' => $this->is_progress_pekerjaan,
            'CreatedBy' => $this->CreatedBy,
            'CreatedAt' => $this->created_at,
            'UpdatedBy' => $this->UpdatedBy,
            'DocNum' => $this->DocNum,
            // Filter BeritaAcara with ApprovalStatus = 'Approved'
            'BeritaAcara' => $this->project->beritaAcara
                ->filter(function ($q) {
                    return $q->beritaAcaraApp !== null && $q->beritaAcaraApp->ApprovalStatus !== 'Draft';
                })
                ->map(function ($beritaAcara) {
                    return [
                        'WorkProgressPercent' => $beritaAcara->WorkProgressPercent ?? 0,
                    ];
                }),
            'PercentRetency' => $this->project->PercentRetency,
            'ProjectValue' => $this->project->ProjectValue,
            'ProjectName' => $this->project->ProjectName,
            'PRNum' => $this->project->PRNum,
            'ProjectType' => $this->project->ProjectType,
            'Currency' => $this->project->Currency,
            'WithGuarantee' => $this->project->WithGuarantee,
            'VendorName' => $this->project->vendor?->VendorName,
            'VendorId' => $this->project->vendor?->VendorNo,
            'PICName' => $this->project->PICName,
            'PICAddress' => $this->project->PICAddress,
            'PICPosition' => $this->project->PICPosition,
            'worksheet_ba' => $this->worksheetBa,
            'project_pos' => $this->project->projectPos,
            'PONum' => $this->worksheetBa->pluck('PONum')
                ->filter()
                ->unique()
                ->implode(', '),
            'attachments' => $this->attachments->filter(function ($attachment) {
                // $docNumFileName = str_replace('/', '', $this->DocNum) . '_AllAttachment.pdf';
                // $beritaAcaraFileName = str_replace('/', '', 'Berita Acara - ' . $this->DocNum . '.pdf');

                return
                    $attachment->NameType !== 'FullApprove' &&
                    $attachment->NameType !== 'AllAttachment';
            })->values()->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'AttchName' => $attachment->AttchName,
                    'UrlPath' => $attachment->UrlPath,
                    'SizeKB' => $attachment->SizeKB,
                    'NameType' => $attachment->NameType
                ];
            }),
            'ContractSign' => $this->project->ContractSign,

            // 'po_id' => $this->po_id,
            // Alias agar kompatibel dengan frontend yang membaca berita_acara_app
            'berita_acara_app' => $this->beritaAcaraApp,
            'ba_apps' => $this->beritaAcaraApp,

            // Sertifikat/dokumen final (FullApprove) — dipisah agar tidak tersaring
            // oleh filter attachments di bawah.
            'certificate' => $this->attachments
                ->firstWhere('NameType', 'FullApprove'),
            'all_attachment' => $this->attachments
                ->firstWhere('NameType', 'AllAttachment'),

            // Summary from berita_acara_summaries table
            'summary' => $this->summary ? [
                'id' => $this->summary->id,
                'berita_acara_id' => $this->summary->berita_acara_id,
                'total_nilai' => (float) ($this->summary->total_nilai ?? 0),
                'nilai_retensi' => (float) ($this->summary->nilai_retensi ?? 0),
                'total_nilai_pekerjaan' => (float) ($this->summary->total_nilai_pekerjaan ?? 0),
                'created_at' => $this->summary->created_at,
                'updated_at' => $this->summary->updated_at,
            ] : null,
            'DpValue' => $this->project->DpValue,
            'PotonganUangMuka' => $this->PotonganUangMuka,
            'PotonganRetensi' => $this->PotonganRetensi,
            'NilaiTagihan' => $this->NilaiTagihan,
            'isAdjusmentActive' => $this->isAdjusmentActive,
            'adjusment' => $this->adjusment,
            'adjusmentMode' => $this->adjusmentMode,
        ];
    }
}
