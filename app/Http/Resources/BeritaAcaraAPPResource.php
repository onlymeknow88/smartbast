<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeritaAcaraAPPResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        // $approvalLevelDescription = '';
        // switch ($this->HasApprovalLevel) {
        //     case 'Checker':
        //         $approvalLevelDescription = 'Checker';
        //         break;
        //     case 'Depthead':
        //         $approvalLevelDescription = 'Department Head';
        //         break;
        //     case 'Divhead':
        //         $approvalLevelDescription = 'Division Head';
        //         break;
        //     case 'Director':
        //         $approvalLevelDescription = 'Director';
        //         break;
        //     default:
        //         $approvalLevelDescription = '';
        //         break;
        // }

        return [
            'id' => $this->id,
            'project_id' => $this->id,
            'DocNum' => $this->DocNum,
            'ApprovalName' => $this->ApprovalName,
            'AttachmentPath' => $this->AttachmentPath,
            'AttachmentName' => $this->AttachmentName,
            'Approvers' => $this->Approvers,
            'UrlCallBack' => $this->UrlCallBack,
            'ApprovalStatus' => $this->ApprovalStatus,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'berita_acara_id' => $this->berita_acara_id,
            // 'HasApprovalLevel' => $approvalLevelDescription,
            'ba_app_wfs' => $this->baAppWfs
        ];
    }
}
