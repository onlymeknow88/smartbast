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
    <div style="position: fixed; top: 35%; left: 18%; width: 380px; opacity: 0.05; z-index: -1000;">
        <img style="width: 380px;" src="{{ public_path('images/Demo Geo Logo - Full Color.png') }}">
    </div>
    <div style="width: 700px;z-index:10">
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

        <div style="padding: 40px 50px 30px 50px;">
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
                            style="font-weight: bold">{{ format_day_indonesia($baApps?->updated_at ?? now()) }}</span>,
                        tanggal
                        <span style="font-weight: bold">{{ format_date_indonesia($baApps?->updated_at ?? now()) }}</span> yang
                        bertanda tangan di
                        bawah ini :
                    </td>
                </tr>
            </table>
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px">
                <tr style="vertical-align: top">
                    <td style="font-size: 12px; font-family: Arial; padding-top: 2px">
                        1.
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
                                    <span style="font-weight: bold">{{ getCompany($project->Company) }}</span>, untuk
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
                                    <span style="font-weight: bold">{{ $project->vendor?->VendorName }}</span>,
                                    untuk
                                    selanjutnya disebut sebagai
                                    <span style="font-weight: bold">“Pihak Kedua”</span>; dan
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
                                    Dasar Perhitungan Progres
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
                                    Milestone / progres fisik sebagaimana diatur dalam Perjanjian; laporan progres terlampir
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
                                    Pekerjaan tersebut telah dikerjakan oleh Pihak Kedua sesuai spesifikasi dan ketentuan dalam Perjanjian, arahan dan permintaan dari Pihak Pertama, berdasarkan pemeriksaan pada tanggal Berita Acara ini, dan Pihak Pertama telah memeriksa serta menerima hasil Pekerjaan dari Pihak Kedua secara sementara (interim) sebagaimana diatur dalam Ketentuan Tambahan angka 1 dibawah.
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
                            {{-- Baris potongan hanya tampil bila ada DP dan potongannya > 0. --}}
                            @if (!empty($project->DpValue) && $project->DpValue != 0 && floatval($beritaAcara->PotonganUangMuka ?? 0) != 0)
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

                            @if ($project->WithRetency == 1 && floatval($beritaAcara->PotonganRetensi) != 0)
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
                                    ) – merupakan nilai maksimum, sebelum dikurangi retensi dan potongan lain sesuai Ketentuan Tambahan angka 4 dibawah.
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Tabel Posisi Kumulatif Tagihan --}}
                <tr>
                    <td style="padding-top: 14px; padding-bottom: 4px;">
                        <span style="font-family: Arial; font-size: 12px; font-weight: bold;">
                            Posisi Kumulatif Tagihan
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>
                        <table style="width: 100%; border-collapse: collapse; margin-top: 4px;" border="1" cellpadding="4" cellspacing="0">
                            <thead>
                                <tr style="background-color: #FBE9E7;">
                                    <th style="font-family: Arial; font-size: 11px; text-align: left; padding: 4px 6px; width: 65%;">
                                        Uraian
                                    </th>
                                    <th style="font-family: Arial; font-size: 11px; text-align: right; padding: 4px 6px; width: 35%;">
                                        Nilai ({{ $invoicePosition['currency'] ?? (str_starts_with(strtoupper((string) ($project->Currency ?? '')), 'USD') ? 'USD' : 'IDR') }})
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="font-family: Arial; font-size: 11px; padding: 4px 6px;">Nilai PO</td>
                                    <td style="font-family: Arial; font-size: 11px; text-align: right; padding: 4px 6px;">
                                        {{ number_format($invoicePosition['poValue'] ?? ($totalMatchedValue ?? $project->ProjectValue), 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-family: Arial; font-size: 11px; padding: 4px 6px;">Tagihan sebelumnya (kumulatif)</td>
                                    <td style="font-family: Arial; font-size: 11px; text-align: right; padding: 4px 6px;">
                                        {{ number_format($invoicePosition['previousInvoices'] ?? ($beritaAcara->tagihanSebelumnya ?? 0), 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-family: Arial; font-size: 11px; padding: 4px 6px;">Tagihan periode ini</td>
                                    <td style="font-family: Arial; font-size: 11px; text-align: right; padding: 4px 6px;">
                                        {{ number_format($invoicePosition['currentInvoice'] ?? ($beritaAcara->tagihanPeriodeIni ?? (convertToInteger($beritaAcara->NilaiTagihan ?? 0))), 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-family: Arial; font-size: 11px; font-weight: bold; padding: 4px 6px;">Total tagihan kumulatif</td>
                                    <td style="font-family: Arial; font-size: 11px; text-align: right; font-weight: bold; padding: 4px 6px;">
                                        {{ number_format($invoicePosition['totalCumulativeInvoices'] ?? ($beritaAcara->totalTagihanKumulatif ?? (($beritaAcara->tagihanSebelumnya ?? 0) + ($beritaAcara->tagihanPeriodeIni ?? (convertToInteger($beritaAcara->NilaiTagihan ?? 0))))), 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-family: Arial; font-size: 11px; padding: 4px 6px;">Sisa Nilai PO</td>
                                    <td style="font-family: Arial; font-size: 11px; text-align: right; padding: 4px 6px;">
                                        @php
                                            $fallbackTotal = $beritaAcara->totalTagihanKumulatif ?? (($beritaAcara->tagihanSebelumnya ?? 0) + ($beritaAcara->tagihanPeriodeIni ?? (convertToInteger($beritaAcara->NilaiTagihan ?? 0))));
                                        @endphp
                                        {{ number_format($invoicePosition['remainingPoValue'] ?? ($beritaAcara->sisaNilaiPo ?? (($totalMatchedValue ?? $project->ProjectValue) - $fallbackTotal)), 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>

                {{-- Ketentuan Tambahan (Poin 1 s/d 8) --}}
                <tr style="page-break-before: always;">
                    <td style="padding-top: 45px; padding-bottom: 4px;">
                        <span style="font-family: Arial; font-size: 12px; font-weight: bold;">
                            KETENTUAN TAMBAHAN
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>
                        <ol style="font-family: Arial; font-size: 11px; line-height: 15px; text-align: justify; margin: 0; padding-left: 18px;">
                            <li style="margin-bottom: 4px;">
                                <strong>Penerimaan Sementara.</strong> Penerimaan hasil Pekerjaan dalam Berita Acara ini bersifat sementara (interim) untuk keperluan penagihan periodik, dan tidak merupakan penerimaan akhir (final acceptance) maupun pelepasan hak Pihak Pertama atas cacat atau kekurangan atas Pekerjaan yang ditemukan kemudian.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Dasar Progres dan Lampiran.</strong> Progres Pekerjaan dihitung berdasarkan dasar perhitungan yang tercantum pada tabel di atas dan sesuai ketentuan yang telah disepakati dalam Perjanjian. Laporan progres dan bukti pendukung terlampir dan menjadi bagian yang tidak terpisahkan dari Berita Acara ini.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Posisi Kumulatif.</strong> Total tagihan kumulatif sebagaimana tabel di atas tidak melebihi progres Pekerjaan yang telah diterima dan tidak melebihi Nilai PO. Pihak Kedua menyatakan tidak ada tagihan lain yang belum diungkapkan untuk periode ini.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Verifikasi Tagihan, Retensi, dan Potongan.</strong> Nilai Tagihan bersifat maksimum dan dapat disesuaikan setelah dikurangi retensi, uang muka, denda keterlambatan, dan potongan lain sesuai Perjanjian. Pembayaran dilakukan setelah Pihak Pertama menerima invoice, faktur pajak, dan dokumen pendukung yang lengkap dan sah.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Pekerjaan Sisa.</strong> Pihak Kedua wajib menyelesaikan sisa Pekerjaan sesuai jadwal, lingkup, dan standar dalam Perjanjian. Berita Acara ini tidak mengubah jadwal maupun lingkup Pekerjaan.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Hak Audit dan Koreksi.</strong> Pihak Pertama berhak melakukan verifikasi atau audit atas progres dan tagihan. Jika ditemukan kelebihan pembayaran atau kesalahan perhitungan, Pihak Kedua wajib mengembalikan atau mengkompensasi kelebihan tersebut.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Kewenangan.</strong> Pihak Kedua menjamin bahwa penandatangan berwenang bertindak untuk dan atas nama Pihak Kedua.
                            </li>
                            <li style="margin-bottom: 4px;">
                                <strong>Ketentuan Lain.</strong> Dalam hal terdapat pertentangan antara Berita Acara ini dan Perjanjian, maka Perjanjian yang akan berlaku. Ketentuan mengenai kerahasiaan, kepatuhan (anti-suap dan anti-korupsi), dan penyelesaian sengketa dalam Perjanjian berlaku untuk Berita Acara ini.
                            </li>
                        </ol>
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
                            {{-- Blok penandatanganan ini disembunyikan saat Draft (karena saat Draft memakai bapp-wetsign tanda tangan basah),
                                 dan muncul kembali saat status sudah bukan Draft (Submit / Completed). --}}
                            @if (($beritaAcara->DocStatus ?? 'Draft') !== 'Draft')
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
                                                {{ getCompany($project->Company) }}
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
                                                {{ $project->vendor?->VendorName ?? '-' }}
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
                            @endif
                            <tr>
                                <td colspan="2" style="height: 10px"></td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    {{-- Tabel approver hanya tampil setelah Submit (disembunyikan saat Draft) --}}
                                    @if (($beritaAcara->DocStatus ?? 'Draft') !== 'Draft')
                                        <div style="font-family: Arial; font-size: 10px; font-style: italic; color: #555555; margin-bottom: 6px;">
                                            * Penandatanganan menyesuaikan dengan matrix Delegation of Authority (DoA) dan Standard Operating Procedure (SOP) yang berlaku.
                                        </div>
                                        @if (count($customSteps ?? []) > 0)
                                            {{-- Alur kustom: tabel sendiri, tidak dicampur dengan ba_app_wfs --}}
                                            @include('pdf.partials.custom-approval-table', [
                                                'lang' => 'id',
                                            ])
                                        @else
                                            <table style="width:100%; border-collapse: collapse; margin-top: 6px;" cellpadding="4" cellspacing="0">
                                                <tr style="background-color: #DFF4FF;">
                                                    <th
                                                        style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
                                                        Approver Level</th>
                                                    <th
                                                        style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
                                                        Approver Name</th>
                                                    <th
                                                        style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
                                                        Date Approval</th>
                                                    <th
                                                        style="padding: 4px;font-size:12px;font-family: Arial;font-weight: bold;color: #000;text-align:center;border: 1px solid #C1C1C1;">
                                                        Status</th>
                                                </tr>
                                                @foreach ($baAppWfs as $item)
                                                    <tr>
                                                        <td
                                                            style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:left;color:#000000;border: 1px solid #c1c1c1;">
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
                                                                    {{ $item->ApprovalLevel }}
                                                            @endswitch
                                                        </td>
                                                        <td
                                                            style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:left;color:#000000;border: 1px solid #c1c1c1;">
                                                            {{ $item->ApproverName }}</td>
                                                        <td
                                                            style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:center;color:#000000;border: 1px solid #c1c1c1;">
                                                            {{ $item->ActionDate ? \Carbon\Carbon::parse($item->ActionDate)->format('d-m-Y') : '-' }}</td>
                                                        <td
                                                            style="padding: 4px;font-size:12px;font-family: Arial;line-height: 16px;text-align:center;color:#000000;border: 1px solid #c1c1c1;">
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
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-top:12px" colspan="2">
                                    {{-- Tanda tangan basah (hanya Draft): Diajukan kiri, Disetujui kanan --}}
                                    @include('pdf.partials.bapp-wetsign')
                                </td>
                            </tr>

                        </table>
                    </td>
                </tr>

            </table>
            {{-- Lampiran status persetujuan (tanpa tabel) + 1 tempat tanda tangan basah --}}
            {{-- @include('pdf.partials.bapp-approval-signature') --}}
        </div>
    </div>
    </div>
</body>

</html>
