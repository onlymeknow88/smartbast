<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectPoResource extends JsonResource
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
            'PONum' => $this->PONum,
            'AgreementNum' => $this->AgreementNum,
            'OrderStatus' => $this->OrderStatus,
            'DateOrdered' => $this->DateOrdered ?? '',
            'DateReceived' => $this->DateReceived ?? '',
            'TotalValue' => $this->TotalValue,
            'CreatedBy' => $this->CreatedBy,
            'UpdatedBy' => $this->UpdatedBy
        ];
    }
}
