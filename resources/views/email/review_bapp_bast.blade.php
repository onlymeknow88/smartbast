<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=us-ascii" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
</head>

<body>
    <table cellpadding="0" cellspacing="0" style="width:100%">
        <tr>
            <td colspan="2" style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">Dear Bapak/Ibu,
                {{ $emailData['reviewer_name'] ?? '' }}</td>
        </tr>
        <tr>
            <td colspan="2" style="height: 20px"></td>
        </tr>
        <tr>
            <td colspan="2" style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">We need
                your review and approval on the document(s) listed below:</td>
        </tr>
        <tr>
            <td colspan="2" style="height: 20px"></td>
        </tr>
        <tr>
            <td colspan="2" style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                <table>
                    <tr>
                        <td
                            style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px; font-weight: bold;">
                            Document Name
                        </td>
                        <td style="width: 20px;">:</td>
                        <td style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                            {{ $emailData['doc_num'] ?? '' }}
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px; font-weight: bold;">
                            Document Type
                        </td>
                        <td style="width: 20px;">:</td>
                        <td style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                            {{ $emailData['ba_type'] ?? '' }}
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px; font-weight: bold;">
                            Project Name
                        </td>
                        <td style="width: 20px;">:</td>
                        <td style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                            {{ $emailData['project_name'] ?? '' }}
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px; font-weight: bold;">
                            Vendor Name
                        </td>
                        <td style="width: 20px;">:</td>
                        <td style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                            {{ $emailData['vendor_name'] ?? '' }}
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px; font-weight: bold; vertical-align:top;">
                            Transaction Value
                        </td>
                        <td style="width: 20px; vertical-align:top;">:</td>
                        <td
                            style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px; vertical-align:top;">
                            <div style="margin-bottom:2px;">
                                {{ formatCurrency(number_format($emailData['progress_value'] ?? 0, 0, ',', '.'), 'IDR') }}
                            </div>
                            <div style="font-size:13px; font-style:italic; color:#555; font-weight:700;">
                                ({{ convertIDRToWords($emailData['progress_value']) ?? '' }})
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td
                            style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px; font-weight: bold;">
                            Work Progress Percent
                        </td>
                        <td style="width: 20px;">:</td>
                        <td style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                            {{ $emailData['work_progress_percent'] ?? '' }} %
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="height: 20px"></td>
        </tr>
        <tr>
            <td colspan="2" style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                Please click the link below to review and approve the document:
            </td>
        </tr>
        <tr>
            <td colspan="2" style="height: 20px"></td>
        </tr>
        <tr>
            <td colspan="2" style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                <a href="{{ $emailData['url'] }}" target="_blank">BAPP/BAST Details -
                    {{ $emailData['doc_num'] ?? '' }}</a>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="height: 20px"></td>
        </tr>
        <tr>
            <td colspan="2" style="font-family:'Assistant',Helvetica,Arial,sans-serif;font-size:14px;">
                Thank you,<br>
                SMARTBAST/BAPP Team
            </td>
        </tr>
    </table>


</body>

</html>
