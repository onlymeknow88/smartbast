import React from 'react';
import { formatCurrency } from '@/lib/utils';

const SkemaA = ({ data, columns }) => {
    const projectValue = parseFloat(data?.ProjectValue || 0);
    const percentRetency = parseFloat(data?.PotongDiakhir || data?.PercentRetency || 0);
    const maxProgress = parseFloat(data?.CustomMaxProgress || 95);

    const kumulatifProgres = maxProgress;
    const kumulatifPembayaran = (projectValue * kumulatifProgres) / 100;
    const retensi = (projectValue * percentRetency) / 100;
    const total = kumulatifPembayaran - retensi;

    return (
        <>
            <tr>
                <td className="border p-2 text-md text-right font-semibold" colSpan={columns.length - 1}>
                    BAST (Non-Contract, Potong Diakhir, Realisasi Sama, Max {maxProgress}%)
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Total Transaction Value
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(data?.ProgressValue, data?.Currency)}
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Retency
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">{data.PercentRetency}</td>
            </tr>
            
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Kumulatif progres
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">{kumulatifProgres}</td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Kumulatif pembayaran
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(kumulatifPembayaran, data?.Currency)}
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Retensi
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(retensi, data?.Currency)}
                </td>
            </tr>
            {/* <tr>
                <td className="border p-2 text-md text-right font-bold" colSpan={columns.length - 2}>
                    Total
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(total, data?.Currency)}
                </td>
            </tr> */}
        </>
    );
};

export default SkemaA;