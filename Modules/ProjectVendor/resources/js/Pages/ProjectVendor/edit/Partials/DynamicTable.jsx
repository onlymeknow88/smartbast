import { Autocomplete, AutocompleteItem, Button, Checkbox, Input, Tooltip } from '@heroui/react';
import { ChevronDown, ChevronUp, CircleAlert, Pencil, Save, Trash2 } from 'lucide-react';
import { cn, formatCurrency, formatNumber, formatWithoutRupiah } from '@/lib/utils';
import { useCallback, useEffect, useMemo, useState } from 'react';

import SkemaSelector from '../components/SkemaSelector';
import callAPI from '@/config/callAPI';
import { useLanguage } from '@/hooks/useLanguage';

const DynamicTable = ({
    isActiveSubmit,
    setActiveSubmit,
    setData,
    data,
    units,
    errors,
    handleCloseDialog,
    worksheetBa = [],
    dataBast,
    currentSummary = null, // Summary dari BAST yang sedang di-edit (bukan BAST I)
}) => {
    const { t } = useLanguage();
    // Check if dataBast has valid data (BAST I with summary)
    // Jika dataBast null, cek dari data.BAType === 'BAST' untuk menampilkan worksheet table
    const hasBastData =
        dataBast &&
        typeof dataBast === 'object' &&
        !Array.isArray(dataBast) &&
        dataBast.BAType === 'BAST' &&
        dataBast.summary;

    // Fallback: jika dataBast null tapi data.BAType adalah BAST, anggap ini BAST tanpa data sebelumnya
    const isBastType = !dataBast && data?.BAType === 'BAST';

    // Kondisi untuk menampilkan current summary (summary dari BAST yang sedang di-edit)
    const shouldShowCurrentSummary = currentSummary && data?.BAType == 'BAST';

    // Hitung jumlah BAST yang sudah ada (untuk menentukan apakah ini BAST I atau BAST II+)
    const bastCount = data?.berita_acara?.filter(ba => ba.BAType === 'BAST').length || 0;

    // Kondisi tambahan: tabel BAST sebelumnya hanya muncul jika bastCount > 1 (bukan BAST pertama)
    const shouldShowBastPreviousSummary = hasBastData && bastCount > 1;

    // Determine if worksheetBa display mode (read-only with grouping)
    const isWorksheetBa =
        data?.BAType === 'BAST' &&
        (!data?.worksheet_bas || data.worksheet_bas.length === 0) &&
        worksheetBa &&
        worksheetBa.length > 0;

    const columns = isWorksheetBa
        ? [
              t('colDocNum'),
              '#',
              t('colCostComponent'),
              t('colPONo'),
              t('colTotalUsed'),
              'Realization',
              t('colUnit'),
              t('colUnitPrice'),
              t('colInvoice'),
              t('colTotalPerBAPP'),
          ]
        : ['#', t('colCostComponent'), t('colPONo'), t('colTotalUsed'), 'Realization', t('colUnit'), t('colUnitPrice'), t('colInvoice'), t('colAction')];

    const convertedDataPONum = useMemo(() => {
        const uniquePONums = Array.from(new Set(data.project_pos?.map((item) => item.PONum)));
        return uniquePONums.map((poNum) => ({
            value: poNum,
            label: poNum,
        }));
    }, [data.project_pos]);

    const [total, setTotal] = useState(0);
    const [editingIndex, setEditingIndex] = useState(null);
    const [isEditActive, setEditActive] = useState(false);
    const [potonganRetency, setPotonganRetency] = useState(0);
    const [nilaiBast, setNilaiBast] = useState(0);
    const [potonganRetencyEdit, setPotonganRetencyEdit] = useState(0); // For editing current summary
    const [totalNilaiPekerjaanEdit, setTotalNilaiPekerjaanEdit] = useState(0); // Calculated value
    const [isEditingPotongan, setIsEditingPotongan] = useState(false); // Track if input is being edited
    const [isInitialLoadDone, setIsInitialLoadDone] = useState(false); // Track if initial data has been loaded

    // State untuk SkemaSelector
    const [totalRetencyValue, setTotalRetencyValue] = useState(0);
    const [totalAfterRetency, setTotalAfterRetency] = useState(0);
    const [potonganBappSebelumTerakhir, setPotonganBappSebelumTerakhir] = useState(0);
    const [potonganBappTerakhir, setPotonganBappTerakhir] = useState(0);
    const [persenPotonganTerakhir, setPersenPotonganTerakhir] = useState(0);
    const [persenProgressSebelumnya, setPersenProgressSebelumnya] = useState(0);
    const [kumulatifProgres, setKumulatifProgres] = useState(0);
    const [kumulatifPembayaran, setKumulatifPembayaran] = useState(0);
    const [kumulatifProgressFromBapp, setKumulatifProgressFromBapp] = useState(0);
    const [isPotonganUangMukaExpanded, setIsPotonganUangMukaExpanded] = useState(true);

    const [originalWorksheetTotal, setOriginalWorksheetTotal] = useState(0); // Store original total from worksheet

    // Load initial adjusment values dari data (ketika edit existing BAPP/BAST)
    useEffect(() => {
        // Data sudah ada dari backend, tidak perlu set apapun
        // Form data sudah otomatis ter-load dari useForm
    }, []); // Run once on mount

    // Load potongan_retensi dari currentSummary jika ada (untuk BAST II yang sudah di-save draft)
    // HANYA LOAD SEKALI saat component mount, tidak terus-menerus reset
    useEffect(() => {
        if (currentSummary && !isInitialLoadDone) {
            // Database hanya punya: total_nilai, nilai_retensi, total_nilai_pekerjaan
            // Di database:
            // - total_nilai = potongan_retency (nilai yang diinput user)
            // - nilai_retensi = nilai retency dari perhitungan
            // - total_nilai_pekerjaan = hasil kalkulasi (nilai_retensi - potongan_retency)

            const potonganFromDB = parseFloat(currentSummary.total_nilai || 0);
            setPotonganRetencyEdit(potonganFromDB);

            // Update berita_acara_summary di data
            setData((prevData) => ({
                ...prevData,
                berita_acara_summary: {
                    nilai_retensi: currentSummary.nilai_retensi || 0,
                    total_nilai: potonganFromDB, // Ini adalah potongan_retency
                    total_nilai_pekerjaan: currentSummary.total_nilai_pekerjaan || 0,
                },
            }));

            // Mark initial load as done
            setIsInitialLoadDone(true);
        }
    }, [currentSummary, isInitialLoadDone, setData]);


    // Determine which data to display
    // Prioritas: data.worksheet_bas (yang sedang di-edit) > worksheetBa (history/BAST previous)
    const displayData = useMemo(() => {
        return data?.worksheet_bas && data.worksheet_bas.length > 0
            ? data.worksheet_bas
            : isWorksheetBa
              ? worksheetBa
              : [];
    }, [data?.worksheet_bas, isWorksheetBa, worksheetBa]);

    // Perbaikan: Gunakan useCallback untuk menghindari re-render berlebihan
    const calculateTotal = useCallback((projects) => {
        if (!projects || projects.length === 0) return 0;

        return projects.reduce((acc, project) => {
            const invoiceValue = parseFloat(project?.Invoice || 0);
            if (!isNaN(invoiceValue) && isFinite(invoiceValue)) {
                return acc + invoiceValue;
            }
            return acc;
        }, 0);
    }, []);

    // Sync total and ProgressValue whenever displayData changes
    useEffect(() => {
        const newTotal = calculateTotal(displayData);
        const formattedTotal = Number(newTotal).toFixed(0);
        
        // Update local total state for display
        setTotal(prev => prev !== formattedTotal ? formattedTotal : prev);
        const originalTotalNum = parseFloat(formattedTotal);
        setOriginalWorksheetTotal(prev => prev !== originalTotalNum ? originalTotalNum : prev);

        // If data is empty, reset values
        if (displayData.length === 0) {
            setData((prevData) => ({
                ...prevData,
                ProgressValue: 0,
                NilaiTagihan: 0,
                WorkProgressPercent: 0,
            }));
        } else {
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

            // Update ProgressValue dan WorkProgressPercent
            const workProgressPercent =
                totalMatchedValue && formattedTotal > 0
                    ? ((parseFloat(formattedTotal) / totalMatchedValue) * 100).toFixed(2)
                    : '0';

            // Hanya update jika bukan mode adjusment (karena adjusment punya logic sendiri)
            if (!data?.isAdjusmentActive) {
                // Gunakan functional update dan cek perubahan nilai untuk mencegah loop
                setData((prevData) => {
                    if (Number(prevData.ProgressValue) === Number(formattedTotal) && 
                        Number(prevData.WorkProgressPercent) === Number(workProgressPercent)) {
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
        }
    }, [displayData, calculateTotal, data.ProjectValue, data?.isAdjusmentActive, setData]);

    // Calculate summary for BAST (only if no dataBast)
    useEffect(() => {
        if (!hasBastData && data?.BAType === 'BAST') {
            const percentRetency = parseFloat(data?.PercentRetency || 0);
            const progressValue = parseFloat(data?.ProgressValue || 0);
            const calculatedRetency = ((progressValue * percentRetency) / 100).toFixed(0);
            const calculatedAfterRetency =
                data?.WithRetency == 1
                    ? (progressValue - parseFloat(calculatedRetency)).toFixed(0)
                    : progressValue.toFixed(0);

            setData((prevData) => {
                const newSummary = {
                    nilai_retensi: parseFloat(data?.WithRetency == 1 ? calculatedRetency : 0) || 0,
                    total_nilai: parseFloat(progressValue) || 0,
                    total_nilai_pekerjaan: parseFloat(calculatedAfterRetency) || 0,
                };
                
                // Deep comparison sederhana
                if (JSON.stringify(prevData.berita_acara_summary) === JSON.stringify(newSummary)) {
                    return prevData;
                }

                return {
                    ...prevData,
                    berita_acara_summary: newSummary,
                };
            });
        }
    }, [data?.PercentRetency, data?.ProgressValue, data?.WithRetency, data?.BAType, hasBastData, setData]);

    // Calculate Nilai BAST when potonganRetency changes (for BAST II)
    // Atau gunakan nilai dari currentSummary jika sedang edit
    // Note: potongan_retensi dan nilai_bast TIDAK disimpan di database, hanya untuk display
    useEffect(() => {
        if (hasBastData && dataBast?.summary?.nilai_retensi) {
            const nilaiRetensi = parseFloat(dataBast.summary.nilai_retensi || 0);
            const potongan = parseFloat(potonganRetency || 0);
            const calculatedNilaiBast = (nilaiRetensi - potongan).toFixed(0);

            setNilaiBast(calculatedNilaiBast);

            // Update berita_acara_summary dengan field yang ADA di database saja
            // Database columns: total_nilai, nilai_retensi, total_nilai_pekerjaan
            setData((prevData) => {
                const newSummary = {
                    nilai_retensi: nilaiRetensi,
                    total_nilai: dataBast.summary.total_nilai || 0,
                    total_nilai_pekerjaan: dataBast.summary.total_nilai_pekerjaan || 0,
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
    }, [potonganRetency, dataBast, hasBastData, currentSummary, setData]);

    // Calculate total_nilai_pekerjaan when editing current summary (potonganRetencyEdit changes)
    useEffect(() => {
        if (currentSummary && currentSummary.nilai_retensi) {
            const nilaiRetensi = parseFloat(currentSummary.nilai_retensi || 0);
            const potongan = parseFloat(potonganRetencyEdit || 0);
            const calculatedTotal = (nilaiRetensi - potongan).toFixed(0);

            setTotalNilaiPekerjaanEdit(calculatedTotal);

            // Update berita_acara_summary
            // total_nilai = potongan_retency yang diinput user
            // total_nilai_pekerjaan = hasil kalkulasi
            setData((prevData) => {
                const newSummary = {
                    nilai_retensi: nilaiRetensi,
                    total_nilai: potongan, // Simpan potongan_retency ke total_nilai
                    total_nilai_pekerjaan: parseFloat(calculatedTotal),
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
    }, [potonganRetencyEdit, currentSummary, setData]);

    // Calculate retency values for SkemaSelector (mirip dengan create/DynamicTable.jsx)
    useEffect(() => {
        // Skip this calculation for Skema D (Potong Proporsional + Realisasi Tidak Sama)
        const isSkemaD =
            data?.BAType === 'BAST' &&
            data?.WithPotongProposional &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1);

        if (isSkemaD) {
            return;
        }

        // Trigger: Prioritize WithPotongProposional, then WithPotongDiakhir, fallback to PercentRetency
        const percentRetency =
            data?.WithPotongProposional && data?.PotongProposional
                ? parseFloat(data.PotongProposional)
                : data?.WithPotongDiakhir && data?.PotongDiakhir
                  ? parseFloat(data.PotongDiakhir)
                  : parseFloat(data?.PercentRetency || 0);

        const progressValue = parseFloat(data?.ProgressValue || 0);
        const projectValue = parseFloat(data?.ProjectValue || 0);

        // Calculate retency value
        // For Skema C (Potong Diakhir + Realisasi Tidak Sama): use ProjectValue instead of ProgressValue
        const isSkemaC =
            data?.WithPotongDiakhir &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1);
        const calculatedRetency = isSkemaC
            ? ((projectValue * percentRetency) / 100).toFixed(0)
            : ((progressValue * percentRetency) / 100).toFixed(0);

        // Calculate after retency
        const isWithRetency = data?.WithRetency == 1 || data?.WithPotongDiakhir || data?.WithPotongProposional;
        const calculatedAfterRetency = isWithRetency
            ? (progressValue - parseFloat(calculatedRetency)).toFixed(0)
            : progressValue.toFixed(0);

        setTotalRetencyValue(calculatedRetency);
        setTotalAfterRetency(calculatedAfterRetency);

        // For Skema C (Potong Diakhir + Realisasi Tidak Sama), calculate kumulatif progress from worksheetBa
        if (
            data?.WithPotongDiakhir &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1)
        ) {
            const kumulatifFromBapp = parseFloat(data?.WorkProgressPercent || 0);
            const maxProgress = parseFloat(data?.CustomMaxProgress || 95);
            const kumulatifTerlock = Math.min(kumulatifFromBapp, maxProgress);
            const kumulatifPembayaranValue = (projectValue * kumulatifTerlock) / 100;

            setKumulatifProgres(kumulatifTerlock);
            setKumulatifPembayaran(kumulatifPembayaranValue);
            setKumulatifProgressFromBapp(kumulatifFromBapp);
        } else {
            setKumulatifProgres(0);
            setKumulatifPembayaran(0);
        }

        // Jika hasBastData = true (ada BAST I), berarti ini BAST II
        // Maka tidak perlu set nilai_retensi, total_nilai, total_nilai_pekerjaan
        if (!hasBastData) {
            const newSummary = {
                nilai_retensi: parseFloat(calculatedRetency) || 0,
                total_nilai: parseFloat(calculatedAfterRetency) || 0,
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
        data?.WorkProgressPercent,
        hasBastData,
    ]);

    // Calculate Potongan BAPP Sebelum Terakhir dan Terakhir untuk Skema D (Potong Proporsional)
    useEffect(() => {
        const isSkemaD =
            data?.BAType === 'BAST' &&
            data?.WithPotongProposional &&
            (data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1);

        if (isSkemaD) {
            const projectValue = parseFloat(data?.ProjectValue || 0);
            const percentRetency = parseFloat(data?.PotongProposional || data?.PercentRetency || 0);
            const progressValue = parseFloat(data?.ProgressValue || 0);
            const workProgressPercent = parseFloat(data?.WorkProgressPercent || 0);

            // Total retensi target
            const totalRetensiTarget = (projectValue * percentRetency) / 100;
            setTotalRetencyValue(totalRetensiTarget.toFixed(0));

            // Dari worksheetBa atau berita_acara
            const beritaAcara = Array.isArray(data?.berita_acara) ? data.berita_acara : [];
            const sourceData = worksheetBa && worksheetBa.length > 0 ? worksheetBa : beritaAcara;

            if (sourceData && sourceData.length > 0) {
                // Calculate total progress sebelumnya (excluding current)
                const totalProgressSebelumnya = sourceData.reduce((sum, bapp) => {
                    const bappProgress = parseFloat(
                        bapp?.berita_acara?.WorkProgressPercent || bapp?.WorkProgressPercent || 0,
                    );
                    return sum + bappProgress;
                }, 0);

                const potonganSebelum = (projectValue * totalProgressSebelumnya * percentRetency) / 10000;
                const potonganTerakhir = totalRetensiTarget - potonganSebelum;

                // Calculate percentage for last potongan
                const progressTerakhir = workProgressPercent - totalProgressSebelumnya;
                const nilaiProgressTerakhir = (projectValue * progressTerakhir) / 100;
                const persenPotongan =
                    nilaiProgressTerakhir > 0 ? ((potonganTerakhir / nilaiProgressTerakhir) * 100).toFixed(2) : '0';

                setPotonganBappSebelumTerakhir(potonganSebelum.toFixed(0));
                setPotonganBappTerakhir(potonganTerakhir.toFixed(0));
                setPersenProgressSebelumnya(totalProgressSebelumnya.toFixed(2));
                setPersenPotonganTerakhir(persenPotongan);
                setKumulatifProgres(workProgressPercent);
                setKumulatifPembayaran(progressValue);
            }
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


    const handleInputChange = (value, field, rowIndex) => {
        if (!data?.worksheet_bas) return;

        const updatedProjects = [...data.worksheet_bas];
        let realisasi = 0;

        if (field === 'Realisation') {
            setActiveSubmit(false);
            // Regex yang lebih ketat: hanya angka dan titik desimal maks 5 digit
            const regex = /^[0-9]+(\.[0-9]{0,5})?$/;
            if (value === '' || regex.test(value)) {
                realisasi = value;
            } else {
                realisasi = updatedProjects[rowIndex]?.Realisation || '0';
            }
        } else {
            realisasi = updatedProjects[rowIndex]?.Realisation || '0';
        }

        const unitPrice = parseFloat(
            updatedProjects[rowIndex]?.worksheet_projects?.UnitPriceRP?.toString().replace(/[^\d.]/g, '') || '0',
        );

        // Perbaikan: Tambahkan validasi lebih baik
        const realisasiNum = parseFloat(realisasi) || 0;
        const unitPriceNum = parseFloat(unitPrice) || 0;

        const invoice = (realisasiNum * unitPriceNum).toFixed(2);

        // Update current row data
        const updatedRow = {
            ...updatedProjects[rowIndex],
            Invoice: invoice,
            Realisation: realisasi,
        };

        // If field is PONum, update it specifically
        if (field === 'PONum') {
            updatedRow.PONum = value;
        }

        updatedProjects[rowIndex] = updatedRow;

        const newTotal = calculateTotal(updatedProjects);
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
            totalMatchedValue > 0 && Number(formattedTotal) > 0 
                ? ((Number(formattedTotal) / totalMatchedValue) * 100).toFixed(2) 
                : "0";

        setTotal(formattedTotal);

        setData((prevData) => ({
            ...prevData,
            worksheet_bas: updatedProjects,
            ProgressValue: formattedTotal,
            NilaiTagihan: formattedTotal,
            WorkProgressPercent: workProgressPercent,
        }));
    };

    const deleteRow = (row) => {
        const url = `/api/vendor/transaction-vendor/${row}/worksheetba/destroy`;

        return callAPI({
            url,
            method: 'DELETE',
            token: true,
            data: data,
        });
    };

    const handleDelete = async (rowIndex, idWorksheetBa) => {
        if (!data?.worksheet_bas) return;

        if (idWorksheetBa) {
            try {
                const res = await deleteRow(idWorksheetBa);
                const updatedProjects = data.worksheet_bas.filter((_, index) => index !== rowIndex);
                setData((prevData) => ({
                    ...prevData,
                    worksheet_bas: updatedProjects,
                }));

                const newTotal = calculateTotal(updatedProjects);
                setTotal(Number(newTotal).toFixed(0));
            } catch (error) {
                console.error('Error deleting row:', error);
            }
        } else {
            const updatedProjects = data.worksheet_bas.filter((_, index) => index !== rowIndex);
            setData((prevData) => ({
                ...prevData,
                worksheet_bas: updatedProjects,
            }));

            const newTotal = calculateTotal(updatedProjects);
            setTotal(Number(newTotal).toFixed(0));
        }
    };

    const toggleEdit = (index) => {
        if (editingIndex === index) {
            setEditActive(false);
            setEditingIndex(null);
        } else {
            setEditActive(true);
            setEditingIndex(index);
        }
    };


    const groupedByDocNum = useMemo(() => {
        return isWorksheetBa
            ? displayData.reduce((acc, row) => {
                  const docNum = row.berita_acara?.DocNum || '-';
                  if (!acc[docNum]) acc[docNum] = [];
                  acc[docNum].push(row);
                  return acc;
              }, {})
            : null;
    }, [isWorksheetBa, displayData]);

    const totalPerDocNum = useMemo(() => {
        if (!groupedByDocNum) return {};
        return Object.entries(groupedByDocNum).reduce((acc, [docNum, rows]) => {
            const total = rows.reduce((sum, row) => {
                return sum + (parseFloat(row?.Invoice) || 0);
            }, 0);
            acc[docNum] = total;
            return acc;
        }, {});
    }, [groupedByDocNum]);

    const percentRetency = parseFloat(data?.PercentRetency || 0);
    const progressValue = parseFloat(data?.ProgressValue || 0);

    // Remove duplicate calculations - already defined as state above
    // const totalRetencyValue = ((progressValue * percentRetency) / 100).toFixed(0);
    // const totalAfterRetency =
    //     data?.WithRetency == 1 ? (progressValue - parseFloat(totalRetencyValue)).toFixed(0) : progressValue.toFixed(0);

    const getLabels = (rows) => {
        let alphabetIndex = 0;
        let numberIndex = 1;
        let currentSectionLabel = '';
        return rows.map((row) => {
            const worksheetProject = row?.worksheet_projects;
            if (
                worksheetProject &&
                parseFloat(worksheetProject.Target || 0) === 0 &&
                !worksheetProject.Unit &&
                !worksheetProject.UnitPriceRP
            ) {
                const alphabetLabel = String.fromCharCode(65 + alphabetIndex);
                alphabetIndex++;
                currentSectionLabel = alphabetLabel;
                numberIndex = 1;
                return alphabetLabel;
            } else if (
                worksheetProject &&
                parseFloat(worksheetProject.Target || 0) !== 0 &&
                worksheetProject.Unit &&
                parseFloat(worksheetProject.UnitPriceRP || 0) !== 0
            ) {
                const numericLabel = `${currentSectionLabel}${numberIndex}`;
                numberIndex++;
                return numericLabel;
            }
            return '';
        });
    };

    const labels = getLabels(displayData);

    // Debug: kondisi untuk menampilkan BAST I summary table
    const shouldShowBastSummary = hasBastData && data?.BAType == 'BAST';

    // shouldShowCurrentSummary sudah dideklarasikan di atas (baris ~33)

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
            {/* Tabel Khusus untuk Data BAST Sebelumnya (BAST I) - Hidden when editing current summary */}
            {/* Hanya show jika dataBast tidak null DAN count BAST > 1 (bukan BAST pertama) */}
            {shouldShowBastPreviousSummary && !shouldShowCurrentSummary ? (
                <div className="lg:w-full overflow-x-auto mb-6">
                    <h3 className="text-lg font-bold text-blue-900 mb-3">
                        BAST {dataBast?.DocNum || 'I'}{' '}
                        {data?.ContractSign === 'Y' || data?.ContractSign === 1
                            ? data?.WithPotongProposional
                                ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                    ? '(Contract Sign, Potong Proporsional, Realisasi Tidak Sama)'
                                    : '(Contract Sign, Potong Proporsional, Realisasi Sama)'
                                : data?.WithPotongDiakhir
                                  ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                      ? '(Contract Sign, Potong Diakhir, Realisasi Tidak Sama)'
                                      : '(Contract Sign, Potong Diakhir, Realisasi Sama)'
                                  : ''
                            : data?.WithPotongProposional
                              ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                  ? '(Non-Contract, Potong Proporsional, Realisasi Tidak Sama)'
                                  : '(Non-Contract, Potong Proporsional, Realisasi Sama)'
                              : data?.WithPotongDiakhir
                                ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                    ? '(Non-Contract, Potong Diakhir, Realisasi Tidak Sama)'
                                    : '(Non-Contract, Potong Diakhir, Realisasi Sama)'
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
                                    {formatCurrency(dataBast?.summary?.nilai_retensi || 0, data?.Currency)}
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
            ) : null}

            {/* Tabel untuk Current Summary (BAST yang sedang di-edit) */}
            {/* Hanya show jika dataBast tidak null DAN currentSummary ada DAN count BAST > 1 */}
            {shouldShowBastPreviousSummary && shouldShowCurrentSummary && (
                <div className="lg:w-full overflow-x-auto mb-6">
                    <h3 className="text-lg font-bold text-blue-900 mb-3">
                        BAST {data?.DocNum || 'Current'}{' '}
                        {data?.ContractSign === 'Y' || data?.ContractSign === 1
                            ? data?.WithPotongProposional
                                ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                    ? '(Contract Sign, Potong Proporsional, Realisasi Tidak Sama)'
                                    : '(Contract Sign, Potong Proporsional, Realisasi Sama)'
                                : data?.WithPotongDiakhir
                                  ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                      ? '(Contract Sign, Potong Diakhir, Realisasi Tidak Sama)'
                                      : '(Contract Sign, Potong Diakhir, Realisasi Sama)'
                                  : ''
                            : data?.WithPotongProposional
                              ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                  ? '(Non-Contract, Potong Proporsional, Realisasi Tidak Sama)'
                                  : '(Non-Contract, Potong Proporsional, Realisasi Sama)'
                              : data?.WithPotongDiakhir
                                ? data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1
                                    ? '(Non-Contract, Potong Diakhir, Realisasi Tidak Sama)'
                                    : '(Non-Contract, Potong Diakhir, Realisasi Sama)'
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
                                    {formatCurrency(currentSummary?.nilai_retensi || 0, data?.Currency)}
                                </td>
                            </tr>
                            <tr className="bg-white">
                                <td className="border p-2">Potongan Retency</td>
                                <td className="border p-2">
                                    <Input
                                        type="text"
                                        size="md"
                                        placeholder="0"
                                        value={
                                            isEditingPotongan
                                                ? potonganRetencyEdit
                                                : formatWithoutRupiah(potonganRetencyEdit || 0)
                                        }
                                        onFocus={() => setIsEditingPotongan(true)}
                                        onBlur={() => setIsEditingPotongan(false)}
                                        onChange={(e) => {
                                            const value = e.target.value;
                                            // Remove any non-numeric characters (including commas and dots for formatting)
                                            const cleanValue = value.replace(/[^\d]/g, '');
                                            // Store raw number without formatting
                                            setPotonganRetencyEdit(cleanValue);
                                        }}
                                        startContent={<>{data?.Currency === 'IDR' || data?.Currency?.startsWith('IDR') ? 'Rp' : '$'}</>}
                                    />
                                </td>
                            </tr>
                            <tr className="bg-blue-50">
                                <td className="border p-2 font-bold text-right">NILAI BAST</td>
                                <td className="border p-2 font-bold">
                                    {formatCurrency(totalNilaiPekerjaanEdit, data?.Currency)}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            )}

            {/* Tabel Worksheet */}
            {/* Kondisi: Selalu tampil untuk BAPP, atau BAST I (count=1), atau BAST II+ yang sudah ada worksheet_bas */}
            <>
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
                    <div className="lg:w-full overflow-x-auto">
                        <table className="w-full min-w-[1000px] border-collapse">
                            <thead>
                                <tr className="bg-blue-900" role="row">
                                    {columns.map((column, index) => (
                                        <th
                                            key={index}
                                            className="border p-2 text-left text-md font-semibold text-white"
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
                                    // Grouped rendering for worksheetBa (read-only)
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
                                                            'border p-2 text-md w-[300px]',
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
                                                        <div className="p-2">
                                                            {formatNumber(row?.Realisation) || '-'}
                                                        </div>
                                                    </td>

                                                    {/* Unit */}
                                                    <td className="border p-2 text-md w-[80px]">{rowData?.Unit}</td>

                                                    {/* Unit Price */}
                                                    <td className="border p-2 text-md w-[160px]">
                                                        {rowData?.Group &&
                                                        !rowData?.CostComponent &&
                                                        (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                        !rowData?.Unit &&
                                                        !rowData?.UnitPriceRP
                                                            ? ''
                                                            : formatCurrency(
                                                                  row.worksheet_projects?.UnitPriceRP,
                                                                  data.Currency,
                                                              )}
                                                    </td>

                                                    {/* Invoice */}
                                                    <td className="border p-2 text-md w-[160px]">
                                                        {rowData?.Group &&
                                                        !rowData?.CostComponent &&
                                                        (parseFloat(rowData?.Target) === 0 || !rowData?.Target) &&
                                                        !rowData?.Unit &&
                                                        !rowData?.UnitPriceRP
                                                            ? ''
                                                            : formatCurrency(row?.Invoice || 0, data.Currency)}
                                                    </td>

                                                    {/* Total Per BAPP - with rowspan (always show in worksheetBa mode) */}
                                                    {rowIdx === 0 && (
                                                        <td
                                                            className={cn('border p-2 font-bold', docNumClass)}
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
                                    // Non-grouped rendering for worksheet_bas (editable)
                                    displayData &&
                                    displayData.length > 0 &&
                                    displayData.map((row, index) => (
                                        <tr key={index}>
                                            <td
                                                className={cn(
                                                    'border p-2 text-md w-[10px]',
                                                    parseFloat(row.worksheet_projects?.Target || 0) === 0 &&
                                                        !row.worksheet_projects?.Unit &&
                                                        !row.worksheet_projects?.UnitPriceRP
                                                        ? 'font-bold'
                                                        : '',
                                                )}
                                            >
                                                {labels[index]}
                                            </td>
                                            <td
                                                className={cn(
                                                    'border p-2 text-md w-[300px]',
                                                    parseFloat(row.worksheet_projects?.Target || 0) === 0 &&
                                                        !row.worksheet_projects?.Unit &&
                                                        !row.worksheet_projects?.UnitPriceRP
                                                        ? 'font-bold'
                                                        : '',
                                                )}
                                            >
                                                {row.worksheet_projects?.Group &&
                                                !row.worksheet_projects?.CostComponent &&
                                                (parseFloat(row.worksheet_projects?.Target || 0) === 0 ||
                                                    !row.worksheet_projects?.Target) &&
                                                !row.worksheet_projects?.Unit &&
                                                !row.worksheet_projects?.UnitPriceRP
                                                    ? row.worksheet_projects?.Group
                                                    : row.worksheet_projects?.CostComponent}
                                            </td>
                                            <td className="border p-2 text-md w-[120px]">
                                                {row.worksheet_projects?.Group &&
                                                !row.worksheet_projects?.CostComponent &&
                                                (parseFloat(row.worksheet_projects?.Target || 0) === 0 ||
                                                    !row.worksheet_projects?.Target) &&
                                                !row.worksheet_projects?.Unit &&
                                                !row.worksheet_projects?.UnitPriceRP ? (
                                                    ''
                                                ) : editingIndex === index ? (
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
                                                ) : (
                                                    <span className="text-sm">{row?.PONum || '-'}</span>
                                                )}
                                            </td>
                                            <td
                                                className={cn(
                                                    'border p-2 text-md w-[120px]',
                                                    parseFloat(row.worksheet_projects?.Target || 0) === 0 &&
                                                        !row.worksheet_projects?.Unit &&
                                                        !row.worksheet_projects?.UnitPriceRP
                                                        ? 'font-bold'
                                                        : '',
                                                )}
                                            >
                                                {row.worksheet_projects?.Group &&
                                                !row.worksheet_projects?.CostComponent &&
                                                (parseFloat(row.worksheet_projects?.Target || 0) === 0 ||
                                                    !row.worksheet_projects?.Target) &&
                                                !row.worksheet_projects?.Unit &&
                                                !row.worksheet_projects?.UnitPriceRP
                                                    ? ''
                                                    : formatNumber(row?.SumRealisationByProjectId || 0)}
                                            </td>
                                            <td
                                                className={cn(
                                                    'border p-2 text-md w-[120px]',
                                                    parseFloat(row.worksheet_projects?.Target || 0) === 0 &&
                                                        !row.worksheet_projects?.Unit &&
                                                        !row.worksheet_projects?.UnitPriceRP
                                                        ? 'font-bold'
                                                        : '',
                                                )}
                                            >
                                                {row.worksheet_projects?.Group &&
                                                !row.worksheet_projects?.CostComponent &&
                                                (parseFloat(row.worksheet_projects?.Target || 0) === 0 ||
                                                    !row.worksheet_projects?.Target) &&
                                                !row.worksheet_projects?.Unit &&
                                                !row.worksheet_projects?.UnitPriceRP ? (
                                                    ''
                                                ) : editingIndex === index ? (
                                                    <Input
                                                        classNames={{
                                                            inputWrapper: `${isActiveSubmit ? 'bg-[#f31260] text-white' : ''}`,
                                                        }}
                                                        value={row.Realisation || ''}
                                                        onChange={(e) => handleInputChange(e.target.value, 'Realisation', index)}
                                                    />
                                                ) : (
                                                    formatNumber(row.Realisation || 0) || ''
                                                )}
                                            </td>
                                            <td
                                                className={cn(
                                                    'border p-2 text-md w-[80px]',
                                                    parseFloat(row.worksheet_projects?.Target || 0) === 0 &&
                                                        !row.worksheet_projects?.Unit &&
                                                        !row.worksheet_projects?.UnitPriceRP
                                                        ? 'font-bold'
                                                        : '',
                                                )}
                                            >
                                                {row.worksheet_projects?.Group &&
                                                !row.worksheet_projects?.CostComponent &&
                                                (parseFloat(row.worksheet_projects?.Target || 0) === 0 ||
                                                    !row.worksheet_projects?.Target) &&
                                                !row.worksheet_projects?.Unit &&
                                                !row.worksheet_projects?.UnitPriceRP
                                                    ? ''
                                                    : row.worksheet_projects?.Unit}
                                            </td>
                                            <td
                                                className={cn(
                                                    'border p-2 text-md w-[160px]',
                                                    parseFloat(row.worksheet_projects?.Target || 0) === 0 &&
                                                        !row.worksheet_projects?.Unit &&
                                                        !row.worksheet_projects?.UnitPriceRP
                                                        ? 'font-bold'
                                                        : '',
                                                )}
                                            >
                                                {row.worksheet_projects?.Group &&
                                                !row.worksheet_projects?.CostComponent &&
                                                (parseFloat(row.worksheet_projects?.Target || 0) === 0 ||
                                                    !row.worksheet_projects?.Target) &&
                                                !row.worksheet_projects?.Unit &&
                                                !row.worksheet_projects?.UnitPriceRP
                                                    ? ''
                                                    : formatCurrency(
                                                          row.worksheet_projects?.UnitPriceRP,
                                                          data.Currency,
                                                      )}
                                            </td>
                                            <td
                                                className={cn(
                                                    'border p-2 text-md w-[160px]',
                                                    parseFloat(row.worksheet_projects?.Target || 0) === 0 &&
                                                        !row.worksheet_projects?.Unit &&
                                                        !row.worksheet_projects?.UnitPriceRP
                                                        ? 'font-bold'
                                                        : '',
                                                )}
                                            >
                                                {row.worksheet_projects?.Group &&
                                                !row.worksheet_projects?.CostComponent &&
                                                (parseFloat(row.worksheet_projects?.Target || 0) === 0 ||
                                                    !row.worksheet_projects?.Target) &&
                                                !row.worksheet_projects?.Unit &&
                                                !row.worksheet_projects?.UnitPriceRP
                                                    ? ''
                                                    : formatCurrency(row.Invoice, data.Currency)}
                                            </td>
                                            <td className={cn('border p-2 text-md w-[100px]')}>
                                                <div className="flex space-x-2">
                                                    {editingIndex === index ? (
                                                        <>
                                                            <Button
                                                                isIconOnly
                                                                size="sm"
                                                                color="success"
                                                                variant="flat"
                                                                onClick={() => toggleEdit(index)}
                                                                disabled={!isEditActive}
                                                            >
                                                                <Save className="h-4 w-4" />
                                                            </Button>
                                                            <Button
                                                                isIconOnly
                                                                size="sm"
                                                                color="danger"
                                                                variant="flat"
                                                                onClick={() => handleDelete(index, row.id)}
                                                                disabled={!isEditActive}
                                                            >
                                                                <Trash2 className="h-4 w-4" />
                                                            </Button>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <Button
                                                                isIconOnly
                                                                color="primary"
                                                                variant="flat"
                                                                size="sm"
                                                                onClick={() => toggleEdit(index)}
                                                                disabled={isEditActive && editingIndex !== index}
                                                                aria-label="Edit"
                                                            >
                                                                <Pencil className="h-4 w-4" />
                                                            </Button>
                                                            <Button
                                                                isIconOnly
                                                                size="sm"
                                                                color="danger"
                                                                variant="flat"
                                                                disabled={isEditActive && editingIndex !== index}
                                                                onClick={() => handleDelete(index, row.id)}
                                                                aria-label="Delete"
                                                            >
                                                                <Trash2 className="h-4 w-4" />
                                                            </Button>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}

                                {/* Render Skema Footer using SkemaSelector */}
                                {/* Kondisi: BAType === BAST DAN ada setting retensi DAN (tidak ada BAST sebelumnya ATAU BAST count = 1) */}
                                {data?.BAType === 'BAST' &&
                                    (data?.WithRetency == 1 ||
                                        data?.WithPotongDiakhir ||
                                        data?.WithPotongProposional) &&
                                    (!shouldShowBastPreviousSummary) && (
                                        <>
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

                                {data?.BAType === 'BAPP' && (
                                    <>
                                        <tr className="bg-gray-100 font-semibold" role="row">
                                            <td
                                                className="border p-2 text-md text-right font-bold"
                                                colSpan={columns.length - 3}
                                            >
                                                Total
                                            </td>
                                            <td className="border p-2 text-md text-right font-bold">{data.Currency}</td>
                                            <td
                                                className="border p-2 text-md flex flex-row gap-2"
                                                colSpan={isWorksheetBa ? '1' : '2'}
                                            >
                                                {formatCurrency(data?.ProgressValue, data?.Currency)}{' '}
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
                                                colSpan={isWorksheetBa ? '8' : '7'}
                                            >
                                                {t('invoiceAmount')}
                                            </td>
                                             <td className="border py-4 px-2 text-md flex flex-row gap-2 font-bold">
                                               <Input
                                                    startContent={<>{data?.Currency === 'IDR' || data?.Currency?.startsWith('IDR') ? 'Rp' : '$'}</>}
                                                    size="md"
                                                    labelPlacement="outside"
                                                    label=""
                                                    isReadOnly
                                                    placeholder={t('invoiceAmount')}
                                                    value={formatWithoutRupiah(nilaiTagihanBaru || 0)}
                                                />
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
                                                            {/* ✓ Selesai */} 100%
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
                                                            value={data.PotonganRetensi}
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
                                                            placeholder="Enter Retention Deduction %"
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
                </>
        </>
    );
};

export default DynamicTable;
