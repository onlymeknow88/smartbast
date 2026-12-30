{{-- Tabel approval untuk alur kustom (PRD-034).
     Sengaja dipisah dari tabel $baAppWfs (isi tabel ba_app_wfs) supaya
     daftar approver alur kustom tidak dicampur dengan alur lama.
     Format 4 kolom selaras dengan alur standar (Approver Level, Approver Name, Date Approval, Status).
     Variabel: $customSteps (baris hasil PdfDataBuilder), opsional $lang = 'id'|'en'. --}}
<table style="width:100%; border-collapse: collapse; margin-top: 6px;" cellpadding="4" cellspacing="0">
    <tr style="background-color: #DFF4FF;">
        <th style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
            Approver Level</th>
        <th style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
            Approver Name</th>
        <th style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
            Date Approval</th>
        <th style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
            Status</th>
    </tr>
    @foreach ($customSteps as $step)
        <tr>
            <td style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:left;color:#000000;border: 1px solid #c1c1c1;">
                @if (! empty($step->LevelLabel))
                    {{ $step->LevelLabel }}
                @else
                    @switch($step->ApprovalLevel)
                        @case('Checker') Reviewer @break
                        @case('Depthead') Department Head @break
                        @case('Divhead') Division Head @break
                        @case('Checker2') Reviewer 2 @break
                        @case('Depthead2') Department Head 2 @break
                        @case('Divhead2') Division Head 2 @break
                        @case('Director') Director @break
                        @default {{ $step->ApprovalLevel }}
                    @endswitch
                @endif
            </td>
            <td style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:left;color:#000000;border: 1px solid #c1c1c1;">
                {{ $step->ApproverName ?? '-' }}</td>
            <td style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:center;color:#000000;border: 1px solid #c1c1c1;">
                {{ $step->ActionDate ? \Illuminate\Support\Carbon::parse($step->ActionDate)->format('d-m-Y') : '-' }}</td>
            <td style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:center;color:#000000;border: 1px solid #c1c1c1;">
                @switch($step->Action)
                    @case('APP')
                        Approved
                    @break

                    @case('REJ')
                        Rejected
                    @break

                    @default
                        Waiting
                @endswitch
            </td>
        </tr>
    @endforeach
</table>
