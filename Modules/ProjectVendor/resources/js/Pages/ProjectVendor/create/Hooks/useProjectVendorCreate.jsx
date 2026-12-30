import { useCallback, useEffect, useRef, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { useDisclosure } from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useLanguage } from '@/hooks/useLanguage';
import axios from 'axios';
import callAPI from '@/config/callAPI';

/**
 * Hook untuk mengelola state, API call, dan logika bisnis form Create ProjectVendor
 * Ekstrak dari create/create.jsx
 *
 * @param {Object} params - { projects, ba_types, refreshFunction, project_type }
 */
export function useProjectVendorCreate({ projects, ba_types, refreshFunction, project_type }) {
    const { t, lang, setLang } = useLanguage();
    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    // --- Loading States ---
    const [isLoading, setIsLoading] = useState(false);
    const [isDraftLoading, setIsDraftLoading] = useState(false);
    const [isSubmitLoading, setIsSubmitLoading] = useState(false);

    // --- Guarantee States ---
    const [isDpGuaranteeExpired, setIsDpGuaranteeExpired] = useState(false);
    const [isPerformanceGuaranteeExpired, setIsPerformanceGuaranteeExpired] = useState(false);
    const [isDisabledBoq, setIsDisabledBoq] = useState(false);

    // --- Form Data (dari localStorage) ---
    const savedData = JSON.parse(localStorage.getItem('Vendor')) || {
        idProject: '',
        BAType: '',
        ProjectName: '',
        VendorName: '',
        Currency: '',
        ProjectValue: '',
        ProgressValue: '',
        WorkProgressPercent: '',
        PICName: '',
        PICPosition: '',
        PICAddress: '',
        WithGuarantee: '',
        WithDeviasi: '',
        WithRetency: '',
        PercentRetency: '',
        WithPotongDiakhir: '',
        PotongDiakhir: '',
        WithPotongProposional: '',
        PotongProposional: '',
        RealisasiSama: '',
        RealisasiTidakSama: '',
        CustomMaxProgress: '',
        is_progress_manual: '',
    };

    const [data, setData] = useState(savedData);
    const [errors, setErrors] = useState({});

    // --- File States ---
    const [files, setFiles] = useState({
        appSCurvedFile: null,
        dokumenScan: null,
        dokumentasiProgress: null,
        rincianProgress: null,
        otherDokumen: [],
        dokumenGuarantee: null,
    });

    // --- Additional States ---
    const [termSheet, setTermSheet] = useState([]);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedRows, setSelectedRows] = useState([]);
    const [totalBAPPPercentage, setTotalBAPPPercentage] = useState(0);
    const [percentRetency, setPercentRetency] = useState(0);
    const [sumPercentage, setSumPercentage] = useState(0);
    const [totalBOQ, setTotalBOQ] = useState(0);
    const [worksheetBa, setWorksheetBa] = useState([]);
    const [dataBast, setDataBast] = useState(null);

    // --- Handlers ---
    const handleFileChange = useCallback((name, file) => {
        setFiles((prev) => ({ ...prev, [name]: file }));
    }, []);

    const handleDataChange = useCallback((key, value) => {
        setData((prev) => {
            const updated = { ...prev, [key]: value };
            localStorage.setItem('Vendor', JSON.stringify(updated));
            return updated;
        });
    }, []);

    const handleCloseDialog = useCallback(() => {
        onOpenChange(false);
    }, [onOpenChange]);

    const resetForm = useCallback(() => {
        localStorage.removeItem('Vendor');
        setData(savedData);
        setFiles({
            appSCurvedFile: null,
            dokumenScan: null,
            dokumentasiProgress: null,
            rincianProgress: null,
            otherDokumen: [],
            dokumenGuarantee: null,
        });
        setErrors({});
        setTermSheet([]);
        setSelectedRows([]);
        setWorksheetBa([]);
        setDataBast(null);
    }, []);

    // --- API: Fetch project detail ---
    const showDataProject = useCallback(async (projectId) => {
        try {
            const res = await callAPI({
                url: `/api/vendor/transaction-vendor/${projectId}/show-project`,
                method: 'GET',
                token: true,
            });
            return res?.data?.data;
        } catch (error) {
            console.error('Failed to fetch project:', error);
            return null;
        }
    }, []);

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
                url: '/api/vendor/transaction-vendor',
                method: 'POST',
                data: formData,
                token: true,
            });
            if (res?.data?.meta?.code === 200) {
                showSuccessToast('Draft berhasil disimpan');
                resetForm();
                handleCloseDialog();
                if (refreshFunction) refreshFunction();
            } else {
                showErrorToast(res?.data?.meta?.message || 'Gagal menyimpan draft');
            }
        } catch (error) {
            showErrorToast('Gagal menyimpan draft');
        } finally {
            setIsDraftLoading(false);
        }
    }, [resetForm, handleCloseDialog, refreshFunction]);

    // --- API: Submit ---
    const submitAppData = useCallback(async (formData) => {
        try {
            setIsSubmitLoading(true);
            const res = await callAPI({
                url: '/api/vendor/transaction-vendor',
                method: 'POST',
                data: formData,
                token: true,
            });
            if (res?.data?.meta?.code === 200) {
                showSuccessToast('Data berhasil disubmit');
                resetForm();
                handleCloseDialog();
                if (refreshFunction) refreshFunction();
            } else {
                showErrorToast(res?.data?.meta?.message || 'Gagal submit data');
                setErrors(res?.data?.errors || {});
            }
        } catch (error) {
            showErrorToast('Gagal submit data');
        } finally {
            setIsSubmitLoading(false);
        }
    }, [resetForm, handleCloseDialog, refreshFunction]);

    return {
        // ui state
        isOpen, onOpen, onOpenChange,
        isLoading, setIsLoading,
        isDraftLoading, isSubmitLoading,
        isDpGuaranteeExpired, setIsDpGuaranteeExpired,
        isPerformanceGuaranteeExpired, setIsPerformanceGuaranteeExpired,
        isDisabledBoq, setIsDisabledBoq,
        isModalOpen, setIsModalOpen,
        // form
        data, setData, errors, setErrors,
        files, handleFileChange,
        handleDataChange, handleCloseDialog, resetForm,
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
        showDataProject, getTermSheet, draftApp, submitAppData,
        // lang
        t, lang, setLang,
    };
}
