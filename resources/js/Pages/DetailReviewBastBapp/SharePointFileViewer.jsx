import { AlertTriangle, Download, ExternalLink, Eye, PenTool, X } from 'lucide-react';
import {
    Button,
    Card,
    CardBody,
    Chip,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Progress,
    Spinner,
    useDisclosure
} from '@heroui/react';
import React, { useState } from 'react';

import SignaturePDFModal from './SignaturePDFModal';
import { showSuccessToast } from '@/lib/toastUtlis';

const SharePointFileViewer = ({ idAttch, fileName }) => {
    // Modal controls
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const {
        isOpen: isDownloadOpen,
        onOpen: onDownloadOpen,
        onOpenChange: onDownloadOpenChange
    } = useDisclosure();
    const {
        isOpen: isSignatureOpen,
        onOpen: onSignatureOpen,
        onOpenChange: onSignatureOpenChange
    } = useDisclosure();

    // State management
    const [fileUrl, setFileUrl] = useState('');
    const [originalFileUrl, setOriginalFileUrl] = useState('');
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(false);
    const [downloading, setDownloading] = useState(false);
    const [downloadProgress, setDownloadProgress] = useState(0);

    // Extract file extension
    const getFileExtension = (filename) => {
        if (typeof filename !== 'string' || filename.trim() === '') return '';
        const parts = filename.split('.');
        if (parts.length <= 1) return '';
        return parts.pop().toLowerCase();
    };

    const fileExtension = getFileExtension(fileName);

    // Get file type color for chip
    const getFileTypeColor = (ext) => {
        switch (ext) {
            case 'pdf': return 'danger';
            case 'docx': case 'doc': return 'primary';
            case 'xlsx': case 'xls': return 'success';
            case 'pptx': case 'ppt': return 'warning';
            default: return 'default';
        }
    };

    const handleOpen = async () => {
        setLoading(true);
        setError(null);

        try {
            const response = await fetch(`/api/sharepoint-view-detail/${idAttch}`);
            if (!response.ok) throw new Error(`Failed to fetch file: ${response.statusText}`);

            const data = await response.json();
            if (!data.file_url) throw new Error('Invalid file URL');

            const { file_url, file_type, file_size } = data;
            setOriginalFileUrl(file_url);

            let previewUrl = file_url;

            // Check file size limitations for preview
            const maxPreviewSize = 50 * 1024 * 1024; // 50MB limit

            if (file_type === 'docx' || file_type === 'xlsx') {
                previewUrl = `https://view.officeapps.live.com/op/view.aspx?src=${encodeURIComponent(file_url)}`;
            } else if (file_type === 'pdf') {
                // Check if file is too large for Google Docs viewer
                if (file_size && file_size > maxPreviewSize) {
                    throw new Error(`File too large for preview (${Math.round(file_size / 1024 / 1024)}MB). Files larger than 50MB cannot be previewed. Please download the file instead.`);
                }

                // Try multiple PDF viewers as fallback
                previewUrl = `https://docs.google.com/viewer?url=${encodeURIComponent(file_url)}&embedded=true`;
            }

            setFileUrl(previewUrl);
            onOpen();
        } catch (err) {
            setError(err.message);
        } finally {
            setLoading(false);
        }
    };

    const handleDownload = async () => {
        if (!originalFileUrl) {
            setError('No file available for download');
            return;
        }

        setDownloading(true);
        setDownloadProgress(0);
        onDownloadOpen();
        let loaded = 0;
        let total = null;

        try {
            // Start fake progress to show responsiveness
            const fakeInterval = setInterval(() => {
                setDownloadProgress((prev) => {
                    if (prev < 60) return prev + Math.random() * 3;
                    return prev;
                });
            }, 200);

            const response = await fetch(`/api/sharepoint-download/${idAttch}`, {
                method: 'GET',
                headers: { 'Content-Type': 'application/json' },
            });

            if (!response.ok) throw new Error(`Download failed: ${response.statusText}`);

            clearInterval(fakeInterval);

            const contentLength = response.headers.get('content-length');
            total = contentLength ? parseInt(contentLength, 10) : null;

            const reader = response.body.getReader();
            const chunks = [];

            while (true) {
                const { done, value } = await reader.read();
                if (done) break;

                chunks.push(value);
                loaded += value.length;

                const percent = total ? Math.round((loaded / total) * 100) : 80;
                setDownloadProgress(percent);
            }

            const blob = new Blob(chunks, {
                type: response.headers.get('content-type') || 'application/octet-stream',
            });

            // Finalize
            setDownloadProgress(100);

            // Trigger download
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);

            // Close modal after success
            setTimeout(() => {
                onDownloadOpenChange();
                setDownloading(false);
            }, 800);
        } catch (err) {
            console.error('Download error:', err);
            setError(`Download failed: ${err.message}`);
            setDownloading(false);

            // Fallback to direct link
            try {
                const a = document.createElement('a');
                a.href = originalFileUrl;
                a.download = fileName;
                a.target = '_blank';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
            } catch (e) {
                console.error('Fallback also failed');
            }

            setTimeout(() => {
                onDownloadOpenChange();
            }, 1500);
        }
    };

    const handleClose = () => {
        setFileUrl('');
        setOriginalFileUrl('');
        setError(null);
    };



    return (
        <>
            {/* File Trigger Button */}
            <Button
                variant="light"
                color="primary"
                startContent={<Eye className="w-4 h-4" />}
                isLoading={loading}
                onPress={handleOpen}
                className="h-auto p-2 justify-start"
            >
                <div className="flex items-center gap-2">
                    <span className="text-left underline">{fileName}</span>
                    {/* <Chip
                        size="sm"
                        color={getFileTypeColor(fileExtension)}
                        variant="flat"
                        className="uppercase text-xs"
                    >
                        {fileExtension}
                    </Chip> */}
                </div>
            </Button>

            {/* Main Viewer Modal */}
            <Modal
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                onClose={handleClose}
                size="full"
                scrollBehavior="inside"
                isDismissable={true}
                hideCloseButton={false}
                classNames={{
                    wrapper: "items-center justify-center",
                    base: "m-4 max-w-full h-[90vh]",
                    header: "bg-[#517789] text-white",
                    body: "p-0",
                    footer: "bg-gray-50"
                }}
            >
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader className="flex flex-col gap-1">
                                <div className="flex items-center justify-between w-full">
                                    <div className="flex items-center gap-2">
                                        <Eye className="w-5 h-5" />
                                        <span className="text-lg font-semibold">{fileName}</span>
                                        {/* <Chip
                                            size="sm"
                                            color={getFileTypeColor(fileExtension)}
                                            variant="flat"
                                            className="uppercase text-xs"
                                        >
                                            {fileExtension}
                                        </Chip> */}
                                    </div>
                                    <Button
                                        isIconOnly
                                        variant="light"
                                        onPress={onClose}
                                        className="text-white hover:bg-white/20 min-w-unit-8 w-8 h-8"
                                        aria-label="Close modal"
                                        radius="full"
                                        size="sm"
                                    >
                                        <X size={16} />
                                    </Button>
                                </div>
                            </ModalHeader>

                            <ModalBody>
                                <div className="flex-1 h-full min-h-[600px]">
                                    {error ? (
                                        <Card className="w-full">
                                            <CardBody>
                                                <div className="flex flex-col gap-3 text-center">
                                                    <div className="flex items-center justify-center gap-3 text-danger">
                                                        <AlertTriangle className="w-8 h-8" />
                                                        <div>
                                                            <p className="font-semibold text-lg">Cannot Preview File</p>
                                                        </div>
                                                    </div>
                                                    <p className="text-sm text-default-500 max-w-md mx-auto">{error}</p>

                                                    {error.includes('too large') && (
                                                        <div className="mt-4">
                                                            <Button
                                                                color="success"
                                                                variant="solid"
                                                                size="lg"
                                                                startContent={<Download className="w-5 h-5" />}
                                                                onPress={handleDownload}
                                                                isLoading={downloading}
                                                            >
                                                                Download File Instead
                                                            </Button>
                                                            <p className="text-xs text-default-400 mt-2">
                                                                Large files must be downloaded to view
                                                            </p>
                                                        </div>
                                                    )}
                                                </div>
                                            </CardBody>
                                        </Card>
                                    ) : fileUrl ? (
                                        <iframe
                                            src={fileUrl}
                                            className="w-full h-full min-h-[600px] border-2 border-default-200 rounded-lg"
                                            title={`${fileName} viewer`}
                                            sandbox="allow-scripts allow-same-origin"
                                        />
                                    ) : (
                                        <div className="flex flex-col items-center justify-center h-full space-y-4">
                                            <Spinner size="lg" color="primary" />
                                            <p className="text-default-500">Loading document...</p>
                                        </div>
                                    )}
                                </div>
                            </ModalBody>

                            <ModalFooter>
                                {fileExtension !== 'pdf' && fileUrl && (
                                    <Button
                                        color="success"
                                        variant="flat"
                                        startContent={<ExternalLink className="w-4 h-4" />}
                                        onPress={() => window.open(fileUrl, '_blank')}
                                    >
                                        Open in New Tab
                                    </Button>
                                )}

                                {fileExtension === 'pdf' && (
                                    <>
                                        {/* <Button
                                            color="primary"
                                            variant="solid"
                                            startContent={<PenTool className="w-4 h-4" />}
                                            onPress={onSignatureOpen}
                                        >
                                            Paraf/Tanda Tangan
                                        </Button> */}
                                        <Button
                                            color="success"
                                            variant="flat"
                                            startContent={<Download className="w-4 h-4" />}
                                            isLoading={downloading}
                                            onPress={handleDownload}
                                        >
                                            Download
                                        </Button>
                                    </>
                                )}

                                <Button
                                    color="default"
                                    variant="light"
                                    onPress={onClose}
                                >
                                    Close
                                </Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>

            {/* Download Progress Modal */}
            <Modal
                isOpen={isDownloadOpen}
                onOpenChange={onDownloadOpenChange}
                isDismissable={true}
                hideCloseButton={false}
                size="md"
                classNames={{
                    base: "bg-white",
                    header: "bg-[#517789] text-white",
                }}
            >
                <ModalContent>
                    <ModalHeader className="flex flex-col gap-1">
                        <div className="flex items-center justify-between w-full">
                            <div className="flex items-center gap-2">
                                <Download className="w-5 h-5" />
                                <span>Downloading File</span>
                            </div>
                            <Button
                                isIconOnly
                                variant="light"
                                onPress={() => {
                                    onDownloadOpenChange();
                                    setDownloading(false);
                                    setDownloadProgress(0);
                                }}
                                className="text-white hover:bg-white/20 min-w-unit-8 w-8 h-8"
                                aria-label="Close modal"
                                radius="full"
                                size="sm"
                            >
                                <X size={16} />
                            </Button>
                        </div>
                    </ModalHeader>

                    <ModalBody className="text-center py-6">
                        <div className="flex flex-col items-center gap-4">
                            <div className="w-16 h-16 flex items-center justify-center bg-success-100 rounded-full">
                                <Download className="w-8 h-8 text-success-600" />
                            </div>

                            <div className="w-full max-w-sm">
                                <p className="text-lg font-semibold mb-2">Downloading</p>
                                <p className="text-sm text-default-500 mb-4 truncate">
                                    {fileName}
                                </p>

                                <Progress
                                    value={downloadProgress}
                                    color="success"
                                    className="w-full"
                                    showValueLabel
                                />

                                <p className="text-xs text-default-400 mt-2">
                                    {downloadProgress < 100 ? 'Please wait...' : 'Download complete!'}
                                </p>
                            </div>
                        </div>
                    </ModalBody>
                </ModalContent>
            </Modal>

            {/* Signature/Paraf Modal */}
            {/* <SignaturePDFModal
                isOpen={isSignatureOpen}
                onOpenChange={onSignatureOpenChange}
                fileId={idAttch}
                fileUrl={originalFileUrl}
                fileName={fileName}
            /> */}
        </>
    );
};

export default SharePointFileViewer;
