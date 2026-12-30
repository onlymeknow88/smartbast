<?php

namespace App\Http\Resources;

use App\Models\Project;
use App\Models\WorksheetBa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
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
            'ProjectName' => $this->ProjectName,
            'VendorId' => $this->VendorId,
            'ContractValue' => $this->ContractValue,
            'Abbreviation' => $this->vendor?->Abbreviation,
            'VendorName' => $this->vendor?->VendorName,
            'vendor' => $this->vendor ? [
                'id' => $this->vendor->Id,
                'VendorNo' => $this->vendor->VendorNo,
                'VendorName' => $this->vendor->VendorName,
                'Abbreviation' => $this->vendor->Abbreviation,
                'Email' => $this->vendor->Email,
                'EmailPIC' => $this->vendor->EmailPIC,
            ] : null,
            'EmailPIC' => $this->vendor?->EmailPIC,
            'ProjectValue' => $this->ProjectValue,
            'Company' => $this->Company,
            'DeptId' => $this->DeptId,
            'WithRetency' => $this->WithRetency == '1' ? true : false,
            'WithGuarantee' => $this->WithGuarantee == '1' ? true : false,
            'WithPotongDiakhir' => $this->WithPotongDiakhir == '1' ? true : false,
            'WithPotongProposional' => $this->WithPotongProposional == '1' ? true : false,
            'PotongDiakhir' => $this->PotongDiakhir,
            'PotongProposional' => $this->PotongProposional,
            'RealisasiSama' => $this->RealisasiSama == 'Y' ? true : false,
            'RealisasiTidakSama' => $this->RealisasiTidakSama == 'Y' ? true : false,
            'CustomMaxProgress' => $this->CustomMaxProgress,
            'ContractSign' => $this->ContractSign == '1' ? true : false,
            'ContractName' => $this->ContractName,
            'ContractDateSign' => $this->ContractDateSign,
            'PercentRetency' => $this->PercentRetency,
            'Currency' => $this->Currency,
            'ProjectType' => $this->ProjectType,
            'DpValue' => $this->DpValue,
            'PICName' => $this->PICName,
            'PICPosition' => $this->PICPosition,
            'PICAdrress' => $this->PICAdrress,
            'ExecutionTimeStart' => $this->ExecutionTimeStart,
            'ExecutionTimeEnd' => $this->ExecutionTimeEnd,
            'ValidityPeriodGuaranteeStart' => $this->ValidityPeriodGuaranteeStart,
            'ValidityPeriodGuaranteeEnd' => $this->ValidityPeriodGuaranteeEnd,
            'PRNum' => $this->PRNum,
            'DpValidityPeriodStart' => $this->DpValidityPeriodStart,
            'DpValidityPeriodEnd' => $this->DpValidityPeriodEnd,
            // Alur approval kustom: wajib dikirim agar form Edit bisa
            // menampilkan pilihan tersimpan (sebelumnya selalu Standard).
            'approval_flow_id' => $this->approval_flow_id,
            'project_filter' => $this->project_filter,
            // Approver manual tersimpan per project (prefill modal + setup).
            'custom_manual' => $this->custom_manual,
            'worksheet_projects' => WorksheetProjectResource::collection($this->worksheetProjects),
            'stsDraft' => $this->stsDraft,
            'project_pos' => ProjectPoResource::collection($this->projectPos),
            'bast_first' => $this->bastFirst ? [
                'id' => $this->bastFirst->id,
                'BAType' => $this->bastFirst->BAType,
                'DocNum' => $this->bastFirst->DocNum,
                'ProgressValue' => $this->bastFirst->ProgressValue,
                'WorkProgressPercent' => $this->bastFirst->WorkProgressPercent,
                'summary' => $this->bastFirst->summary ? [
                    'id' => $this->bastFirst->summary->id,
                    'berita_acara_id' => $this->bastFirst->summary->berita_acara_id,
                    'total_nilai' => (float) ($this->bastFirst->summary->total_nilai ?? 0),
                    'nilai_retensi' => (float) ($this->bastFirst->summary->nilai_retensi ?? 0),
                    'total_nilai_pekerjaan' => (float) ($this->bastFirst->summary->total_nilai_pekerjaan ?? 0),
                    'created_at' => $this->bastFirst->summary->created_at,
                    'updated_at' => $this->bastFirst->summary->updated_at,
                ] : null,
            ] : null,
            'worksheet_ba' => $this->worksheetBa ?? [],
            'berita_acara' => BeritaAcaraResource::collection($this->beritaAcara),
            'CreatedBy' => $this->CreatedBy,
            'UpdatedBy' => $this->UpdatedBy,
            'CreatedDate' => $this->created_at,
            'UpdateDate' => $this->updated_at,
        ];
    }
}
