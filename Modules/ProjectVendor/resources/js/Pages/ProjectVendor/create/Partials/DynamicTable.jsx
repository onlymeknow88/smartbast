import { Autocomplete, AutocompleteItem, Button, Checkbox, Input, Tooltip } from '@heroui/react';
import { ChevronDown, ChevronUp, CircleAlert } from 'lucide-react';
import React, { useEffect, useState } from 'react';
import { cn, formatCurrency, formatNumber, formatWithoutRupiah } from '@/lib/utils';

import SkemaSelector from '../components/SkemaSelector';
import { showErrorToast } from '@/lib/toastUtlis';
import { useLanguage } from '@/hooks/useLanguage';

const DynamicTable = ({
    setData,
    data,
    units,
    errors,
    handleCloseDialog,
    handleIsActiveButton,
    isActiveSubmit,
    setActiveSubmit,
    worksheetBa,
    dataBast,
}) => {
    const { t } = useLanguage();
    // Move variable definitions above useEffect hooks to avoid ReferenceError
    const hasBastData =
        data?.BAType === 'BAST' &&
        dataBast &&
        typeof dataBast === 'object' &&
        !Array.isArray(dataBast) &&
        dataBast.BAType === 'BAST' &&
        dataBast.summary;

    const isWorksheetBa =
        data?.BAType === 'BAST' &&
        (!data?.worksheet_projects || data.worksheet_projects.length === 0) &&
        worksheetBa &&
        worksheetBa.length > 0;

    const columns = isWorksheetBa
        ? [
              t('colDocNum'),
              '#',
              t('colCostComponent'),
              t('colPONo'),
              t('colTotalUsed'),
              t('colRealisation'),
              t('colUnit'),
              t('colUnitPrice'),
              t('colInvoice'),
              t('colTotalPerBAPP'),
          ]
        : ['#', t('colCostComponent'), t('colPONo'), t('colTotalUsed'), t('colRealisation'), t('colUnit'), t('colUnitPrice'), t('colInvoice')];

    // Determine which data to display
    const displayData = React.useMemo(() => {
        return hasBastData
            ? []
            : data?.worksheet_projects && data.worksheet_projects.length > 0
              ? data.worksheet_projects
              : data?.BAType === 'BAPP'
                ? data?.worksheet_projects || []
                : data?.BAType === 'BAST' && worksheetBa && worksheetBa.length > 0 && !hasBastData
                  ? worksheetBa
                  : [];
    }, [hasBastData, data?.worksheet_projects, data?.BAType, worksheetBa]);

    const groupedByDocNum = React.useMemo(() => {
        if (!isWorksheetBa) return null;
        return displayData.reduce((acc, row) => {
            const docNum = row.berita_acara?.DocNum || '-';
            if (!acc[docNum]) acc[docNum] = [];
            acc[docNum].push(row);
            return acc;
        }, {});
    }, [isWorksheetBa, displayData]);

    const [total, setTotal] = useState(0);
    const [totalRetencyValue, setTotalRetencyValue] = useState(0);
    const [totalAfterRetency, setTotalAfterRetency] = useState(0);
    const [potonganRetency, setPotonganRetency] = useState(0);
    const [nilaiBast, setNilaiBast] = useState(0);
    const [potonganBappSebelumTerakhir, setPotonganBappSebelumTerakhir] = useState(0);
    const [potonganBappTerakhir, setPotonganBappTerakhir] = useState(0);
    const [persenPotonganTerakhir, setPersenPotonganTerakhir] = useState(0);
    const [persenProgressSebelumnya, setPersenProgressSebelumnya] = useState(0);
    const [kumulatifProgres, setKumulatifProgres] = useState(0);
    const [kumulatifPembayaran, setKumulatifPembayaran] = useState(0);
    const [kumulatifProgressFromBapp, setKumulatifProgressFromBapp] = useState(0);
    const [isPotonganUangMukaExpanded, setIsPotonganUangMukaExpanded] = useState(true);

    const [originalWorksheetTotal, setOriginalWorksheetTotal] = useState(0); // Store original total from worksheet
    const [isContractValueExceeded, setIsContractValueExceeded] = useState(false); // Item 7: ContractValue validation
    const [isPOAvailableInsufficient, setIsPOAvailableInsufficient] = useState(false); // Item 8: PO Available validation

    // Calculate cumulative progress percent (WorkProgressPercent - PercentRetency)
    const calculateCumulativeProgressPercent = () => {
        const workProgress = parseFloat(data?.WorkProgressPercent || 0);
        const percentRetency =
            data?.WithPotongDiakhir && data?.PotongDiakhir
                ? parseFloat(data.PotongDiakhir || 0)
                : parseFloat(data?.PercentRetency || 0);
        return (workProgress - percentRetency).toFixed(2);
    };

    // Convert PO data for Select component
    const convertedDataPONum = React.useMemo(() => {
        const uniquePONums = Array.from(new Set(data?.project_pos?.map((item) => item.PONum)));
        return uniquePONums.map((poNum) => ({
            key: poNum,
            value: poNum,
            label: poNum,
        }));
    }, [data?.project_pos]);

    // Perbaikan: Gunakan useCallback untuk menghindari re-render berlebihan
    const calculateTotal = React.useCallback((projects) => {
        if (!projects || projects.length === 0) return 0;
        return projects.reduce((acc, project) => {
            const invoiceValue = parseFloat(project.Invoice);
            if (!isNaN(invoiceValue)) {
                return acc + invoiceValue;
            }
            return acc;
        }, 0);
    }, []);

    // Update data.NilaiTagihan saat adjusment berubah
    useEffect(() => {
        const nilaiTagihanDasar = originalWorksheetTotal || parseFloat(data?.ProgressValue || 0);

        if (data?.isAdjusmentActive && data?.adjusment) {
            const adjusmentNum = parseFloat(data.adjusment) || 0;
            const nilaiTagihanBaru =
                data.adjusmentMode === 'plus' ? nilaiTagihanDasar + adjusmentNum : nilaiTagihanDasar - adjusmentNum;

            const finalValue = Math.round(nilaiTagihanBaru);

            setData((prevData) => {
                if (Number(prevData.NilaiTagihan) === finalValue) return prevData;
                return {
                    ...prevData,
                    NilaiTagihan: finalValue,
                };
            });
        } else {
            setData((prevData) => {
                if (Number(prevData.NilaiTagihan) === Number(nilaiTagihanDasar)) return prevData;
                return {
                    ...prevData,
                    NilaiTagihan: nilaiTagihanDasar,
                };
            });
        }
    }, [data?.isAdjusmentActive, data?.adjusment, data?.adjusmentMode, originalWorksheetTotal, setData]);

    useEffect(() => {
        // Reset total when dialog closes
        if (handleCloseDialog) {
            const originalCloseDialog = handleCloseDialog;
            handleCloseDialog = () => {
                setTotal(0);
                originalCloseDialog();
            };
        }

        const newTotal = calculateTotal(displayData);
        const formattedTotal = Number(newTotal).toFixed(0);
        setTotal(prev => prev !== formattedTotal ? formattedTotal : prev);
        const originalTotalNum = parseFloat(formattedTotal);
        setOriginalWorksheetTotal(prev => prev !== originalTotalNum ? originalTotalNum : prev);

        // Get unique PO numbers from displayData
        const uniquePoNums = Array.from(new Set(displayData.map(row => row.PONum).filter(Boolean)));
        
        // Calculate total matched value of POs
        let totalMatchedValue = 0;
        if (uniquePoNums.length > 0 && data.project_pos) {
            totalMatchedValue = data.project_pos
                .filter(po => uniquePoNums.includes(po.PONum))
                .reduce((sum, po) => sum + parseFloat(po.TotalValue || 0), 0);
        }
        if (totalMatchedValue === 0) {
            totalMatchedValue = parseFloat(data.ProjectValue || 0);
        }

        // Item 7: Validasi Transaction Value (totalMatchedValue/PO) <= Contract Value
        const contractValue = parseFloat(data?.ContractValue || 0);
        if (contractValue > 0 && totalMatchedValue > contractValue) {
            setIsContractValueExceeded(true);
            setActiveSubmit(true);
        } else {
            setIsContractValueExceeded(false);
        }

        // Item 8: Validasi PO Available (RemainingValue) >= ProgressValue baru
        const totalRemaining = (data?.project_pos || []).reduce(
            (sum, po) => sum + parseFloat(po.RemainingValue || 0), 0
        );
        const newProgressValue = parseFloat(formattedTotal || 0);
        if (newProgressValue > 0 && totalRemaining < newProgressValue && totalRemaining > 0) {
            setIsPOAvailableInsufficient(true);
            setActiveSubmit(true);
        } else if (newProgressValue <= 0 || totalRemaining <= 0) {
            setIsPOAvailableInsufficient(false);
        } else {
            setIsPOAvailableInsufficient(false);
        }

        const workProgressPercent =
            totalMatchedValue && Number(formattedTotal) > 0 
                ? ((Number(formattedTotal) / totalMatchedValue) * 100).toFixed(2) 
                : "0";

        if (!data?.isAdjusmentActive) {
            setData((prevData) => {
                if (
                    Number(prevData.ProgressValue) === Number(formattedTotal) &&
                    Number(prevData.NilaiTagihan) === Number(formattedTotal) &&
                    Number(prevData.WorkProgressPercent) === Number(workProgressPercent)
                ) {
                    return prevData;
                }
                return {
                    ...prevData,
                    ProgressValue: formattedTotal,
                    NilaiTagihan: formattedTotal,
                    WorkProgressPercent: workProgressPercent,
                };
            });
        }
    }, [
        handleCloseDialog,
        displayData,
        data?.ProjectValue,
        data?.BAType,
        calculateTotal,
        setData,
        data?.isAdjusmentActive,
    ]);

    const handleInputChange = (value, field, rowIndex) => {
        if (!data?.worksheet_projects) return;

        const updatedProjects = [...data.worksheet_projects];
        let realisasi = 0;

        if (field === 'Realisation') {
            setActiveSubmit(false);
            // Validate realisation input
            if (value === '' || /^[0-9]*\.?[0-9]{0,5}$/.test(value)) {
                realisasi = value;
            } else {
                realisasi = parseFloat(updatedProjects[rowIndex]?.Realisation) || 0;
            }
        } else {
            realisasi = updatedProjects[rowIndex]?.Realisation || 0;
        }

        const unitPrice = parseFloat(updatedProjects[rowIndex]?.UnitPriceRP?.toString().replace(/[^\d.]/g, '') || 0);

        const invoice =
            !isNaN(parseFloat(realisasi)) && isFinite(realisasi) ? (parseFloat(realisasi) * unitPrice).toFixed(2) : '0';

        // Update the specific row
        updatedProjects[rowIndex] = {
            ...updatedProjects[rowIndex],
            [field]: field === 'Realisation' ? realisasi : value,
            ...(field === 'Realisation' && { Invoice: invoice }),
        };

        // Calculate new total
        const newTotal = updatedProjects.reduce((acc, project) => {
            const invoiceValue = parseFloat(project.Invoice);
            if (!isNaN(invoiceValue)) {
                return acc + invoiceValue;
            }
            return acc;
        }, 0);

        const formattedTotal = Number(newTotal).toFixed(0);

        // Get unique PO numbers from updatedProjects
        const uniquePoNums = Array.from(new Set(updatedProjects.map(row => row.PONum).filter(Boolean)));
        
        // Calculate total matched value of POs
        let totalMatchedValue = 0;
        if (uniquePoNums.length > 0 && data.project_pos) {
            totalMatchedValue = data.project_pos
                .filter(po => uniquePoNums.includes(po.PONum))
                .reduce((sum, po) => sum + parseFloat(po.TotalValue || 0), 0);
        }
        if (totalMatchedValue === 0) {
            totalMatchedValue = parseFloat(data.ProjectValue || 0);
        }

        const workProgressPercent =
            totalMatchedValue && formattedTotal > 0 ? ((formattedTotal / totalMatchedValue) * 100).toFixed(2) : 0;

        // Item 7: Validasi Transaction Value (totalMatchedValue/PO) <= Contract Value
        const contractValue = parseFloat(data?.ContractValue || 0);
        if (contractValue > 0 && totalMatchedValue > contractValue) {
            setIsContractValueExceeded(true);
            setActiveSubmit(true);
        } else {
            setIsContractValueExceeded(false);
        }

        // Item 8: Validasi PO Available (RemainingValue) >= ProgressValue baru
        const totalRemaining = (data?.project_pos || []).reduce(
            (sum, po) => sum + parseFloat(po.RemainingValue || 0), 0
        );
        const newProgressValue = parseFloat(formattedTotal || 0);
        if (newProgressValue > 0 && totalRemaining > 0 && totalRemaining < newProgressValue) {
            setIsPOAvailableInsufficient(true);
            setActiveSubmit(true);
        } else {
            setIsPOAvailableInsufficient(false);
        }

        // Jika adjusment aktif, jangan update ProgressValue dan WorkProgressPercent
        if (data?.isAdjusmentActive) {
            setData((prevData) => ({
                ...prevData,
                worksheet_projects: updatedProjects,
                // Explicitly preserve adjusment fields
                isAdjusmentActive: prevData.isAdjusmentActive,
                adjusment: prevData.adjusment,
                adjusmentMode: prevData.adjusmentMode,
            }));
        } else {
            setData((prevData) => ({
                ...prevData,
                worksheet_projects: updatedProjects,
                ProgressValue: formattedTotal,
                WorkProgressPercent: workProgressPercent,
                // Explicitly preserve adjusment fields
                isAdjusmentActive: prevData.isAdjusmentActive,
                adjusment: prevData.adjusment,
                adjusmentMode: prevData.adjusmentMode,
            }));
        }
    };

    // Function to generate labels
    const getLabels = (rows) => {
        if (!rows) return [];

        let alphabetIndex = 0;
        let numberIndex = 1;

        return rows.map((row) => {
            // Check for worksheet_projects structure
            const target = row.Target ?? row.worksheet_projects?.Target;
            const unit = row.Unit ?? row.worksheet_projects?.Unit;
            const unitPrice = row.UnitPriceRP ?? row.worksheet_projects?.UnitPriceRP;

            if (parseFloat(target) === 0 && !unit && !unitPrice) {
                const alphabetLabel = String.fromCharCode(65 + alphabetIndex);
                alphabetIndex++;
                numberIndex = 1;
                return alphabetLabel;
            } else if (parseFloat(target) !== 0 && unit && parseFloat(unitPrice) !== 0) {
                const numericLabel = `${numberIndex}`;
                numberIndex++;
                return numericLabel;
            } else {
                return '';
            }
        });
    };


    // Determine which data to display with priority logic:
    // 1. If hasBastData exists (BAST I with summary) -> hide worksheet, show summary only (displayData = empty)
    // 2. If data.worksheet_projects has data -> show it (user is filling BAPP/BAST)
    // 3. If BAType is BAPP and worksheet_projects exists -> show worksheet_projects (even if empty array)
    // 4. If worksheetBa exists and BAType is BAST and NO dataBast -> show it (display from previous BAPPs)
    // 5. Otherwise show empty
    const totalPerDocNum = React.useMemo(() => {
        if (!groupedByDocNum) return {};
        return Object.entries(groupedByDocNum).reduce((acc, [docNum, rows]) => {
            const total = rows.reduce((sum, row) => sum + (parseFloat(row?.Invoice) || 0), 0);
            acc[docNum] = total;
            return acc;
        }, {});
    }, [groupedByDocNum]);

    useEffect(() => {
        // Skip this calculation for Skema D (Potong Proporsional + Realisasi Tidak Sama)
        const isSkemaD =
            data?.BAType === 'BAST' &&
            data?.WithPotongProposional &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1);

        if (isSkemaD) return;

        const percentRetency =
            data?.WithPotongProposional && data?.PotongProposional
                ? parseFloat(data.PotongProposional)
                : data?.WithPotongDiakhir && data?.PotongDiakhir
                  ? parseFloat(data.PotongDiakhir)
                  : parseFloat(data?.PercentRetency || 0);

        const progressValue = parseFloat(data?.ProgressValue || 0);
        const projectValue = parseFloat(data?.ProjectValue || 0);

        const isSkemaC =
            data?.WithPotongDiakhir &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1);
        const calculatedRetency = isSkemaC
            ? ((projectValue * percentRetency) / 100).toFixed(0)
            : ((progressValue * percentRetency) / 100).toFixed(0);

        const isWithRetency = data?.WithRetency == 1 || data?.WithPotongDiakhir || data?.WithPotongProposional;
        const calculatedAfterRetency = isWithRetency
            ? (progressValue - parseFloat(calculatedRetency)).toFixed(0)
            : progressValue.toFixed(0);

        setTotalRetencyValue(calculatedRetency);
        setTotalAfterRetency(calculatedAfterRetency);

        if (
            data?.WithPotongDiakhir &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1)
        ) {
            if (worksheetBa && worksheetBa.length > 0) {
                const totalInvoiceFromBapp = worksheetBa.reduce((sum, bapp) => {
                    return sum + parseFloat(bapp?.Invoice || 0);
                }, 0);

                const kumulatifProgressPercent =
                    projectValue > 0 ? ((totalInvoiceFromBapp / projectValue) * 100).toFixed(2) : 0;

                setKumulatifProgressFromBapp(kumulatifProgressPercent);
            } else {
                setKumulatifProgressFromBapp(0);
            }
        } else {
            setKumulatifProgressFromBapp(0);
        }

        // Update summary only if values changed
        if (!hasBastData) {
            const newSummary = {
                nilai_retensi: parseFloat(isWithRetency ? calculatedRetency : 0) || 0,
                total_nilai: parseFloat(progressValue) || 0,
                total_nilai_pekerjaan: parseFloat(calculatedAfterRetency) || 0,
            };

            setData((prevData) => {
                if (JSON.stringify(prevData.berita_acara_summary) === JSON.stringify(newSummary)) {
                    return prevData;
                }
                return {
                    ...prevData,
                    berita_acara_summary: newSummary,
                };
            });
        }
    }, [
        data?.PercentRetency,
        data?.ProgressValue,
        data?.WithRetency,
        data?.WithPotongDiakhir,
        data?.PotongDiakhir,
        data?.WithPotongProposional,
        data?.PotongProposional,
        data?.ProjectValue,
        data?.RealisasiSama,
        data?.RealisasiTidakSama,
        data?.CustomMaxProgress,
        hasBastData,
        worksheetBa,
        setData,
    ]);

    // Calculate Nilai BAST when potonganRetency changes
    useEffect(() => {
        if (hasBastData && dataBast?.summary?.nilai_retensi) {
            const nilaiRetensi = totalRetencyValue;
            const potongan = parseFloat(potonganRetency || 0);
            const calculatedNilaiBast = (nilaiRetensi - potongan).toFixed(0);
            setNilaiBast(calculatedNilaiBast);

            // Update berita_acara_summary with nilai_retensi, potongan_retensi and nilai_bast
            setData((prevData) => {
                const newSummary = {
                    ...prevData.berita_acara_summary,
                    nilai_retensi: parseFloat(nilaiRetensi) || 0,
                    potongan_retensi: parseFloat(potongan) || 0,
                    nilai_bast: parseFloat(calculatedNilaiBast) || 0,
                };

                if (JSON.stringify(prevData.berita_acara_summary) === JSON.stringify(newSummary)) {
                    return prevData;
                }

                return {
                    ...prevData,
                    berita_acara_summary: newSummary,
                };
            });
        }
    }, [potonganRetency, dataBast, hasBastData, totalRetencyValue, setData]);

    // Calculate Potongan BAPP Sebelum Terakhir dan Terakhir untuk Skema D (Potong Proporsional)
    useEffect(() => {
        // Skema D applies to BOTH:
        // 1. BAST I (when creating first BAST) - hasBastData = false, worksheetBa has data
        // 2. BAST II+ (when there's already BAST I) - hasBastData = true
        const isSkemaD =
            data?.BAType === 'BAST' &&
            data?.WithPotongProposional &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1);

        if (isSkemaD) {
            // Skema D: Potongan Proporsional, Realisasi Tidak Sama
            //
            // Formula BAST I:
            // Nilai Total: data.ProjectValue (misal: 200.000.000)
            // Retensi: 5% * 200.000.000 = 10.000.000
            //
            // Kumulatif Progres: data.WorkProgressPercent (misal: 99.50%)
            // Kumulatif Pembayaran: data.ProjectValue * data.WorkProgressPercent
            //
            // Potongan BAPP Sebelum Terakhir:
            //   - Percent: misal 50%
            //   - Nilai: 5% * 50% * 200.000.000 = 5.000.000
            //
            // Potongan BAPP Terakhir:
            //   - Percent: 5.05%
            //   - Nilai: 5.05% * (99.50% - 50%) * 200.000.000
            //
            // Retensi Total = Potongan Sebelum Terakhir + Potongan Terakhir
            //   - Percent: misal 50%
            //   - Nilai: 5% * 50% * 200.000.000 = 5.000.000
            //
            // Potongan BAPP Terakhir:
            //   - Percent: 5.05%
            //   - Nilai: 5.05% * (99.50% - 50%) * 200.000.000
            //
            // Retensi Total = Potongan Sebelum Terakhir + Potongan Terakhir

            const nilaiPO = parseFloat(data?.ProjectValue || 0);
            const persenRetensi = parseFloat(data?.PotongProposional || 0); // 5%
            const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0); // 99.50%

            // Total Retensi Target = 5% × 200.000.000
            const totalRetensiTarget = (nilaiPO * persenRetensi) / 100;

            // 1. Hitung Total Progress BAPP Sebelumnya dari data.berita_acara
            let totalProgressSebelumnya = 0; // Total progress dari semua BAPP sebelumnya (dalam %)

            // Ambil WorkProgressPercent dari data.berita_acara
            // PENTING: Ambil SEMUA data.berita_acara KECUALI yang terakhir (yang sedang dibuat)
            // Misal: jika ada BAPP-1 (1%) dan BAPP-2 (0.99%)
            // Maka yang dihitung hanya BAPP-1 (1%) sebagai "sebelumnya"
            // BAPP-2 adalah yang sedang dibuat (current), jadi tidak dihitung
            if (data?.berita_acara && Array.isArray(data.berita_acara) && data.berita_acara.length > 0) {
                // Ambil semua BAPP kecuali yang terakhir
                const bappSebelumnya = data.berita_acara.slice(0, -1);
                totalProgressSebelumnya = bappSebelumnya.reduce((sum, bapp) => {
                    return sum + parseFloat(bapp.WorkProgressPercent || 0);
                }, 0);
            }

            // 2. Hitung Nilai Potongan BAPP Sebelumnya
            // Formula: Nilai PO × Total Progress Sebelumnya × Persen Retensi
            // Misal: 200.000.000 × 1% × 5% = 1.000.000
            const nilaiPotonganSebelumnya = (nilaiPO * totalProgressSebelumnya * persenRetensi) / 10000;

            // Hitung persen potongan sebelumnya dari total retensi
            // Misal: jika nilaiPotonganSebelumnya = 1.000.000 dan totalRetensiTarget = 10.000.000
            // maka: (1.000.000 / 10.000.000) * 100 = 10%
            const persenProgressSebelumnya =
                totalRetensiTarget > 0 ? (nilaiPotonganSebelumnya / totalRetensiTarget) * 100 : 0;

            // 3. Hitung Potongan BAPP Terakhir (Adjustment)
            // Potongan Terakhir = Total Retensi Target - Potongan Sebelumnya
            // Ini adalah adjustment agar kumulatif retensi = nilai awal
            // Misal: 10.000.000 - 1.000.000 = 9.000.000
            const potonganTerakhir = totalRetensiTarget - nilaiPotonganSebelumnya;

            // 4. Hitung Persentase Potongan BAPP Terakhir
            // Formula: (Potongan Terakhir / Nilai Progress Terakhir) × 100
            //
            // Progress Terakhir = Work Progress BAPP yang sedang dibuat (current BAPP)
            // Misal: 0.99%
            //
            // Nilai Progress Terakhir = Nilai PO × Progress Terakhir
            // Misal: 200.000.000 × 0.99% = 1.980.000
            //
            // Percent Terakhir = (9.000.000 / 1.980.000) × 100 = 454.55%

            const nilaiProgressTerakhir = (nilaiPO * workProgressPercent) / 100;
            const persenTerakhir =
                nilaiProgressTerakhir > 0 ? ((potonganTerakhir / nilaiProgressTerakhir) * 100).toFixed(2) : 0;

            // Kumulatif Pembayaran = Nilai PO * Work Progress Percent
            const kumulatifPembayaran = (nilaiPO * workProgressPercent) / 100;

            // Hitung Total After Retency untuk Skema D
            // Total = Kumulatif Pembayaran - Total Retensi Target
            const calculatedAfterRetency = (kumulatifPembayaran - totalRetensiTarget).toFixed(0);

            setPotonganBappSebelumTerakhir(nilaiPotonganSebelumnya.toFixed(0));
            setPotonganBappTerakhir(potonganTerakhir.toFixed(0));
            setPersenPotonganTerakhir(persenTerakhir);
            setPersenProgressSebelumnya(persenProgressSebelumnya.toFixed(2));

            // Set kumulatif progres dan pembayaran untuk display
            setKumulatifProgres(workProgressPercent);
            setKumulatifPembayaran(kumulatifPembayaran.toFixed(0));

            // Set total retensi untuk display
            setTotalRetencyValue(totalRetensiTarget.toFixed(0));
            // Set total after retency untuk display di footer
            setTotalAfterRetency(calculatedAfterRetency);
        }
    }, [
        hasBastData,
        data?.WithPotongProposional,
        data?.RealisasiTidakSama,
        data?.WorkProgressPercent,
        data?.ProjectValue,
        data?.PotongProposional,
        data?.ProgressValue,
        data?.berita_acara,
        worksheetBa,
        dataBast,
    ]);

    const labels = getLabels(displayData);

    // Hitung Adjusment terlebih dahulu - gunakan originalWorksheetTotal sebagai base
    const nilaiTagihanDasar = originalWorksheetTotal || parseFloat(data?.ProgressValue || 0);
    const adjusmentNum = parseFloat(data?.adjusment) || 0;
    const nilaiTagihanBaru = data?.isAdjusmentActive
        ? data?.adjusmentMode === 'plus'
            ? nilaiTagihanDasar + adjusmentNum
            : nilaiTagihanDasar - adjusmentNum
        : nilaiTagihanDasar;

    // Gunakan nilaiTagihanBaru untuk kalkulasi Potongan Uang Muka
    const potonganUangMukaPercent = parseFloat(data?.PotonganUangMuka || 0);
    const potonganUangMukaValue = (potonganUangMukaPercent / 100) * nilaiTagihanBaru || 0;
    const sisaPotonganUangMuka = parseFloat(data?.DpValue || 0) - potonganUangMukaValue;
    return (
        <>
            {/* Tabel Khusus untuk Data BAST Sebelumnya (jika ada) */}
            {hasBastData && data?.BAType == 'BAST' && (
                <div className="lg:w-full overflow-x-auto mb-6">
                    <h3 className="text-lg font-bold text-blue-900 mb-3">
                        BAST{' '}
                        {data?.WithGuarantee === true || data?.WithGuarantee === 'Y' || data?.WithGuarantee === 1
                            ? data?.WithPotongProposional
                                ? data?.RealisasiTidakSama === true ||
                                  data?.RealisasiTidakSama === 'Y' ||
                                  data?.RealisasiTidakSama === 1
                                                    ? '(With Guarantee, Proportional Deduction, Different Realisation)'
                                                    : '(With Guarantee, Proportional Deduction, Same Realisation)'
                                                : data?.WithPotongDiakhir
                                                  ? data?.RealisasiTidakSama === true ||
                                                    data?.RealisasiTidakSama === 'Y' ||
                                                    data?.RealisasiTidakSama === 1
                                                      ? '(With Guarantee, End Deduction, Different Realisation)'
                                                      : '(With Guarantee, End Deduction, Same Realisation)'
                                                  : ''
                                            : data?.WithPotongProposional
                                              ? data?.RealisasiTidakSama === true ||
                                                data?.RealisasiTidakSama === 'Y' ||
                                                data?.RealisasiTidakSama === 1
                                                  ? '(Without Guarantee, Proportional Deduction, Different Realisation)'
                                                  : '(Without Guarantee, Proportional Deduction, Same Realisation)'
                                              : data?.WithPotongDiakhir
                                                ? data?.RealisasiTidakSama === true ||
                                                  data?.RealisasiTidakSama === 'Y' ||
                                                  data?.RealisasiTidakSama === 1
                                                    ? '(Without Guarantee, End Deduction, Different Realisation)'
                                                    : '(Without Guarantee, End Deduction, Same Realisation)'
                                : ''}
                    </h3>
                    <table className="w-full border-collapse">
                        <thead>
                            <tr className="bg-[#043952]">
                                <th className="border p-2 text-left font-semibold text-white">Keterangan</th>
                                <th className="border p-2 font-semibold text-white"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr className="bg-blue-50">
                                <td className="border p-2">
                                    Nilai Retency (
                                    {data?.WithPotongProposional && data?.PotongProposional
                                        ? data.PotongProposional
                                        : data?.WithPotongDiakhir && data?.PotongDiakhir
                                          ? data.PotongDiakhir
                                          : data?.PercentRetency}
                                    %)
                                </td>
                                <td className="border p-2 font-medium">
                                    {data?.WithPotongProposional &&
                                    (data?.RealisasiTidakSama === true ||
                                        data?.RealisasiTidakSama === 'Y' ||
                                        data?.RealisasiTidakSama === 1)
                                        ? formatCurrency(totalRetencyValue, data?.Currency)
                                        : formatCurrency(dataBast.summary.nilai_retensi, data?.Currency)}
                                </td>
                            </tr>
                            <tr className="bg-white">
                                <td className="border p-2">Potongan Retency</td>
                                <td className="border p-2">
                                    <Input
                                        type="text"
                                        size="md"
                                        placeholder="0"
                                        value={formatWithoutRupiah(potonganRetency || 0)}
                                        onChange={(e) => {
                                            const value = e.target.value;
                                            // Remove any non-numeric characters (including commas and dots for formatting)
                                            const cleanValue = value.replace(/[^\d]/g, '');
                                            // Store raw number without formatting
                                            setPotonganRetency(cleanValue);
                                        }}
                                        startContent={<>{data?.Currency === 'IDR' || data?.Currency?.startsWith('IDR') ? 'Rp' : '$'}</>}
                                    />
                                </td>
                            </tr>
                            <tr className="bg-blue-50">
                                <td className="border p-2 font-bold text-right">Nilai BAST</td>
                                <td className="border p-2 font-bold">{formatCurrency(nilaiBast, data?.Currency)}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            )}

            {isWorksheetBa && (
                <style>{`
                    /* Alternating styling per DocNum group */
                    .docnum-group-0.row-parent,
                    .docnum-group-0.row-child,
                    .docnum-group-2.row-parent,
                    .docnum-group-2.row-child,
                    .docnum-group-4.row-parent,
                    .docnum-group-4.row-child,
                    .docnum-group-6.row-parent,
                    .docnum-group-6.row-child {
                        background-color: #F3F8FE;
                    }


                `}</style>
            )}
            {!data?.BAType ? (
                <div className="lg:w-full overflow-x-auto">
                    <table className="w-full min-w-[1000px] border-collapse">
                        <thead>
                            <tr className="bg-[#043952]">
                                {columns.map((column, index) => (
                                    <th
                                        key={index}
                                        className="border p-2 text-left text-[13px] font-semibold text-white"
                                    >
                                        {column}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colSpan={columns.length} className="border p-2 text-center text-md text-red-500">
                                    No data available.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            ) : (
                !hasBastData &&
                (data?.BAType === 'BAPP' || data?.BAType === 'BAST') && (
                    <div className="lg:w-full overflow-x-auto">
                        <table className="w-full min-w-[1000px] border-collapse">
                            <thead>
                                <tr className="bg-[#043952]">
                                    {columns.map((column, index) => (
                                        <th
                                            key={index}
                                            className="border p-2 text-left text-[13px] font-semibold text-white"
                                        >
                                            {column}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {!displayData || displayData.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={columns.length}
                                            className="border p-2 text-center text-md text-red-500"
                                        >
                                            No data available.
                                        </td>
                                    </tr>
                                ) : isWorksheetBa && groupedByDocNum ? (
                                    // Grouped rendering for worksheetBa
                                    Object.entries(groupedByDocNum).map(([docNum, rows], docNumIndex) =>
                                        rows.map((row, rowIdx) => {
                                            const originalIndex = displayData.findIndex((r) => r === row);
                                            const docNumClass = `docnum-group-${docNumIndex}`;
                                            const rowClass =
                                                rowIdx === 0 ? `row-parent ${docNumClass}` : `row-child ${docNumClass}`;
                                            const rowData = row.worksheet_projects;

                                            return (
                                                <tr key={`${docNum}-${rowIdx}`} className={rowClass}>
                                                    {/* DocNum column with rowspan */}
                                                    {rowIdx === 0 && (
                                                        <td className="border p-2 text-md" rowSpan={rows.length}>
                                                            {docNum}
                                                        </td>
                                                    )}

                                                    {/* Label column */}
                                                    <td
                                                        className={cn(
                                                            'border p-2 text-md w-[10px]',
                                                            parseFloat(rowData?.Target) === 0 &&
                                                                !rowData?.Unit &&
                                                                !rowData?.UnitPriceRP
                                                                ? 'font-bold'
                                                                : '',
                                                        )}
                                                    >
                                                        {labels[originalIndex]}
                                                    </td>

                                                    {/* Komponen Biaya */}
                                                    <td
                                                        className={cn(
                                                            'border p-2 text-md',
                                                            parseFloat(rowData?.Target) === 0 &&
                                                                !rowData?.Unit &&
                                                                !rowData?.UnitPriceRP
                                                                ? 'font-bold'
                                                                : '',
                                                        )}
                                                    >
                                                        {rowData?.Group &&
                                                        !rowData?.CostComponent &&
                                                        (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                        !rowData?.Unit &&
                                                        !rowData?.UnitPriceRP
                                                            ? rowData?.Group
                                                            : rowData?.CostComponent}
                                                    </td>

                                                    {/* PO No - read only */}
                                                    <td className="border p-2 text-md w-[250px]">
                                                        <div className="p-2">{row?.PONum || '-'}</div>
                                                    </td>

                                                    {/* Total Used */}
                                                    <td className="border p-2 text-md w-[120px]">
                                                        {formatNumber(row?.SumRealisationByProjectId)}
                                                    </td>

                                                    {/* Realisation - read only */}
                                                    <td className="border p-2 text-md w-10">
                                                        {isWorksheetBa ? (
                                                            <div className="p-2">
                                                                {formatNumber(row?.Realisation) || '-'}
                                                            </div>
                                                        ) : (
                                                            <Input
                                                                aria-label={`Enter realisation value for ${rowData?.CostComponent || 'item'} (row ${rowIdx + 1})`}
                                                                type="text"
                                                                size="md"
                                                                className={`w-[100px] `}
                                                                value={row?.Realisation || ''}
                                                                onChange={(e) =>
                                                                    handleInputChange(
                                                                        e.target.value,
                                                                        'Realisation',
                                                                        rowIdx,
                                                                    )
                                                                }
                                                                classNames={{
                                                                    inputWrapper: `${isActiveSubmit ? 'bg-[#f31260] text-white' : ''}`,
                                                                }}
                                                            />
                                                        )}
                                                    </td>

                                                    {/* Unit */}
                                                    <td className="border p-2 text-md w-[120px]">{rowData?.Unit}</td>

                                                    {/* Unit Price */}
                                                    <td className="border p-2 text-md w-[120px]">
                                                        {rowData?.Group &&
                                                        !rowData?.CostComponent &&
                                                        (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                        !rowData?.Unit &&
                                                        !rowData?.UnitPriceRP
                                                            ? ''
                                                            : formatCurrency(
                                                                  row?.worksheet_projects?.UnitPriceRP,
                                                                  data?.Currency,
                                                              )}
                                                    </td>

                                                    {/* Invoice */}
                                                    <td className="border p-2 text-md w-[180px]">
                                                        {rowData?.Group &&
                                                        !rowData?.CostComponent &&
                                                        (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                        !rowData?.Unit &&
                                                        !rowData?.UnitPriceRP
                                                            ? ''
                                                            : formatCurrency(row?.Invoice || 0, data?.Currency)}
                                                    </td>
                                                    {rowIdx === 0 && isWorksheetBa && (
                                                        <td
                                                            className={cn('border p-2 text-md font-bold', docNumClass)}
                                                            rowSpan={rows.length}
                                                        >
                                                            {formatCurrency(
                                                                totalPerDocNum[docNum].toFixed(0),
                                                                data?.Currency,
                                                            )}
                                                        </td>
                                                    )}
                                                </tr>
                                            );
                                        }),
                                    )
                                ) : (
                                    // Non-grouped rendering for worksheet_projects
                                    displayData.map((row, index) => {
                                        const rowData = row;

                                        return (
                                            <tr key={index}>
                                                <td
                                                    className={cn(
                                                        'border p-2 text-md w-[10px]',
                                                        parseFloat(rowData?.Target) === 0 &&
                                                            !rowData?.Unit &&
                                                            !rowData?.UnitPriceRP
                                                            ? 'font-bold'
                                                            : '',
                                                    )}
                                                >
                                                    {labels[index]}
                                                </td>
                                                <td
                                                    className={cn(
                                                        'border p-2 text-md',
                                                        parseFloat(rowData?.Target) === 0 &&
                                                            !rowData?.Unit &&
                                                            !rowData?.UnitPriceRP
                                                            ? 'font-bold'
                                                            : '',
                                                    )}
                                                >
                                                    {rowData?.Group &&
                                                    !rowData?.CostComponent &&
                                                    (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                    !rowData?.Unit &&
                                                    !rowData?.UnitPriceRP
                                                        ? rowData?.Group
                                                        : rowData?.CostComponent}
                                                </td>
                                                <td className="border p-2 text-md w-[250px]">
                                                    {isWorksheetBa ? (
                                                        // Display PONum for worksheetBa (read-only)
                                                        <div className="p-2">{row?.PONum || '-'}</div>
                                                    ) : rowData?.Group &&
                                                      !rowData?.CostComponent &&
                                                      (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                      !rowData?.Unit &&
                                                      !rowData?.UnitPriceRP ? (
                                                        <></>
                                                    ) : (
                                                        <Autocomplete
                                                            selectedKey={row?.PONum || ''}
                                                            onSelectionChange={(value) =>
                                                                handleInputChange(value, 'PONum', index)
                                                            }
                                                            placeholder="Select PO Number"
                                                            className="w-full"
                                                            allowsCustomValue={true}
                                                            onInputChange={(value) =>
                                                                handleInputChange(value, 'PONum', index)
                                                            }
                                                        >
                                                            {convertedDataPONum?.map((item) => (
                                                                <AutocompleteItem value={item.value} key={item.value}>
                                                                    {item.label}
                                                                </AutocompleteItem>
                                                            ))}
                                                        </Autocomplete>
                                                    )}
                                                </td>
                                                <td className="border p-2 text-md w-[120px]">
                                                    {isWorksheetBa
                                                        ? formatNumber(row?.SumRealisationByProjectId)
                                                        : formatNumber(
                                                              row?.worksheet_bas?.SumRealisationByProjectId || 0,
                                                          )}
                                                </td>
                                                <td className="border p-2 text-md w-10">
                                                    {isWorksheetBa ? (
                                                        // Display Realisation for worksheetBa (read-only)
                                                        <div className="p-2">
                                                            {formatNumber(row?.Realisation) || '-'}
                                                        </div>
                                                    ) : rowData?.Group &&
                                                      !rowData?.CostComponent &&
                                                      (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                      !rowData?.Unit &&
                                                      !rowData?.UnitPriceRP ? (
                                                        ''
                                                    ) : (
                                                        <Input
                                                            aria-label={`Enter realisation value for ${rowData?.CostComponent || 'item'} (row ${index + 1})`}
                                                            type="text"
                                                            size="md"
                                                            className={`w-[100px] `}
                                                            value={row?.Realisation || ''}
                                                            onChange={(e) =>
                                                                handleInputChange(e.target.value, 'Realisation', index)
                                                            }
                                                            classNames={{
                                                                inputWrapper: `${isActiveSubmit ? 'bg-[#f31260] text-white' : ''}`,
                                                            }}
                                                        />
                                                    )}
                                                </td>
                                                <td className="border p-2 text-md w-[120px]">{rowData?.Unit}</td>
                                                <td className="border p-2 text-md w-[250px]">
                                                    {rowData?.Group &&
                                                    !rowData?.CostComponent &&
                                                    (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                    !rowData?.Unit &&
                                                    !rowData?.UnitPriceRP
                                                        ? ''
                                                        : formatCurrency(
                                                              isWorksheetBa
                                                                  ? row?.worksheet_projects?.UnitPriceRP
                                                                  : row?.UnitPriceRP,
                                                              data?.Currency,
                                                          )}
                                                </td>
                                                <td className="border p-2 text-md w-[320px]">
                                                    {rowData?.Group &&
                                                    !rowData?.CostComponent &&
                                                    (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                    !rowData?.Unit &&
                                                    !rowData?.UnitPriceRP
                                                        ? ''
                                                        : formatCurrency(row?.Invoice || 0, data?.Currency)}
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                                {!hasBastData &&
                                    (data?.WithRetency == 1 ||
                                        data?.WithPotongDiakhir ||
                                        data?.WithPotongProposional) &&
                                    data?.BAType == 'BAST' && (
                                        <>
                                            {/* Render Skema Footer using SkemaSelector */}
                                            <SkemaSelector
                                                data={data}
                                                columns={columns}
                                                totalRetencyValue={totalRetencyValue}
                                                totalAfterRetency={totalAfterRetency}
                                                kumulatifProgres={kumulatifProgres}
                                                kumulatifPembayaran={kumulatifPembayaran}
                                                potonganBappSebelumTerakhir={potonganBappSebelumTerakhir}
                                                potonganBappTerakhir={potonganBappTerakhir}
                                                persenProgressSebelumnya={persenProgressSebelumnya}
                                                persenPotonganTerakhir={persenPotonganTerakhir}
                                                kumulatifProgressFromBapp={kumulatifProgressFromBapp}
                                                isWorksheetBa={isWorksheetBa}
                                            />
                                        </>
                                    )}
                                {!hasBastData && data?.BAType === 'BAPP' && (
                                    <>
                                        <tr>
                                            <td
                                                className="border p-2 text-md text-right font-bold"
                                                colSpan={isWorksheetBa ? '8' : '7'}
                                            >
                                                <div className="flex items-center justify-end gap-2">
                                                    <span>Adjusment +/-</span>
                                                    <Checkbox
                                                        isSelected={data?.isAdjusmentActive}
                                                        onValueChange={(checked) => {
                                                            console.log('Adjusment checkbox changed:', checked);
                                                            setData('isAdjusmentActive', checked);
                                                        }}
                                                        size="md"
                                                    />
                                                </div>
                                            </td>

                                            <td className="border py-4 px-2 text-md flex flex-row gap-2 font-bold">
                                                <div className="flex flex-row justify-between gap-2 items-center">
                                                    <Button
                                                        isIconOnly
                                                        color={data?.adjusmentMode === 'plus' ? 'primary' : 'default'}
                                                        onClick={() => {
                                                            console.log('Adjusment mode changed to: plus');
                                                            setData('adjusmentMode', 'plus');
                                                        }}
                                                        disabled={!data?.isAdjusmentActive}
                                                    >
                                                        +
                                                    </Button>
                                                    <Input
                                                        size="md"
                                                        labelPlacement="outside"
                                                        label=""
                                                        isReadOnly={!data?.isAdjusmentActive}
                                                        placeholder="Enter Adjusment"
                                                        value={formatWithoutRupiah(data?.adjusment || 0)}
                                                        onChange={(e) => {
                                                            const value = e.target.value;
                                                            // Remove any non-numeric characters (including commas and dots for formatting)
                                                            const cleanValue = value.replace(/[^\d]/g, '');
                                                            console.log('Adjusment value changed:', cleanValue);
                                                            // Store raw number without formatting
                                                            setData('adjusment', cleanValue);
                                                        }}
                                                        startContent={<>{data?.Currency === 'IDR' || data?.Currency?.startsWith('IDR') ? 'Rp' : '$'}</>}
                                                        className="w-full"
                                                    />
                                                    <Button
                                                        isIconOnly
                                                        color={data?.adjusmentMode === 'minus' ? 'primary' : 'default'}
                                                        onClick={() => {
                                                            console.log('Adjusment mode changed to: minus');
                                                            setData('adjusmentMode', 'minus');
                                                        }}
                                                        disabled={!data?.isAdjusmentActive}
                                                    >
                                                        -
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td
                                                className="border p-2 text-md text-right font-bold"
                                                colSpan={isWorksheetBa ? '8' : '6'}
                                            >
                                                Total
                                            </td>
                                            <td className="border p-2 text-md text-right font-bold">
                                                {data?.Currency}
                                            </td>
                                            <td className="border p-2 text-md flex flex-row gap-2 font-bold">
                                                {data?.BAType === 'BAPP'
                                                    ? formatCurrency(data?.ProgressValue, data?.Currency)
                                                    : formatCurrency(totalAfterRetency, data?.Currency)}{' '}
                                                {isActiveSubmit ? (
                                                    <Tooltip color="danger" content="Nilai Melebihi PO">
                                                        <CircleAlert className="stroke-red-500" />
                                                    </Tooltip>
                                                ) : (
                                                    ''
                                                )}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td
                                                className="border p-2 text-md text-right font-bold"
                                                colSpan={isWorksheetBa ? '8' : '6'}
                                            >
                                                                {t('invoiceAmount')}
                                            </td>
                                            <td className="border p-2 text-md text-right font-bold">
                                                <Input
                                                    startContent={<>{data?.Currency === 'IDR' || data?.Currency?.startsWith('IDR') ? 'Rp' : '$'}</>}
                                                    size="md"
                                                    labelPlacement="outside"
                                                    label=""
                                                    isReadOnly
                                                    placeholder="Invoice Amount"
                                                    value={formatWithoutRupiah(nilaiTagihanBaru || 0)}
                                                />
                                            </td>
                                            <td className="border py-4 px-2 text-md flex flex-row gap-2 font-bold">
                                                {formatCurrency(nilaiTagihanBaru || 0, data?.Currency)}{' '}
                                            </td>
                                        </tr>
                                        {data.DpValue != null && (
                                            <>
                                                {sisaPotonganUangMuka > 0 ? (
                                                    <tr>
                                                        <td
                                                            className="border p-2 text-md text-right font-bold"
                                                            colSpan={isWorksheetBa ? '8' : '6'}
                                                        >
                                                            <div className="flex flex-col">
                                                                {t('downPaymentDeduction')}
                                                                <span className="font-light text-[11px] italic">
                                                                    ({t('downPaymentDeductionHint')})
                                                                </span>
                                                            </div>
                                                        </td>
                                                        <td className="border p-2 text-md text-right font-bold">
                                                            <Input
                                                                size="md"
                                                                labelPlacement="outside"
                                                                label=""
                                                                endContent="%"
                                                                placeholder="Enter Down Payment Deduction %"
                                                                value={data?.PotonganUangMuka}
                                                                onChange={(e) => {
                                                                    const value = e.target.value;
                                                                    const isValidFormat = /^[0-9]*\.?[0-9]{0,2}$/.test(
                                                                        value,
                                                                    );
                                                                    const numericValue = parseFloat(value);

                                                                    if (
                                                                        isValidFormat &&
                                                                        (value === '' ||
                                                                            (numericValue >= 0 && numericValue <= 100))
                                                                    ) {
                                                                        setData('PotonganUangMuka', value);
                                                                    }
                                                                }}
                                                            />
                                                        </td>
                                                        <td className="border py-4 px-2 text-md flex flex-row gap-2 font-bold">
                                                            {formatCurrency(potonganUangMukaValue, data?.Currency)}
                                                        </td>
                                                    </tr>
                                                ) : (
                                                    <tr>
                                                        <td
                                                            className="border p-2 text-md text-right font-bold cursor-pointer hover:bg-gray-50"
                                                            colSpan={isWorksheetBa ? '8' : '6'}
                                                            onClick={() =>
                                                                setIsPotonganUangMukaExpanded(
                                                                    !isPotonganUangMukaExpanded,
                                                                )
                                                            }
                                                        >
                                                            <div className="flex flex-row items-center justify-end gap-2">
                                                                {isPotonganUangMukaExpanded ? (
                                                                    <ChevronUp size={18} />
                                                                ) : (
                                                                    <ChevronDown size={18} />
                                                                )}
                                                                <div className="flex flex-col">
                                                                    {t('downPaymentDeduction')}
                                                                    <span className="font-light text-[11px] italic text-green-600">
                                                                        ({isPotonganUangMukaExpanded ? t('clickToHide') : t('clickToShow')})
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td
                                                            className="border p-2 text-md text-center font-bold text-green-600"
                                                            colSpan="2"
                                                        >
                                                        ✓ {t('done')}
                                                        </td>
                                                    </tr>
                                                )}
                                                {(sisaPotonganUangMuka > 0 || isPotonganUangMukaExpanded) && (
                                                    <tr>
                                                        <td
                                                            className="border p-2 text-md text-right font-bold"
                                                            colSpan={isWorksheetBa ? '8' : '6'}
                                                        >
                                                            <div className="flex flex-col">
                                                                {t('remainingDownPayment')}
                                                                <span className="font-light text-[11px] italic">
                                                                    ({t('remainingDownPaymentHint')})
                                                                </span>
                                                            </div>
                                                        </td>
                                                        <td className="border p-2 text-md text-right font-bold">
                                                            {formatCurrency(data?.DpValue, data?.Currency)} -{' '}
                                                            {formatCurrency(potonganUangMukaValue, data?.Currency)}
                                                        </td>
                                                        <td className="border py-4 px-2 text-md flex flex-row gap-2 font-bold">
                                                            {formatCurrency(sisaPotonganUangMuka, data?.Currency)}
                                                        </td>
                                                    </tr>
                                                )}
                                            </>
                                        )}
                                        {data?.WithRetency == 1 && (
                                            <tr>
                                                <td
                                                    className="border p-2 text-md text-right font-bold"
                                                    colSpan={isWorksheetBa ? '8' : '6'}
                                                >
                                                    <div className="flex flex-col">
                                                        {t('retentionDeduction')}
                                                        <span className="font-light text-[11px] italic">
                                                            {t('retentionDeductionHint1')} <br />
                                                            {t('retentionDeductionHint2')}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="border p-2 text-md text-right font-bold">
                                                    {data.WithPotongDiakhir == 1 && (
                                                        <Input
                                                            size="md"
                                                            labelPlacement="outside"
                                                            endContent="%"
                                                            label=""
                                                            placeholder="Enter Retention Deduction %"
                                                            value={data.PotonganRetensi || 0}
                                                            onChange={(e) => setData('PotonganRetensi', e.target.value)}
                                                            disabled={data.WithPotongDiakhir == 0}
                                                        />
                                                    )}
                                                    {data.WithPotongProposional == 1 && (
                                                        <Input
                                                            size="md"
                                                            labelPlacement="outside"
                                                            endContent="%"
                                                            label=""
                                                            placeholder="Enter Potongan Retensi"
                                                            value={data.PotonganRetensi}
                                                            onChange={(e) => setData('PotonganRetensi', e.target.value)}
                                                            disabled={data.WithPotongProposional == 0}
                                                        />
                                                    )}
                                                </td>
                                                <td className="border py-6 px-2 text-md flex flex-row gap-2 font-bold">
                                                    {data.WithPotongDiakhir == 1 &&
                                                        formatCurrency(
                                                            data.WithPotongDiakhir == 1
                                                                ? (parseFloat(data.PotonganRetensi || 0) / 100) *
                                                                      nilaiTagihanBaru
                                                                : 0,
                                                            data?.Currency,
                                                        )}
                                                    {data.WithPotongProposional == 1 &&
                                                        formatCurrency(
                                                            data.WithPotongProposional == 1
                                                                ? (parseFloat(data.PotonganRetensi || 0) / 100) *
                                                                      nilaiTagihanBaru
                                                                : 0,
                                                            data?.Currency,
                                                        )}
                                                </td>
                                            </tr>
                                        )}
                                    </>
                                )}
                            </tbody>
                        </table>
                    </div>
                )
            )}

            {/* Item 7: Warning Contract Value exceeded */}
            {isContractValueExceeded && (
                <div className="mt-3 rounded-lg bg-red-50 border border-red-300 px-4 py-3 text-sm text-red-700 flex items-start gap-2">
                    <span className="font-bold shrink-0">⚠</span>
                    <span>
                        Total nilai PO ({formatCurrency(
                            (data?.project_pos || []).reduce((sum, po) => sum + parseFloat(po.TotalValue || 0), 0),
                            data?.Currency
                        )}) melebihi Contract Value ({formatCurrency(data?.ContractValue, data?.Currency)}).
                        Pengajuan tidak dapat dilakukan.
                    </span>
                </div>
            )}

            {/* Item 8: Warning PO Available insufficient */}
            {isPOAvailableInsufficient && (
                <div className="mt-3 rounded-lg bg-orange-50 border border-orange-300 px-4 py-3 text-sm text-orange-700 flex items-start gap-2">
                    <span className="font-bold shrink-0">⚠</span>
                    <span>
                        Nilai tagihan ({formatCurrency(parseFloat(total || 0), data?.Currency)}) melebihi sisa PO yang tersedia ({formatCurrency(
                            (data?.project_pos || []).reduce((sum, po) => sum + parseFloat(po.RemainingValue || 0), 0),
                            data?.Currency
                        )}).
                        Pengajuan tidak dapat dilakukan.
                    </span>
                </div>
            )}

            {/* Info: Contract Value dan PO Available */}
            {(data?.ContractValue > 0 || (data?.project_pos || []).some(po => parseFloat(po.RemainingValue || 0) > 0)) && (
                <div className="mt-3 grid grid-cols-2 gap-3">
                    {data?.ContractValue > 0 && (
                        <div className={`rounded-lg border px-3 py-2 text-sm ${isContractValueExceeded ? 'bg-red-50 border-red-200 text-red-700' : 'bg-blue-50 border-blue-200 text-blue-700'}`}>
                            <span className="font-semibold">Contract Value: </span>
                            {formatCurrency(data.ContractValue, data?.Currency)}
                        </div>
                    )}
                    {(data?.project_pos || []).some(po => parseFloat(po.RemainingValue || 0) > 0) && (
                        <div className={`rounded-lg border px-3 py-2 text-sm ${isPOAvailableInsufficient ? 'bg-orange-50 border-orange-200 text-orange-700' : 'bg-green-50 border-green-200 text-green-700'}`}>
                            <span className="font-semibold">PO Available: </span>
                            {formatCurrency(
                                (data?.project_pos || []).reduce((sum, po) => sum + parseFloat(po.RemainingValue || 0), 0),
                                data?.Currency
                            )}
                        </div>
                    )}
                </div>
            )}
        </>
    );
};

export default DynamicTable;
