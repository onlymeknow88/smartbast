<?php
use Carbon\Carbon;
?>

<meta http-equiv="Content-Type" content="text/html; charset=us-ascii" />
<table cellpadding="0" cellspacing="0">
    <tr>
        <td colspan="2">Dear Bapak/Ibu,
        </td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
    </tr>
    <tr>
        <td>
            Please be notified that you BAST Request (DOC NO: <span
                style="color:#0000FF">{{ strtoupper($beritaAcara->DocNum) }}</span>) has
            been completed.
        </td>
    </tr>
    <tr>
        <td colspan="2" style="height: 20px"></td>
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
                                Dept Head
                            @break

                            @case('Divhead')
                                Div Head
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

                            @default
                        @endswitch
                    </td>
                    <td
                        style="font-size: 13px;padding-left: 2px;padding-right: 2px;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;text-align: center;">
                        {{ $item->ActionDate != null ? Carbon::parse($item->ActionDate)->format('d-m-Y') : '' }}
                    </td>
                    <td
                        style="font-size: 13px;padding-left: 2px;padding-right: 2px;border-right: 1px solid #c1c1c1;border-bottom: 1px solid #c1c1c1;text-align: center;">
                        {{ $item->Comment }}
                    </td>
                </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>
