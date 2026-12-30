@php
    $orchart = GetOrchart($project);
    $positionLabel = match ($orchart['Position'] ?? '-') {
        'DeptHead' => 'Department Head',
        'DivHead' => 'Division Head',
        'Director' => 'Director',
        default => $orchart['Position'] ?? '-',
    };
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>BAPP - English</title>
    <style>
        [size="A4"] {
            width: 21cm;
            height: 29.7cm;
            position: relative;
        }

        @media print {
            body,
            [size="A4"] {
                background: white;
                margin: 0;
                box-shadow: 0;
                width: 21cm;
                height: 29.7cm;
            }

            @page {
                size: A4;
                margin: 0;
            }
        }
    </style>
</head>

<body size="A4">
    <div style="position: fixed; top: 35%; left: 18%; width: 380px; opacity: 0.05; z-index: -1000;">
        <img style="width: 380px;" src="{{ public_path('images/Demo Geo Logo - Full Color.png') }}">
    </div>
    <div style="width: 700px; z-index: 10;">
        <div style="padding: 40px 50px 30px 50px;">

            {{-- Title --}}
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td
                        style="padding-top: 10px; font-weight: bold; font-family: Arial; font-size: 13px; text-align: center; text-decoration: underline;">
                        BERITA ACARA PRESTASI PEKERJAAN
                    </td>
                </tr>
                <tr>
                    <td
                        style="font-weight: bold; font-family: Arial; font-size: 11px; text-align: center; text-decoration: underline;">
                        (MINUTES OF WORK PERFORMANCE)
                    </td>
                </tr>
                <tr>
                    <td
                        style="font-weight: bold; font-family: Arial; font-size: 13px; text-align: center; text-decoration: underline;">
                        WORK: {{ strtoupper($project->ProjectName) }}
                    </td>
                </tr>
                <tr>
                    <td
                        style="font-weight: bold; font-family: Arial; font-size: 13px; text-align: center; text-decoration: underline;">
                        {{ $beritaAcara->BAType ?? 'BAPP' }}
                    </td>
                </tr>
            </table>

            {{-- Opening paragraph --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
                <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                        On this day, <span
                            style="font-weight: bold;">{{ format_date_english($beritaAcara->DocDate ?? ($baApps->updated_at ?? now())) }}</span>,
                        the undersigned:
                    </td>
                </tr>
            </table>

            {{-- First Party --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
                <tr style="vertical-align: top;">
                    <td style="width: 20px; font-family: Arial; font-size: 12px; padding-top: 2px;">1.</td>
                    <td>
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 120px; font-size: 12px; font-family: Arial;">
                                    Name
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 10px; font-size: 12px; font-family: Arial;">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; font-size: 12px; font-family: Arial; font-weight: 700;">
                                    {{ $orchart['Name'] }}
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 120px; font-size: 12px; font-family: Arial;">
                                    Title
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 10px; font-size: 12px; font-family: Arial;">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; font-size: 12px; font-family: Arial; font-weight: 700;">
                                    @switch($orchart['Position'])
                                        @case('DeptHead')
                                            Department Head
                                        @break

                                        @case('DivHead')
                                            Division Head
                                        @break

                                        @case('Director')
                                            Director
                                        @break

                                        @default
                                            {{ $orchart['Position'] }}
                                    @endswitch
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="vertical-align: top; padding-top:2px; padding-bottom:2px; width: 120px; font-size: 12px; font-family: Arial;">
                                    Address
                                </td>
                                <td
                                    style="vertical-align: top; padding-top:2px; padding-bottom:2px; width: 10px; font-size: 12px; font-family: Arial;">
                                    :
                                </td>
                                <td
                                    style="vertical-align: top; padding-top:2px; padding-bottom:2px; font-size: 12px; font-family: Arial; font-weight: 700;">
                                    Cyber 2 Tower 34th Floor, Jl. Rasuna Said Blok X-5 No.13, Kel. Kuningan Timur, Kec.
                                    Setiabudi, South Jakarta, DKI Jakarta
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3"
                                    style="padding-top: 6px; font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                                    Acting in his/her capacity as <span
                                        style="font-weight: bold;">{{ $positionLabel }}</span> of <span
                                        style="font-weight: bold;">{{ getCompany($project->Company) ?? $project->Company }}</span>
                                    pursuant to the prevailing Standard Operating Procedure (SOP) applicable at <span
                                        style="font-weight: bold;">{{ getCompany($project->Company) ?? $project->Company }}</span>,
                                    hereinafter referred to as the <span style="font-weight: bold;">“First
                                        Party”</span>; and
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            {{-- Second Party --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 8px;">
                <tr style="vertical-align: top;">
                    <td style="width: 20px; font-family: Arial; font-size: 12px; padding-top: 2px;">2.</td>
                    <td>
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 120px; font-size: 12px; font-family: Arial;">
                                    Name
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 10px; font-size: 12px; font-family: Arial;">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; font-size: 12px; font-family: Arial; font-weight: 700;">
                                    {{ $project->PICName }}
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 120px; font-size: 12px; font-family: Arial;">
                                    Title
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; width: 10px; font-size: 12px; font-family: Arial;">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px; padding-bottom:2px; font-size: 12px; font-family: Arial; font-weight: 700;">
                                    {{ $project->PICPosition }}
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="vertical-align: top; padding-top:2px; padding-bottom:2px; width: 120px; font-size: 12px; font-family: Arial;">
                                    Address
                                </td>
                                <td
                                    style="vertical-align: top; padding-top:2px; padding-bottom:2px; width: 10px; font-size: 12px; font-family: Arial;">
                                    :
                                </td>
                                <td
                                    style="vertical-align: top; padding-top:2px; padding-bottom:2px; font-size: 12px; font-family: Arial; font-weight: 700;">
                                    {{ $project->PICAddress }}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3"
                                    style="padding-top: 6px; font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                                    Acting in his/her capacity as <span
                                        style="font-weight: bold;">{{ $project->PICPosition }}</span> of <span
                                        style="font-weight: bold;">{{ $project->vendor?->VendorName ?? '-' }}</span> pursuant to
                                    the provisions that are applicable at <span
                                        style="font-weight: bold;">{{ $project->vendor?->VendorName ?? '-' }}</span>,
                                    hereinafter referred to as the <span style="font-weight: bold;">“Second
                                        Party”</span>,
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            {{-- Parties Agreement Intro --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
                <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                        The <span style="font-weight: bold;">First Party</span> and the <span
                            style="font-weight: bold;">Second Party</span> are hereinafter collectively referred to as
                        the <span style="font-weight: bold;">“PARTIES”</span>, and jointly agree that:
                    </td>
                </tr>
            </table>

            {{-- Work Details Table --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 6px;">
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        Work Name
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        {{ $project->ProjectName }}
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        PO Number
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        {{ $poNumsString }}
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        Basis of Progress Calculation
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        Milestone / physical progress as set out in the Agreement; progress report attached
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        Total Work Progress
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        {{ number_format($beritaAcara->WorkProgressPercent, 2) }}% has been completed and
                        provisionally accepted by the First Party
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        Remarks
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px; vertical-align: top;">
                        The Work has been carried out by the Second Party in accordance with the specifications, the
                        provisions of the Agreement and the directions by the First Party, based on the inspection as of
                        the date of these Minutes. Accordingly, the First Party has inspected and accepted the results
                        of the Work on an interim basis as set out in Additional Provision 1 below.
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        PO Value
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        {{ formatCurrency($project->nilaiPekerjaan ?? $totalMatchedValue, $project->Currency) }}
                        @if (!empty($project->terbilangNilaPekerjaan))
                            (<span style="font-weight: bold;">{{ $project->terbilangNilaPekerjaan }}</span>)
                        @endif
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        Actual Periodic Value
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        {{ formatCurrency($beritaAcara->nilaiTagihan ?? $beritaAcara->ProgressValue, $project->Currency) }}
                        @if (!empty($beritaAcara->terbilangNilaiTagihan))
                            (<span style="font-weight: bold;">{{ $beritaAcara->terbilangNilaiTagihan }}</span>)
                        @endif
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        Actual Periodic Value Percentage
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        {{ $beritaAcara->persentaseNilaiPeriodik ?? number_format($beritaAcara->WorkProgressPercent, 2) }}%
                    </td>
                </tr>

                {{-- Potongan Uang Muka bila ada --}}
                @if (!empty($project->DpValue) && $project->DpValue != 0 && floatval($beritaAcara->PotonganUangMuka ?? 0) != 0)
                    <tr>
                        <td
                            style="font-family: Arial; font-size: 12px; width: 200px; vertical-align: top; padding-top:2px; padding-bottom:2px;">
                            Advance Payment Deduction (<span style="font-weight: bold;">{{ is_numeric($beritaAcara->PotonganUangMuka)
                                    ? (fmod($beritaAcara->PotonganUangMuka, 1) == 0
                                            ? number_format($beritaAcara->PotonganUangMuka, 0)
                                            : number_format($beritaAcara->PotonganUangMuka, 2)) . '%'
                                    : '' }}</span>)
                        </td>
                        <td
                            style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                            :
                        </td>
                        <td
                            style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                            {{ formatCurrency($beritaAcara->TotalPotonganUangMuka, $project->Currency) }}
                            @if (!empty($beritaAcara->terbilangTotalPotonganUangMuka))
                                (<span
                                    style="font-weight: bold;">{{ $beritaAcara->terbilangTotalPotonganUangMuka }}</span>)
                            @endif
                        </td>
                    </tr>
                @endif

                {{-- Potongan Retensi bila ada --}}
                @if ($project->WithRetency == 1 && floatval($beritaAcara->PotonganRetensi ?? 0) != 0)
                    <tr>
                        <td
                            style="font-family: Arial; font-size: 12px; width: 200px; vertical-align: top; padding-top:2px; padding-bottom:2px;">
                            Retention Deduction (<span style="font-weight: bold;">{{ is_numeric($beritaAcara->PotonganRetensi)
                                    ? (fmod($beritaAcara->PotonganRetensi, 1) == 0
                                            ? number_format($beritaAcara->PotonganRetensi, 0)
                                            : number_format($beritaAcara->PotonganRetensi, 2)) . '%'
                                    : '' }}</span>)
                        </td>
                        <td
                            style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                            :
                        </td>
                        <td
                            style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                            {{ formatCurrency($beritaAcara->TotalPotonganRetensi, $project->Currency) }}
                            @if (!empty($beritaAcara->terbilangTotalPotonganRetensi))
                                (<span
                                    style="font-weight: bold;">{{ $beritaAcara->terbilangTotalPotonganRetensi }}</span>)
                            @endif
                        </td>
                    </tr>
                @endif

                <tr>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 200px; vertical-align: top;">
                        Invoice Amount
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; width: 10px; vertical-align: top;">
                        :
                    </td>
                    <td
                        style="padding-top:2px; padding-bottom:2px; font-family: Arial; font-size: 12px; vertical-align: top;">
                        {{ formatCurrency($beritaAcara->NilaiTagihan, $project->Currency) }}
                        @if (!empty($beritaAcara->terbilangNilaiTagihan1))
                            (<span style="font-weight: bold;">{{ $beritaAcara->terbilangNilaiTagihan1 }}</span>)
                        @endif
                        – being a maximum amount, before deduction of retention and other deductions under Additional
                        Provision 4 below.
                    </td>
                </tr>
            </table>

            {{-- Cumulative Invoice Position Table --}}
            @include('pdf.partials.cumulative_invoice_position')

            {{-- ADDITIONAL PROVISIONS (Points 1 to 8) --}}
            <table style="width: 100%; border-collapse: collapse; page-break-before: always;">
                <tr>
                    <td style="padding-top: 45px; padding-bottom: 4px;">
                        <span style="font-family: Arial; font-size: 12px; font-weight: bold;">
                            ADDITIONAL PROVISIONS
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>
                        <ol
                            style="font-family: Arial; font-size: 11px; line-height: 15px; text-align: justify; margin: 0; padding-left: 18px;">
                            <li style="margin-bottom: 4px;">
                                <strong>Interim Acceptance.</strong> The acceptance of the results of the Work in these
                                Minutes is interim, for periodic invoicing purposes only, and does not constitute final
                                acceptance or a waiver of the First Party’s rights in respect of any defect or
                                deficiency in the Work discovered later.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Basis of Progress and Annexes.</strong> Work progress is calculated on the basis
                                stated in the table above and in accordance with the provisions agreed in the Agreement.
                                The progress report and supporting evidence are attached and form an integral part of
                                these Minutes.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Cumulative Position.</strong> The total cumulative invoices shown in the table
                                above do not exceed the Work progress accepted and do not exceed the PO Value. The
                                Second Party confirms that there are no other undisclosed invoices for this period.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Invoice Verification, Retention and Deductions.</strong> The Invoice Amount is a
                                maximum amount and may be adjusted after deduction of retention, advance payment, delay
                                damages and/or other deductions under the Agreement. Payment shall be made after the
                                First Party receives a complete and valid invoice, tax invoice and supporting documents.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Remaining Work.</strong> The Second Party shall complete the remaining Work in
                                accordance with the schedule, scope and standards in the Agreement. These Minutes do not
                                change the schedule or scope of the Work.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Audit and Correction Rights.</strong> The First Party may verify or audit the
                                progress and invoices. If any overpayment or calculation error is found, the Second
                                Party shall refund or offset the excess.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Authority.</strong> The Second Party warrants that its signatory is authorized
                                to act for and on behalf of the Second Party.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Miscellaneous.</strong> In the event of any conflict between these Minutes and
                                the Agreement, the Agreement shall prevail. The confidentiality, compliance
                                (anti-bribery and anti-corruption), and dispute resolution provisions of the Agreement
                                apply to these Minutes.
                            </li>
                        </ol>
                    </td>
                </tr>
            </table>

            {{-- Closing paragraph --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px;">
                <tr>
                    <td style="font-family: Arial; font-size: 12px; text-align: justify; line-height: 16px;">
                        These Minutes have been duly prepared and signed by the <span style="font-weight: bold;">PARTIES</span> for use as appropriate.
                    </td>
                </tr>
            </table>

            {{-- Signatures block --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                @if (($beritaAcara->DocStatus ?? 'Draft') !== 'Draft')
                    <tr>
                        <td style="width: 50%; vertical-align: top;">
                            <table style="width: 250px;">
                                <tr>
                                    <td
                                        style="padding-bottom: 8px; border-bottom: 1px solid #000000; font-family: Arial; font-size: 13px; font-weight: bold;">
                                        {{ getCompany($project->Company) ?? $project->Company }}
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <table style="width: 250px; margin-top: 6px;">
                                            <tr>
                                                <td style="width: 60px; font-family: Arial; font-size: 12px;">Name</td>
                                                <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                                <td
                                                    style="width: 160px; border-bottom: 1px dotted #000000; font-family: Arial; font-size: 12px; font-weight: bold;">
                                                    {{ $orchart['Name'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width: 60px; font-family: Arial; font-size: 12px;">Title</td>
                                                <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                                <td
                                                    style="width: 160px; border-bottom: 1px dotted #000000; font-family: Arial; font-size: 12px; font-weight: bold;">
                                                    @switch($orchart['Position'])
                                                        @case('DeptHead')
                                                            Department Head
                                                        @break

                                                        @case('DivHead')
                                                            Division Head
                                                        @break

                                                        @case('Director')
                                                            Director
                                                        @break

                                                        @default
                                                            {{ $orchart['Position'] }}
                                                    @endswitch
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 50%; vertical-align: top;">
                            <table style="width: 250px;">
                                <tr>
                                    <td
                                        style="padding-bottom: 8px; border-bottom: 1px solid #000000; font-family: Arial; font-size: 13px; font-weight: bold;">
                                        {{ $project->vendor?->VendorName ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <table style="width: 250px; margin-top: 6px;">
                                            <tr>
                                                <td style="width: 60px; font-family: Arial; font-size: 12px;">Name</td>
                                                <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                                <td
                                                    style="width: 160px; border-bottom: 1px dotted #000000; font-family: Arial; font-size: 12px; font-weight: bold;">
                                                    {{ $project->PICName }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width: 60px; font-family: Arial; font-size: 12px;">Title</td>
                                                <td style="width: 10px; font-family: Arial; font-size: 12px;">:</td>
                                                <td
                                                    style="width: 160px; border-bottom: 1px dotted #000000; font-family: Arial; font-size: 12px; font-weight: bold;">
                                                    {{ $project->PICPosition }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                @endif
            </table>

            {{-- DoA footnote --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                <tr>
                    <td style="font-size: 11px; font-family: Arial; font-style: italic;">
                        * Signing is subject to the applicable Delegation of Authority (DoA) matrix and Standard Operating Procedure (SOP).
                    </td>
                </tr>
            </table>

            {{-- Wet signature block for Draft --}}
            @include('pdf.partials.bapp-wetsign', ['lang' => 'en'])

            {{-- Approval Table (Non-draft) --}}
            @if (($beritaAcara->DocStatus ?? 'Draft') !== 'Draft')
                @if (count($customSteps ?? []) > 0)
                    @include('pdf.partials.custom-approval-table', ['lang' => 'en'])
                @else
                    <table style="width: 100%; border-collapse: collapse; margin-top: 16px;" cellpadding="4"
                        cellspacing="0">
                        <tr style="background-color: #DFF4FF;">
                            <th
                                style="font-size: 12px; font-weight: bold; color: #000; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">
                                Approver Level</th>
                            <th
                                style="font-size: 12px; font-weight: bold; color: #000; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">
                                Approver Name</th>
                            <th
                                style="font-size: 12px; font-weight: bold; color: #000; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">
                                Date Approval</th>
                            <th
                                style="font-size: 12px; font-weight: bold; color: #000; font-family: Arial; border: 1px solid #C1C1C1; text-align: center; padding: 4px;">
                                Status</th>
                        </tr>
                        @foreach ($baAppWfs as $wf)
                            <tr>
                                <td style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px;">
                                    @switch($wf->ApprovalLevel)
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
                                            {{ $wf->ApprovalLevel }}
                                    @endswitch
                                </td>
                                <td style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px;">
                                    {{ $wf->ApproverName ?? '-' }}</td>
                                <td
                                    style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px; text-align: center;">
                                    {{ $wf->ActionDate ? \Carbon\Carbon::parse($wf->ActionDate)->format('d-m-Y') : '-' }}
                                </td>
                                <td
                                    style="font-size: 12px; font-family: Arial; border: 1px solid #C1C1C1; padding: 4px; text-align: center;">
                                    @switch($wf->Action)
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
                                            Waiting
                                    @endswitch
                                </td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            @endif

        </div>
    </div>
</body>

</html>
