import "react-pdf/dist/Page/AnnotationLayer.css";
import "react-pdf/dist/Page/TextLayer.css";

import { Document, Page } from "react-pdf";
import { PDFDocument, rgb } from "pdf-lib";
import React, { useRef, useState } from "react";
import { Button, Card, CardBody, CardHeader, Divider, Radio, RadioGroup, Chip, Input, Pagination } from "@heroui/react";
import { Upload, Download, Trash2, Check, X, MousePointer, Maximize2 } from "lucide-react";

import SignatureCanvas from "react-signature-canvas";
import { pdfjs } from "react-pdf";

// Setup PDF.js worker
pdfjs.GlobalWorkerOptions.workerSrc = new URL(
    'pdfjs-dist/build/pdf.worker.min.mjs',
    import.meta.url
).toString();

export default function SignedDocument() {
    const [pdfFile, setPdfFile] = useState(null);
    const [numPages, setNumPages] = useState(null);
    const [signedPdfUrl, setSignedPdfUrl] = useState(null);
    const [selectedPage, setSelectedPage] = useState(1); // halaman default
    const [signatures, setSignatures] = useState({}); // {pageNumber: {dataUrl, x, y, width, height}}
    const [signatureMode, setSignatureMode] = useState('draw'); // 'draw' or 'upload'
    const [uploadedSignature, setUploadedSignature] = useState(null);
    const [isDragging, setIsDragging] = useState(false);
    const [isResizing, setIsResizing] = useState(false);
    const [dragPosition, setDragPosition] = useState({ x: 50, y: 50 });
    const [signatureSize, setSignatureSize] = useState({ width: 100, height: 50 });
    const [currentSignature, setCurrentSignature] = useState(null);
    const [pageWidth, setPageWidth] = useState(600);
    const [pageHeight, setPageHeight] = useState(800);
    const sigCanvas = useRef();
    const fileInputRef = useRef();
    const pdfContainerRef = useRef();

    // Handle PDF upload
    const handlePdfUpload = (e) => {
        setPdfFile(e.target.files[0]);
        setSignedPdfUrl(null);
        setSignatures({});
        setCurrentSignature(null);
    };

    // Clear PDF and reset all states
    const clearPdf = () => {
        setPdfFile(null);
        setSignedPdfUrl(null);
        setSignatures({});
        setCurrentSignature(null);
        setNumPages(null);
        setSelectedPage(1);
        setUploadedSignature(null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
        if (sigCanvas.current) {
            sigCanvas.current.clear();
        }
    };

    // Handle PDF load success
    const onDocumentLoadSuccess = ({ numPages }) => {
        setNumPages(numPages);
    };

    // Handle page load success to get actual dimensions
    const onPageLoadSuccess = (page) => {
        const { width, height } = page;
        setPageWidth(width);
        setPageHeight(height);
    };

    // Handle signature clear
    const clearSignature = () => sigCanvas.current.clear();

    // Handle signature image upload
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

    // Clear uploaded signature
    const clearUploadedSignature = () => {
        setUploadedSignature(null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    };

    // Prepare signature for dragging
    const prepareSignature = () => {
        let signatureDataUrl;

        if (signatureMode === 'draw') {
            if (sigCanvas.current.isEmpty()) {
                alert("Silakan buat paraf terlebih dahulu!");
                return;
            }
            signatureDataUrl = sigCanvas.current.toDataURL("image/png");
        } else {
            if (!uploadedSignature) {
                alert("Silakan upload gambar tanda tangan terlebih dahulu!");
                return;
            }
            signatureDataUrl = uploadedSignature;
        }

        setCurrentSignature(signatureDataUrl);
        setDragPosition({ x: 50, y: 50 });
        setSignatureSize({ width: 100, height: 50 });
    };

    // Handle drag on PDF
    const handleMouseDown = (e) => {
        if (!currentSignature) return;

        // Check if clicking on resize handle
        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        const resizeHandleX = dragPosition.x + signatureSize.width;
        const resizeHandleY = dragPosition.y + signatureSize.height;

        // Check if click is near resize handle (10px tolerance)
        if (Math.abs(x - resizeHandleX) < 10 && Math.abs(y - resizeHandleY) < 10) {
            setIsResizing(true);
        } else if (
            x >= dragPosition.x &&
            x <= dragPosition.x + signatureSize.width &&
            y >= dragPosition.y &&
            y <= dragPosition.y + signatureSize.height
        ) {
            setIsDragging(true);
        }
    };

    const handleMouseMove = (e) => {
        if (!currentSignature) return;
        const rect = pdfContainerRef.current.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        if (isDragging) {
            setDragPosition({
                x: x - signatureSize.width / 2,
                y: y - signatureSize.height / 2
            });
        } else if (isResizing) {
            const newWidth = Math.max(50, x - dragPosition.x);
            const newHeight = Math.max(25, y - dragPosition.y);
            setSignatureSize({
                width: newWidth,
                height: newHeight
            });
        }
    };

    const handleMouseUp = () => {
        setIsDragging(false);
        setIsResizing(false);
    };

    // Add signature to current page
    const addSignatureToPage = () => {
        if (!currentSignature) {
            alert("Silakan siapkan tanda tangan terlebih dahulu!");
            return;
        }

        setSignatures(prev => ({
            ...prev,
            [selectedPage]: {
                dataUrl: currentSignature,
                x: dragPosition.x,
                y: dragPosition.y,
                width: signatureSize.width,
                height: signatureSize.height
            }
        }));
        setCurrentSignature(null);
        alert(`Paraf ditambahkan ke halaman ${selectedPage}`);
    };

    // Remove signature from specific page
    const removeSignatureFromPage = (pageNum) => {
        setSignatures(prev => {
            const newSigs = { ...prev };
            delete newSigs[pageNum];
            return newSigs;
        });
    };

    // Generate final PDF with all signatures
    const handleSignPdf = async () => {
        if (!pdfFile) return;
        if (Object.keys(signatures).length === 0) {
            alert("Silakan tambahkan paraf minimal di satu halaman!");
            return;
        }

        const pdfBytes = await pdfFile.arrayBuffer();
        const pdfDoc = await PDFDocument.load(pdfBytes);

        // Add signatures to each marked page
        for (const [pageNum, sigData] of Object.entries(signatures)) {
            const pngImage = await pdfDoc.embedPng(sigData.dataUrl);
            const page = pdfDoc.getPages()[parseInt(pageNum) - 1];
            const { width: pdfPageWidth, height: pdfPageHeight } = page.getSize();

            // Calculate scale ratio between displayed page and actual PDF page
            const scaleX = pdfPageWidth / pageWidth;
            const scaleY = pdfPageHeight / pageHeight;

            // Convert screen coordinates to PDF coordinates (PDF origin is bottom-left)
            const pdfX = sigData.x * scaleX;
            const pdfY = pdfPageHeight - (sigData.y * scaleY) - (sigData.height * scaleY);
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
        const signedPdfBlob = new Blob([signedPdfBytes], { type: "application/pdf" });
        setSignedPdfUrl(URL.createObjectURL(signedPdfBlob));
    };

    return (
        <div className="container mx-auto p-4 max-w-7xl">
            <Card className="mb-6">
                <CardHeader className="flex flex-col gap-2">
                    <div className="flex items-center gap-2">
                        <Upload className="w-6 h-6 text-primary" />
                        <h1 className="text-2xl font-bold">PDF Signature Tool</h1>
                    </div>
                    <p className="text-sm text-default-500">Upload PDF dan tambahkan tanda tangan di posisi yang Anda inginkan</p>
                </CardHeader>
                <Divider />
                <CardBody>
                    <div className="flex items-center gap-4">
                        <Input
                            type="file"
                            accept="application/pdf"
                            onChange={handlePdfUpload}
                            classNames={{
                                input: "cursor-pointer"
                            }}
                        />
                        {pdfFile && (
                            <>
                                <Chip color="success" variant="flat" startContent={<Check className="w-4 h-4" />}>
                                    PDF Loaded
                                </Chip>
                                <Button
                                    color="danger"
                                    variant="flat"
                                    size="sm"
                                    startContent={<X className="w-4 h-4" />}
                                    onPress={clearPdf}
                                >
                                    Clear PDF
                                </Button>
                            </>
                        )}
                    </div>
                </CardBody>
            </Card>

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
                        <CardBody>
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
                                                width={Math.min(700, window.innerWidth - 200)}
                                                onLoadSuccess={onPageLoadSuccess}
                                                renderTextLayer={false}
                                                renderAnnotationLayer={false}
                                            />
                                        </Document>

                                        {/* Show current signature being dragged */}
                                        {currentSignature && (
                                            <div
                                                style={{
                                                    position: 'absolute',
                                                    left: dragPosition.x,
                                                    top: dragPosition.y,
                                                    width: signatureSize.width,
                                                    height: signatureSize.height,
                                                    cursor: isDragging ? 'grabbing' : (isResizing ? 'nwse-resize' : 'grab'),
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
                                                        pointerEvents: 'none'
                                                    }}
                                                />
                                                {/* Resize handle */}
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
                                                        borderRadius: '2px'
                                                    }}
                                                />
                                            </div>
                                        )}

                                        {/* Show already placed signature on current page */}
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
                                                    pointerEvents: 'none'
                                                }}
                                            />
                                        )}
                                    </div>

                                    {/* Pagination */}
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
                                    <p>Upload PDF untuk mulai menambahkan tanda tangan</p>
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
                            <RadioGroup
                                value={signatureMode}
                                onValueChange={setSignatureMode}
                            >
                                <Radio value="draw">Gambar Tanda Tangan</Radio>
                                <Radio value="upload">Upload Gambar</Radio>
                            </RadioGroup>
                        </CardBody>
                    </Card>

                    <Card className="mb-4">
                        <CardHeader>
                            <h3 className="text-lg font-semibold">
                                {signatureMode === 'draw' ? 'Gambar Tanda Tangan' : 'Upload Tanda Tangan'}
                            </h3>
                        </CardHeader>
                        <Divider />
                        <CardBody>
                            {signatureMode === 'draw' ? (
                                <div className="space-y-3">
                                    <SignatureCanvas
                                        ref={sigCanvas}
                                        penColor="black"
                                        canvasProps={{
                                            width: 300,
                                            height: 120,
                                            className: "border-2 border-divider rounded-lg w-full"
                                        }}
                                    />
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
                                            input: "cursor-pointer"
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
                                        <span>Drag untuk pindah posisi, tarik pojok kanan bawah untuk resize</span>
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
                                        <div key={pageNum} className="flex items-center justify-between p-2 bg-default-100 rounded-lg">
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
                                    startContent={<Download className="w-4 h-4" />}
                                    className="w-full"
                                >
                                    Generate PDF
                                </Button>
                            </CardBody>
                        </Card>
                    )}
                </div>
            </div>

            {signedPdfUrl && (
                <Card className="mt-6">
                    <CardHeader>
                        <h3 className="text-lg font-semibold">PDF dengan Tanda Tangan</h3>
                    </CardHeader>
                    <Divider />
                    <CardBody className="space-y-4">
                        <Button
                            as="a"
                            href={signedPdfUrl}
                            download="signed.pdf"
                            color="success"
                            startContent={<Download className="w-4 h-4" />}
                        >
                            Download PDF Bertanda Tangan
                        </Button>
                        <div className="border-2 border-divider rounded-lg overflow-hidden">
                            <iframe
                                src={signedPdfUrl}
                                className="w-full h-[600px]"
                                title="Signed PDF"
                            />
                        </div>
                    </CardBody>
                </Card>
            )}
        </div>
    );
}
