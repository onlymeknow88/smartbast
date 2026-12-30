<?php

namespace App\Http\Resources;

use App\Models\WorksheetBa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorksheetProjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasWorksheetBa = WorksheetBa::where('worksheet_project_id', $this->id)->exists();

        return [
            'id' => $this->id,
            'Group' => $this->Group,
            'CostComponent' => $this->CostComponent,
            'Unit' => $this->Unit,
            'UnitPriceRP' => $this->UnitPriceRP,
            'Target' => $this->Target,
            'Invoice' => $this->Invoice,
            'Realisation' => $this->Realisation,
            'project_id' => $this->project_id,
            'hasWorksheetBa' => $hasWorksheetBa
        ];
    }
}
