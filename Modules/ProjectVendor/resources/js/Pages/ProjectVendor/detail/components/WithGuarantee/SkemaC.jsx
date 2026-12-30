import React, { useEffect, useState } from 'react';

import { formatCurrency } from '@/lib/utils';

const SkemaC = ({ data, columns }) => {
    const projectValue = parseFloat(data?.ProjectValue || 0);
    const percentRetency = parseFloat(data?.PotongDiakhir || data?.PercentRetency || 0);
    const maxProgress = parseFloat(data?.CustomMaxProgress || 95);

    // Kumulatif progres: ambil dari BAPP, tapi terlock maxProgress
    const rawProgress = parseFloat(data?.WorkProgressPercent || 0);
    const kumulatifProgres = Math.min(rawProgress, maxProgress);

    const kumulatifPembayaran = (projectValue * kumulatifProgres) / 100;
    const retensi = (projectValue * percentRetency) / 100;
    // Progress BAST sesuai rumus: kumulatif progres + PotongDiakhir
    const progressBast = (kumulatifProgres + percentRetency).toFixed(2);
    const total = kumulatifPembayaran - retensi;

    const initialRetencyValue = parseFloat(data?.RetencyValue || retensi);
    const [showError, setShowError] = useState(false);

    useEffect(() => {
        const isRetensiValid = Math.abs(retensi - initialRetencyValue) < 0.01;
        setShowError(!isRetensiValid && initialRetencyValue > 0);
    }, [retensi, initialRetencyValue]);

    return (
        <>
            {showError && (
                <tr>
                    <td className="border p-2 bg-red-100 text-red-700 text-center font-bold" colSpan={columns.length}>
                        ⚠️ ERROR: Nilai Retensi ({formatCurrency(retensi, data?.Currency)}) tidak sama dengan nilai awal yang diinput ({formatCurrency(initialRetencyValue, data?.Currency)}). BAST tidak dapat di-generate!
                    </td>
                </tr>
            )}
            <tr>
                <td className="border p-2 text-md text-right font-semibold" colSpan={columns.length - 1}>
                    BAST (With Guarantee, Potong Diakhir, Realisasi Tidak Sama, Max {maxProgress}%)
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Total Transaction Value
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">{formatCurrency(data?.ProgressValue, data?.Currency)}</td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Retensi Percent
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">{data?.PercentRetency}</td>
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
            <tr className={showError ? 'bg-red-50' : ''}>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Retensi {showError && <span className="text-red-600">❌</span>}
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className={`border p-2 text-md font-bold ${showError ? 'text-red-600' : ''}`}>
                    {formatCurrency(retensi, data?.Currency)}
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Progress BAST
                </td>
                <td className="border p-2 text-md text-right font-bold">( % )</td>
                <td className="border p-2 text-md font-bold">{progressBast}</td>
            </tr>
            {/* <tr>
                <td className="border p-2 text-md text-right font-bold" colSpan={columns.length - 2}>
                    Total BAST
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>
                <td className="border p-2 text-md font-bold">
                    {formatCurrency(total, data?.Currency)}
                </td>
            </tr> */}
        </>
    );
};

export default SkemaC;