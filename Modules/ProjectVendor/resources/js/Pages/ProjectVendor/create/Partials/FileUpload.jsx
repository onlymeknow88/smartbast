import { Button } from '@heroui/react';
import { useRef, useState } from 'react';

import { Upload } from 'lucide-react';
import { showErrorToast } from '@/lib/toastUtlis';

export const FileUpload = ({
    name,
    label,
    accept,
    multiple = false,
    required = false,
    onFileChange,
    currentFile,
    showMaxSize = false,
    maxFileSize,
    single = false,
    allFiles = {},
}) => {
    const fileInputRef = useRef(null);
    const [isDragging, setIsDragging] = useState(false);
    const [hasError, setHasError] = useState(false);

    const hasFile = currentFile && (!multiple || (Array.isArray(currentFile) && currentFile.length > 0));

    const openFilePicker = () => {
        fileInputRef.current?.click();
    };

    // Handle file selection
    const handleFileSelect = (files) => {
        if (!files || files.length === 0) return;
        const fileArray = Array.from(files);

        const filesWithSizeLimit = ['appSCurvedFile', 'dokumenScan', 'dokumentasiProgress', 'rincianProgress', 'signedBappBast'];

        if (filesWithSizeLimit.includes(name)) {
            const maxSize = maxFileSize ? maxFileSize * 1024 * 1024 : 3 * 1024 * 1024;
            const oversizedFiles = fileArray.filter(file => file.size > maxSize);

            if (oversizedFiles.length > 0) {
                const maxSizeMB = maxFileSize || 3;
                showErrorToast(`File size exceeds ${maxSizeMB}MB: ${oversizedFiles.map(f => f.name).join(', ')}`);
                setHasError(true);
                if (fileInputRef.current) fileInputRef.current.value = '';
                return;
            }

            const maxTotalSize = 10 * 1024 * 1024;
            const currentFileSize = fileArray[0]?.size || 0;

            let otherFilesSize = 0;
            filesWithSizeLimit.forEach(fileName => {
                if (fileName !== name && allFiles[fileName] && allFiles[fileName].size) {
                    otherFilesSize += allFiles[fileName].size || 0;
                }
            });

            const totalSize = currentFileSize + otherFilesSize;
            if (totalSize > maxTotalSize) {
                const totalSizeMB = (totalSize / (1024 * 1024)).toFixed(2);
                showErrorToast(`Total file size will exceed 10MB. Current total would be: ${totalSizeMB}MB`);
                setHasError(true);
                if (fileInputRef.current) fileInputRef.current.value = '';
                return;
            }

            setHasError(false);
        }

        onFileChange(name, multiple ? fileArray : fileArray[0]);
    };

    const handleChange = (e) => {
        if (!e?.target?.files) return;
        handleFileSelect(e.target.files);
    };

    const handleDrop = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setIsDragging(false);
        if (e.dataTransfer?.files) handleFileSelect(e.dataTransfer.files);
    };

    const handleDragOver = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setIsDragging(true);
    };

    const handleDragLeave = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setIsDragging(false);
    };

    const removeFile = () => {
        onFileChange(name, multiple ? [] : null);
        if (fileInputRef.current) fileInputRef.current.value = '';
    };

    const getAcceptedFileMessage = () => {
        if (accept === 'application/pdf') return 'PDF files only';
        if (accept?.includes('application/zip')) return 'PDF, DOCX, XLSX, ZIP files';
        return 'PDF, DOCX, XLSX files';
    };

    const borderClass = hasError
        ? 'border-red-500 bg-red-50'
        : isDragging
          ? 'border-primary bg-primary-50'
          : 'border-default-300 hover:border-primary hover:bg-default-50';

    return (
        <div className="space-y-2 w-full">
            {/* Label */}
            <div className="flex flex-wrap items-baseline gap-1">
                <span className="text-sm font-medium text-foreground">{label}</span>
                {required && <span className="text-danger text-sm font-semibold">*</span>}
                {showMaxSize && <span className="text-red-500 text-xs font-normal">(Max {maxFileSize} MB)</span>}
            </div>

            {/* Hidden file input — always present */}
            <input
                id={`file-upload-${name}`}
                ref={fileInputRef}
                type="file"
                accept={accept}
                multiple={multiple}
                onChange={handleChange}
                className="sr-only"
            />

            {/* Upload area */}
            <div
                onDrop={handleDrop}
                onDragOver={handleDragOver}
                onDragLeave={handleDragLeave}
                className={`w-full rounded-xl border-2 border-dashed p-6 text-center transition-colors ${borderClass} ${!hasFile ? 'cursor-pointer' : ''}`}
                onClick={!hasFile ? openFilePicker : undefined}
            >
                {!hasFile ? (
                    <div className="flex flex-col items-center justify-center space-y-2 text-default-500">
                        <Upload className="h-8 w-8" />
                        {/* This button is purely visual — the div onClick handles the file pick */}
                        <span
                            role="button"
                            tabIndex={0}
                            onKeyDown={(e) => e.key === 'Enter' && openFilePicker()}
                            className="text-sm font-medium text-primary hover:underline cursor-pointer"
                            onClick={(e) => { e.stopPropagation(); openFilePicker(); }}
                        >
                            Choose {multiple ? 'Files' : 'File'}
                        </span>
                        <p className="text-xs text-default-500">{getAcceptedFileMessage()}</p>
                        <p className="text-xs text-default-400">or drag and drop here</p>
                    </div>
                ) : (
                    <div className="w-full space-y-3">
                        {multiple ? (
                            <div>
                                <p className="text-sm font-medium text-default-700">
                                    {Array.isArray(currentFile) ? currentFile.length : 0} file(s) uploaded
                                </p>
                                {Array.isArray(currentFile) && currentFile.map((file, index) => (
                                    <div
                                        key={index}
                                        className="flex items-center justify-between bg-default-100 px-3 py-2 rounded-lg mt-1"
                                    >
                                        <span className="text-sm truncate" title={file.name}>
                                            {file.name}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="flex items-center justify-between bg-default-100 px-3 py-2 rounded-lg">
                                <span className="text-sm truncate" title={currentFile?.name}>
                                    {currentFile?.name}
                                </span>
                            </div>
                        )}

                        <div className="flex flex-wrap gap-2 justify-center">
                            <Button
                                size="sm"
                                variant="flat"
                                color="primary"
                                onPress={openFilePicker}
                            >
                                Change
                            </Button>
                            <Button
                                size="sm"
                                variant="flat"
                                color="danger"
                                onPress={removeFile}
                            >
                                Remove
                            </Button>
                        </div>
                    </div>
                )}
            </div>

            {single ? (
                <span className="text-gray-500 text-[11px]">Single Upload File Format {getAcceptedFileMessage()}</span>
            ) : (
                <span className="text-gray-500 text-[11px]">
                    Single Upload & Multiple Upload File Format {getAcceptedFileMessage()}
                </span>
            )}
        </div>
    );
};
