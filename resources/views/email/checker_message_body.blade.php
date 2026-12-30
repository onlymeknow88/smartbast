@php
use Carbon\Carbon;
$approvalLevelLabel = match($ApprovalLevel) {
    'Checker'  => 'Reviewer',
    'Depthead' => 'Department Head',
    'Divhead'  => 'Division Head',
    'Director' => 'Director',
    default    => $ApprovalLevel,
};
@endphp
<table>
    <tr>
        <td colspan="2">Dear Bapak/Ibu, {{ $approvalLevelLabel }}</td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
    </tr>
    <tr>
        <td>
            We need your approval for BAPP request:
        </td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
    </tr>
    <tr>
        <td>
            <table>
                <tr>
                    <td>Nama Pekerjaan</td>
                    <td>:</td>
                    <td>{{ $namaPekerjaan }}</td>
                </tr>
                <tr>
                    <td>Nilai Pekerjaan</td>
                    <td>:</td>
                    <td>{{ $currencyPrefix ?? 'Rp' }} {{ $nilaiPekerjaan }} ({{ $terbilangNilaPekerjaan }})</td>
                </tr>
                <tr>
                    <td>Nama Vendor</td>
                    <td>:</td>
                    <td>{{ $VendorName }}</td>
                </tr>
                <tr>
                    <td>Progres</td>
                    <td>:</td>
                    <td>{{ $progres }} %</td>
                </tr>
                <tr>
                    <td>Nilai Tagihan</td>
                    <td>:</td>
                    <td>{{ $currencyPrefix ?? 'Rp' }} {{ $nilaiTagihan }} ({{ $terbilangNilaiTagihan }})</td>
                </tr>
                <tr>
                    <td>Contrac Period</td>
                    <td>:</td>
                    <td>{{ $executionStart }} - {{ $executionEnd }}</td>
                </tr>
                <tr>
                    <td>Masa Berlaku Jaminan Uang Muka</td>
                    <td>:</td>
                    <td>{{ $dpValidationStart }} - {{ $dpValidationEnd }} </td>
                </tr>
                <tr>
                    <td>Masa Berlaku Jaminan Pelaksanaan</td>
                    <td>:</td>
                    <td>{{ $validationDateStart }} - {{ $validationDateEnd }} </td>
                </tr>
                <tr>
                    <td>Kumulatif Progres</td>
                    <td>:</td>
                    <td>{{ $kumulatifProgres }} %</td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
    </tr>
    <tr>
        <td>
            Documents have been verified and/or approved:
        </td>
    </tr>
    <tr>
        <td>
            <table style="width:100%" cellpadding="0" cellspacing="0">
                <tr style="background-color:#063D56">
                    <th align="center"
                        style="font-size: 13px; font-weight:bold;color: #ffffff;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">
                        Approval</th>
                    <th align="center"
                        style="font-size: 13px; font-weight:bold;color: #ffffff;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">
                        Status</th>
                    <th align="center"
                        style="font-size: 13px; font-weight:bold;color: #ffffff;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">
                        Tanggal</th>
                    <th align="center"
                        style="font-size: 13px; font-weight:bold;color: #ffffff;height:20px; padding-left:2px; padding-right:2px; border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none; ">
                        Comment</th>
                </tr>
                @foreach ($baAppWfs as $index => $item)
                    @if ($index % 2 == 0)
                        <tr style="background-color:#B4C5CC;height:20px">
                    @else
                        <tr>
                    @endif
                    <td
                        style="font-size: 13px;padding-left: 2px;padding-right: 2px;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;border-left: 1px solid #c1c1c1; ">
                        @switch($item->ApprovalLevel)
                            @case('Checker')
                                Reviewer
                            @break

                            @case('Depthead')
                                Department Head
                            @break

                            @case('Divhead')
                                Division Head
                            @break

                            @case('Director')
                                Director
                            @break

                            @default
                        @endswitch
                    </td>
                    <td
                        style="font-size: 13px;padding-left: 2px;padding-right: 2px;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;text-align: center;">
                        @switch($item->Action)
                            @case('APP')
                                Approved
                            @break

                            @case('REJ')
                                Rejected
                            @break

                            @case('ONP')
                                On Progress
                            @break

                            @default
                                Pending
                        @endswitch
                    </td>
                    <td
                        style="font-size: 13px;padding-left: 2px;padding-right: 2px;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;text-align: center;">
                        {{ $item->ActionDate != null ? Carbon::parse($item->ActionDate)->format('d-m-Y') : '-' }}
                    </td>
                    <td
                        style="font-size: 13px;padding-left: 2px;padding-right: 2px;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;text-align: center;">
                        {{ $item->Comment ?? '-' }}
                    </td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>
