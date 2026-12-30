<?php
use Carbon\Carbon;
?>
<meta http-equiv="Content-Type" content="text/html; charset=us-ascii" />
<table cellpadding="0" cellspacing="0">
    <tr>
        <td colspan="2"
            style="padding-left: 5px;text-align: left;font-size: 14px;color: #f31260;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 180px;">
            TRIAL TEST REMINDER</td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
    </tr>
    <tr>
        <td colspan="2">Dear Bapak/Ibu,
            {{ $project->vendor->VendorName }}</td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
    </tr>
    <tr>
        <td colspan="2">
            Email ini disampaikan sebagai pengingat 3 bulan sebelum masa berlaku Jaminan Pelaksanaan
            berakhir, atas
        </td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
    </tr>
    <tr>
        <td>
            <table cellpadding="0" cellspacing="0">
                <tr>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 180px;">
                        Nama Pekerjaaan
                    </td>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 10px;">
                        :
                    </td>
                    <td>
                        {{ $project->ProjectName }}
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 180px;">
                        Nilai Pekerjaan
                    </td>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 10px;">
                        :
                    </td>
                    <td>
                        {{ $project->Currency == 'IDR' ? 'Rp' : '$' }} {{ $nilai_pekerjaan }} (
                        {{ $nilai_pekerjaan_terbilang }} )
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 180px;">
                        Nama Vendor
                    </td>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 10px;">
                        :
                    </td>
                    <td>
                        {{ $project->vendor->VendorName }}
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 180px;">
                        Nilai Jaminan
                    </td>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 10px;">
                        :
                    </td>
                    <td>
                        {{ $project->Currency == 'IDR' ? 'Rp' : '$' }} {{ $nilai_jaminan }} (
                        {{ $nilai_jaminan_terbilang }} )
                    </td>
                </tr>
                <tr>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 180px;">
                        Masa Berlaku Jaminan Pelaksanaan
                    </td>
                    <td
                        style="padding-left: 5px;text-align: left;font-size: 14px;color: #525252;font-weight: bold;width: 150px;vertical-align: middle;padding: 2px;width: 10px;">
                        :
                    </td>
                    <td>
                        {{ Carbon::parse($project->ValidityPeriodGuaranteeStart)->format('d-M-Y') }} -
                        {{ Carbon::parse($project->ValidityPeriodGuaranteeEnd)->format('d-M-Y') }}
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
