'use client';

import {
    Button,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Spinner,
} from '@heroui/react';

import { IconPrinter } from '@tabler/icons-react';
import { useState } from 'react';

const SharePointFileViewer = ({ idAttch }) => {
    const [isOpen, setIsOpen] = useState(false);
    const [fileUrl, setFileUrl] = useState('');
    const [fileName, setFileName] = useState('');
    const [isLoading, setIsLoading] = useState(false);
    const [error, setError] = useState('');

    const handleOpen = async () => {
        setIsOpen(true); // Buka modal segera
        setIsLoading(true);
        setError('');
        setFileUrl(''); // Reset sebelumnya

        try {
            const response = await fetch(`/api/vendor/transaction-vendor/print-pdf/${idAttch}`, {
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            if (!response.ok) {
                throw new Error('Failed to fetch file');
            }

            const contentDisposition = response.headers.get('Content-Disposition');
            let filename = 'file.pdf';
            if (contentDisposition && contentDisposition.includes('filename=')) {
                const filenameMatch = contentDisposition.match(/filename="(.+)"/);
                if (filenameMatch && filenameMatch[1]) {
                    filename = filenameMatch[1];
                }
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            setFileUrl(url);
            setFileName(filename);
        } catch (err) {
            setError(err.message || 'Unknown error occurred');
            console.error('Error fetching file:', err);
        } finally {
            setIsLoading(false);
        }
    };

    const handleClose = () => {
        setIsOpen(false);
        setFileUrl('');
        setError('');
        setIsLoading(false);
    };

    return (
        <>
            {/* Tombol untuk membuka modal */}
            <Button
                isIconOnly
                color="default"
                size='sm'
                aria-label="Print"
                onClick={handleOpen}
            >
                <IconPrinter className="w-4 h-4" />
            </Button>

            {/* Modal NextUI */}
            <Modal
                isOpen={isOpen}
                onOpenChange={(open) => {
                    if (!open) handleClose(); // Tutup modal → reset state
                }}
                size="5xl"
                scrollBehavior="inside"
                className="max-h-screen"
                placement="center"
            >
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader className="flex flex-col gap-1">
                                {fileName || 'Loading Document...'}
                            </ModalHeader>
                            <ModalBody>
                                {error ? (
                                    <div className="flex flex-col items-center justify-center py-10 text-danger">
                                        <p className="text-lg font-medium">Failed to load document</p>
                                        <p className="text-sm text-default-500">{error}</p>
                                        <Button
                                            color="primary"
                                            variant="light"
                                            className="mt-4"
                                            onClick={handleOpen}
                                        >
                                            Retry
                                        </Button>
                                    </div>
                                ) : isLoading ? (
                                    <div className="flex flex-col items-center justify-center h-64 space-y-4">
                                        <Spinner color="primary" size="lg" />
                                        <p className="text-default-500">Loading document...</p>
                                    </div>
                                ) : fileUrl ? (
                                    <iframe
                                        src={fileUrl}
                                        className="w-full lg:h-[700px] h-[480px] border border-divider rounded-medium"
                                        title="File Viewer"
                                    />
                                ) : null}
                            </ModalBody>
                            <ModalFooter>
                                <Button color="default" variant="flat" onPress={onClose}>
                                    Close
                                </Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </>
    );
};

export default SharePointFileViewer;
