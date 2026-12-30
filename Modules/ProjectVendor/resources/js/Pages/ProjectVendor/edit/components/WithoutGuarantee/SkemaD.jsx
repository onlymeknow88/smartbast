import React from 'react';
import { formatCurrency } from '@/lib/utils';

/**
 * SKEMA D: Potong Proporsional, Realisasi Tidak Sama
 * 
 * Karakteristik:
 * - Guarantee: ✅/❌ Bisa Ada/Tidak
 * - Jenis Potongan: Potong Proporsional
 * - Realisasi: Tidak Sama
 * - Max Progress: Tidak ada limit
 * 
 * Database Flags:
 * - WithGuarantee = 0/1 / 'N'/'Y' / false/true (boleh keduanya)
 * - WithPotongProposional = 1 / 'Y' / true
 * - PotongProposional = 5 (%)
 * - RealisasiSama = 0 / 'N' / false
 * - RealisasiTidakSama = 1 / 'Y' / true
 * 
 * Formula Perhitungan:
 * 1. Total Retensi Target = ProjectValue × PotongProposional%
 * 2. Potongan BAPP Sebelumnya:
 *    - Ambil WorkProgressPercent dari data.berita_acara.slice(0, -1)
 *    - Total Progress Sebelumnya = Sum(BAPP[i].WorkProgressPercent)
 *    - Nilai = (ProjectValue × TotalProgressSebelumnya × Retensi%) / 10000
 *    - Persen = (Nilai / Total Retensi Target) × 100
 * 3. Potongan BAPP Terakhir (Adjustment):
 *    - Nilai = Total Retensi Target - Potongan Sebelumnya
 *    - Nilai Progress Current = ProjectValue × WorkProgressPercent
 *    - Persen = (Potongan Terakhir / Nilai Progress Current) × 100
 *    - ⚠️ Persen bisa > 100% karena ini adjustment
 * 4. Kumulatif:
 *    - Kumulatif Progres = WorkProgressPercent Current BAPP
 *    - Kumulatif Pembayaran = ProjectValue × WorkProgressPercent
 *    - Total = Kumulatif Pembayaran - Total Retensi Target
 * 5. Progress BAST = WorkProgressPercent (tidak dijumlah dengan retensi)
 * 
 * Footer Display:
 * - Total Transaction Value
 * - Retency (%)
 * - Kumulatif Progres (%)
 * - Kumulatif Pembayaran
 * - Potongan BAPP Sebelumnya (XX%)
 * - Potongan BAPP Terakhir (XX%)
 * - Retensi
 * - Progress BAST (%) ✅ ALWAYS SHOWN
 * - Total
 * 
 * Note: Progress BAST row DITAMPILKAN untuk Skema D (dengan atau tanpa guarantee)
 */
const SkemaD = ({ 
    data, 
    columns, 
    totalRetencyValue, 
    totalAfterRetency, 
    kumulatifProgres,
    kumulatifPembayaran,
    potonganBappSebelumTerakhir,
    potonganBappTerakhir,
    persenProgressSebelumnya,
    persenPotonganTerakhir,
    isWorksheetBaDisplay 
}) => {
    const percentRetency = data?.PotongProposional || data?.PercentRetency || 0;
    const workProgressPercent = data?.WorkProgressPercent || 0;
    const hasGuarantee = data?.WithGuarantee === true || data?.WithGuarantee === 'Y' || data?.WithGuarantee === 1;
    const guaranteeLabel = hasGuarantee ? 'With Guarantee' : 'Tanpa Guarantee';
    
    return (
        <>
            {/* BAST Label */}
            <tr>
                <td
                    className="border p-2 text-md text-right font-semibold"
                    colSpan={columns.length - 1}
                >
                    BAST ({guaranteeLabel}, Potong Proporsional, Realisasi Tidak Sama)
                </td>
            </tr>

            {/* Total Transaction Value */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Total Transaction Value
                </td>
                <td className="border p-2 text-md text-right font-bold">
                    {data?.Currency}
                </td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(data?.ProgressValue, data?.Currency)}
                </td>
            </tr>

            {/* Retency (%) */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Retency
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">
                    {percentRetency}
                </td>
            </tr>

            {/* Kumulatif Progres */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Kumulatif Progres
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">
                    {kumulatifProgres || workProgressPercent}
                </td>
            </tr>

            {/* Kumulatif Pembayaran */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Kumulatif Pembayaran
                </td>
                <td className="border p-2 text-md text-right font-bold">
                    {data?.Currency}
                </td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(kumulatifPembayaran, data?.Currency)}
                </td>
            </tr>

            {/* Potongan BAPP Sebelumnya */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Potongan BAPP Sebelumnya ({persenProgressSebelumnya}%)
                </td>
                <td className="border p-2 text-md text-right font-bold">
                    {data?.Currency}
                </td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(potonganBappSebelumTerakhir, data?.Currency)}
                </td>
            </tr>

            {/* Potongan BAPP Terakhir */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Potongan BAPP Terakhir ({persenPotonganTerakhir}%)
                </td>
                <td className="border p-2 text-md text-right font-bold">
                    {data?.Currency}
                </td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(potonganBappTerakhir, data?.Currency)}
                </td>
            </tr>

            {/* Retensi */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Retensi
                </td>
                <td className="border p-2 text-md text-right font-bold">
                    {data?.Currency}
                </td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(totalRetencyValue, data?.Currency)}
                </td>
            </tr>

            {/* Progress BAST - ALWAYS SHOWN untuk Skema D */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Progress BAST
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">
                    {workProgressPercent}
                </td>
            </tr>

            {/* Total akan ditampilkan di parent component */}
        </>
    );
};

export default SkemaD;
