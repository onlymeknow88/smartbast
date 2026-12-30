import { Button, Drawer, DrawerBody, DrawerContent, DrawerHeader, Textarea, Tooltip } from '@heroui/react';
import {
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    CircleAlert,
    Image as ImageIcon,
    Menu,
    PenTool,
    Save,
    Trash2,
    Upload,
    X,
    ZoomIn,
    ZoomOut,
} from 'lucide-react';
import { Document, Page, pdfjs } from 'react-pdf';
import React, { useRef, useState } from 'react';
import { showErrorToast, showSuccessToast, showWarningToast } from '@/lib/toastUtlis';

import CustomModal from '@/Components/CustomModal';
import { Head } from '@inertiajs/react';
import { PDFDocument } from 'pdf-lib';
import SignatureCanvas from 'react-signature-canvas';
import { Toaster } from '@/Components/ui/sonner';
import axios from 'axios';

// Setup PDF.js worker
pdfjs.GlobalWorkerOptions.workerSrc = new URL('pdfjs-dist/build/pdf.worker.min.mjs', import.meta.url).toString();

function DokumenParaf({ attachment, beritaAcara }) {
    const [pdfFile, setPdfFile] = useState(null);
    const [numPages, setNumPages] = useState(null);
    const [currentPage, setCurrentPage] = useState(1);
    const [signatures, setSignatures] = useState({});
    const [signatureMode, setSignatureMode] = useState('draw'); // 'draw' or 'upload'
    const [uploadedSignature, setUploadedSignature] = useState(null);
    const [isDragging, setIsDragging] = useState(false);
    const [isResizing, setIsResizing] = useState(false);
    const [dragPosition, setDragPosition] = useState({ x: 50, y: 50 });
    const [dragOffset, setDragOffset] = useState({ x: 0, y: 0 });
    const [signatureSize, setSignatureSize] = useState({ width: 150, height: 75 });
    const [currentSignature, setCurrentSignature] = useState(null);
    const [pageWidth, setPageWidth] = useState(800);
    const [pageHeight, setPageHeight] = useState(1000);
    const [loading, setLoading] = useState(false);
    const [scale, setScale] = useState(1.0);
    const [showApproveModal, setShowApproveModal] = useState(false);
    const [showRejectModal, setShowRejectModal] = useState(false);
    const [signedAttachmentId, setSignedAttachmentId] = useState(null);
    const [approvalSent, setApprovalSent] = useState(false);
    const [pdfOrientation, setPdfOrientation] = useState('portrait');
    const [showSignaturePanel, setShowSignaturePanel] = useState(true);
    const [isManualZoom, setIsManualZoom] = useState(false);

    const [showInfo, setShowInfo] = useState(false);

    const sigCanvas = useRef();
    const fileInputRef = useRef();
    const pdfContainerRef = useRef();

    // Load PDF from API when component mounts
    React.useEffect(() => {
        if (attachment?.id) {
            fetch(`/api/sharepoint-view-paraf/${attachment.id}`, {
                headers: {
                    Accept: 'application/json',
                },
            })
                .then((res) => res.json())
                .then((data) => {
                    if (data.file_url) {
                        // Fetch the actual PDF file from the download URL
                        return fetch(data.file_url);
                    } else {
                        throw new Error(data.error || 'Gagal mengambil URL file');
                    }
                })
                .then((res) => res.blob())
                .then((blob) => {
                    const file = new File([blob], attachment.name || 'document.pdf', { type: 'application/pdf' });
                    setPdfFile(file);
                })
                .catch((err) => {
                    console.error('Error loading PDF:', err);
                    showErrorToast(err.message || 'Gagal memuat PDF');
                });
        }
    }, [attachment]);

    const onDocumentLoadSuccess = ({ numPages }) => {
        setNumPages(numPages);
    };

    const onPageLoadSuccess = (page) => {
        setPageWidth(page.width);
        setPageHeight(page.height);

        // Detect orientation dan set zoom otomatis hanya jika belum manual zoom
        if (!isManualZoom) {
            if (page.width > page.height) {
                // Landscape - zoom 200%
                setPdfOrientation('landscape');
                setScale(2.0);
            } else {
                // Portrait - zoom normal
                setPdfOrientation('portrait');
                setScale(1.0);
            }
        } else {
            // Just update orientation without changing scale
            if (page.width > page.height) {
                setPdfOrientation('landscape');
            } else {
                setPdfOrientation('portrait');
            }
        }
    };

    const clearSignature = () => {
        if (sigCanvas.current) {
            sigCanvas.current.clear();
        }
    };

    const handleSignatureUpload = (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (event) => {
                setUploadedSignature(event.target.result);
                setSignatureMode('upload');
            };
            reader.readAsDataURL(file);
        }
    };

    const clearUploadedSignature = () => {
        setUploadedSignature(null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    };

    const prepareSignature = () => {
        if (signatureMode === 'draw') {
            if (sigCanvas.current && !sigCanvas.current.isEmpty()) {
                // Get the canvas and create a new canvas with transparent background
                const originalCanvas = sigCanvas.current.getCanvas();
                const tempCanvas = document.createElement('canvas');
                tempCanvas.width = originalCanvas.width;
                tempCanvas.height = originalCanvas.height;
                const ctx = tempCanvas.getContext('2d');

                // Draw the signature on transparent background
                ctx.drawImage(originalCanvas, 0, 0);

                // Return as PNG with transparency
                return tempCanvas.toDataURL('image/png');
            }
        } else if (signatureMode === 'upload' && uploadedSignature) {
            return uploadedSignature;
        }
        return null;
    };

    // Convert base64 to Blob for upload
    const dataURLtoBlob = (dataURL) => {
        const arr = dataURL.split(',');
        const mime = arr[0].match(/:(.*?);/)[1];
        const bstr = atob(arr[1]);
        let n = bstr.length;
        const u8arr = new Uint8Array(n);
        while (n--) {
            u8arr[n] = bstr.charCodeAt(n);
        }
        return new Blob([u8arr], { type: mime });
    };

    const handleMouseDown = (e) => {
        if (!currentSignature) return;

        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        const sigX = (dragPosition.x / 100) * pageWidth * scale;
        const sigY = (dragPosition.y / 100) * pageHeight * scale;
        const sigWidth = signatureSize.width * scale;
        const sigHeight = signatureSize.height * scale;

        // Check if clicking inside signature area (for dragging)
        if (x >= sigX && x <= sigX + sigWidth && y >= sigY && y <= sigY + sigHeight) {
            e.preventDefault();
            e.stopPropagation();
            setIsDragging(true);
            setDragOffset({
                x: x - sigX,
                y: y - sigY,
            });
        }
    };

    const handleResizeMouseDown = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setIsResizing(true);
    };

    const handleMouseMove = (e) => {
        if (!currentSignature) return;
        if (!isDragging && !isResizing) return;

        e.preventDefault();

        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        if (isDragging) {
            const newX = ((x - dragOffset.x) / (pageWidth * scale)) * 100;
            const newY = ((y - dragOffset.y) / (pageHeight * scale)) * 100;

            setDragPosition({
                x: Math.max(0, Math.min(100 - (signatureSize.width / pageWidth) * 100, newX)),
                y: Math.max(0, Math.min(100 - (signatureSize.height / pageHeight) * 100, newY)),
            });
        } else if (isResizing) {
            const sigX = (dragPosition.x / 100) * pageWidth * scale;
            const sigY = (dragPosition.y / 100) * pageHeight * scale;
            const newWidth = (x - sigX) / scale;
            const newHeight = (y - sigY) / scale;

            setSignatureSize({
                width: Math.max(50, Math.min(300, newWidth)),
                height: Math.max(25, Math.min(150, newHeight)),
            });
        }
    };

    const handleMouseUp = () => {
        setIsDragging(false);
        setIsResizing(false);
    };

    // Touch event handlers for mobile
    const handleTouchStart = (e) => {
        if (!currentSignature) return;

        const touch = e.touches[0];
        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = touch.clientX - rect.left;
        const y = touch.clientY - rect.top;

        const sigX = (dragPosition.x / 100) * pageWidth * scale;
        const sigY = (dragPosition.y / 100) * pageHeight * scale;
        const sigWidth = signatureSize.width * scale;
        const sigHeight = signatureSize.height * scale;

        if (x >= sigX && x <= sigX + sigWidth && y >= sigY && y <= sigY + sigHeight) {
            e.preventDefault();
            setIsDragging(true);
            setDragOffset({
                x: x - sigX,
                y: y - sigY,
            });
        }
    };

    const handleResizeTouchStart = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setIsResizing(true);
    };

    const handleTouchMove = (e) => {
        if (!currentSignature) return;
        if (!isDragging && !isResizing) return;

        e.preventDefault();

        const touch = e.touches[0];
        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = touch.clientX - rect.left;
        const y = touch.clientY - rect.top;

        if (isDragging) {
            const newX = ((x - dragOffset.x) / (pageWidth * scale)) * 100;
            const newY = ((y - dragOffset.y) / (pageHeight * scale)) * 100;

            setDragPosition({
                x: Math.max(0, Math.min(100 - (signatureSize.width / pageWidth) * 100, newX)),
                y: Math.max(0, Math.min(100 - (signatureSize.height / pageHeight) * 100, newY)),
            });
        } else if (isResizing) {
            const sigX = (dragPosition.x / 100) * pageWidth * scale;
            const sigY = (dragPosition.y / 100) * pageHeight * scale;
            const newWidth = (x - sigX) / scale;
            const newHeight = (y - sigY) / scale;

            setSignatureSize({
                width: Math.max(50, Math.min(300, newWidth)),
                height: Math.max(25, Math.min(150, newHeight)),
            });
        }
    };

    const handleTouchEnd = () => {
        setIsDragging(false);
        setIsResizing(false);
    };

    const addSignatureToCurrentPage = () => {
        const signatureData = prepareSignature();
        if (!signatureData) {
            showWarningToast('Silakan buat atau upload tanda tangan terlebih dahulu');
            return;
        }

        setCurrentSignature(signatureData);
        setDragPosition({ x: 50, y: 50 });
        setSignatureSize({ width: 150, height: 75 });
    };

    const confirmSignaturePosition = () => {
        if (!currentSignature) return;

        setSignatures({
            ...signatures,
            [currentPage]: {
                data: currentSignature,
                position: { ...dragPosition },
                size: { ...signatureSize },
            },
        });

        setCurrentSignature(null);
        showSuccessToast(`Tanda tangan ditambahkan ke halaman ${currentPage}`);
    };

    const cancelSignaturePosition = () => {
        setCurrentSignature(null);
    };

    const removeSignatureFromPage = (pageNum) => {
        const newSignatures = { ...signatures };
        delete newSignatures[pageNum];
        setSignatures(newSignatures);
        showSuccessToast(`Tanda tangan dihapus dari halaman ${pageNum}`);
    };

    const handleSignPdf = async () => {
        if (Object.keys(signatures).length === 0) {
            showWarningToast('Belum ada tanda tangan yang ditambahkan');
            return;
        }

        setLoading(true);

        try {
            const existingPdfBytes = await pdfFile.arrayBuffer();
            const pdfDoc = await PDFDocument.load(existingPdfBytes);
            const pages = pdfDoc.getPages();

            for (const [pageNum, signature] of Object.entries(signatures)) {
                const pageIndex = parseInt(pageNum) - 1;
                const page = pages[pageIndex];
                const { width, height } = page.getSize();

                // Convert signature data URL to blob
                const signatureBlob = dataURLtoBlob(signature.data);
                const signatureImageBytes = await signatureBlob.arrayBuffer();
                const signatureImage = await pdfDoc.embedPng(signatureImageBytes);

                const x = (signature.position.x / 100) * width;
                const y = height - (signature.position.y / 100) * height - signature.size.height;

                page.drawImage(signatureImage, {
                    x,
                    y,
                    width: signature.size.width,
                    height: signature.size.height,
                });
            }

            const pdfBytes = await pdfDoc.save();
            const blob = new Blob([pdfBytes], { type: 'application/pdf' });
            // Use original filename without prefix (overwrite mode)
            const signedFile = new File([blob], attachment?.name || 'document.pdf', { type: 'application/pdf' });

            await uploadSignedPdf(signedFile);
        } catch (error) {
            console.error('Error signing PDF:', error);
            showErrorToast('Gagal menandatangani PDF');
            setLoading(false);
        }
    };

    const uploadSignedPdf = async (file) => {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('attachment_id', attachment.id);
        formData.append('berita_acara_id', beritaAcara.id);

        try {
            const token = localStorage.getItem('token');
            const response = await fetch('/api/upload-signed-document', {
                method: 'POST',
                body: formData,
            });

            const data = await response.json();

            if (data.error === false) {
                setSignedAttachmentId(data.data.attachment_id);
                setShowApproveModal(true);
                showSuccessToast('Dokumen berhasil ditandatangani dan disimpan');
            } else {
                throw new Error(data.message || 'Gagal upload dokumen');
            }
        } catch (error) {
            console.error('Error uploading signed PDF:', error);
            showErrorToast(error.message || 'Gagal upload dokumen yang telah ditandatangani');
        } finally {
            setLoading(false);
        }
    };

    const goToPreviousPage = () => {
        setCurrentPage((prev) => Math.max(prev - 1, 1));
        setCurrentSignature(null);
    };

    const goToNextPage = () => {
        setCurrentPage((prev) => Math.min(prev + 1, numPages));
        setCurrentSignature(null);
    };

    const handleZoomIn = () => {
        setScale((prev) => Math.min(prev + 0.1, 2.0));
        setIsManualZoom(true);
    };

    const handleZoomOut = () => {
        setScale((prev) => Math.max(prev - 0.1, 0.5));
        setIsManualZoom(true);
    };

    const sendApproval = async (id) => {
        try {
            const token = localStorage.getItem('token');
            await axios.post('/api/send-approval', { id }, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` } });
        } catch (err) {
            console.error('Approval send failed:', err);
        }
    };

    const handleContinueToReviewer = async () => {
        try {
            await sendApproval(beritaAcara.id);
            setShowApproveModal(false);
            showSuccessToast('Dokumen berhasil diteruskan ke approver berikutnya');
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        } catch (err) {
            console.error('Error continuing to reviewer:', err);
            showErrorToast('Gagal melanjutkan ke reviewer');
        }
    };

    // const handleBackToList = () => {
    //     router.visit(`/detail-review/${beritaAcara.id}`);
    // };

    if (approvalSent) {
        return (
            <div className="flex flex-col items-center justify-center min-h-screen bg-gray-50">
                <Head title="Approval Terkirim" />
                <div className="bg-white rounded-xl shadow p-10 max-w-md text-center">
                    <div className="text-green-500 text-6xl mb-4">✓</div>
                    <h1 className="text-2xl font-bold text-gray-800 mb-2">Dokumen Berhasil Diteruskan</h1>
                    <p className="text-gray-500 mb-4">
                        Dokumen telah berhasil diteruskan ke approver berikutnya. Anda akan menerima notifikasi selanjutnya melalui Microsoft Teams.
                    </p>
                    <p className="text-sm text-gray-400">Halaman ini dapat ditutup.</p>
                </div>
            </div>
        );
    }

    return (
        <>
            <Head title={`Paraf Dokumen - ${attachment?.name}`} />
            <Toaster position="top-right" richColors />

            <div className="min-h-screen  bg-gray-50 py-8">
                <div className="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
                    {/* Header */}

                    {/* Floating Menu Button */}
                    <Tooltip content="Tanda Tangan" placement="right">
                        <Button
                            isIconOnly
                            color="primary"
                            className="shadow-lg mb-4"
                            onClick={() => setShowSignaturePanel(true)}
                            aria-label="Show signature panel"
                        >
                            <Menu size={20} />
                        </Button>
                    </Tooltip>

                    {/* Drawer for Signature Panel */}
                    <Drawer
                        isOpen={showSignaturePanel}
                        onClose={() => setShowSignaturePanel(false)}
                        placement="left"
                        size="sm"
                        classNames={{
                            base: 'w-[360px]',
                        }}
                    >
                        <DrawerContent>
                            <DrawerHeader className="flex items-center justify-between">
                                <h2 className="text-base sm:text-lg font-semibold">Tanda Tangan</h2>
                            </DrawerHeader>
                            <DrawerBody className="px-4 pb-6">
                                {/* Mode Selection */}
                                <div className="flex gap-2 mb-4">
                                    <Button
                                        size="sm"
                                        color={signatureMode === 'draw' ? 'primary' : 'default'}
                                        variant={signatureMode === 'draw' ? 'solid' : 'flat'}
                                        onClick={() => setSignatureMode('draw')}
                                        startContent={<PenTool size={16} />}
                                    >
                                        Paraf
                                    </Button>
                                    <Button
                                        size="sm"
                                        color={signatureMode === 'upload' ? 'primary' : 'default'}
                                        variant={signatureMode === 'upload' ? 'solid' : 'flat'}
                                        onClick={() => setSignatureMode('upload')}
                                        startContent={<ImageIcon size={16} />}
                                    >
                                        Upload
                                    </Button>
                                </div>

                                {/* Draw Mode */}
                                {signatureMode === 'draw' && (
                                    <div className="flex flex-col gap-2">
                                        <div
                                            className="border-2 border-gray-300 rounded-lg mb-2 overflow-hidden"
                                            style={{ width: '100%', maxWidth: '320px', margin: '0 auto' }}
                                        >
                                            <SignatureCanvas
                                                ref={sigCanvas}
                                                canvasProps={{
                                                    width: 320,
                                                    height: 160,
                                                    className: 'cursor-crosshair',
                                                    style: { width: '100%', height: '160px', touchAction: 'none' },
                                                }}
                                            />
                                        </div>
                                        <Button
                                            size="sm"
                                            color="default"
                                            variant="flat"
                                            onClick={clearSignature}
                                            startContent={<Trash2 size={16} />}
                                            className="w-full"
                                        >
                                            Hapus
                                        </Button>
                                    </div>
                                )}

                                {/* Upload Mode */}
                                {signatureMode === 'upload' && (
                                    <div>
                                        <input
                                            ref={fileInputRef}
                                            type="file"
                                            accept="image/png,image/jpeg"
                                            onChange={handleSignatureUpload}
                                            className="hidden"
                                        />
                                        {!uploadedSignature ? (
                                            <Button
                                                size="sm"
                                                color="primary"
                                                variant="flat"
                                                onClick={() => fileInputRef.current?.click()}
                                                startContent={<Upload size={16} />}
                                                className="w-full"
                                            >
                                                Upload Paraf
                                            </Button>
                                        ) : (
                                            <div>
                                                <div className="border-2 border-gray-300 rounded-lg p-2 mb-2">
                                                    <img
                                                        src={uploadedSignature}
                                                        alt="Uploaded signature"
                                                        className="w-full h-40 object-contain"
                                                    />
                                                </div>
                                                <Button
                                                    size="sm"
                                                    color="default"
                                                    variant="flat"
                                                    onClick={clearUploadedSignature}
                                                    startContent={<Trash2 size={16} />}
                                                    className="w-full"
                                                >
                                                    Hapus
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {/* Add Signature Button */}
                                <div className="mt-4">
                                    <Button
                                        color="primary"
                                        onClick={addSignatureToCurrentPage}
                                        disabled={!!currentSignature}
                                        className="w-full"
                                    >
                                        {currentSignature ? 'Posisikan Tanda Tangan' : 'Tambah ke Halaman'}
                                    </Button>
                                </div>

                                {/* Signature List */}
                                <div className="mt-6">
                                    <h3 className="text-sm font-semibold mb-2">Tanda Tangan per Halaman:</h3>
                                    {Object.keys(signatures).length === 0 ? (
                                        <p className="text-sm text-gray-500 italic">Belum ada tanda tangan</p>
                                    ) : (
                                        <div className="space-y-2">
                                            {Object.entries(signatures).map(([page, sig]) => (
                                                <div
                                                    key={page}
                                                    className="flex items-center justify-between p-2 bg-gray-50 rounded"
                                                >
                                                    <span className="text-sm">Halaman {page}</span>
                                                    <Button
                                                        size="sm"
                                                        color="danger"
                                                        variant="light"
                                                        isIconOnly
                                                        onClick={() => removeSignatureFromPage(page)}
                                                    >
                                                        <Trash2 size={16} />
                                                    </Button>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                {/* Approve & Reject Button */}
                                <div className="mt-6 gap-2 grid grid-cols-1">
                                    <Button
                                        color="success"
                                        onClick={handleSignPdf}
                                        isLoading={loading}
                                        disabled={Object.keys(signatures).length === 0 || loading}
                                        startContent={!loading && <Save size={16} />}
                                        className="w-full text-white"
                                    >
                                        {loading ? 'Memproses...' : 'Approved Dokumen'}
                                    </Button>
                                    <Button
                                        color="danger"
                                        onClick={() => setShowRejectModal(true)}
                                        isLoading={loading}
                                        // disabled={Object.keys(signatures).length === 0 || loading}
                                        // startContent={!loading && <Save size={16} />}
                                        className="w-full"
                                    >
                                        {loading ? 'Memproses...' : 'Reject Dokumen'}
                                    </Button>
                                </div>
                            </DrawerBody>
                        </DrawerContent>
                    </Drawer>

                    <div className="grid grid-cols-1 gap-6">
                        <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white p-4 rounded-xl shadow">
                            <div>
                                <h1 className="text-xl sm:text-2xl font-bold text-gray-900">Paraf Dokumen</h1>
                                <p className="text-xs sm:text-sm text-gray-600 mt-1">
                                    {beritaAcara?.doc_num} - {beritaAcara?.ba_type}
                                </p>
                            </div>
                            <Button
                                isIconOnly
                                color="default"c
                                variant="flat"
                                size="sm"
                                aria-label={showInfo ? 'Sembunyikan Info' : 'Tampilkan Info'}
                                onClick={() => setShowInfo((prev) => !prev)}
                            >
                                {showInfo ? <ChevronUp size={18} /> : <ChevronDown size={18} />}
                            </Button>
                        </div>
                        {/* {showInfo && (
                            <div className="text-xs sm:text-sm text-gray-600 mt-2">
                                <p>
                                    <strong>Dokumen:</strong> {attachment?.name}
                                </p>
                                {beritaAcara?.project && (
                                    <>
                                        <p>
                                            <strong>Project:</strong> {beritaAcara.project.name}
                                        </p>
                                        <p>
                                            <strong>Vendor:</strong> {beritaAcara.project.vendor}
                                        </p>
                                    </>
                                )}
                            </div>
                        )} */}

                        {/* PDF Viewer */}
                        <div>
                            <div className="bg-white rounded-xl shadow-md p-4 sm:p-6">
                                {/* Controls */}
                                <div className="flex flex-col sm:flex-row items-center justify-between gap-3 sm:gap-0 mb-4 pb-4 border-b">
                                    <div className="flex items-center gap-2">
                                        <Button
                                            size="sm"
                                            isIconOnly
                                            onClick={goToPreviousPage}
                                            disabled={currentPage <= 1}
                                        >
                                            <ChevronLeft size={16} />
                                        </Button>
                                        <span className="text-sm font-medium">
                                            Halaman {currentPage} / {numPages || '-'}
                                        </span>
                                        <Button
                                            size="sm"
                                            isIconOnly
                                            onClick={goToNextPage}
                                            disabled={currentPage >= numPages}
                                        >
                                            <ChevronRight size={16} />
                                        </Button>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <Button size="sm" isIconOnly onClick={handleZoomOut}>
                                            <ZoomOut size={16} />
                                        </Button>
                                        <span className="text-sm font-medium w-16 text-center">
                                            {Math.round(scale * 100)}%
                                        </span>
                                        <Button size="sm" isIconOnly onClick={handleZoomIn}>
                                            <ZoomIn size={16} />
                                        </Button>
                                        <span className="text-xs text-gray-500 ml-2 capitalize">
                                            ({pdfOrientation})
                                        </span>
                                    </div>
                                </div>

                                {/* PDF Document */}
                                <div className="overflow-auto max-h-[500px] sm:max-h-[600px] lg:max-h-[800px] flex justify-center bg-black/30 p-4">
                                    {pdfFile && (
                                        <Document file={pdfFile} onLoadSuccess={onDocumentLoadSuccess}>
                                            <div
                                                ref={pdfContainerRef}
                                                className="relative inline-block"
                                                onMouseDown={handleMouseDown}
                                                onMouseMove={handleMouseMove}
                                                onMouseUp={handleMouseUp}
                                                onMouseLeave={handleMouseUp}
                                                onTouchStart={handleTouchStart}
                                                onTouchMove={handleTouchMove}
                                                onTouchEnd={handleTouchEnd}
                                            >
                                                <Page
                                                    pageNumber={currentPage}
                                                    scale={scale}
                                                    onLoadSuccess={onPageLoadSuccess}
                                                    renderTextLayer={false}
                                                    renderAnnotationLayer={false}
                                                />

                                                {/* Show existing signature on page */}
                                                {signatures[currentPage] && !currentSignature && (
                                                    <img
                                                        src={signatures[currentPage].data}
                                                        alt="Signature"
                                                        style={{
                                                            position: 'absolute',
                                                            left: `${signatures[currentPage].position.x}%`,
                                                            top: `${signatures[currentPage].position.y}%`,
                                                            width: `${signatures[currentPage].size.width * scale}px`,
                                                            height: `${signatures[currentPage].size.height * scale}px`,
                                                            border: '2px solid green',
                                                            cursor: 'pointer',
                                                            pointerEvents: 'none',
                                                            backgroundColor: 'transparent',
                                                            mixBlendMode: 'multiply',
                                                        }}
                                                    />
                                                )}

                                                {/* Draggable signature being positioned */}
                                                {currentSignature && (
                                                    <>
                                                        <img
                                                            src={currentSignature}
                                                            alt="Current Signature"
                                                            style={{
                                                                position: 'absolute',
                                                                left: `${dragPosition.x}%`,
                                                                top: `${dragPosition.y}%`,
                                                                width: `${signatureSize.width * scale}px`,
                                                                height: `${signatureSize.height * scale}px`,
                                                                border: '2px dashed blue',
                                                                cursor: isDragging ? 'grabbing' : 'grab',
                                                                pointerEvents: 'auto',
                                                                userSelect: 'none',
                                                                zIndex: 5,
                                                                backgroundColor: 'transparent',
                                                                mixBlendMode: 'multiply',
                                                            }}
                                                        />
                                                        {/* Resize handle */}
                                                        <div
                                                            onMouseDown={handleResizeMouseDown}
                                                            onTouchStart={handleResizeTouchStart}
                                                            style={{
                                                                position: 'absolute',
                                                                left: `calc(${dragPosition.x}% + ${signatureSize.width * scale}px - 10px)`,
                                                                top: `calc(${dragPosition.y}% + ${signatureSize.height * scale}px - 10px)`,
                                                                width: '20px',
                                                                height: '20px',
                                                                backgroundColor: 'blue',
                                                                cursor: 'nwse-resize',
                                                                borderRadius: '50%',
                                                                pointerEvents: 'auto',
                                                                zIndex: 10,
                                                            }}
                                                        />

                                                        {/* Confirm/Cancel buttons */}
                                                        <div
                                                            style={{
                                                                position: 'absolute',
                                                                left: `${dragPosition.x}%`,
                                                                top: `calc(${dragPosition.y}% - 45px)`,
                                                                display: 'flex',
                                                                gap: '8px',
                                                            }}
                                                        >
                                                            <Button
                                                                size="sm"
                                                                isIconOnly
                                                                color="success"
                                                                onClick={confirmSignaturePosition}
                                                                startContent={<Check size={14} />}
                                                            >
                                                                {/* Konfirmasi */}
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                isIconOnly
                                                                color="danger"
                                                                variant="flat"
                                                                onClick={cancelSignaturePosition}
                                                                startContent={<X size={14} />}
                                                            >
                                                                {/* Batal */}
                                                            </Button>
                                                        </div>
                                                    </>
                                                )}
                                            </div>
                                        </Document>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Approved Modal */}
                <CustomModal
                    isOpen={showApproveModal}
                    onClose={() => setShowApproveModal(false)}
                    title="Dokumen Berhasil Ditandatangani"
                    size="md"
                    hideCloseButton
                    isDismissable={false}
                    textBlack={true}
                    footerContent={
                        <div className="flex flex-col sm:flex-row gap-3 w-full">
                            <Button
                                color="default"
                                variant="flat"
                                onClick={() => {
                                    setShowApproveModal(false);
                                }}
                                className="w-full sm:flex-1"
                            >
                                Cancel
                            </Button>
                            <Button
                                color="primary"
                                onClick={handleContinueToReviewer}
                                className="w-full sm:flex-1"
                                startContent={<ChevronRight size={16} />}
                            >
                                Kirim kembali ke Reviewer
                            </Button>
                        </div>
                    }
                >
                    {/* Success Icon */}
                    <div className="flex justify-center mb-4">
                        <div className="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                            <Check className="w-10 h-10 text-green-600" />
                        </div>
                    </div>

                    {/* Description */}
                    <p className="text-sm sm:text-base text-center text-gray-600 mb-6">
                        Dokumen telah berhasil ditandatangani dan disimpan. Lanjutkan untuk mengirim dokumen ke
                        reviewer.
                    </p>

                    {/* Document Info */}
                    <div className="bg-gray-50 rounded-lg p-4">
                        <div className="text-xs sm:text-sm space-y-1">
                            <p>
                                <strong>Dokumen:</strong> {attachment?.name}
                            </p>
                            <p>
                                <strong>Berita Acara:</strong> {beritaAcara?.doc_num}
                            </p>
                            <p>
                                <strong>Tipe:</strong> {beritaAcara?.ba_type}
                            </p>
                        </div>
                    </div>
                </CustomModal>

                {/* Rejected Modal */}
                <CustomModal
                    isOpen={showRejectModal}
                    onClose={() => setShowRejectModal(false)}
                    title="Dokumen Dikembalikan ke Reviewer"
                    size="md"
                    hideCloseButton
                    isDismissable={false}
                    textBlack={true}
                    footerContent={
                        <div className="flex flex-col sm:flex-row gap-3 w-full">
                            <Button
                                color="default"
                                variant="flat"
                                onClick={() => {
                                    setShowRejectModal(false);
                                }}
                                className="w-full sm:flex-1"
                            >
                                Cancel
                            </Button>
                            <Button
                                color="primary"
                                onClick={handleContinueToReviewer}
                                className="w-full sm:flex-1"
                                startContent={<ChevronRight size={16} />}
                            >
                                Submit
                            </Button>
                        </div>
                    }
                >
                    {/* Success Icon */}
                    <div className="flex justify-center mb-4">
                        <div className="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                            <CircleAlert className="w-10 h-10 text-red-600" />
                        </div>
                    </div>

                    {/* Description */}
                    <p className="text-sm sm:text-base text-center text-gray-600 mb-6">
                        Dokumen dikembalikan ke reviewer untuk perbaikan.
                    </p>

                    {/* Document Info */}
                    <div className="bg-gray-50 rounded-lg p-4">
                        <div className="text-xs sm:text-sm space-y-1">
                            <p>
                                <strong>Dokumen:</strong> {attachment?.name}
                            </p>
                            <p>
                                <strong>Berita Acara:</strong> {beritaAcara?.doc_num}
                            </p>
                            <p>
                                <strong>Tipe:</strong> {beritaAcara?.ba_type}
                            </p>
                        </div>
                    </div>

                    <Textarea label="Comment" labelPlacement="outside" />
                </CustomModal>
            </div>
        </>
    );
}

export default DokumenParaf;
