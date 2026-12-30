import {
    Button,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Spinner,
    Tooltip,
} from '@heroui/react';
import { IconDownload, IconEye, IconFile, IconFileTypePdf, IconPrinter } from '@tabler/icons-react';

import { formatWithoutRupiah } from '@/lib/utils';
import { toast } from 'sonner';
import { useState } from 'react';

const AttachmentModal = ({ attachment }) => {
    const [isOpen, setIsOpen] = useState(false);
    const [fileUrl, setFileUrl] = useState('');
    const [fileName, setFileName] = useState('');
    const [isLoading, setIsLoading] = useState(false);
    const [error, setError] = useState('');

    const getFileIcon = (fileName) => {
        if (!fileName) return <IconFile size={16} />;

        const extension = fileName.split('.').pop()?.toLowerCase();
        switch (extension) {
            case 'pdf':
                return <IconFileTypePdf size={16} className="text-red-500" />;
            default:
                return <IconFile size={16} />;
        }
    };


    const handleOpen = async () => {
        setIsOpen(true); // Buka modal segera
        setIsLoading(true);
        setError('');
        setFileUrl(''); // Reset sebelumnya

        try {
            const response = await fetch(`/api/demo/transaction/print-pdf/${attachment.id}`, {
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            console.log('Fetch response:', response);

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
        if (fileUrl && fileUrl.startsWith('blob:')) {
            window.URL.revokeObjectURL(fileUrl);
        }
        setFileUrl('');
        setFileName('');
        setError('');
        setIsLoading(false);
    };

    // const handleDownload = async () => {
    //     try {
    //         const response = await fetch(`/api/demo/transaction/print-pdf/${attachment.id}`, {
    //             headers: {
    //                 Authorization: `Bearer ${localStorage.getItem('token')}`,
    //             },
    //         });

    //         if (!response.ok) {
    //             throw new Error('Failed to download file');
    //         }

    //         const contentDisposition = response.headers.get('Content-Disposition');
    //         let filename = attachment.AttchName || 'attachment';
    //         if (contentDisposition && contentDisposition.includes('filename=')) {
    //             const filenameMatch = contentDisposition.match(/filename="(.+)"/);
    //             if (filenameMatch && filenameMatch[1]) {
    //                 filename = filenameMatch[1];
    //             }
    //         }

    //         const blob = await response.blob();
    //         const url = window.URL.createObjectURL(blob);

    //         const link = document.createElement('a');
    //         link.href = url;
    //         link.download = filename;
    //         document.body.appendChild(link);
    //         link.click();
    //         document.body.removeChild(link);

    //         window.URL.revokeObjectURL(url);
    //         toast.success('File downloaded successfully');
    //     } catch (error) {
    //         console.error('Download error:', error);
    //         toast.error('Failed to download file');
    //     }
    // };

    return (
        <>
            <Tooltip content={`View ${attachment.AttchName}`}>
                <Button
                    isIconOnly
                    color="default"
                    variant="flat"
                    size="sm"
                    onClick={handleOpen}
                    aria-label="View attachment"
                >
                    <IconPrinter size={14} />
                </Button>
            </Tooltip>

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
                                <div className="flex items-center gap-3">
                                    {getFileIcon(attachment.AttchName)}
                                    <div className="flex-1">
                                        <h4 className="text-lg font-semibold line-clamp-2">
                                            {fileName || attachment.AttchName || 'Attachment'}
                                        </h4>
                                        <p className="text-sm text-gray-600 mt-1">
                                            {attachment.NameType && (
                                                <span className="mr-3">Type: {attachment.NameType}</span>
                                            )}
                                        </p>
                                    </div>
                                    {/* <Button
                                        color="secondary"
                                        variant="flat"
                                        size="sm"
                                        startContent={<IconDownload size={14} />}
                                        onClick={handleDownload}
                                    >
                                        Download
                                    </Button> */}
                                </div>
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

export default AttachmentModal;
