import React from 'react';
import { formatCurrency } from '@/lib/utils';

/**
 * SKEMA B: Potong Proporsional Penagihan, Realisasi Sama dengan Nilai Jasa (100%)
 * 
 * Karakteristik:
 * - Guarantee: ✅/❌ Bisa Ada/Tidak
 * - Jenis Potongan: Potong Proporsional (pada penagihan)
 * - Realisasi: Sama dengan Nilai Jasa (100%)
 * - Max Progress: 100%
 * 
 * Database Flags:
 * - WithGuarantee = 0/1 / 'N'/'Y' / false/true (bisa keduanya)
 * - WithPotongProposional = 1 / 'Y' / true
 * - PotongProposional = 5 (%)
 * - RealisasiSama = 1 / 'Y' / true
 * - RealisasiTidakSama = 0 / 'N' / false
 * 
 * Formula:
 * 1. Nilai Jasa (PO): 200.000.000
 * 2. Retensi 5%: 10.000.000 (nilai auto terinput berdasarkan 5% × Nilai PO)
 * 
 * BAST I:
 * - Kumulatif Progres: 100% (berdasarkan kumulatif BAPP)
 * - Kumulatif Pembayaran: 200.000.000 (berdasarkan kumulatif BAPP)
 * - Retensi: 10.000.000 (nilai ini harus sama dengan nilai awal yang diinput; 
 *   jika tidak sama maka BAST tidak bisa ter-generate)
 * 
 * BAST II:
 * - Retensi: 10.000.000 (mengacu pada BAST I)
 * - Potongan Retensi: Diisi apabila terdapat biaya perbaikan selama masa pemeliharaan
 *   yang mengakibatkan pengurangan retensi
 * - Nilai BAST II: 10.000.000 (atau berkurang jika ada potongan)
 * 
 * Footer Display:
 * - Total Transaction Value (Kumulatif Pembayaran)
 * - Retency (%)
 * - Kumulatif Progres (100%)
 * - Kumulatif Pembayaran
 * - Retensi
 * - Total
 * 
 * Note: Retensi harus sama dengan nilai awal yang diinput ke sistem,
 *       jika tidak sama maka BAST tidak bisa ter-generate
 */
const SkemaB = ({ data, columns, totalRetencyValue, totalAfterRetency, kumulatifPembayaran, isWorksheetBaDisplay }) => {
    const percentRetency = data?.PotongProposional || data?.PercentRetency || 0;
    const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0);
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
                    BAST ({guaranteeLabel}, Potong Proporsional, Realisasi Sama)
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

            {/* Kumulatif Progres - 100% untuk Skema B */}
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
                    {formatCurrency(kumulatifPembayaran || data?.ProgressValue, data?.Currency)}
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

            {/* Total akan ditampilkan di parent component */}
        </>
    );
};

export default SkemaB;
