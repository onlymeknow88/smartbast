import { Checkbox, Textarea } from '@heroui/react';
import { cn, formatCurrency } from '@/lib/utils';

import React from 'react';
import { useLanguage } from '@/hooks/useLanguage';

/**
 * CheckProgressTable - Tabel progress percentage yang menyesuaikan dengan skema A, B, C, D
 *
 * Skema ditentukan berdasarkan kombinasi flags:
 * - Skema A: WithGuarantee + WithPotongDiakhir + RealisasiSama
 * - Skema B: WithGuarantee + WithPotongProposional + RealisasiSama
 * - Skema C: WithGuarantee + WithPotongDiakhir + RealisasiTidakSama
 * - Skema D: WithGuarantee + WithPotongProposional + RealisasiTidakSama
 */
const CheckProgressTable = ({
    data,
    totalBAPPPercentage,
    percentRetency,
    sumPercentage,
    isWithDeviasi,
    setIsWithDeviasi,
    setData,
    handleChange,
    setProgressBAST,
    setTargetPercentage
}) => {
    const { t } = useLanguage();
    // Deteksi skema berdasarkan flags
    const isPotongDiakhir = data?.WithPotongDiakhir === 'Yes' || data?.WithPotongDiakhir === 1;
    const isPotongProposional = data?.WithPotongProposional === 'Yes' || data?.WithPotongProposional === 1;
    const isRealisasiSama = data?.RealisasiSama === 'Yes' || data?.RealisasiSama === 1;
    const isRealisasiTidakSama = data?.RealisasiTidakSama === 'Yes' || data?.RealisasiTidakSama === 1;

    // Perhitungan berdasarkan skema
    const projectValue = parseFloat(data?.ProjectValue || 0);
    const progressValue = parseFloat(data?.ProgressValue || 0);
    const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0);
    const maxProgress = parseFloat(data?.CustomMaxProgress || 95);

    let kumulatifProgres = workProgressPercent;
    let kumulatifPembayaran = 0;
    let retensiValue = 0;
    let baseValue = projectValue;
    let skemaLabel = '';
    let targetPercentage = 100; // Default target untuk validasi
    let progressBAST = 0; // Progress BAST yang dihitung sesuai skema

    // SKEMA A: Potong Diakhir + Realisasi Sama
    if (isPotongDiakhir && isRealisasiSama) {
        skemaLabel = `Skema A (Max ${maxProgress}%)`;
        kumulatifProgres = Math.min(workProgressPercent, maxProgress);
        baseValue = projectValue;
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        retensiValue = (baseValue * percentRetency) / 100;
        targetPercentage = maxProgress;
        progressBAST = kumulatifProgres; // Skema A: max progress
    }
    // SKEMA B: Potong Proporsional + Realisasi Sama
    else if (isPotongProposional && isRealisasiSama) {
        skemaLabel = 'Skema B (100%)';
        baseValue = progressValue;
        kumulatifProgres = workProgressPercent;
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        retensiValue = (baseValue * percentRetency) / 100;
        targetPercentage = 100;
        progressBAST = kumulatifProgres; // Skema B: 100%
    }
    // SKEMA C: Potong Diakhir + Realisasi Tidak Sama
    else if (isPotongDiakhir && isRealisasiTidakSama) {
        skemaLabel = `Skema C (Max ${maxProgress}%)`;
        kumulatifProgres = Math.min(workProgressPercent, maxProgress);
        baseValue = projectValue;
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        retensiValue = (baseValue * percentRetency) / 100;
        targetPercentage = maxProgress;
        progressBAST = parseFloat((kumulatifProgres + percentRetency).toFixed(2)); // Skema C: progres + retensi
    }
    // SKEMA D: Potong Proporsional + Realisasi Tidak Sama
    else if (isPotongProposional && isRealisasiTidakSama) {
        skemaLabel = 'Skema D (100%)';
        baseValue = projectValue;
        kumulatifProgres = workProgressPercent;
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        retensiValue = (baseValue * percentRetency) / 100;
        targetPercentage = 100;
        progressBAST = kumulatifProgres; // Skema D: 100%
    }
    // Default (jika tidak ada skema yang match)
    else {
        skemaLabel = 'Default';
        baseValue = projectValue;
        kumulatifPembayaran = (baseValue * workProgressPercent) / 100;
        retensiValue = (baseValue * percentRetency) / 100;
        progressBAST = workProgressPercent;
    }

    const totalProgress = kumulatifPembayaran;

    // Handler untuk checkbox deviasi
    const handleCheckboxChangeWithDeviasi = (checked) => {
        setIsWithDeviasi(checked);
        setData((prev) => ({ ...prev, WithDeviasi: checked ? 1 : 0 }));

        if (!checked) {
            setData((prev) => ({ ...prev, KetDeviasi: '' }));
        }
    };

    // Cek apakah progress tidak sesuai target
    const isProgressMismatch = progressBAST !== targetPercentage;

    // Update parent component dengan progressBAST dan targetPercentage
    React.useEffect(() => {
        if (setProgressBAST) setProgressBAST(progressBAST);
        if (setTargetPercentage) setTargetPercentage(targetPercentage);
    }, [progressBAST, targetPercentage, setProgressBAST, setTargetPercentage]);

    return (
        <>
            <div className="flex items-center space-x-2">
                <div className="grid lg:grid-cols-2 gap-4 w-full">
                    <div className="grid flex-1 gap-2">
                        <h1 className="font-bold">Check Progress Percentage BAST</h1>
                        <div className="flex items-center gap-4">
                            <table className="border-collapse">
                                <thead>
                                    <tr>
                                        <th className="text-[13px] p-2"></th>
                                        <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                            %
                                        </th>
                                        <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                            Value
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                            Total All BAPP
                                        </th>
                                        <td className="border border-gray-300 text-[13px] p-2">
                                            {totalBAPPPercentage}
                                        </td>
                                        <td className="border border-gray-300 text-[13px] p-2">
                                            {formatCurrency(kumulatifPembayaran, data.Currency)}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                            Progress Work
                                        </th>
                                        <td className="border border-gray-300 text-[13px] p-2">
                                            {data.WorkProgressPercent}
                                        </td>
                                        <td className="border border-gray-300 text-[13px] p-2">
                                            {formatCurrency(kumulatifPembayaran, data.Currency)}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                            Retency
                                        </th>
                                        <td className="border border-gray-300 text-[13px] p-2">{percentRetency}</td>
                                        <td className="border border-gray-300 text-[13px] p-2">
                                            {formatCurrency(retensiValue, data.Currency)}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                            Total Progress
                                        </th>
                                        <td
                                            className={cn(
                                                'border border-gray-300 text-[13px] p-2 font-bold',
                                                progressBAST === targetPercentage
                                                    ? 'bg-green-500 text-white'
                                                    : 'bg-red-500 text-white',
                                            )}
                                        >
                                            {progressBAST}
                                        </td>
                                        <td className="border border-gray-300 text-[13px] p-2">
                                            {formatCurrency(totalProgress, data.Currency)}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {/* Deviasi Section - Tampil jika progress tidak sesuai target */}
            {isProgressMismatch && (
                <div className="flex items-center space-x-2 mt-4">
                    <div className="grid lg:grid-cols-2 gap-2 w-full">
                        <div className="grid flex-1 gap-2">
                            <div className="flex items-center space-x-2">
                                <Checkbox onValueChange={handleCheckboxChangeWithDeviasi}>
                                    With Deviasi
                                </Checkbox>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Keterangan Deviasi - Tampil jika checkbox deviasi aktif */}
            {isWithDeviasi && isProgressMismatch && (
                <div className="flex items-center space-x-2 mt-4">
                    <div className="grid lg:grid-cols-1 gap-4 w-full">
                        <div className="grid flex-1 gap-2">
                            <Textarea
                                maxLength={400}
                                label={t('deviationNotes')}
                                labelPlacement="outside"
                                placeholder={t('deviationPlaceholder')}
                                value={data.KetDeviasi || ''}
                                className="mt-1 block w-full h-[140px]"
                                onChange={handleChange}
                                name="KetDeviasi"
                            />
                            <div className="flex justify-between text-[12px] text-gray-500 mt-1">
                                <span>{data.KetDeviasi?.length ?? 0}/400</span>
                                {data.KetDeviasi?.length === 400 && (
                                    <span className="text-red-500">Maximum limit reached</span>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
};

export default CheckProgressTable;
