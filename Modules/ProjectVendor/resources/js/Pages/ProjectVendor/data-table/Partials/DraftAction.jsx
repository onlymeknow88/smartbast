import { Button, Chip, Tooltip } from '@heroui/react';
import { IconPrinter } from '@tabler/icons-react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useEffect, useState } from 'react';

import axios from 'axios';
import callAPI from '@/config/callAPI';

/**
 * Tombol Generate / Download Draft BAPP/BAST + indikator mandatory signed.
 * Alur: Draft -> Generate Draft PDF (langsung print, tanpa simpan SharePoint) -> Print -> TTD basah -> Upload signed -> Submit for Approval.
 */
export default function DraftAction({ id, row }) {
    const [isGenerating, setIsGenerating] = useState(false);
    const [draftInfo, setDraftInfo] = useState(null);

    const authHeaders = () => {
        const token = localStorage.getItem('token');
        return { headers: { Authorization: `Bearer ${token}`, Accept: 'application/pdf' }, responseType: 'blob' };
    };

    const fetchStatus = async () => {
        try {
            const res = await callAPI({ url: `/api/vendor/transaction-vendor/${id}/draft-status`, method: 'GET', token: true });
            if (res?.data?.meta?.code === 200) setDraftInfo(res.data.result);
        } catch (e) {
            // abaikan, status opsional
        }
    };

    const handleGenerate = async () => {
        setIsGenerating(true);
        try {
            const res = await axios.get(`/api/vendor/transaction-vendor/${id}/generate-draft`, authHeaders());
            const blob = new Blob([res.data], { type: 'application/pdf' });
            const url = window.URL.createObjectURL(blob);
            window.open(url, '_blank');
            showSuccessToast('Draft PDF digenerate. Print lalu tanda tangani basah.');
            fetchStatus();
        } catch (error) {
            if (error?.response?.status === 404) showErrorToast('Dokumen tidak ditemukan.');
            else showErrorToast('Gagal generate draft. Coba lagi.');
        } finally {
            setIsGenerating(false);
        }
    };

    useEffect(() => {
        fetchStatus();
    }, [id, row?.updated_at]);

    const attachmentsList = Array.isArray(row?.attachments)
        ? row.attachments
        : Object.values(row?.attachments || {});
    const hasSignedFromRow = attachmentsList.some((a) => a?.NameType === 'signed_bapp_bast');
    const hasSigned = hasSignedFromRow || !!draftInfo?.has_mandatory_signed;

    return (
        <div className="flex items-center gap-x-1">
            <Tooltip
                content={hasSigned
                    ? 'Scancopy TTD basah sudah diupload'
                    : 'Belum ada scancopy TTD basah — wajib sebelum Submit for Approval'}
            >
                <Chip size="sm" variant="flat" color={hasSigned ? 'success' : 'warning'} classNames={{ content: 'px-1' }}>
                    {hasSigned ? 'TTD ✔' : 'TTD ✖'}
                </Chip>
            </Tooltip>
            {!hasSigned && (
                <Tooltip content="Generate Draft PDF untuk print + TTD basah (langsung download, tanpa simpan SharePoint)">
                    <Button size="sm" isIconOnly variant="flat" color="secondary" onPress={handleGenerate} isLoading={isGenerating} aria-label="Generate draft">
                        {!isGenerating && <IconPrinter size={14} />}
                    </Button>
                </Tooltip>
            )}
        </div>
    );
}
