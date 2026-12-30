import React, { useState, useEffect } from 'react';
import { formatCurrency } from '@/lib/utils';

const SkemaB = ({ data, columns }) => {
    const progressValue = parseFloat(data?.ProgressValue || 0);
    const percentRetency = parseFloat(data?.PotongProposional || data?.PercentRetency || 0);
    const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0);
    const initialRetencyValue = parseFloat(data?.RetencyValue || 0); // Nilai retensi awal yang diinput

    // Skema B: RealisasiSama, WithPotongProposional, WithGuarantee
    const kumulatifProgres = workProgressPercent;
    const kumulatifPembayaran = progressValue * (kumulatifProgres / 100);
    const retensi = progressValue * (percentRetency / 100);
    const total = kumulatifPembayaran - retensi;

    // Validasi: Retensi harus sama dengan nilai awal yang diinput
    const [showError, setShowError] = useState(false);
    
    useEffect(() => {
        // Toleransi untuk floating point comparison (0.01)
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
                    BAST (With Guarantee, Potong Proporsional, Realisasi Sama, 100%)
                </td>
            </tr>
            <tr>
                <td className="border p-2 text-md text-right" colSpan={columns.length - 2}>
                    Total Transaction Value
                </td>
                <td className="border p-2 text-md text-right font-bold">{data?.Currency}</td>   
                <td className="border p-2 text-md font-bold">{formatCurrency(progressValue, data?.Currency)}</td>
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

export default SkemaB;