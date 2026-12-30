import React from 'react';
import { formatCurrency } from '@/lib/utils';

/**
 * SKEMA C: Potong Diakhir dengan Retensi Berdasarkan Nilai PO
 * 
 * Karakteristik:
 * - Guarantee: ✅/❌ Bisa Ada/Tidak (berbeda dengan Skema A/B)
 * - Jenis Potongan: Potong Diakhir
 * - Realisasi: Tidak Sama (RealisasiTidakSama = Y)
 * - Max Progress: 94.5% (atau CustomMaxProgress)
 * - PEMBEDA UTAMA: Retensi dihitung dari ProjectValue (Nilai PO), bukan ProgressValue
 * 
 * Database Flags:
 * - WithGuarantee = 0/1 / 'N'/'Y' / false/true (BISA KEDUANYA)
 * - WithPotongDiakhir = 1 / 'Y' / true
 * - PotongDiakhir = 5 (%)
 * - RealisasiSama = 0 / 'N' / false
 * - RealisasiTidakSama = 1 / 'Y' / true ⚠️ WAJIB TRUE
 * - CustomMaxProgress = 94.5 (atau null, default 94.5)
 * 
 * Formula:
 * 1. Total Transaction Value = ProgressValue (Kumulatif Pembayaran)
 * 2. Retency (%) = PotongDiakhir (misal: 5%)
 * 3. Nilai Retensi = ProjectValue × PotongDiakhir%
 *    ⚠️ PENTING: Menggunakan ProjectValue (Nilai PO), bukan ProgressValue
 *    Contoh: 200.000.000 × 5% = 10.000.000 (nilai auto terinput)
 * 4. Kumulatif Progres = WorkProgressPercent (94.50%)
 *    - Berdasarkan kumulatif BAPP
 *    - Terlock bahwa kumulatif BAPP tidak bisa diatas 94.5%
 * 5. Kumulatif Pembayaran = 189.000.000 (berdasarkan kumulatif BAPP)
 * 6. Progress BAST = WorkProgressPercent + PotongDiakhir
 *    Contoh: 94.50% + 5% = 99.50%
 *    - Terdapat justifikasi tidak 100%
 * 7. Total = ProgressValue - Nilai Retensi
 *    Contoh: 189.000.000 - 10.000.000 = 179.000.000
 * 
 * Footer Display:
 * - Total Transaction Value (Kumulatif Pembayaran)
 * - Retency (%)
 * - Kumulatif Progres (%) ✅ DITAMPILKAN
 * - Progress BAST (%) ✅ DITAMPILKAN
 * - Total
 * 
 * Note: Progress BAST row SELALU DITAMPILKAN untuk Skema C (dengan atau tanpa guarantee)
 *       karena ini adalah skema khusus dengan retensi berdasarkan Nilai PO
 */
const SkemaC = ({ data, columns, totalRetencyValue, totalAfterRetency, kumulatifProgressFromBapp, isWorksheetBaDisplay }) => {
    const percentRetency = data?.PotongDiakhir || data?.PercentRetency || 0;
    const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0);
    const potongDiakhir = parseFloat(data?.PotongDiakhir || 0);
    const progressBast = (workProgressPercent + potongDiakhir).toFixed(2);
    
    // Determine guarantee status
    const hasGuarantee = data?.WithGuarantee === true || data?.WithGuarantee === 'Y' || data?.WithGuarantee === 1;
    const guaranteeLabel = hasGuarantee ? 'With Guarantee' : 'Tanpa Guarantee';
    
    // Determine max progress
    const maxProgress = data?.CustomMaxProgress || 94.5;
    
    return (
        <>
            {/* BAST Label */}
            <tr>
                <td
                    className="border p-2 text-md text-right font-semibold"
                    colSpan={columns.length - 1}
                >
                    BAST ({guaranteeLabel}, Potong Diakhir, Realisasi Tidak Sama, Max {maxProgress}%)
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

            {/* Kumulatif Progres - Menampilkan WorkProgressPercent dari kumulatif BAPP */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Kumulatif Progres
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">
                    {workProgressPercent.toFixed(2)}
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
                    {formatCurrency(data?.ProgressValue, data?.Currency)}
                </td>
            </tr>

            {/* Nilai Retensi - Berdasarkan ProjectValue */}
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

            {/* Progress BAST - SELALU DITAMPILKAN untuk Skema C (dengan atau tanpa guarantee) */}
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Progress BAST
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">
                    {progressBast}
                </td>
            </tr>

            {/* Total akan ditampilkan di parent component */}
        </>
    );
};

export default SkemaC;
