import React, { useState, useRef } from 'react';
import { Button, useDisclosure } from '@heroui/react';
import { IconUpload, IconFileSpreadsheet, IconAlertCircle } from '@tabler/icons-react';
import CustomModal from '@/Components/CustomModal';
import { showSuccessToast, showErrorToast } from '@/lib/toastUtlis';
import axios from 'axios';

export default function ImportModal({ refreshFunction }) {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [file, setFile] = useState(null);
    const [isLoading, setIsLoading] = useState(false);
    const [errors, setErrors] = useState([]);
    const fileInputRef = useRef(null);

    const handleFileChange = (e) => {
        const selectedFile = e.target.files[0];
        if (selectedFile) {
            const ext = selectedFile.name.split('.').pop().toLowerCase();
            if (['xlsx', 'xls', 'csv'].includes(ext)) {
                setFile(selectedFile);
                setErrors([]);
            } else {
                showErrorToast('Format file harus .xlsx, .xls, atau .csv');
                setFile(null);
            }
        }
    };

    const handleUploadClick = () => {
        fileInputRef.current.click();
    };

    const handleDragOver = (e) => {
        e.preventDefault();
    };

    const handleDrop = (e) => {
        e.preventDefault();
        const droppedFile = e.dataTransfer.files[0];
        if (droppedFile) {
            const ext = droppedFile.name.split('.').pop().toLowerCase();
            if (['xlsx', 'xls', 'csv'].includes(ext)) {
                setFile(droppedFile);
                setErrors([]);
            } else {
                showErrorToast('Format file harus .xlsx, .xls, atau .csv');
                setFile(null);
            }
        }
    };

    const handleSubmit = async () => {
        if (!file) {
            showErrorToast('Silakan pilih file terlebih dahulu.');
            return;
        }

        setIsLoading(true);
        setErrors([]);

        const formData = new FormData();
        formData.append('file', file);

        try {
            const response = await axios.post('/api/admin/orchart-approval/import', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            if (response.data?.result) {
                const { success_count, errors: rowErrors } = response.data.result;
                showSuccessToast(`Berhasil mengimpor ${success_count} data hirarki.`);
                
                if (rowErrors && rowErrors.length > 0) {
                    setErrors(rowErrors);
                } else {
                    handleClose();
                }

                if (refreshFunction) {
                    refreshFunction();
                }
            } else {
                showErrorToast('Gagal mengimpor file.');
            }
        } catch (error) {
            console.error('Import error:', error);
            if (error.response?.data?.data) {
                const responseData = error.response.data.data;
                if (Array.isArray(responseData)) {
                    setErrors(responseData);
                } else if (typeof responseData === 'object') {
                    setErrors(Object.values(responseData).flat());
                } else {
                    setErrors([error.response.data.message || 'Terjadi kesalahan saat mengimpor file.']);
                }
            } else {
                showErrorToast(error.response?.data?.message || 'Gagal menghubungi server.');
            }
        } finally {
            setIsLoading(false);
        }
    };

    const handleClose = () => {
        setFile(null);
        setErrors([]);
        setIsLoading(false);
        onOpenChange(false);
    };

    return (
        <>
            <Button
                size="md"
                color="secondary"
                variant="flat"
                onPress={onOpen}
                startContent={<IconUpload size={16} />}
            >
                Import Excel
            </Button>

            <CustomModal
                isDismissable={false}
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                title="Import Orchart Approval"
                textBlack={true}
                hideCloseButton
                footerContent={
                    <div className="flex flex-row">
                        <Button variant="ghost" onPress={handleClose} className="mr-2" disabled={isLoading}>
                            Close
                        </Button>
                        <Button
                            variant="solid"
                            color="primary"
                            onClick={handleSubmit}
                            isLoading={isLoading}
                            disabled={!file || isLoading}
                        >
                            Upload & Import
                        </Button>
                    </div>
                }
            >
                <div className="flex flex-col gap-4">
                    <input
                        type="file"
                        ref={fileInputRef}
                        onChange={handleFileChange}
                        accept=".xlsx, .xls, .csv"
                        className="hidden"
                    />

                    <div
                        onDragOver={handleDragOver}
                        onDrop={handleDrop}
                        onClick={handleUploadClick}
                        className="border-2 border-dashed border-gray-300 rounded-xl p-8 flex flex-col items-center justify-center gap-2 cursor-pointer hover:bg-gray-50 transition-colors"
                    >
                        <IconFileSpreadsheet size={48} className="text-gray-400" />
                        <span className="font-medium text-sm text-foreground">
                            {file ? file.name : 'Tarik & lepas file di sini, atau klik untuk memilih'}
                        </span>
                        <span className="text-xs text-gray-500">
                            Format yang didukung: .xlsx, .xls, .csv (Maks. 5MB)
                        </span>
                    </div>

                    {errors.length > 0 && (
                        <div className="bg-red-50 text-red-700 text-sm p-4 rounded-xl max-h-48 overflow-y-auto border border-red-200">
                            <div className="flex items-center gap-2 font-semibold mb-2">
                                <IconAlertCircle size={16} />
                                <span>Peringatan / Detail Kesalahan Baris:</span>
                            </div>
                            <ul className="list-disc pl-5 flex flex-col gap-1 text-xs">
                                {errors.map((err, i) => (
                                    <li key={i}>{err}</li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </CustomModal>
        </>
    );
}
