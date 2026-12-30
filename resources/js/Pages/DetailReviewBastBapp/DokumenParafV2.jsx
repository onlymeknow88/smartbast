import { Button, Drawer, DrawerBody, DrawerContent, DrawerHeader, Progress, Textarea } from '@heroui/react';
import {
    Check,
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    Download,
    Image as ImageIcon,
    Menu,
    PenTool,
    RotateCw,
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

// Setup PDF.js worker - Using CDN to avoid MIME type issues
pdfjs.GlobalWorkerOptions.workerSrc = `https://cdn.jsdelivr.net/npm/pdfjs-dist@${pdfjs.version}/build/pdf.worker.min.mjs`;

function DokumenParafV2({ attachment, beritaAcara }) {
    // Capability key dari link email (?key=...) — wajib untuk akses dokumen tanpa login
    const docKey = typeof window !== 'undefined'
        ? (new URLSearchParams(window.location.search).get('key') || '')
        : '';
    const [pdfFile, setPdfFile] = useState(null);
    const [numPages, setNumPages] = useState(null);
    const [currentPage, setCurrentPage] = useState(1);
    const [signatures, setSignatures] = useState({});
    const [signatureMode, setSignatureMode] = useState('draw');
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
    const [showSignaturePanel, setShowSignaturePanel] = useState(false);
    const [isManualZoom, setIsManualZoom] = useState(false);
    const [rotation, setRotation] = useState(0);
    const [pendingSignature, setPendingSignature] = useState(null);
    const [currentPageList, setCurrentPageList] = useState(1);
    const [loadingPdf, setLoadingPdf] = useState(false);
    const [loadingProgress, setLoadingProgress] = useState(0);
    const itemsPerPage = 5;

    const sigCanvas = useRef();
    const fileInputRef = useRef();
    const pdfContainerRef = useRef();

    // Load PDF from API when component mounts
    React.useEffect(() => {
        if (attachment?.id) {
            setLoadingPdf(true);
            setLoadingProgress(0);

            fetch(`/api/sharepoint-view-paraf/${attachment.id}?key=${encodeURIComponent(docKey)}`, {
                headers: { Accept: 'application/json' },
            })
                .then((res) => res.json())
                .then((data) => {
                    if (data.file_url) {
                        setLoadingProgress(30);

                        // Use XMLHttpRequest to track download progress
                        return new Promise((resolve, reject) => {
                            const xhr = new XMLHttpRequest();
                            xhr.open('GET', data.file_url, true);
                            xhr.responseType = 'blob';

                            xhr.onprogress = (event) => {
                                if (event.lengthComputable) {
                                    const percentComplete = 30 + Math.round((event.loaded / event.total) * 70);
                                    setLoadingProgress(percentComplete);
                                }
                            };

                            xhr.onload = () => {
                                if (xhr.status === 200) {
                                    setLoadingProgress(100);
                                    resolve(xhr.response);
                                } else {
                                    reject(new Error('Failed to download PDF'));
                                }
                            };

                            xhr.onerror = () => reject(new Error('Network error'));
                            xhr.send();
                        });
                    } else {
                        throw new Error(data.error || 'Gagal mengambil URL file');
                    }
                })
                .then((blob) => {
                    const file = new File([blob], attachment.name || 'document.pdf', { type: 'application/pdf' });
                    setPdfFile(file);
                    setLoadingPdf(false);
                    setLoadingProgress(0);
                })
                .catch((err) => {
                    console.error('Error loading PDF:', err);
                    showErrorToast(err.message || 'Gagal memuat PDF');
                    setLoadingPdf(false);
                    setLoadingProgress(0);
                });
        }
    }, [attachment]);

    // Ctrl + Scroll untuk zoom in/out
    React.useEffect(() => {
        const handleWheel = (e) => {
            // Cek jika Ctrl ditekan
            if (e.ctrlKey) {
                e.preventDefault();
                if (e.deltaY < 0) {
                    // Scroll up = zoom in
                    setScale((prev) => Math.min(prev + 0.1, 3.0));
                    setIsManualZoom(true);
                } else if (e.deltaY > 0) {
                    // Scroll down = zoom out
                    setScale((prev) => Math.max(prev - 0.1, 0.5));
                    setIsManualZoom(true);
                }
            }
        };

        window.addEventListener('wheel', handleWheel, { passive: false });
        return () => window.removeEventListener('wheel', handleWheel);
    }, []);

    const onDocumentLoadSuccess = ({ numPages }) => {
        setNumPages(numPages);
    };

    const onPageLoadSuccess = (page) => {
        setPageWidth(page.width);
        setPageHeight(page.height);

        if (!isManualZoom) {
            if (page.width > page.height) {
                setPdfOrientation('landscape');
                setScale(1.5);
            } else {
                setPdfOrientation('portrait');
                setScale(1.0);
            }
        } else {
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
                const originalCanvas = sigCanvas.current.getCanvas();
                const tempCanvas = document.createElement('canvas');
                tempCanvas.width = originalCanvas.width;
                tempCanvas.height = originalCanvas.height;
                const ctx = tempCanvas.getContext('2d');
                ctx.drawImage(originalCanvas, 0, 0);
                return tempCanvas.toDataURL('image/png');
            }
        } else if (signatureMode === 'upload' && uploadedSignature) {
            return uploadedSignature;
        }
        return null;
    };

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
        e.preventDefault();
        e.stopPropagation();

        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        const sigX = (dragPosition.x / 100) * rect.width;
        const sigY = (dragPosition.y / 100) * rect.height;

        setIsDragging(true);
        setDragOffset({ x: x - sigX, y: y - sigY });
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
            const newX = ((x - dragOffset.x) / rect.width) * 100;
            const newY = ((y - dragOffset.y) / rect.height) * 100;
            // Hitung batasan berdasarkan ukuran signature dalam percentage
            const sigWidthPercent = (signatureSize.width / rect.width) * 100;
            const sigHeightPercent = (signatureSize.height / rect.height) * 100;
            const maxX = 100 - sigWidthPercent;
            const maxY = 100 - sigHeightPercent;
            setDragPosition({
                x: Math.max(0, Math.min(maxX, newX)),
                y: Math.max(0, Math.min(maxY, newY)),
            });
        } else if (isResizing) {
            const sigX = (dragPosition.x / 100) * rect.width;
            const sigY = (dragPosition.y / 100) * rect.height;
            const newWidth = x - sigX;
            const newHeight = y - sigY;
            // Batasi resize agar tidak keluar dari container
            const maxWidth = rect.width - sigX;
            const maxHeight = rect.height - sigY;
            setSignatureSize({
                width: Math.max(50, Math.min(maxWidth, newWidth)),
                height: Math.max(25, Math.min(maxHeight, newHeight)),
            });
        }
    };

    const handleMouseUp = () => {
        setIsDragging(false);
        setIsResizing(false);
    };

    const handleTouchStart = (e) => {
        if (!currentSignature) return;
        e.preventDefault();
        e.stopPropagation();
        const touch = e.touches[0];
        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = touch.clientX - rect.left;
        const y = touch.clientY - rect.top;
        const sigX = (dragPosition.x / 100) * rect.width;
        const sigY = (dragPosition.y / 100) * rect.height;

        setIsDragging(true);
        setDragOffset({ x: x - sigX, y: y - sigY });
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
            const newX = ((x - dragOffset.x) / rect.width) * 100;
            const newY = ((y - dragOffset.y) / rect.height) * 100;
            // Hitung batasan berdasarkan ukuran signature dalam percentage
            const sigWidthPercent = (signatureSize.width / rect.width) * 100;
            const sigHeightPercent = (signatureSize.height / rect.height) * 100;
            const maxX = 100 - sigWidthPercent;
            const maxY = 100 - sigHeightPercent;
            setDragPosition({
                x: Math.max(0, Math.min(maxX, newX)),
                y: Math.max(0, Math.min(maxY, newY)),
            });
        } else if (isResizing) {
            const sigX = (dragPosition.x / 100) * rect.width;
            const sigY = (dragPosition.y / 100) * rect.height;
            const newWidth = x - sigX;
            const newHeight = y - sigY;
            // Batasi resize agar tidak keluar dari container
            const maxWidth = rect.width - sigX;
            const maxHeight = rect.height - sigY;
            setSignatureSize({
                width: Math.max(50, Math.min(maxWidth, newWidth)),
                height: Math.max(25, Math.min(maxHeight, newHeight)),
            });
        }
    };

    const handleTouchEnd = () => {
        setIsDragging(false);
        setIsResizing(false);
    };

    const handlePdfClick = (e) => {
        if (!pendingSignature) return;
        e.stopPropagation();
        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width) * 100;
        const y = ((e.clientY - rect.top) / rect.height) * 100;

        // Set ke currentSignature supaya bisa di-drag dan resize
        setCurrentSignature(pendingSignature);
        setDragPosition({ x, y });
        setSignatureSize({ width: 150, height: 75 });
        setPendingSignature(null);
        showSuccessToast('Sesuaikan posisi dan ukuran, lalu klik Konfirmasi');
    };

    const addSignatureToCurrentPage = () => {
        const signatureData = prepareSignature();
        if (!signatureData) {
            showWarningToast('Silakan buat atau upload tanda tangan terlebih dahulu');
            return;
        }
        setPendingSignature(signatureData);
        setShowSignaturePanel(false);
        showSuccessToast('Klik area di halaman PDF untuk menempatkan tanda tangan');
    };

    const confirmSignaturePosition = () => {
        if (!currentSignature) return;
        setSignatures({
            ...signatures,
            [currentPage]: {
                data: currentSignature,
                position: { ...dragPosition },
                size: { ...signatureSize },
                pageWidth: pageWidth,
                pageHeight: pageHeight,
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
        setScale((prev) => Math.min(prev + 0.2, 3.0));
        setIsManualZoom(true);
    };

    const handleZoomOut = () => {
        setScale((prev) => Math.max(prev - 0.2, 0.5));
        setIsManualZoom(true);
    };

    const handleRotate = () => {
        setRotation((prev) => (prev + 90) % 360);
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
            setApprovalSent(true);
        } catch (err) {
            console.error('Error continuing to reviewer:', err);
            showErrorToast('Gagal melanjutkan ke reviewer');
        }
    };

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
            <Toaster position="bottom-right" richColors />

            <div className="min-h-screen bg-[#323639]">
                {/* Adobe-style Top Toolbar */}
                <div className="bg-[#2D2D2D] border-b border-gray-700">
                    <div className="max-w-full mx-auto px-4 py-3">
                        <div className="flex items-center justify-between">
                            {/* Left: Document Info */}
                            <div className="flex items-center gap-4">
                                <h1 className="text-white font-semibold text-lg">{attachment?.name}</h1>
                                <div className="text-gray-400 text-sm">
                                    {beritaAcara?.doc_num} • {beritaAcara?.ba_type}
                                </div>
                            </div>

                            {/* Right: Signature Button */}
                            <Button
                                color="primary"
                                onClick={() => setShowSignaturePanel(true)}
                                startContent={<PenTool size={18} />}
                            >
                                Tanda Tangan
                            </Button>
                        </div>
                    </div>
                </div>

                {/* Adobe-style Navigation Toolbar */}
                <div className="bg-[#424242] border-b border-gray-600">

                    <div className="max-w-full mx-auto px-4 py-2">
                        <div className="flex items-center justify-between">
                            <div className="flex-1" />

                            {/* Center: Page Navigation & Zoom Controls */}
                            <div className="flex items-center gap-4 justify-center">
                                {/* Page Navigation */}
                                <div className="flex items-center gap-2">
                                    <Button
                                        size="sm"
                                        isIconOnly
                                        variant="light"
                                        onClick={goToPreviousPage}
                                        disabled={currentPage <= 1}
                                        className="text-white hover:bg-gray-600"
                                    >
                                        <ChevronLeft size={20} />
                                    </Button>
                                    <div className="flex items-center gap-2 bg-[#323639] rounded px-3 py-1">
                                        <input
                                            type="number"
                                            value={currentPage}
                                            onChange={(e) => {
                                                const page = parseInt(e.target.value);
                                                if (page >= 1 && page <= numPages) {
                                                    setCurrentPage(page);
                                                }
                                            }}
                                            className="w-12 bg-transparent text-white text-center outline-none"
                                            min="1"
                                            max={numPages}
                                        />
                                        <span className="text-gray-400">/ {numPages || '-'}</span>
                                    </div>
                                    <Button
                                        size="sm"
                                        isIconOnly
                                        variant="light"
                                        onClick={goToNextPage}
                                        disabled={currentPage >= numPages}
                                        className="text-white hover:bg-gray-600"
                                    >
                                        <ChevronRight size={20} />
                                    </Button>
                                </div>

                                {/* Zoom Controls */}
                                <div className="flex items-center gap-2">
                                    <Button
                                        size="sm"
                                        isIconOnly
                                        variant="light"
                                        onClick={handleZoomOut}
                                        className="text-white hover:bg-gray-600"
                                    >
                                        <ZoomOut size={20} />
                                    </Button>
                                    <div className="bg-[#323639] rounded px-3 py-1 min-w-[80px] text-center">
                                        <span className="text-white font-semibold">{Math.round(scale * 100)}%</span>
                                    </div>
                                    <Button
                                        size="sm"
                                        isIconOnly
                                        variant="light"
                                        onClick={handleZoomIn}
                                        className="text-white hover:bg-gray-600"
                                    >
                                        <ZoomIn size={20} />
                                    </Button>
                                </div>
                            </div>

                            {/* Right: Tools */}
                            <div className="flex-1 flex justify-end">
                                <div className="flex items-center gap-2">
                                    <Button
                                        size="sm"
                                        isIconOnly
                                        variant="light"
                                        onClick={handleRotate}
                                        className="text-white hover:bg-gray-600"
                                    >
                                        <RotateCw size={20} />
                                    </Button>
                                    <div className="text-gray-400 text-sm ml-2 capitalize">
                                        {pdfOrientation}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Loading Progress Bar */}
                    {loadingPdf && (
                        <div className="px-4 pt-2">
                            <Progress
                                size="sm"
                                value={loadingProgress}
                                color="warning"
                                showValueLabel={false}
                                className="w-full "
                            />
                        </div>
                    )}

                {/* PDF Viewer Area */}
                <div className="flex justify-center items-start bg-[#323639] min-h-[calc(100vh-120px)] p-8">
                    {!loadingPdf && pdfFile && (
                        <div className="bg-white rounded-lg shadow-2xl">
                            <Document file={pdfFile} onLoadSuccess={onDocumentLoadSuccess}>
                                <div
                                    ref={pdfContainerRef}
                                    className="relative"
                                    onClick={pendingSignature ? handlePdfClick : undefined}
                                    onMouseDown={currentSignature ? handleMouseDown : undefined}
                                    onMouseMove={currentSignature ? handleMouseMove : undefined}
                                    onMouseUp={currentSignature ? handleMouseUp : undefined}
                                    onMouseLeave={currentSignature ? handleMouseUp : undefined}
                                    onTouchStart={currentSignature ? handleTouchStart : undefined}
                                    onTouchMove={currentSignature ? handleTouchMove : undefined}
                                    onTouchEnd={currentSignature ? handleTouchEnd : undefined}
                                    style={{
                                        cursor: pendingSignature ? 'crosshair' : 'default',
                                    }}
                                >
                                    {/* Overlay instruksi saat pending */}
                                    {pendingSignature && (
                                        <div className="absolute inset-0 z-50 flex items-center justify-center pointer-events-none">
                                            <div className="bg-black/70 text-white px-6 py-3 rounded-lg shadow-lg">
                                                <p className="text-sm font-medium">📍 Klik area di halaman PDF untuk menempatkan tanda tangan</p>
                                            </div>
                                        </div>
                                    )}

                                    <Page
                                        pageNumber={currentPage}
                                        scale={scale}
                                        rotate={rotation}
                                        onLoadSuccess={onPageLoadSuccess}
                                        renderTextLayer={false}
                                        renderAnnotationLayer={false}
                                    />

                                    {/* Existing signatures */}
                                    {signatures[currentPage] && !currentSignature && (() => {
                                        const sig = signatures[currentPage];
                                        // Hitung rasio perubahan dimensi halaman
                                        const widthRatio = sig.pageWidth ? pageWidth / sig.pageWidth : 1;
                                        const heightRatio = sig.pageHeight ? pageHeight / sig.pageHeight : 1;
                                        // Sesuaikan ukuran signature dengan rasio rata-rata
                                        const avgRatio = (widthRatio + heightRatio) / 2;
                                        return (
                                            <img
                                                src={sig.data}
                                                alt="Signature"
                                                style={{
                                                    position: 'absolute',
                                                    left: `${sig.position.x}%`,
                                                    top: `${sig.position.y}%`,
                                                    width: `${sig.size.width * avgRatio}px`,
                                                    height: `${sig.size.height * avgRatio}px`,
                                                    border: '2px solid #10b981',
                                                    cursor: 'pointer',
                                                    pointerEvents: 'none',
                                                    backgroundColor: 'transparent',
                                                    mixBlendMode: 'multiply',
                                                }}
                                            />
                                        );
                                    })()}

                                    {/* Current signature being positioned */}
                                    {currentSignature && (
                                        <>
                                            <img
                                                src={currentSignature}
                                                alt="Current Signature"
                                                onMouseDown={handleMouseDown}
                                                onTouchStart={handleTouchStart}
                                                style={{
                                                    position: 'absolute',
                                                    left: `${dragPosition.x}%`,
                                                    top: `${dragPosition.y}%`,
                                                    width: `${signatureSize.width}px`,
                                                    height: `${signatureSize.height}px`,
                                                    border: '2px dashed #3b82f6',
                                                    cursor: isDragging ? 'grabbing' : 'grab',
                                                    pointerEvents: 'auto',
                                                    userSelect: 'none',
                                                    zIndex: 5,
                                                    backgroundColor: 'transparent',
                                                    mixBlendMode: 'multiply',
                                                }}
                                            />
                                            <div
                                                onMouseDown={handleResizeMouseDown}
                                                onTouchStart={handleResizeTouchStart}
                                                style={{
                                                    position: 'absolute',
                                                    left: `calc(${dragPosition.x}% + ${signatureSize.width}px - 10px)`,
                                                    top: `calc(${dragPosition.y}% + ${signatureSize.height}px - 10px)`,
                                                    width: '20px',
                                                    height: '20px',
                                                    backgroundColor: '#3b82f6',
                                                    cursor: 'nwse-resize',
                                                    borderRadius: '50%',
                                                    pointerEvents: 'auto',
                                                    zIndex: 10,
                                                }}
                                            />
                                            <div
                                                style={{
                                                    position: 'absolute',
                                                    left: `${dragPosition.x}%`,
                                                    top: `calc(${dragPosition.y}% - 50px)`,
                                                    display: 'flex',
                                                    gap: '8px',
                                                }}
                                            >
                                                <Button
                                                    size="sm"
                                                    color="success"
                                                    isIconOnly
                                                    onClick={confirmSignaturePosition}
                                                    startContent={<Check size={16} />}
                                                >
                                                    {/* Konfirmasi */}
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    color="danger"
                                                    isIconOnly
                                                    variant="flat"
                                                    onClick={cancelSignaturePosition}
                                                    startContent={<X size={16} />}
                                                >
                                                    {/* Batal */}
                                                </Button>
                                            </div>
                                        </>
                                    )}
                                </div>
                            </Document>
                        </div>
                    )}
                    {!loadingPdf && !pdfFile && (
                        <div className="flex flex-col items-center justify-center gap-4 text-white">
                            <CircleAlert size={48} className="text-yellow-500" />
                            <p className="text-lg font-medium">Tidak ada dokumen PDF</p>
                        </div>
                    )}
                </div>

                {/* Signature Drawer */}
                <Drawer
                    isOpen={showSignaturePanel}
                    onClose={() => setShowSignaturePanel(false)}
                    placement="right"
                    size="sm"
                    classNames={{ base: 'w-[360px]' }}
                >
                    <DrawerContent>
                        <DrawerHeader>
                            <h2 className="text-lg font-semibold">Tanda Tangan</h2>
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
                                    className="flex-1"
                                >
                                    Paraf
                                </Button>
                                <Button
                                    size="sm"
                                    color={signatureMode === 'upload' ? 'primary' : 'default'}
                                    variant={signatureMode === 'upload' ? 'solid' : 'flat'}
                                    onClick={() => setSignatureMode('upload')}
                                    startContent={<ImageIcon size={16} />}
                                    className="flex-1"
                                >
                                    Upload
                                </Button>
                            </div>

                            {/* Draw Mode */}
                            {signatureMode === 'draw' && (
                                <div className="flex flex-col gap-2">
                                    <div className="border-2 border-gray-300 rounded-lg overflow-hidden">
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
                                    <>
                                        <div className="space-y-2">
                                            {Object.entries(signatures)
                                                .slice(
                                                    (currentPageList - 1) * itemsPerPage,
                                                    currentPageList * itemsPerPage
                                                )
                                                .map(([page, sig]) => (
                                                    <div
                                                        key={page}
                                                        className="flex items-center justify-between p-2 bg-gray-50 rounded hover:bg-gray-100 transition-colors"
                                                    >
                                                        <button
                                                            onClick={() => {
                                                                setCurrentPage(parseInt(page));
                                                                setShowSignaturePanel(false);
                                                                showSuccessToast(`Menuju halaman ${page}`);
                                                            }}
                                                            className="text-sm flex-1 text-left hover:text-primary-600 font-medium"
                                                        >
                                                            Halaman {page}
                                                        </button>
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
                                        {/* Pagination */}
                                        {Object.keys(signatures).length > itemsPerPage && (
                                            <div className="flex items-center justify-between mt-4 pt-4 border-t">
                                                <Button
                                                    size="sm"
                                                    variant="flat"
                                                    isIconOnly
                                                    onClick={() => setCurrentPageList((prev) => Math.max(prev - 1, 1))}
                                                    isDisabled={currentPageList === 1}
                                                >
                                                    <ChevronLeft size={16} />
                                                </Button>
                                                <span className="text-sm text-gray-600">
                                                    {currentPageList} / {Math.ceil(Object.keys(signatures).length / itemsPerPage)}
                                                </span>
                                                <Button
                                                    size="sm"
                                                    variant="flat"
                                                    isIconOnly
                                                    onClick={() =>
                                                        setCurrentPageList((prev) =>
                                                            Math.min(
                                                                prev + 1,
                                                                Math.ceil(Object.keys(signatures).length / itemsPerPage)
                                                            )
                                                        )
                                                    }
                                                    isDisabled={
                                                        currentPageList ===
                                                        Math.ceil(Object.keys(signatures).length / itemsPerPage)
                                                    }
                                                >
                                                    <ChevronRight size={16} />
                                                </Button>
                                            </div>
                                        )}
                                    </>
                                )}
                            </div>

                            {/* Action Buttons */}
                            <div className="mt-6 gap-2 grid grid-cols-1">
                                <Button
                                    color="success"
                                    onClick={handleSignPdf}
                                    isLoading={loading}
                                    disabled={Object.keys(signatures).length === 0 || loading}
                                    startContent={!loading && <Save size={16} />}
                                    className="w-full text-white"
                                >
                                    {loading ? 'Memproses...' : 'Approve Dokumen'}
                                </Button>
                                <Button
                                    color="danger"
                                    onClick={() => setShowRejectModal(true)}
                                    className="w-full"
                                >
                                    Reject Dokumen
                                </Button>
                            </div>
                        </DrawerBody>
                    </DrawerContent>
                </Drawer>

                {/* Modals (same as original) */}
                <CustomModal
                    isOpen={showApproveModal}
                    onClose={() => setShowApproveModal(false)}
                    title="Dokumen Berhasil Ditandatangani"
                    size="md"
                    hideCloseButton
                    isDismissable={false}
                    textBlack={true}
                    footerContent={
                        <div className="flex gap-3 w-full">
                            <Button
                                color="default"
                                variant="flat"
                                onClick={() => setShowApproveModal(false)}
                                className="flex-1"
                            >
                                Cancel
                            </Button>
                            <Button
                                color="primary"
                                onClick={handleContinueToReviewer}
                                className="flex-1"
                                startContent={<ChevronRight size={16} />}
                            >
                                Kirim ke Reviewer
                            </Button>
                        </div>
                    }
                >
                    <div className="flex justify-center mb-4">
                        <div className="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                            <Check className="w-10 h-10 text-green-600" />
                        </div>
                    </div>
                    <p className="text-center text-gray-600 mb-6">
                        Dokumen telah berhasil ditandatangani dan disimpan.
                    </p>
                    <div className="bg-gray-50 rounded-lg p-4">
                        <div className="text-sm space-y-1">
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

                <CustomModal
                    isOpen={showRejectModal}
                    onClose={() => setShowRejectModal(false)}
                    title="Dokumen Dikembalikan ke Reviewer"
                    size="md"
                    hideCloseButton
                    isDismissable={false}
                    textBlack={true}
                    footerContent={
                        <div className="flex gap-3 w-full">
                            <Button
                                color="default"
                                variant="flat"
                                onClick={() => setShowRejectModal(false)}
                                className="flex-1"
                            >
                                Cancel
                            </Button>
                            <Button
                                color="primary"
                                onClick={handleContinueToReviewer}
                                className="flex-1"
                                startContent={<ChevronRight size={16} />}
                            >
                                Submit
                            </Button>
                        </div>
                    }
                >
                    <div className="flex justify-center mb-4">
                        <div className="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                            <CircleAlert className="w-10 h-10 text-red-600" />
                        </div>
                    </div>
                    <p className="text-center text-gray-600 mb-6">
                        Dokumen dikembalikan ke reviewer untuk perbaikan.
                    </p>
                    <div className="bg-gray-50 rounded-lg p-4">
                        <div className="text-sm space-y-1">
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
                    <Textarea label="Comment" labelPlacement="outside" className="mt-4" />
                </CustomModal>
            </div>
        </>
    );
}

export default DokumenParafV2;
