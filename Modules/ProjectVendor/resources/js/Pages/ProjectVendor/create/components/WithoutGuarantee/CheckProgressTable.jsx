import { Checkbox, Textarea } from '@heroui/react';
import { cn, formatCurrency } from '@/lib/utils';

import React from 'react';
import { useLanguage } from '@/hooks/useLanguage';

/**
 * CheckProgressTable - Tabel progress percentage untuk TANPA GUARANTEE
 *
 * Deteksi otomatis skema berdasarkan flags:
 * - Skema A: WithPotongDiakhir + RealisasiSama
 * - Skema B: WithPotongProposional + RealisasiSama
 * - Skema C: WithPotongDiakhir + RealisasiTidakSama
 * - Skema D: WithPotongProposional + RealisasiTidakSama
 */
const CheckProgressTable = ({
    data,
    totalBAPPPercentage,
    sumPercentage,
    isWithDeviasi,
    setIsWithDeviasi,
    setData,
    handleChange,
    setProgressBAST,
    setTargetPercentage
}) => {
    const { t } = useLanguage();
    // Deteksi skema berdasarkan flags (support multiple formats)
    const isPotongDiakhir = data?.WithPotongDiakhir === 'Yes' ||
                           data?.WithPotongDiakhir === 'Y' ||
                           data?.WithPotongDiakhir === 1 ||
                           data?.WithPotongDiakhir === true;

    const isPotongProposional = data?.WithPotongProposional === 'Yes' ||
                               data?.WithPotongProposional === 'Y' ||
                               data?.WithPotongProposional === 1 ||
                               data?.WithPotongProposional === true;

    const isRealisasiSama = data?.RealisasiSama === 'Yes' ||
                           data?.RealisasiSama === 'Y' ||
                           data?.RealisasiSama === 1 ||
                           data?.RealisasiSama === true;

    const isRealisasiTidakSama = data?.RealisasiTidakSama === 'Yes' ||
                                data?.RealisasiTidakSama === 'Y' ||
                                data?.RealisasiTidakSama === 1 ||
                                data?.RealisasiTidakSama === true;

    // Debug: Log flags untuk troubleshooting
    console.log('CheckProgressTable Flags:', {
        WithPotongDiakhir: data?.WithPotongDiakhir,
        WithPotongProposional: data?.WithPotongProposional,
        RealisasiSama: data?.RealisasiSama,
        RealisasiTidakSama: data?.RealisasiTidakSama,
        isPotongDiakhir,
        isPotongProposional,
        isRealisasiSama,
        isRealisasiTidakSama
    });

    // Perhitungan berdasarkan skema (sama seperti WithGuarantee, tapi tanpa guarantee)
    const projectValue = parseFloat(data?.ProjectValue || 0);
    const progressValue = parseFloat(data?.ProgressValue || 0);
    const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0);
    const maxProgress = parseFloat(data?.CustomMaxProgress || 95);
    const percentRetency = parseFloat(data?.PotongDiakhir || data?.PotongProposional || data?.PercentRetency || 0);

    let kumulatifProgres = workProgressPercent;
    let kumulatifPembayaran = 0;
    let totalBAPPValue = 0; // Nilai untuk Total All BAPP
    let progressWorkValue = 0; // Nilai untuk Progress Work
    let baseValue = projectValue;
    let skemaLabel = '';
    let targetPercentage = 100;
    let progressBAST = 0;

    // SKEMA A: Potong Diakhir + Realisasi Sama
    if (isPotongDiakhir && isRealisasiSama) {
        skemaLabel = `Skema A (Max ${maxProgress}%)`;
        baseValue = projectValue;
        totalBAPPValue = (baseValue * totalBAPPPercentage) / 100;
        progressWorkValue = (baseValue * workProgressPercent) / 100;
        // Untuk pembayaran, potong maksimal 95%
        kumulatifProgres = Math.min(workProgressPercent, maxProgress);
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        targetPercentage = maxProgress;
        // PENTING: progressBAST menggunakan workProgressPercent asli untuk validasi
        // Jika user input 100%, progressBAST = 100, targetPercentage = 95 → MISMATCH
        progressBAST = workProgressPercent;

        console.log('Skema A Calculation:', {
            workProgressPercent,
            maxProgress,
            kumulatifProgres,
            targetPercentage,
            progressBAST,
            isMatch: progressBAST === targetPercentage
        });
    }
    // SKEMA B: Potong Proporsional + Realisasi Sama
    else if (isPotongProposional && isRealisasiSama) {
        skemaLabel = 'Skema B (100%)';
        baseValue = progressValue;
        kumulatifProgres = workProgressPercent;
        totalBAPPValue = (baseValue * totalBAPPPercentage) / 100;
        progressWorkValue = (baseValue * workProgressPercent) / 100;
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        targetPercentage = 100;
        progressBAST = kumulatifProgres;
    }
    // SKEMA C: Potong Diakhir + Realisasi Tidak Sama
    else if (isPotongDiakhir && isRealisasiTidakSama) {
        skemaLabel = `Skema C (Max ${maxProgress}%)`;
        baseValue = projectValue;
        totalBAPPValue = (baseValue * totalBAPPPercentage) / 100;
        progressWorkValue = (baseValue * workProgressPercent) / 100;
        // Untuk pembayaran, potong maksimal 95%
        kumulatifProgres = Math.min(workProgressPercent, maxProgress);
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        targetPercentage = maxProgress;
        // Skema C: progressBAST = workProgressPercent + retensi
        progressBAST = parseFloat((workProgressPercent + percentRetency).toFixed(2));
    }
    // SKEMA D: Potong Proporsional + Realisasi Tidak Sama
    else if (isPotongProposional && isRealisasiTidakSama) {
        skemaLabel = 'Skema D (100%)';
        baseValue = projectValue;
        kumulatifProgres = workProgressPercent;
        totalBAPPValue = (baseValue * totalBAPPPercentage) / 100;
        progressWorkValue = (baseValue * workProgressPercent) / 100;
        kumulatifPembayaran = (baseValue * kumulatifProgres) / 100;
        targetPercentage = 100;
        progressBAST = kumulatifProgres;
    }
    // Default: Tanpa skema (hanya WorkProgressPercent)
    else {
        skemaLabel = 'Tanpa Guarantee (100%)';
        baseValue = projectValue;
        kumulatifProgres = workProgressPercent;
        totalBAPPValue = (baseValue * totalBAPPPercentage) / 100;
        progressWorkValue = (baseValue * workProgressPercent) / 100;
        kumulatifPembayaran = (baseValue * workProgressPercent) / 100;
        targetPercentage = 100;
        progressBAST = workProgressPercent;
    }

    // Update parent component dengan progressBAST dan targetPercentage
    React.useEffect(() => {
        if (setProgressBAST) setProgressBAST(progressBAST);
        if (setTargetPercentage) setTargetPercentage(targetPercentage);
    }, [progressBAST, targetPercentage, setProgressBAST, setTargetPercentage]);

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
                                            {formatCurrency(totalBAPPValue, data.Currency)}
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
                                            {formatCurrency(progressWorkValue, data.Currency)}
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
                                        <td className="border border-gray-300 text-[13px] p-2 font-bold">
                                            {formatCurrency(kumulatifPembayaran, data.Currency)}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {/* Deviasi Section - Muncul jika progress tidak 100% */}
            {isProgressMismatch && (
                <>
                    <div className="flex items-start gap-2 mt-4">
                        <Checkbox
                            isSelected={isWithDeviasi}
                            onValueChange={handleCheckboxChangeWithDeviasi}
                            size="md"
                        >
                            <span className="text-sm">
                               With Deviasi
                            </span>
                        </Checkbox>
                    </div>

                    {isWithDeviasi && isProgressMismatch && (
                        <div className="mt-4">
                            <Textarea
                                label={t('deviationNotes')}
                                labelPlacement="outside"
                                placeholder={t('deviationPlaceholder')}
                                value={data.KetDeviasi || ''}
                                name="KetDeviasi"
                                onChange={handleChange}
                                minRows={3}
                                maxRows={5}
                                description={`${data.KetDeviasi?.length || 0}/400 characters`}
                                classNames={{
                                    input: 'resize-y',
                                }}
                                required
                            />
                        </div>
                    )}
                </>
            )}
        </>
    );
};

export default CheckProgressTable;
