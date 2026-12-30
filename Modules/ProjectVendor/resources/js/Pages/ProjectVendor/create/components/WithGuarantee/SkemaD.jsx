import React, { useEffect, useState } from 'react';

import { formatCurrency } from '@/lib/utils';

const SkemaD = ({ data, columns }) => {
    // Data dari database
    const projectValue = parseFloat(data?.ProjectValue || 0); // Nilai Jasa (PO)
    const percentRetency = parseFloat(data?.PotongProposional || data?.PercentRetency || 0); // Retensi %
    const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0); // Kumulatif progres BAPP

    // Perhitungan sesuai Excel
    const kumulatifProgres = workProgressPercent;
    const kumulatifPembayaran = (projectValue * kumulatifProgres) / 100;
    const totalRetensiTarget = (projectValue * percentRetency) / 100;

    // Potongan BAPP sebelum terakhir (misal: 95% progres)
    // Asumsi: data.berita_acara berisi BAPP sebelumnya, ambil sum WorkProgressPercent kecuali yang terakhir
    const beritaAcara = Array.isArray(data?.berita_acara) ? data.berita_acara : [];
    const bappSebelumnya = beritaAcara.slice(0, -1);
    const totalProgressSebelumnya = bappSebelumnya.reduce((sum, bapp) => sum + parseFloat(bapp.WorkProgressPercent || 0), 0);

    const potonganBappSebelumTerakhir = (projectValue * totalProgressSebelumnya * percentRetency) / 10000;
    const persenProgressSebelumnya = totalProgressSebelumnya;

    // Potongan BAPP terakhir (adjustment agar total retensi = target)
    const potonganBappTerakhir = totalRetensiTarget - potonganBappSebelumTerakhir;
    const progressTerakhir = kumulatifProgres - totalProgressSebelumnya;
    const nilaiProgressTerakhir = projectValue * progressTerakhir / 100;
    const persenPotonganTerakhir = nilaiProgressTerakhir > 0 ? ((potonganBappTerakhir / nilaiProgressTerakhir) * 100).toFixed(2) : 0;

    const total = kumulatifPembayaran - totalRetensiTarget;

    // Validasi retensi
    const initialRetencyValue = parseFloat(data?.RetencyValue || totalRetensiTarget);
    const [showError, setShowError] = useState(false);

    useEffect(() => {
        const isRetensiValid = Math.abs(totalRetensiTarget - initialRetencyValue) < 0.01;
        setShowError(!isRetensiValid && initialRetencyValue > 0);
    }, [totalRetensiTarget, initialRetencyValue]);

    return (
        <>
            {showError && (
                <tr>
                    <td className="border p-2 bg-red-100 text-red-700 text-center font-bold" colSpan={columns.length}>
                        ⚠️ ERROR: Nilai Retensi ({formatCurrency(totalRetensiTarget, data?.Currency)}) tidak sama dengan nilai awal yang diinput ({formatCurrency(initialRetencyValue, data?.Currency)}). BAST tidak dapat di-generate!
                    </td>
                </tr>
            )}
            <tr>
                <td className="border p-2 text-md text-right font-semibold" colSpan={columns.length - 1}>
                    BAST (With Guarantee, Potong Proporsional, Realisasi Tidak Sama)
                </td>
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
                    {formatCurrency(totalRetensiTarget, data?.Currency)}
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Potongan BAPP sebelum terakhir ({persenProgressSebelumnya}%)
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(potonganBappSebelumTerakhir, data?.Currency)}
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Potongan BAPP terakhir ({persenPotonganTerakhir}%)
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(potonganBappTerakhir, data?.Currency)}
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Progress BAST D
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">{kumulatifProgres}</td>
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

export default SkemaD;
