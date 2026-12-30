// useResendForm.js
import { useCallback, useState } from 'react';

import { useForm } from '@inertiajs/react';

export const useResendForm = (initialRow) => {
    const { setData, data } = useForm({
        idBeritaAcara: initialRow.id,
        idProject: initialRow.project_id || '',
        // ... semua field
    });

    const [files, setFiles] = useState({
        appSCurvedFile: null,
        dokumenScan: null,
        dokumentasiProgress: null,
        rincianProgress: null,
        otherDokumen: [],
        dokumenGuarantee: null,
    });

    const [attachments, setAttachments] = useState(initialRow.attachments || []);
    const [isLoading, setIsLoading] = useState(false);
    const [isSubmitLoading, setIsSubmitLoading] = useState(false);

    const updateFile = useCallback((name, file) => {
        setFiles(prev => ({ ...prev, [name]: file }));
        setData(name, file);
    }, [setData]);

    return {
        formData: data,
        setData,
        files,
        updateFile,
        attachments,
        setAttachments,
        isLoading,
        setIsLoading,
        isSubmitLoading,
        setIsSubmitLoading,
    };
};
