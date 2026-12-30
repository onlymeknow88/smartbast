@if(isset($invoicePosition))
    <table style="width: 100%; border-collapse: collapse; margin-top: 16px;" cellpadding="4" cellspacing="0">
        <tr>
            <td colspan="2" style="font-family: Arial; font-size: 12px; font-weight: bold; padding: 0 0 6px 0;">
                Cumulative Invoice Position
            </td>
        </tr>
        <tr style="background-color: #FDECEC;">
            <th style="font-size: 11px; font-weight: bold; font-family: Arial; border: 1px solid #000; text-align: left; padding: 4px 6px;">
                Description
            </th>
            <th style="font-size: 11px; font-weight: bold; font-family: Arial; border: 1px solid #000; text-align: right; padding: 4px 6px;">
                Amount ({{ $invoicePosition['currency'] }})
            </th>
        </tr>
        <tr>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px;">PO Value</td>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px; text-align: right;">
                {{ number_format($invoicePosition['poValue'], 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px;">Previous invoices (cumulative)</td>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px; text-align: right;">
                {{ number_format($invoicePosition['previousInvoices'], 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px;">Current period invoice</td>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px; text-align: right;">
                {{ number_format($invoicePosition['currentInvoice'], 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td style="font-size: 11px; font-weight: bold; font-family: Arial; border: 1px solid #000; padding: 4px 6px;">Total cumulative invoices</td>
            <td style="font-size: 11px; font-weight: bold; font-family: Arial; border: 1px solid #000; padding: 4px 6px; text-align: right;">
                {{ number_format($invoicePosition['totalCumulativeInvoices'], 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px;">Remaining PO Value</td>
            <td style="font-size: 11px; font-family: Arial; border: 1px solid #000; padding: 4px 6px; text-align: right;">
                {{ number_format($invoicePosition['remainingPoValue'], 0, ',', '.') }}
            </td>
        </tr>
    </table>
@endif
