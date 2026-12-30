@php
    // Call the GetOrchart function and store the result
    $orchart = GetOrchart($project);
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>F-DEMO-PMO-01-004</title>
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

            /* [size="A4"]::before {
                content: '';
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 700px;
                height: auto;
                background-image: url('{{ public_path('images/justdemo.png') }}');
                background-size: contain;
                background-repeat: no-repeat;
                opacity: 0.1;
                z-index: 0;
            } */
        }
    </style>
</head>

<body size="A4">
    <div style="width: 700px;z-index:10">
        <img style="width: 500px; position:absolute; opacity: 0.1;z-index:0;top:30%;left:12%"
            src="{{ public_path('images/Demo Geo Logo - Full Color.png') }}">
        {{-- <img style="width: 500px; position:absolute; opacity: 0.1;z-index:0;top:10%;left:10%"
            src="{{ asset('images/justdemo.png') }}"> --}}
        {{-- <table style="width: 100%; border-collapse: collapse">
                    <tr>
                        <td style="padding: 14px; border: 1px solid #000000;width: 120px;text-align: center">
                            <img style="width: 112px; height: 47px" src="{{ public_path('images/admr.png') }}" />
                        </td>
                        <td
                            style="
                  padding: 14px;
                  border: 1px solid #000000;
                  font-size: 17px;
                  font-family: Arial;
                  width: 300px;
                  text-align: center;
                  font-weight: bold;
                ">
                            Referensi Format Berita Acara Project Management
                        </td>
                        <td style="text-align: center; border: 1px solid #000000;width: 60px">
                            <table>
                                <tr>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        width: 60px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        No. Dokumen
                                    </td>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        :
                                    </td>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        width: 80px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        F-DEMO-PMO-01-004
                                    </td>
                                </tr>
                                <tr>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        width: 60px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        No. revisi
                                    </td>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        :
                                    </td>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        width: 80px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        0.0
                                    </td>
                                </tr>
                                <tr>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        width: 60px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        No. Dokumen
                                    </td>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        :
                                    </td>
                                    <td
                                        style="
                        padding: 2px;
                        font-size: 9px;
                        width: 80px;
                        color: #000000;
                        font-family: Arial;
                        font-weight: 300;
                      ">
                                        15-08-2024
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table> --}}

        <div style="padding-left: 50px; padding-right: 50px">
            {{-- <table style="border-collapse: collapse; margin-top: 12px">
                <tr>
                    <td
                        style="
                    width: 30px;
                    font-weight: bold;
                    font-family: Arial;
                    font-size: 12px;
                  ">
                        A.
                    </td>
                    <td style="font-weight: bold; font-family: Arial; font-size: 12px">
                        Format Kontrak
                    </td>
                </tr>
            </table> --}}

            {{-- <table style="width: 100%; border-collapse: collapse">
                    <tr>
                        <td
                            style="
                    padding-top: 10px;
                    padding-bottom: 10px;
                    font-family: Arial;
                    font-size: 13px;
                    font-style: italic;
                    text-align: center;
                    border-bottom: 1px dashed #000000;
                  ">
                            KOP PERUSAHAAN
                        </td>
                    </tr>
                </table> --}}

            <table style="width: 100%; border-collapse: collapse">
                <tr>
                    <td
                        style="
                    padding-top: 10px;
                    font-weight: bold;
                    font-family: Arial;
                    font-size: 13px;
                    text-align: center;
                    text-decoration: underline;
                  ">
                        BERITA ACARA PRESTASI PEKERJAAN
                    </td>
                </tr>
                <tr>
                    <td
                        style="
                    font-weight: bold;
                    font-family: Arial;
                    font-size: 13px;
                    text-align: center;
                    text-decoration: underline;
                  ">
                        PEKERJAAN {{ strtoupper($project->ProjectName) }}
                    </td>
                </tr>
                <tr>
                    <td
                        style="
                    font-weight: bold;
                    font-family: Arial;
                    font-size: 13px;
                    text-align: center;
                    text-decoration: underline;
                  ">
                        {{ $beritaAcara->BAType }}
                    </td>
                </tr>
            </table>
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px">
                <tr>
                    <td style="font-family: Arial; font-size: 12px">
                        Pada hari ini <span
                            style="font-weight: bold">{{ format_day_indonesia($baApps->updated_at) }}</span>,
                        tanggal
                        <span style="font-weight: bold">{{ format_date_indonesia($baApps->updated_at) }}</span> yang
                        bertanda tangan di
                        bawah ini :
                    </td>
                </tr>
            </table>
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px">
                <tr style="vertical-align: top">
                    <td style="font-size: 12px; font-family: Arial; padding-top: 2px">
                        1
                    </td>
                    <td>
                        <table style="width: 100%; border-collapse: collapse">
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 120px; font-size: 12px; font-family: Arial">
                                    Nama
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 10px; font-size: 12px; font-family: Arial">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;font-size: 12px; font-family: Arial;font-weight: 700">
                                    {{ $orchart['Name'] }}
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 120px; font-size: 12px; font-family: Arial">
                                    Jabatan
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 10px; font-size: 12px; font-family: Arial">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;font-size: 12px; font-family: Arial;font-weight: 700">
                                    @switch($orchart['Position'])
                                        @case('DeptHead')
                                            Department Head
                                        @break

                                        @case('DivHead')
                                            Division Head
                                        @break

                                        @default
                                    @endswitch
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="vertical-align: top;padding-top:2px;padding-bottom:2px;width: 120px; font-size: 12px; font-family: Arial">
                                    Alamat
                                </td>
                                <td
                                    style="vertical-align: top;padding-top:2px;padding-bottom:2px;width: 10px; font-size: 12px; font-family: Arial">
                                    :
                                </td>
                                <td
                                    style="vertical-align: top;padding-top:2px;padding-bottom:2px;font-size: 12px; font-family: Arial;font-weight: 700">
                                    CYBER 2 TOWER Lt.34 Jl. Rasuna Said
                                    Blok X-5 No.13 Kel Kuningan Timur, Kec Setiabudi
                                    Kota Adm Jakarta Selatan, Prov DKI Jakarta</td>
                            </tr>
                            <tr>
                                <td colspan="3"
                                    style="
                          width: 120px;
                          font-size: 12px;
                          font-family: Arial;
                          text-align: justify;
                          line-height: 16px;
                        ">
                                    Dalam hal ini bertindak untuk dan atas nama
                                    <span style="font-weight: bold">PT Demo Minerals Indonesia</span>, untuk
                                    selanjutnya disebut sebagai
                                    <span style="font-weight: bold">“Pihak Pertama”</span>; dan
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr style="vertical-align: top">
                    <td style="font-size: 12px; font-family: Arial; padding-top: 2px">
                        2.
                    </td>
                    <td>
                        <table style="width: 100%; border-collapse: collapse">
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 120px; font-size: 12px; font-family: Arial">
                                    Nama
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 10px; font-size: 12px; font-family: Arial">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;font-size: 12px; font-family: Arial;font-weight: 700">
                                    {{ $project->PICName }}
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 120px; font-size: 12px; font-family: Arial">
                                    Jabatan
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;width: 10px; font-size: 12px; font-family: Arial">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;font-size: 12px; font-family: Arial;font-weight: 700">
                                    {{ $project->PICPosition }}</td>
                            </tr>
                            <tr>
                                <td
                                    style="vertical-align: top;padding-top:2px;padding-bottom:2px;width: 120px; font-size: 12px; font-family: Arial">
                                    Alamat
                                </td>
                                <td
                                    style="vertical-align: top;padding-top:2px;padding-bottom:2px;width: 10px; font-size: 12px; font-family: Arial">
                                    :
                                </td>
                                <td
                                    style="vertical-align: top;padding-top:2px;padding-bottom:2px;font-size: 12px; font-family: Arial;font-weight: 700">
                                    {{ $project->PICAddress }}</td>
                            </tr>
                            <tr>
                                <td colspan="3"
                                    style="
                          width: 120px;
                          font-size: 12px;
                          font-family: Arial;
                          text-align: justify;
                          line-height: 16px;
                        ">
                                    Dalam hal ini bertindak untuk dan atas nama
                                    <span style="font-weight: bold">{{ $project->vendor->VendorName }}</span>,
                                    untuk
                                    selanjutnya disebut sebagai
                                    <span style="font-weight: bold">“Pihak Kedua",</span>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px">
                <tr>
                    <td
                        style="
                    font-family: Arial;
                    font-size: 12px;
                    text-align: justify;
                    line-height: 16px;
                  ">
                        <span style="font-weight: bold">Pihak Pertama</span> dan
                        <span style="font-weight: bold">Pihak Kedua</span> selanjutnya secara bersama-sama disebut
                        sebagai
                        <span style="font-weight: bold">“PARA PIHAK”</span>, secara bersama sama sepakat bahwa:
                    </td>
                </tr>
                <tr>
                    <td>
                        <table style="border-collapse: collapse">
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Nama Pekerjaan
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ $project->ProjectName }}
                                </td>
                            </tr>


                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Nomor PO
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ $poNumsString }}
                                </td>
                            </tr>

                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Total Progress Pekerjaan
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ $beritaAcara->WorkProgressPercent }} % selesai dikerjakan/selesainya masa
                                    pemeliharaan
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Keterangan
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                           vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                           vertical-align: top;
                        ">
                                    Pekerjaan tersebut telah dikerjakan oleh Pihak Kedua dengan baik sesuai dengan
                                    ketentuan dalam Perjanjian, arahan dan permintaan dari Pihak Pertama dan Pihak
                                    Pertama telah memeriksa serta menerima hasil Pekerjaan dari Pihak Kedua.
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Nilai PO
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ formatCurrency($project->nilaiPekerjaan, $project->Currency) }}
                                    (
                                    <span style="font-weight: bold">{{ $project->terbilangNilaPekerjaan }}</span> )
                                </td>
                            </tr>
                            {{-- <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Perkiraan Nilai**
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ $project->Currency == 'IDR' ? 'Rp' : '$' }} {{ $project->TotalValuePO }} (
                                    <span style="font-weight: bold">{{ $project->terbilangTotalValuePO }}</span> )
                                </td>
                            </tr> --}}
                            <tr>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Nilai Periodik Aktual
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">

                                    {{ formatCurrency($beritaAcara->nilaiTagihan, $project->Currency) }} (
                                    <span style="font-weight: bold">{{ $beritaAcara->terbilangNilaiTagihan }}</span>
                                    )
                                </td>
                            </tr>
                            <tr>
                                <td
                                    style="
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Persentase Nilai Periodik Aktual
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ $beritaAcara->persentaseNilaiPeriodik ?? $beritaAcara->WorkProgressPercent }} %
                                </td>
                            </tr>

                            @if ($project->DpValue !== null)
                                <tr>
                                    <td
                                        style="
                                        font-family: Arial;
                                        font-size: 12px;
                                        text-align: justify;
                                        line-height: 16px;
                                        width: 180px;
                                        vertical-align: top;
                                    ">
                                        Potongan Uang Muka (<span style="font-weight: bold">
                                            {{ is_numeric($beritaAcara->PotonganUangMuka)
                                                ? (fmod($beritaAcara->PotonganUangMuka, 1) == 0
                                                        ? number_format($beritaAcara->PotonganUangMuka, 0)
                                                        : number_format($beritaAcara->PotonganUangMuka, 2)) . '%'
                                                : '' }}
                                        </span>)
                                    </td>
                                    <td
                                        style="padding-top:2px;padding-bottom:2px;
                                        font-family: Arial;
                                        font-size: 12px;
                                        text-align: justify;
                                        line-height: 16px;
                                        width: 10px;
                                        vertical-align: top;
                                    ">
                                        :
                                    </td>
                                    <td
                                        style="padding-top:2px;padding-bottom:2px;
                                        font-family: Arial;
                                        font-size: 12px;
                                        text-align: justify;
                                        line-height: 16px;
                                        vertical-align: top;
                                    ">
                                        {{ formatCurrency($beritaAcara->TotalPotonganUangMuka, $project->Currency) }} (
                                        <span
                                            style="font-weight: bold">{{ $beritaAcara->terbilangTotalPotonganUangMuka }}</span>
                                        )
                                    </td>
                                </tr>
                            @endif

                            @if ($project->WithRetency == 1)
                                <tr>
                                    <td
                                        style="
                                        font-family: Arial;
                                        font-size: 12px;
                                        text-align: justify;
                                        line-height: 16px;
                                        width: 180px;
                                        vertical-align: top;
                                    ">
                                        Potongan Retensi (<span style="font-weight: bold">
                                            {{ is_numeric($beritaAcara->PotonganRetensi)
                                                ? (fmod($beritaAcara->PotonganRetensi, 1) == 0
                                                        ? number_format($beritaAcara->PotonganRetensi, 0)
                                                        : number_format($beritaAcara->PotonganRetensi, 2)) . '%'
                                                : '' }}
                                        </span>)
                                    </td>
                                    <td
                                        style="padding-top:2px;padding-bottom:2px;
                                        font-family: Arial;
                                        font-size: 12px;
                                        text-align: justify;
                                        line-height: 16px;
                                        width: 10px;
                                        vertical-align: top;
                                    ">
                                        :
                                    </td>
                                    <td
                                        style="padding-top:2px;padding-bottom:2px;
                                        font-family: Arial;
                                        font-size: 12px;
                                        text-align: justify;
                                        line-height: 16px;
                                        vertical-align: top;
                                    ">
                                        {{ formatCurrency($beritaAcara->TotalPotonganRetensi, $project->Currency) }} (
                                        <span
                                            style="font-weight: bold">{{ $beritaAcara->terbilangTotalPotonganRetensi }}</span>
                                        )
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td
                                    style="
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                          vertical-align: top;
                        ">
                                    Nilai Tagihan
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;
                          vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ formatCurrency($beritaAcara->NilaiTagihan, $project->Currency) }} (
                                    <span style="font-weight: bold">{{ $beritaAcara->terbilangNilaiTagihan1 }}</span>
                                    )
                                </td>
                            </tr>
                            {{-- <tr>c
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 180px;
                        ">
                                    Kumulatif Progres
                                </td>
                                <td
                                    style="
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          width: 10px;                      vertical-align: top;
                        ">
                                    :
                                </td>
                                <td
                                    style="padding-top:2px;padding-bottom:2px;
                          font-family: Arial;
                          font-size: 12px;
                          text-align: justify;
                          line-height: 16px;
                          vertical-align: top;
                        ">
                                    {{ round($percentageKumulatif, 2) }} %
                                </td>
                            </tr> --}}
                        </table>
                    </td>
                </tr>
                <tr>
                    <td colspan="3"
                        style="
                    padding-top: 12px;
                    padding-bottom: 12px;
                    font-family: Arial;
                    font-size: 12px;
                    text-align: justify;
                    line-height: 16px;
                  ">
                        Demikian Berita Acara ini dibuat dan ditandatangani oleh
                        <span style="font-weight: bold">PARA PIHAK</span> untuk
                        dipergunakan sebagaimana mestinya.
                    </td>
                </tr>
                <tr>
                    <td colspan="3">
                        <table style="width: 100%; border-collapse: collapse">
                            <tr>
                                <td>
                                    <table style="width: 250px">
                                        <tr>
                                            <td
                                                style="
                                padding-bottom: 10px;
                                border-bottom: 1px solid #000000;
                                font-family: Arial;
                                font-size: 13px;
                                font-weight: bold;
                              ">
                                                PT Demo Minerals Indonesia
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <table style="width: 250px;">
                                                    <tr>
                                                        <td
                                                            style="
                          width: 60px;
                          font-family: Arial;
                          font-size: 12px;
                        ">
                                                            Nama
                                                        </td>
                                                        <td
                                                            style="
                          width: 10px;
                          font-family: Arial;
                          font-size: 12px;
                        ">
                                                            :
                                                        </td>
                                                        <td colspan="3"
                                                            style="
                          width: 120px;
                          border-bottom: 1px dotted #000000;
                          font-family: Arial;
                          font-size: 12px;
                          font-weight: bold;
                        ">
                                                            {{ $orchart['Name'] }}
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td
                                                            style="
                          width: 60px;
                          font-family: Arial;
                          font-size: 12px;
                        ">
                                                            Jabatan
                                                        </td>
                                                        <td
                                                            style="
                          width: 10px;
                          font-family: Arial;
                          font-size: 12px;
                        ">
                                                            :
                                                        </td>
                                                        <td
                                                            style="
                          width: 160px;
                          border-bottom: 1px dotted #000000;
                          font-family: Arial;
                          font-size: 12px;
                          font-weight: bold;
                        ">
                                                            @switch($orchart['Position'])
                                                                @case('DeptHead')
                                                                    Department Head
                                                                @break

                                                                @case('DivHead')
                                                                    Division Head
                                                                @break

                                                                @default
                                                            @endswitch
                                                        </td>
                                                        <td
                                                            style="
                          width: 1px;
                          font-family: Arial;
                          font-size: 12px;
                        ">
                                                            *
                                                        </td>
                                                    </tr>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <td>
                                    <table style="width: 250px">
                                        <tr>
                                            <td
                                                style="
                                    padding-top: 10px;
                                    padding-bottom: 10px;
                                    border-bottom: 1px solid #000000;
                                    font-family: Arial;
                                    font-size: 13px;
                                    font-weight: bold;
                                    ">
                                                {{ $project->vendor->VendorName }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <table style="width: 100%">
                                                    <tr>
                                                        <td
                                                            style="
                                      width: 60px;
                                      font-family: Arial;
                                      font-size: 12px;
                                    ">
                                                            Nama
                                                        </td>
                                                        <td
                                                            style="
                                      width: 10px;
                                      font-family: Arial;
                                      font-size: 12px;
                                    ">
                                                            :
                                                        </td>
                                                        <td
                                                            style="
                                     width: 120px;
                                      border-bottom: 1px dotted #000000;
                                      font-family: Arial;
                                      font-size: 12px;
                                      font-weight: 700;
                                    ">
                                                            {{ $project->PICName }}
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td
                                                            style="
                                      width: 60px;
                                      font-family: Arial;
                                      font-size: 12px;
                                    ">
                                                            Jabatan
                                                        </td>
                                                        <td
                                                            style="
                                      width: 10px;
                                      font-family: Arial;
                                      font-size: 12px;
                                    ">
                                                            :
                                                        </td>
                                                        <td
                                                            style="
                                      width: 120px;
                                      border-bottom: 1px dotted #000000;
                                      font-family: Arial;
                                      font-size: 12px;
                                      font-weight: 700;
                                    ">
                                                            {{ $project->PICPosition }}
                                                        </td>
                                                    </tr>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-top:12px" colspan="2">
                                    <table style="width:100%;border-collapse: collapse">
                                        <tr>
                                            <td
                                                style="font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;">
                                                * Penandatanganan menyesuaikan dengan matrix DoA yang berlaku.
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="height: 20px"></td>
                </tr>
                <tr>
                    <td>
                        {{-- <table style="width:100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="padding:0px;">
                                    <a href="{{ $certificateUrl }}" target="_blank" style="text-decoration:none;">
                                        <img src="data:image/png;base64,{{ $qrcode64 }}" style="margin-bottom: -10px;">
                                    </a>
                                    <span
                                        style="font-size:12px;font-family: Arial;text-align:justify;padding:0px;display:block">
                                        Scan QR Code di atas untuk mengakses BAST.
                                    </span>
                                </td>
                            </tr>
                        </table> --}}
                        <table style="width:100%" cellpadding="0" cellspacing="0">
                            <tr style="background-color: #DFF4FF">
                                <th
                                    style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 1px solid #C1C1C1;border-bottom: 1px solid #C1C1C1">
                                    Approver Level</th>
                                <th
                                    style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none;border-bottom: 1px solid #C1C1C1">
                                    Approver Name</th>
                                <th
                                    style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none;border-bottom: 1px solid #C1C1C1">
                                    Date Approval</th>
                                <th
                                    style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;border-right: 1px solid #C1C1C1; border-top: 1px solid #C1C1C1; border-left: 0px none;border-bottom: 1px solid #C1C1C1">
                                    Status</th>
                            </tr>
                            @foreach ($baAppWfs as $item)
                                <tr>
                                    <td
                                        style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;color:#000000;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;border-left: 1px solid #c1c1c1;">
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
                                            @endswitch
                                        </td>
                                        <td
                                            style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;color:#000000;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;">
                                            {{ $item->ApproverName }}</td>
                                        <td
                                            style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;color:#000000;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;">
                                            {{ $item->ActionDate }}</td>
                                        <td
                                            style="padding: 2px;font-size:12px;font-family: Arial;line-height: 16px;text-align:justify;color:#000000;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;">
                                            @switch($item->Action)
                                                @case('APP')
                                                    Approved
                                                @break

                                                @case('REJ')
                                                    Rejected
                                                @break

                                                @case('ONP')
                                                    OnProgress
                                                @break

                                                @default
                                                    Waiting
                                            @endswitch
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        </div>
    </body>

    </html>
