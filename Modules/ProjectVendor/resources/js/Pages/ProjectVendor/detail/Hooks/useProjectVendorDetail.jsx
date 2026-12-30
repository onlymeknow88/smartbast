import { useCallback, useEffect, useState } from 'react';
import { useDisclosure } from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useLanguage } from '@/hooks/useLanguage';
import callAPI from '@/config/callAPI';

/**
 * Hook untuk mengelola state, API call, dan logika bisnis halaman Detail ProjectVendor
 * Ekstrak dari detail/detail.jsx
 *
 * @param {Object} params - { id, row }
 */
export function useProjectVendorDetail({ id, row }) {
    const { t } = useLanguage();
    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    // --- Loading & UI States ---
    const [isLoading, setIsLoading] = useState(false);
    const [errors, setErrors] = useState({});
    const [isTableVisible, setIsTableVisible] = useState(false);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [approvalHistory, setApprovalHistory] = useState(false);
    const [isActiveSubmit, setActiveSubmit] = useState(false);

    // --- Calculation States ---
    const [totalBAPPPercentage, setTotalBAPPPercentage] = useState(0);
    const [percentRetency, setPercentRetency] = useState(0);
    const [isWithDeviasi, setIsWithDeviasi] = useState(row?.WithDeviasi);
    const [sumPercentage, setSumPercentage] = useState(0);
    const [deviasiPercent, setDeviasiPercent] = useState(0);
    const [totalProgressCorective, setTotalProgressCorective] = useState(0);
    const [totalBOQ, setTotalBOQ] = useState(0);
    const [selectedRows, setSelectedRows] = useState([]);
    const [deletedTypes, setDeletedTypes] = useState(new Set());

    // --- Data States ---
    const [worksheetBa, setWorksheetBa] = useState([]);
    const [dataBast, setDataBast] = useState(null);

    // --- API: Submit untuk approval ---
    const handleSubmit = useCallback(async (formData) => {
        try {
            setIsLoading(true);
            const res = await callAPI({
                url: `/api/vendor/transaction-vendor/${id}`,
                method: 'POST',
                data: formData,
                token: true,
            });
            if (res?.data?.meta?.code === 200) {
                showSuccessToast('Data berhasil disubmit');
                onOpenChange(false);
            } else {
                showErrorToast(res?.data?.meta?.message || 'Gagal submit data');
                setErrors(res?.data?.errors || {});
            }
        } catch (error) {
            showErrorToast('Gagal submit data');
        } finally {
            setIsLoading(false);
        }
    }, [id, onOpenChange]);

    // --- API: Delete file attachment ---
    const deleteFile = useCallback(async (fileId) => {
        try {
            const res = await callAPI({
                url: `/api/vendor/transaction-vendor/delete-file/${fileId}`,
                method: 'DELETE',
                token: true,
            });
            if (res?.data?.meta?.code === 200) {
                showSuccessToast('File berhasil dihapus');
            } else {
                showErrorToast('Gagal menghapus file');
            }
        } catch (error) {
            showErrorToast('Gagal menghapus file');
        }
    }, []);

    return {
        // ui state
        isOpen, onOpen, onOpenChange,
        isLoading, setIsLoading,
        errors, setErrors,
        isTableVisible, setIsTableVisible,
        isModalOpen, setIsModalOpen,
        approvalHistory, setApprovalHistory,
        isActiveSubmit, setActiveSubmit,
        isWithDeviasi, setIsWithDeviasi,
        // calculation state
        totalBAPPPercentage, setTotalBAPPPercentage,
        percentRetency, setPercentRetency,
        sumPercentage, setSumPercentage,
        deviasiPercent, setDeviasiPercent,
        totalProgressCorective, setTotalProgressCorective,
        totalBOQ, setTotalBOQ,
        selectedRows, setSelectedRows,
        deletedTypes, setDeletedTypes,
        // data
        worksheetBa, setWorksheetBa,
        dataBast, setDataBast,
        // api
        handleSubmit, deleteFile,
        // lang
        t,
    };
}
