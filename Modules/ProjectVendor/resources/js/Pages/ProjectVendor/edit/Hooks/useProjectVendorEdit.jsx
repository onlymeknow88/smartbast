import { useCallback, useEffect, useState } from 'react';
import { useDisclosure } from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useLanguage } from '@/hooks/useLanguage';
import callAPI from '@/config/callAPI';

/**
 * Hook untuk mengelola state, API call, dan logika bisnis form Edit ProjectVendor
 * Ekstrak dari edit/edit.jsx
 *
 * @param {Object} params - { id, row, refreshData, handleReload }
 */
export function useProjectVendorEdit({ id, row, refreshData, handleReload }) {
    const { t, lang, setLang } = useLanguage();
    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    // --- Loading States ---
    const [isLoading, setIsLoading] = useState(false);
    const [isDraftLoading, setIsDraftLoading] = useState(false);
    const [isSubmitLoading, setIsSubmitLoading] = useState(false);

    // --- Guarantee States ---
    const [isDpGuaranteeExpired, setIsDpGuaranteeExpired] = useState(false);
    const [isPerformanceGuaranteeExpired, setIsPerformanceGuaranteeExpired] = useState(false);
    const [isWithDeviasi, setIsWithDeviasi] = useState(row?.WithDeviasi);
    const [errors, setErrors] = useState({});

    // --- Progress & Calculation States ---
    const [totalBAPPPercentage, setTotalBAPPPercentage] = useState(0);
    const [percentRetency, setPercentRetency] = useState(parseFloat(row?.PercentRetency || 0));
    const [sumPercentage, setSumPercentage] = useState(0);
    const [totalBOQ, setTotalBOQ] = useState(0);

    // --- File & Attachment States ---
    const [attachments, setAttachments] = useState(Array.isArray(row?.attachments) ? row.attachments : []);
    const [files, setFiles] = useState({
        appSCurvedFile: null,
        dokumenScan: null,
        dokumentasiProgress: null,
        rincianProgress: null,
        otherDokumen: [],
        dokumenGuarantee: null,
    });

    // --- Modal & Table States ---
    const [termSheet, setTermSheet] = useState([]);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedRows, setSelectedRows] = useState([]);
    const [worksheetBa, setWorksheetBa] = useState([]);
    const [dataBast, setDataBast] = useState(null);

    // --- Form Data ---
    const [data, setData] = useState({
        idBeritaAcara: row?.id || '',
        idProject: row?.project_id || '',
        BAType: row?.BAType || '',
        ProjectName: row?.ProjectName || '',
        VendorName: row?.VendorName || '',
        Currency: row?.Currency || '',
        ProjectValue: row?.ProjectValue || '',
        ProgressValue: row?.ProgressValue || '',
        WorkProgressPercent: row?.WorkProgressPercent || '',
        PICName: row?.PICName || '',
        PICPosition: row?.PICPosition || '',
        PICAddress: row?.PICAddress || '',
        WithGuarantee: row?.WithGuarantee || '',
        WithDeviasi: row?.WithDeviasi || '',
        WithRetency: row?.WithRetency || '',
        PercentRetency: row?.PercentRetency || '',
        WithPotongDiakhir: row?.WithPotongDiakhir || '',
        PotongDiakhir: row?.PotongDiakhir || '',
        WithPotongProposional: row?.WithPotongProposional || '',
        PotongProposional: row?.PotongProposional || '',
        RealisasiSama: row?.RealisasiSama || '',
        RealisasiTidakSama: row?.RealisasiTidakSama || '',
        CustomMaxProgress: row?.CustomMaxProgress || '',
        is_progress_manual: row?.is_progress_manual || '',
    });

    // --- Handlers ---
    const handleFileChange = useCallback((name, file) => {
        setFiles((prev) => ({ ...prev, [name]: file }));
    }, []);

    const handleDataChange = useCallback((key, value) => {
        setData((prev) => ({ ...prev, [key]: value }));
    }, []);

    const handleCloseDialog = useCallback(() => {
        onOpenChange(false);
    }, [onOpenChange]);

    // --- API: Fetch term sheet ---
    const getTermSheet = useCallback(async (projectId) => {
        try {
            const res = await callAPI({
                url: `/api/vendor/transaction-vendor/${projectId}/term-sheet`,
                method: 'GET',
                token: true,
            });
            setTermSheet(res?.data?.data || []);
        } catch (error) {
            console.error('Failed to fetch term sheet:', error);
        }
    }, []);

    // --- API: Draft ---
    const draftApp = useCallback(async (formData) => {
        try {
            setIsDraftLoading(true);
            const res = await callAPI({
                url: `/api/vendor/transaction-vendor/${id}`,
                method: 'POST',
                data: formData,
                token: true,
            });
            if (res?.data?.meta?.code === 200) {
                showSuccessToast('Draft berhasil disimpan');
                handleCloseDialog();
                if (refreshData) refreshData();
                if (handleReload) handleReload();
            } else {
                showErrorToast(res?.data?.meta?.message || 'Gagal menyimpan draft');
            }
        } catch (error) {
            showErrorToast('Gagal menyimpan draft');
        } finally {
            setIsDraftLoading(false);
        }
    }, [id, handleCloseDialog, refreshData, handleReload]);

    // --- API: Submit ---
    const submitAppData = useCallback(async (formData) => {
        try {
            setIsSubmitLoading(true);
            const res = await callAPI({
                url: `/api/vendor/transaction-vendor/${id}`,
                method: 'POST',
                data: formData,
                token: true,
            });
            if (res?.data?.meta?.code === 200) {
                showSuccessToast('Data berhasil diupdate');
                handleCloseDialog();
                if (refreshData) refreshData();
                if (handleReload) handleReload();
            } else {
                showErrorToast(res?.data?.meta?.message || 'Gagal update data');
                setErrors(res?.data?.errors || {});
            }
        } catch (error) {
            showErrorToast('Gagal update data');
        } finally {
            setIsSubmitLoading(false);
        }
    }, [id, handleCloseDialog, refreshData, handleReload]);

    return {
        // ui state
        isOpen, onOpen, onOpenChange,
        isLoading, setIsLoading,
        isDraftLoading, isSubmitLoading,
        isDpGuaranteeExpired, setIsDpGuaranteeExpired,
        isPerformanceGuaranteeExpired, setIsPerformanceGuaranteeExpired,
        isWithDeviasi, setIsWithDeviasi,
        isModalOpen, setIsModalOpen,
        // form
        data, setData, errors, setErrors,
        files, handleFileChange,
        handleDataChange, handleCloseDialog,
        // attachments
        attachments, setAttachments,
        // calculation state
        termSheet, setTermSheet,
        selectedRows, setSelectedRows,
        totalBAPPPercentage, setTotalBAPPPercentage,
        percentRetency, setPercentRetency,
        sumPercentage, setSumPercentage,
        totalBOQ, setTotalBOQ,
        worksheetBa, setWorksheetBa,
        dataBast, setDataBast,
        // api
        getTermSheet, draftApp, submitAppData,
        // lang
        t, lang, setLang,
    };
}
