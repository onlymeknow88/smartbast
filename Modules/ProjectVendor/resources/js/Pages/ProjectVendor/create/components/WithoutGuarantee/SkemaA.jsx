import React from 'react';
import { formatCurrency } from '@/lib/utils';

/**
 * SKEMA A: Tanpa Guarantee, Potong Diakhir, Realisasi Sama
 *
 * Karakteristik:
 * - Guarantee: ❌ Tidak Ada
 * - Jenis Potongan: Potong Diakhir
 * - Realisasi: Sama
 * - Max Progress: 95% (atau CustomMaxProgress)
 *
 * Database Flags:
 * - WithGuarantee = 0 / 'N' / false
 * - WithPotongDiakhir = 1 / 'Y' / true
 * - PotongDiakhir = 5 (%)
 * - RealisasiSama = 1 / 'Y' / true
 * - RealisasiTidakSama = 0 / 'N' / false
 * - CustomMaxProgress = 95 (atau nilai lain)
 */
const SkemaA = ({ data, columns }) => {
    const projectValue = parseFloat(data?.ProjectValue || 0);
    const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0);
    const percentRetency = parseFloat(data?.PotongDiakhir || data?.PercentRetency || 0);
    const maxProgress = parseFloat(data?.CustomMaxProgress || 95);

    // Kumulatif progres dari BAPP (max 95%)
    const kumulatifProgres = Math.min(workProgressPercent, maxProgress);
    const kumulatifPembayaran = (projectValue * kumulatifProgres) / 100;
    const retensi = (projectValue * percentRetency) / 100;
    const total = kumulatifPembayaran - retensi;

    return (
        <>
            <tr>
                <td className="border p-2 text-md text-right font-semibold" colSpan={columns.length - 1}>
                    BAST (Tanpa Guarantee, Potong Diakhir, Realisasi Sama, Max {maxProgress}%)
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
