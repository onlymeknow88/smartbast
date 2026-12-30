import 'react-pdf/dist/Page/AnnotationLayer.css';
import 'react-pdf/dist/Page/TextLayer.css';

import {
    Button,
    Card,
    CardBody,
    CardHeader,
    Chip,
    Divider,
    Input,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Pagination,
    Radio,
    RadioGroup,
    Spinner,
} from '@heroui/react';
import { Check, Download, Maximize2, MousePointer, Trash2, Upload, X } from 'lucide-react';
import { Document, Page, pdfjs } from 'react-pdf';
import React, { useRef, useState } from 'react';

import { PDFDocument } from 'pdf-lib';
import SignatureCanvas from 'react-signature-canvas';
import callAPI from '@/config/callAPI';

// Setup PDF.js worker
pdfjs.GlobalWorkerOptions.workerSrc = new URL('pdfjs-dist/build/pdf.worker.min.mjs', import.meta.url).toString();

const SignaturePDFModal = ({ isOpen, onOpenChange, fileUrl, fileName, fileId }) => {
    const [pdfFile, setPdfFile] = useState(null);
    const [numPages, setNumPages] = useState(null);
    const [signedPdfUrl, setSignedPdfUrl] = useState(null);
    const [selectedPage, setSelectedPage] = useState(1);
    const [signatures, setSignatures] = useState({});
    const [signatureMode, setSignatureMode] = useState('draw');
    const [uploadedSignature, setUploadedSignature] = useState(null);
    const [isDragging, setIsDragging] = useState(false);
    const [isResizing, setIsResizing] = useState(false);
    const [dragPosition, setDragPosition] = useState({ x: 50, y: 50 });
    const [dragOffset, setDragOffset] = useState({ x: 0, y: 0 });
    const [signatureSize, setSignatureSize] = useState({ width: 100, height: 50 });
    const [currentSignature, setCurrentSignature] = useState(null);
    const [pageWidth, setPageWidth] = useState(600);
    const [pageHeight, setPageHeight] = useState(800);
    const [loading, setLoading] = useState(false);
    const [uploading, setUploading] = useState(false);

    const sigCanvas = useRef();
    const fileInputRef = useRef();
    const pdfContainerRef = useRef();

    // Load PDF from URL when modal opens
    React.useEffect(() => {
        if (isOpen && fileUrl) {
            setLoading(true);
            fetch(fileUrl)
                .then((res) => res.blob())
                .then((blob) => {
                    setPdfFile(blob);
                    setLoading(false);
                })
                .catch((err) => {
                    console.error('Error loading PDF:', err);
                    setLoading(false);
                });
        }
    }, [isOpen, fileUrl]);

    // Reset when modal closes
    const handleClose = () => {
        setPdfFile(null);
        setSignatures({});
        setCurrentSignature(null);
        setSignedPdfUrl(null);
        setNumPages(null);
        setSelectedPage(1);
        setUploadedSignature(null);
        if (sigCanvas.current) {
            sigCanvas.current.clear();
        }
        onOpenChange();
    };

    const onDocumentLoadSuccess = ({ numPages }) => {
        setNumPages(numPages);
    };

    const onPageLoadSuccess = (page) => {
        const { width, height } = page;
        setPageWidth(width);
        setPageHeight(height);
    };

    const clearSignature = () => sigCanvas.current.clear();

    const handleSignatureUpload = (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (event) => {
                setUploadedSignature(event.target.result);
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
        let signatureDataUrl;

        if (signatureMode === 'draw') {
            if (sigCanvas.current.isEmpty()) {
                alert('Silakan buat paraf terlebih dahulu!');
                return;
            }
            signatureDataUrl = sigCanvas.current.toDataURL('image/png');
        } else {
            if (!uploadedSignature) {
                alert('Silakan upload gambar tanda tangan terlebih dahulu!');
                return;
            }
            signatureDataUrl = uploadedSignature;
        }

        setCurrentSignature(signatureDataUrl);
        setDragPosition({ x: 50, y: 50 });
        setSignatureSize({ width: 100, height: 50 });
    };

    const handleMouseDown = (e) => {
        if (!currentSignature) return;

        const rect = pdfContainerRef.current.getBoundingClientRect();
        const mouseX = e.clientX - rect.left;
        const mouseY = e.clientY - rect.top;

        const resizeHandleX = dragPosition.x + signatureSize.width;
        const resizeHandleY = dragPosition.y + signatureSize.height;

        // Check if clicking on resize handle
        if (Math.abs(mouseX - resizeHandleX) < 15 && Math.abs(mouseY - resizeHandleY) < 15) {
            setIsResizing(true);
            e.preventDefault();
        } else if (
            mouseX >= dragPosition.x &&
            mouseX <= dragPosition.x + signatureSize.width &&
            mouseY >= dragPosition.y &&
            mouseY <= dragPosition.y + signatureSize.height
        ) {
            // Store the offset between mouse position and signature top-left corner
            setDragOffset({
                x: mouseX - dragPosition.x,
                y: mouseY - dragPosition.y,
            });
            setIsDragging(true);
            e.preventDefault();
        }
    };

    const handleMouseMove = (e) => {
        if (!currentSignature) return;
        if (!isDragging && !isResizing) return;

        const rect = pdfContainerRef.current.getBoundingClientRect();
        const mouseX = e.clientX - rect.left;
        const mouseY = e.clientY - rect.top;

        if (isDragging) {
            // Calculate new position using the stored offset
            const newX = mouseX - dragOffset.x;
            const newY = mouseY - dragOffset.y;

            // Apply boundaries to keep signature within PDF bounds
            const boundedX = Math.max(0, Math.min(newX, rect.width - signatureSize.width));
            const boundedY = Math.max(0, Math.min(newY, rect.height - signatureSize.height));

            setDragPosition({
                x: boundedX,
                y: boundedY,
            });
        } else if (isResizing) {
            const newWidth = Math.max(50, mouseX - dragPosition.x);
            const newHeight = Math.max(25, mouseY - dragPosition.y);
            setSignatureSize({
                width: newWidth,
                height: newHeight,
            });
        }
        e.preventDefault();
    };

    const handleMouseUp = () => {
        setIsDragging(false);
        setIsResizing(false);
    };

    const addSignatureToPage = () => {
        if (!currentSignature) {
            alert('Silakan siapkan tanda tangan terlebih dahulu!');
            return;
        }

        setSignatures((prev) => ({
            ...prev,
            [selectedPage]: {
                dataUrl: currentSignature,
                x: Math.round(dragPosition.x),
                y: Math.round(dragPosition.y),
                width: Math.round(signatureSize.width),
                height: Math.round(signatureSize.height),
            },
        }));
        setCurrentSignature(null);
        setDragPosition({ x: 50, y: 50 });
        setSignatureSize({ width: 100, height: 50 });
        alert(`Paraf ditambahkan ke halaman ${selectedPage}`);
    };

    const removeSignatureFromPage = (pageNum) => {
        setSignatures((prev) => {
            const newSigs = { ...prev };
            delete newSigs[pageNum];
            return newSigs;
        });
    };

    const handleSignPdf = async () => {
        if (!pdfFile) return;
        if (Object.keys(signatures).length === 0) {
            alert('Silakan tambahkan paraf minimal di satu halaman!');
            return;
        }

        const pdfBytes = await pdfFile.arrayBuffer();
        const pdfDoc = await PDFDocument.load(pdfBytes);

        for (const [pageNum, sigData] of Object.entries(signatures)) {
            const pngImage = await pdfDoc.embedPng(sigData.dataUrl);
            const page = pdfDoc.getPages()[parseInt(pageNum) - 1];
            const { width: pdfPageWidth, height: pdfPageHeight } = page.getSize();

            const scaleX = pdfPageWidth / pageWidth;
            const scaleY = pdfPageHeight / pageHeight;

            const pdfX = sigData.x * scaleX;
            const pdfY = pdfPageHeight - sigData.y * scaleY - sigData.height * scaleY;
            const pdfWidth = sigData.width * scaleX;
            const pdfHeight = sigData.height * scaleY;

            page.drawImage(pngImage, {
                x: pdfX,
                y: pdfY,
                width: pdfWidth,
                height: pdfHeight,
            });
        }

        const signedPdfBytes = await pdfDoc.save();
        const signedPdfBlob = new Blob([signedPdfBytes], { type: 'application/pdf' });
        setSignedPdfUrl(URL.createObjectURL(signedPdfBlob));
    };

    const uploadFileCallAPI = async (formData) => {
        return callAPI({
            method: 'POST',
            url: '/api/exportdocument/overwritepdf',
            data: formData,
            token: true,
        });
    };

    const handleUploadSignedPdf = async () => {
        if (!signedPdfUrl) {
            alert('Generate PDF bertanda tangan dulu!');
            return;
        }

        if (!fileId) {
            alert('File ID tidak ditemukan!');
            return;
        }

        setUploading(true);
        try {
            // Ambil blob dari signedPdfUrl
            const response = await fetch(signedPdfUrl);
            const blob = await response.blob();

            // Siapkan FormData
            const formData = new FormData();
            formData.append('AllAttachment', blob, fileName);
            formData.append('idAttach', fileId);
            formData.append('NameType', 'AllAttachment');

            // Upload ke API
            const result = await uploadFileCallAPI(formData);

            if (!result.error && result.data?.success) {
                alert('PDF berhasil di-upload dan di-overwrite ke SharePoint!');
                // Reset dan close modal jika berhasil
                handleClose();
                // Refresh halaman untuk melihat perubahan
                window.location.reload();
            } else {
                alert('Gagal upload: ' + (result.data?.message || result.message || 'Unknown error'));
            }
        } catch (err) {
            console.error('Error upload PDF:', err);
            alert('Error upload PDF: ' + err.message);
        } finally {
            setUploading(false);
        }
    };

    return (
        <Modal
            isOpen={isOpen}
            onOpenChange={handleClose}
            size="full"
            scrollBehavior="inside"
            classNames={{
                base: 'bg-background',
                header: 'border-b border-divider',
                footer: 'border-t border-divider',
            }}
        >
            <ModalContent>
                {(onClose) => (
                    <>
                        <ModalHeader className="flex flex-col gap-1">
                            <div className="flex items-center gap-2">
                                <MousePointer className="w-5 h-5 text-primary" />
                                <span>Paraf / Tanda Tangan PDF</span>
                            </div>
                            <p className="text-sm text-default-500 font-normal">{fileName}</p>
                        </ModalHeader>
                        <ModalBody>
                            {loading ? (
                                <div className="flex items-center justify-center py-20">
                                    <Spinner size="lg" />
                                </div>
                            ) : (
                                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                    {/* PDF Viewer */}
                                    <div className="lg:col-span-2">
                                        <Card>
                                            <CardHeader className="flex justify-between items-center">
                                                <h2 className="text-lg font-semibold">PDF Preview</h2>
                                                {numPages > 1 && (
                                                    <Chip size="sm" variant="flat">
                                                        {selectedPage} / {numPages}
                                                    </Chip>
                                                )}
                                            </CardHeader>
                                            <Divider />
                                            <CardBody className="max-h-[calc(100vh-250px)] overflow-y-auto">
                                                {pdfFile ? (
                                                    <div className="space-y-4">
                                                        <div
                                                            ref={pdfContainerRef}
                                                            className="relative inline-block border-2 border-divider rounded-lg shadow-lg overflow-hidden mx-auto"
                                                            onMouseDown={handleMouseDown}
                                                            onMouseMove={handleMouseMove}
                                                            onMouseUp={handleMouseUp}
                                                            onMouseLeave={handleMouseUp}
                                                        >
                                                            <Document
                                                                file={pdfFile}
                                                                onLoadSuccess={onDocumentLoadSuccess}
                                                            >
                                                                <Page
                                                                    pageNumber={selectedPage}
                                                                    width={Math.min(window.innerWidth * 0.55, 1200)}
                                                                    onLoadSuccess={onPageLoadSuccess}
                                                                    renderTextLayer={false}
                                                                    renderAnnotationLayer={false}
                                                                />
                                                            </Document>

                                                            {currentSignature && (
                                                                <div
                                                                    style={{
                                                                        position: 'absolute',
                                                                        left: dragPosition.x,
                                                                        top: dragPosition.y,
                                                                        width: signatureSize.width,
                                                                        height: signatureSize.height,
                                                                        cursor: isDragging
                                                                            ? 'grabbing'
                                                                            : isResizing
                                                                              ? 'nwse-resize'
                                                                              : 'grab',
                                                                        border: '2px dashed #0070f0',
                                                                        backgroundColor: 'rgba(255, 255, 255, 0.9)',
                                                                    }}
                                                                >
                                                                    <img
                                                                        src={currentSignature}
                                                                        alt="Signature"
                                                                        style={{
                                                                            width: '100%',
                                                                            height: '100%',
                                                                            pointerEvents: 'none',
                                                                        }}
                                                                    />
                                                                    <div
                                                                        style={{
                                                                            position: 'absolute',
                                                                            right: -5,
                                                                            bottom: -5,
                                                                            width: 10,
                                                                            height: 10,
                                                                            backgroundColor: '#0070f0',
                                                                            cursor: 'nwse-resize',
                                                                            border: '1px solid white',
                                                                            borderRadius: '2px',
                                                                        }}
                                                                    />
                                                                </div>
                                                            )}

                                                            {signatures[selectedPage] && !currentSignature && (
                                                                <img
                                                                    src={signatures[selectedPage].dataUrl}
                                                                    alt="Placed Signature"
                                                                    style={{
                                                                        position: 'absolute',
                                                                        left: signatures[selectedPage].x,
                                                                        top: signatures[selectedPage].y,
                                                                        width: signatures[selectedPage].width,
                                                                        height: signatures[selectedPage].height,
                                                                        border: '2px solid #17c964',
                                                                        pointerEvents: 'none',
                                                                    }}
                                                                />
                                                            )}
                                                        </div>

                                                        {numPages > 1 && (
                                                            <div className="flex justify-center">
                                                                <Pagination
                                                                    total={numPages}
                                                                    page={selectedPage}
                                                                    onChange={setSelectedPage}
                                                                    showControls
                                                                    color="primary"
                                                                />
                                                            </div>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <div className="text-center py-20 text-default-400">
                                                        <Upload className="w-16 h-16 mx-auto mb-4 opacity-50" />
                                                        <p>Loading PDF...</p>
                                                    </div>
                                                )}
                                            </CardBody>
                                        </Card>
                                    </div>

                                    {/* Signature Controls */}
                                    <div className="lg:col-span-1">
                                        <Card className="mb-4">
                                            <CardHeader>
                                                <h3 className="text-lg font-semibold">Mode Tanda Tangan</h3>
                                            </CardHeader>
                                            <Divider />
                                            <CardBody>
                                                <RadioGroup value={signatureMode} onValueChange={setSignatureMode}>
                                                    <Radio value="draw">Paraf Tanda Tangan</Radio>
                                                    <Radio value="upload">Upload Paraf</Radio>
                                                </RadioGroup>
                                            </CardBody>
                                        </Card>

                                        <Card className="mb-4">
                                            <CardHeader>
                                                <h3 className="text-lg font-semibold">
                                                    {signatureMode === 'draw'
                                                        ? 'Paraf Tanda Tangan'
                                                        : 'Upload Paraf'}
                                                </h3>
                                            </CardHeader>
                                            <Divider />
                                            <CardBody>
                                                {signatureMode === 'draw' ? (
                                                    <div className="space-y-3">
                                                        <div className="relative w-full flex justify-center bg-white">
                                                            <SignatureCanvas
                                                                ref={sigCanvas}
                                                                penColor="black"
                                                                canvasProps={{
                                                                    width: 300,
                                                                    height: 120,
                                                                    className: 'border-2 border-divider rounded-lg',
                                                                    style: {
                                                                        touchAction: 'none',
                                                                        maxWidth: '100%',
                                                                        height: 'auto',
                                                                    },
                                                                }}
                                                            />
                                                        </div>
                                                        <Button
                                                            color="danger"
                                                            variant="flat"
                                                            size="sm"
                                                            startContent={<X className="w-4 h-4" />}
                                                            onPress={clearSignature}
                                                            className="w-full"
                                                        >
                                                            Clear Canvas
                                                        </Button>
                                                    </div>
                                                ) : (
                                                    <div className="space-y-3">
                                                        <Input
                                                            ref={fileInputRef}
                                                            type="file"
                                                            accept="image/*"
                                                            onChange={handleSignatureUpload}
                                                            classNames={{
                                                                input: 'cursor-pointer',
                                                            }}
                                                        />
                                                        {uploadedSignature && (
                                                            <div className="space-y-2">
                                                                <img
                                                                    src={uploadedSignature}
                                                                    alt="Uploaded Signature"
                                                                    className="max-w-full border-2 border-divider rounded-lg"
                                                                />
                                                                <Button
                                                                    color="danger"
                                                                    variant="flat"
                                                                    size="sm"
                                                                    startContent={<Trash2 className="w-4 h-4" />}
                                                                    onPress={clearUploadedSignature}
                                                                    className="w-full"
                                                                >
                                                                    Hapus Gambar
                                                                </Button>
                                                            </div>
                                                        )}
                                                    </div>
                                                )}
                                            </CardBody>
                                        </Card>

                                        <Card className="mb-4">
                                            <CardHeader>
                                                <h3 className="text-lg font-semibold">Actions</h3>
                                            </CardHeader>
                                            <Divider />
                                            <CardBody className="space-y-3">
                                                {!currentSignature ? (
                                                    <Button
                                                        color="primary"
                                                        isDisabled={!pdfFile}
                                                        onPress={prepareSignature}
                                                        startContent={<MousePointer className="w-4 h-4" />}
                                                        className="w-full"
                                                    >
                                                        Siapkan Tanda Tangan
                                                    </Button>
                                                ) : (
                                                    <>
                                                        <div className="bg-primary/10 p-3 rounded-lg text-sm text-primary flex items-start gap-2">
                                                            <Maximize2 className="w-4 h-4 mt-0.5 flex-shrink-0" />
                                                            <span>
                                                                Drag untuk pindah posisi, tarik pojok kanan bawah untuk
                                                                resize
                                                            </span>
                                                        </div>
                                                        <Button
                                                            color="success"
                                                            onPress={addSignatureToPage}
                                                            startContent={<Check className="w-4 h-4" />}
                                                            className="w-full"
                                                        >
                                                            Tempel di Halaman {selectedPage}
                                                        </Button>
                                                        <Button
                                                            color="default"
                                                            variant="flat"
                                                            onPress={() => setCurrentSignature(null)}
                                                            startContent={<X className="w-4 h-4" />}
                                                            className="w-full"
                                                        >
                                                            Batal
                                                        </Button>
                                                    </>
                                                )}
                                            </CardBody>
                                        </Card>

                                        {Object.keys(signatures).length > 0 && (
                                            <Card>
                                                <CardHeader className="flex justify-between items-center">
                                                    <h3 className="text-lg font-semibold">Paraf Ditambahkan</h3>
                                                    <Chip size="sm" color="primary" variant="flat">
                                                        {Object.keys(signatures).length}
                                                    </Chip>
                                                </CardHeader>
                                                <Divider />
                                                <CardBody className="space-y-2">
                                                    <div className="space-y-2 max-h-40 overflow-y-auto">
                                                        {Object.entries(signatures).map(([pageNum]) => (
                                                            <div
                                                                key={pageNum}
                                                                className="flex items-center justify-between p-2 bg-default-100 rounded-lg"
                                                            >
                                                                <span className="text-sm">Halaman {pageNum}</span>
                                                                <Button
                                                                    size="sm"
                                                                    color="danger"
                                                                    variant="flat"
                                                                    isIconOnly
                                                                    onPress={() => removeSignatureFromPage(pageNum)}
                                                                >
                                                                    <Trash2 className="w-4 h-4" />
                                                                </Button>
                                                            </div>
                                                        ))}
                                                    </div>
                                                    <Divider />
                                                    <Button
                                                        color="success"
                                                        onPress={handleSignPdf}
                                                        startContent={<Check className="w-4 h-4" />}
                                                        className="w-full"
                                                    >
                                                        Generate PDF
                                                    </Button>
                                                </CardBody>
                                            </Card>
                                        )}

                                        {signedPdfUrl && (
                                            <Card className="mt-4">
                                                <CardHeader>
                                                    <h3 className="text-lg font-semibold">PDF Siap</h3>
                                                </CardHeader>
                                                <Divider />
                                                <CardBody className='gap-2'>
                                                    <Button
                                                        as="a"
                                                        href={signedPdfUrl}
                                                        download={`signed_${fileName}`}
                                                        color="success"
                                                        startContent={<Download className="w-4 h-4" />}
                                                        className="w-full"
                                                    >
                                                        Download PDF Bertanda Tangan
                                                    </Button>
                                                     <Button
                                                            color="primary"
                                                            onPress={handleUploadSignedPdf}
                                                            startContent={<Upload className="w-4 h-4" />}
                                                            isLoading={uploading}
                                                            isDisabled={uploading}
                                                            className="w-full"
                                                        >
                                                            Upload & Replace PDF ke SharePoint
                                                        </Button>
                                                </CardBody>
                                            </Card>
                                        )}
                                    </div>
                                </div>
                            )}
                        </ModalBody>
                        <ModalFooter>
                            <Button color="default" variant="light" onPress={onClose}>
                                Close
                            </Button>
                        </ModalFooter>
                    </>
                )}
            </ModalContent>
        </Modal>
    );
};

export default SignaturePDFModal;
