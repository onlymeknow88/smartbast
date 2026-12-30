@php
    $orchart = GetOrchart($project);
    $isIDRUSD = $project->Currency === 'IDRUSD';
    $retency  = ($beritaAcara->BAType == 'BAST' && $project->WithRetency == 1) ? $project->PercentRetency : 0;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>BAST - English</title>
    <style>
        [size="A4"] { width: 21cm; height: 29.7cm; position: relative; }
        @media print {
            body, [size="A4"] { background: white; margin: 0; box-shadow: 0; width: 21cm; height: 29.7cm; }
            @page { size: A4; margin: 0; }
        }
    </style>
</head>
<body size="A4">
<div style="width: 700px; z-index: 10; padding: 40px 40px 20px 40px;">
    <img style="width: 500px; position:absolute; opacity: 0.1; z-index:0; top:30%; left:12%"
        src="{{ public_path('images/Demo Geo Logo - Full Color.png') }}">

    {{-- Title --}}
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="font-weight: bold; font-family: Arial; font-size: 13px; text-align: center; text-decoration: underline;">
                BERITA ACARA SERAH TERIMA
            </td>
        </tr>
        <tr>
            <td style="font-weight: bold; font-family: Arial; font-size: 13px; text-align: center; text-decoration: underline;">
                WORK: {{ strtoupper($project->ProjectName) }}
            </td>
        </tr>
        <tr>
            <td style="font-weight: bold; font-family: Arial; font-size: 13px; text-align: center; text-decoration: underline;">
                ("BAST")
            </td>
        </tr>
    </table>

    {{-- Opening --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
        <tr>
            <td style="font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                On this day, <span style="font-weight: bold;">{{ format_date_english($beritaAcara->DocDate ?? now()) }}</span>, the undersigned:
            </td>
        </tr>
    </table>

    {{-- First Party --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
        <tr>
            <td style="width: 20px; font-family: Arial; font-size: 12px; vertical-align: top;">1.</td>
            <td style="font-family: Arial; font-size: 12px; vertical-align: top;">
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0; width: 120px; font-size: 12px; font-family: Arial;">Name</td>
                        <td style="vertical-align: top; padding: 2px 0; width: 10px; font-size: 12px; font-family: Arial;">:</td>
                        <td style="vertical-align: top; padding: 2px 0; font-size: 12px; font-family: Arial; font-weight: 700;">{{ $orchart['Name'] }}</td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0; width: 120px; font-size: 12px; font-family: Arial;">Position</td>
                        <td style="vertical-align: top; padding: 2px 0; width: 10px; font-size: 12px; font-family: Arial;">:</td>
                        <td style="vertical-align: top; padding: 2px 0; font-size: 12px; font-family: Arial; font-weight: 700;">{{ $orchart['Position'] }}</td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0; width: 120px; font-size: 12px; font-family: Arial;">Address</td>
                        <td style="vertical-align: top; padding: 2px 0; width: 10px; font-size: 12px; font-family: Arial;">:</td>
                        <td style="vertical-align: top; padding: 2px 0; font-size: 12px; font-family: Arial; font-weight: 700;">Cyber 2 Tower, 34th Floor, Jl. Rasuna Said Blok X-5 No. 13, Kelurahan Kuningan Timur, Kecamatan Setiabudi, South Jakarta Administrative City, Special Capital Region of Jakarta</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding-top: 6px; font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                            acting for and on behalf of <span style="font-weight: bold;">{{ getCompany($project->Company) ?? $project->Company }}</span>,
                            a limited liability company duly organized and existing under the laws of the Republic of Indonesia,
                            hereinafter referred to as the <span style="font-weight: bold;">"First Party"</span>; and
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Second Party --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 8px;">
        <tr>
            <td style="width: 20px; font-family: Arial; font-size: 12px; vertical-align: top;">2.</td>
            <td style="font-family: Arial; font-size: 12px; vertical-align: top;">
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0; width: 120px; font-size: 12px; font-family: Arial;">Name</td>
                        <td style="vertical-align: top; padding: 2px 0; width: 10px; font-size: 12px; font-family: Arial;">:</td>
                        <td style="vertical-align: top; padding: 2px 0; font-size: 12px; font-family: Arial; font-weight: 700;">{{ $project->PICName }}</td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0; width: 120px; font-size: 12px; font-family: Arial;">Position</td>
                        <td style="vertical-align: top; padding: 2px 0; width: 10px; font-size: 12px; font-family: Arial;">:</td>
                        <td style="vertical-align: top; padding: 2px 0; font-size: 12px; font-family: Arial; font-weight: 700;">{{ $project->PICPosition }}</td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0; width: 120px; font-size: 12px; font-family: Arial;">Address</td>
                        <td style="vertical-align: top; padding: 2px 0; width: 10px; font-size: 12px; font-family: Arial;">:</td>
                        <td style="vertical-align: top; padding: 2px 0; font-size: 12px; font-family: Arial; font-weight: 700;">{{ $project->PICAddress }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding-top: 6px; font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                            acting for and on behalf of <span style="font-weight: bold;">{{ $project->vendor->VendorName }}</span>,
                            hereinafter referred to as the <span style="font-weight: bold;">"Second Party"</span>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Parties paragraph (without contract reference) --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
        <tr>
            <td style="font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                The <span style="font-weight: bold;">First Party</span> and the <span style="font-weight: bold;">Second Party</span>
                are hereinafter jointly referred to as the <span style="font-weight: bold;">"Parties"</span>, and each individually
                as a <span style="font-weight: bold;">"Party"</span>. The Parties hereby mutually declare and agree as follows:
            </td>
        </tr>
    </table>

    {{-- Work Details --}}
    <table style="border-collapse: collapse; margin-top: 10px;">
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">Name of Work</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; vertical-align: top;">{{ $project->ProjectName }}</td>
        </tr>
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">Purchase Order ("PO") No.</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; vertical-align: top;">{{ $poNumsString }}</td>
        </tr>
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">Overall Progress of Work*</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; vertical-align: top;">
                {{ number_format($beritaAcara->WorkProgressPercent, 2) }}% of the Work completed/end of the maintenance (defects liability) period
            </td>
        </tr>
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">Remarks</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px; vertical-align: top;">
                The Work has been duly and properly performed by the Second Party in accordance with the terms and conditions of
                the underlying Agreement and the instructions and requests of the First Party; the First Party has inspected
                and hereby accepts the results of the Work performed by the Second Party.
            </td>
        </tr>
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">PO Value</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; vertical-align: top;">
                @if($isIDRUSD)
                    IDR {{ $project->nilaiPekerjaan }} ({{ $project->terbilangNilaPekerjaan }})
                @else
                    USD {{ $project->nilaiPekerjaan ?? number_format($project->ProjectValue, 2, '.', ',') }}
                    ({{ $project->terbilangNilaPekerjaan ?? convertUSDToWords($project->ProjectValue) }})
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">Current Period Actual Value</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; vertical-align: top;">
                @if($isIDRUSD)
                    IDR {{ $beritaAcara->nilaiTagihan }} ({{ $beritaAcara->terbilangNilaiTagihan }})
                @else
                    USD {{ $beritaAcara->nilaiTagihan ?? number_format($beritaAcara->ProgressValue, 2, '.', ',') }}
                    ({{ $beritaAcara->terbilangNilaiTagihan ?? convertUSDToWords($beritaAcara->ProgressValue) }})
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">Current Period Actual Value (%)</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; vertical-align: top;">
                {{ number_format($beritaAcara->WorkProgressPercentWithRetency ?? $beritaAcara->WorkProgressPercent, 2) }}%
            </td>
        </tr>
        @if($project->WithRetency == 1 && $retency > 0)
        <tr>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 210px; vertical-align: top;">
                Retention Value ({{ number_format($retency, 2) }}%)**
            </td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">:</td>
            <td style="padding: 2px 0; font-family: Arial; font-size: 12px; vertical-align: top;">
                @if($isIDRUSD)
                    IDR {{ $beritaAcara->nilaiTagihanWithRetency ?? $beritaAcara->nilaiTagihan }}
                    ({{ $beritaAcara->terbilangNilaiTagihanWithRetency ?? $beritaAcara->terbilangNilaiTagihan }})
                @else
                    USD {{ $beritaAcara->nilaiTagihanWithRetency ?? number_format(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100, 2, '.', ',') }}
                    ({{ $beritaAcara->terbilangNilaiTagihanWithRetency ?? convertUSDToWords(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100) }})
                @endif
            </td>
        </tr>
        @endif
    </table>

    @include('pdf.partials.cumulative_invoice_position')

    {{-- Closing --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
        <tr>
            <td style="font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                IN WITNESS WHEREOF, this BAST has been made and duly executed by the Parties in good faith,
                to be relied upon and used for all lawful and applicable purposes.
            </td>
        </tr>
    </table>

    {{-- Signature --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <table style="border-collapse: collapse;">
                    <tr><td style="font-weight: bold; font-family: Arial; font-size: 12px; padding-bottom: 60px;">{{ getCompany($project->Company) ?? $project->Company }}</td></tr>
                    <tr>
                        <td>
                            <table>
                                <tr>
                                    <td style="width: 60px; font-family: Arial; font-size: 12px;">Name</td>
                                    <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                    <td style="font-family: Arial; font-size: 12px; font-weight: 700; border-bottom: 1px dotted #000;">{{ $orchart['Name'] }}</td>
                                </tr>
                                <tr>
                                    <td style="width: 60px; font-family: Arial; font-size: 12px;">Position</td>
                                    <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                    <td style="font-family: Arial; font-size: 12px; font-weight: 700; border-bottom: 1px dotted #000;">{{ $orchart['Position'] }} ***</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <table style="border-collapse: collapse;">
                    <tr><td style="font-weight: bold; font-family: Arial; font-size: 12px; padding-bottom: 60px;">{!! filled($project->vendor?->VendorName) ? e($project->vendor->VendorName) : '&nbsp;' !!}</td></tr>
                    <tr>
                        <td>
                            <table>
                                <tr>
                                    <td style="width: 60px; font-family: Arial; font-size: 12px;">Name</td>
                                    <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                    <td style="font-family: Arial; font-size: 12px; font-weight: 700; border-bottom: 1px dotted #000;">{{ $project->PICName }}</td>
                                </tr>
                                <tr>
                                    <td style="width: 60px; font-family: Arial; font-size: 12px;">Position</td>
                                    <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                    <td style="font-family: Arial; font-size: 12px; font-weight: 700; border-bottom: 1px dotted #000;">{{ $project->PICPosition }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Footnotes --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
        <tr>
            <td style="font-size: 11px; font-family: Arial; line-height: 15px; text-align: justify;">
                * (i) Delete whichever is not applicable; and (ii) where a Maintenance Period applies, BAST I and BAST II shall each be executed accordingly.<br>
                @if($project->WithRetency == 1)
                ** In BAST II, this figure (a) constitutes the Retention Value where the Maintenance Period is secured by way of a Retention, or (b) This provision is not relevant where the Maintenance Period is secured by way of a Maintenance Guarantee/Bond.<br>
                @endif
                *** Execution of signature hereto shall be subject to and in accordance with the prevailing Delegation of Authority ("DoA") matrix.
            </td>
        </tr>
    </table>

    {{-- Approval Table --}}
    <table style="width: 100%; border-collapse: collapse; margin-top: 16px;" cellpadding="4" cellspacing="0">
        <tr style="background-color: #063D56;">
            <th style="font-size: 12px; font-weight: bold; color: #fff; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">Approver Level</th>
            <th style="font-size: 12px; font-weight: bold; color: #fff; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">Approver Name</th>
            <th style="font-size: 12px; font-weight: bold; color: #fff; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">Date Approval</th>
            <th style="font-size: 12px; font-weight: bold; color: #fff; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">Status</th>
        </tr>
        @foreach ($baAppWfs as $index => $wf)
        <tr style="{{ $index % 2 == 0 ? 'background-color:#B4C5CC;' : '' }}">
            <td style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px;">
                @switch($wf->ApprovalLevel)
                    @case('Checker') Reviewer @break
                    @case('Depthead') Department Head @break
                    @case('Divhead') Division Head @break
                    @case('Director') Director @break
                    @default {{ $wf->ApprovalLevel }}
                @endswitch
            </td>
            <td style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px;">{{ $wf->ApproverName ?? '-' }}</td>
            <td style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px; text-align: center;">
                {{ $wf->ActionDate ? \Carbon\Carbon::parse($wf->ActionDate)->format('d-m-Y') : '-' }}
            </td>
            <td style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px; text-align: center;">
                @switch($wf->Action)
                    @case('APP') Approved @break
                    @case('REJ') Rejected @break
                    @case('ONP') On Progress @break
                    @default Waiting
                @endswitch
            </td>
        </tr>
        @endforeach
    </table>

</div>
</body>
</html>
