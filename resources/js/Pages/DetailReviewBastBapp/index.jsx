import { Autocomplete, AutocompleteItem, Button, Input, Textarea } from '@heroui/react';
import React, { useEffect, useState } from 'react';
import { cn, formatCurrency, formatNumber } from '@/lib/utils';
import { showErrorToast, showSuccessToast, showWarningToast } from '@/lib/toastUtlis';

import CustomModal from '@/Components/CustomModal';
import { Head } from '@inertiajs/react';
import SharePointFileViewer from './SharePointFileViewer';
import { Toaster } from '@/Components/ui/sonner';
import axios from 'axios';

function DetailBastBapp(props) {
    const beritaAcara = props.beritaAcara;
    const orchartApp = props.orchartApp;
    const projectKey = props.projectKey;

    // Blokir halaman jika dokumen sudah Approved atau Completed
    const approvalStatus = beritaAcara?.berita_acara_app?.ApprovalStatus;
    if (approvalStatus === 'Approved' || approvalStatus === 'Completed') {
        return (
            <div className="flex flex-col items-center justify-center min-h-screen bg-gray-50">
                <Head title="Dokumen Selesai" />
                <div className="bg-white rounded-xl shadow p-10 max-w-md text-center">
                    <div className="text-green-500 text-6xl mb-4">✓</div>
                    <h1 className="text-2xl font-bold text-gray-800 mb-2">Dokumen Telah Selesai Diproses</h1>
                    <p className="text-gray-500">
                        Dokumen <span className="font-semibold">{beritaAcara?.berita_acara_app?.DocNum}</span> sudah dalam status <span className="font-semibold text-green-600">{approvalStatus}</span> dan tidak dapat diakses lagi.
                    </p>
                </div>
            </div>
        );
    }

    const convertedDataOrchartApp = orchartApp.map((item) => ({
        value: item.Email,
        label: item.Name,
        jobRank: item.Position, // tambahkan ini
        deptId: item.DeptGroup, // tambahkan ini
        // Jika ada field lain seperti company/division, tambahkan juga di sini
    }));

    const uniqueConvertedDataOrchartApp = Array.from(
        new Map(convertedDataOrchartApp.map((item) => [item.value, item])).values(),
    );


    // State untuk selected reviewers
    const [selectedReviewer1, setSelectedReviewer1] = useState(null);
    const [isSendingEmail, setIsSendingEmail] = useState(false);
    const [selectedEmailFromChecker, setSelectedEmailFromChecker] = useState('');
    const [approverName, setApporverName] = useState('');

    // console.log(selectedReviewer1.value, '<<<<< selectedReviewer1');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isModalOpenReject, setIsModalOpenReject] = useState(false);
    const [isModalOpenApproval, setIsModalOpenApproval] = useState(false);
    const [comment, setComment] = useState('');

    const [total, setTotal] = useState(0);

    const worksheetBaRows = beritaAcara?.worksheet_ba || [];

    // Function to send review email
    const handleSendReviewEmail = async () => {
        // Collect selected reviewer emails & names
        const selectedReviewers = [selectedReviewer1].filter((r) => r);
        const selectedEmails = selectedReviewers.map((r) => r.value);
        const selectedNames = selectedReviewers.map((r) => r.label);

        if (selectedEmails.length === 0) {
            showWarningToast('Silakan pilih minimal 1 reviewer untuk mengirim email');
            return;
        }

        // Show confirmation
        const emailList = selectedEmails.join('\n- ');
        // const confirmed = window.confirm(`Kirim email review ke:\n\n- ${emailList}\n\nLanjutkan?`);

        // if (!confirmed) return;

        try {
            setIsSendingEmail(true);

            // Concatenate emails and names with semicolon
            const reviewerEmailsString = selectedEmails.join(';');
            const reviewerNameString = selectedNames.join(';');

            const token = localStorage.getItem('token');
            const response = await axios.post(
                '/api/send-review-email',
                {
                    berita_acara_id: beritaAcara.id,
                    reviewer_emails: reviewerEmailsString,
                    reviewer_name: reviewerNameString,
                },
                {
                    headers: {
                        Authorization: `Bearer ${token}`,
                    },
                },
            );

            if (response.data.error === false) {
                showSuccessToast('Email review berhasil dikirim ke reviewer');
            }
            setIsModalOpen(false);
        } catch (error) {
            console.error('Error sending review email:', error);
            showErrorToast(error.response?.data?.message || 'Gagal mengirim email review');
        } finally {
            setIsSendingEmail(false);
            setIsModalOpen(false);
        }
    };

    // console.log('worksheetBaRows:', worksheetBaRows);
    // console.log('worksheetBaRows length:', worksheetBaRows.length);
    // console.log('First row:', worksheetBaRows[0]);
    // console.log('First row worksheet_projects:', worksheetBaRows[0]?.worksheet_projects);

    useEffect(() => {
        const newTotal = worksheetBaRows?.reduce((acc, project) => {
            const invoiceValue = parseFloat(project.Invoice);
            if (!isNaN(invoiceValue)) {
                return acc + invoiceValue;
            }
            return acc;
        }, 0);

        setTotal(Number(newTotal).toFixed(0));
    }, [worksheetBaRows]);

    // Calculate total after retency deduction
    const calculateFinalTotal = () => {
        if (beritaAcara?.project?.WithRetency == 1) {
            const percentRetency = parseFloat(beritaAcara?.project?.PercentRetency || 0);
            const retencyAmount = (parseFloat(total) * percentRetency) / 100;
            return parseFloat(total) - retencyAmount;
        }
        return parseFloat(total);
    };

    const getLabels = (rows) => {
        let alphabetIndex = 0;
        let numberIndex = 1;
        let currentSectionLabel = '';

        return rows?.map((row) => {
            if (
                parseFloat(row?.worksheet_projects?.Target) === 0 &&
                !row?.worksheet_projects?.Unit &&
                !row?.worksheet_projects?.UnitPriceRP
            ) {
                const alphabetLabel = String.fromCharCode(65 + alphabetIndex);
                alphabetIndex++;
                currentSectionLabel = alphabetLabel;
                numberIndex = 1;
                return alphabetLabel;
            } else if (
                parseFloat(row?.worksheet_projects?.Target) !== 0 &&
                row?.worksheet_projects?.Unit &&
                parseFloat(row?.worksheet_projects?.UnitPriceRP) !== 0
            ) {
                const numericLabel = `${numberIndex}`;
                numberIndex++;
                return numericLabel;
            } else {
                return '';
            }
        });
    };

    const labels = getLabels(worksheetBaRows);

    // Group worksheetBaRows by DocNum
    const groupedByDocNum = worksheetBaRows.reduce((acc, row) => {
        const docNum = row.berita_acara?.DocNum || '-';
        if (!acc[docNum]) acc[docNum] = [];
        acc[docNum].push(row);
        return acc;
    }, {});

    // Calculate total Invoice per DocNum
    const totalPerDocNum = Object.entries(groupedByDocNum).reduce((acc, [docNum, rows]) => {
        const total = rows.reduce((sum, row) => {
            return sum + (parseFloat(row?.Invoice) || 0);
        }, 0);
        acc[docNum] = total;
        return acc;
    }, {});

    const sendApproval = async (id) => {
        const token = localStorage.getItem('token');
        const headers = { Accept: 'application/json' };
        if (token) headers.Authorization = `Bearer ${token}`;
        await axios.post('/api/send-approval', { id, key: projectKey }, { headers });
    };
    const sendRejectApproval = async (id) => {
        const token = localStorage.getItem('token');
        const headers = { Accept: 'application/json' };
        if (token) headers.Authorization = `Bearer ${token}`;
        await axios.post(
            '/api/send-reject-approval',
            { id: id, key: projectKey, comment: comment, approver_name: approverName },
            { headers },
        );
    };

    const [approvalSent, setApprovalSent] = useState(false);

    const handleApprove = async (id) => {
        try {
            await sendApproval(id);
            setApprovalSent(true);
        } catch (err) {
            console.error('Approval send failed:', err);
            showErrorToast(err?.response?.data?.meta?.message || 'Failed to send approval');
        }
    };

    const handleReject = async (id) => {
        try {
            await sendRejectApproval(id);
            showSuccessToast('Rejection sent successfully');

            setIsModalOpenReject(false);
            setComment('');
            setApporverName('');
        } catch (err) {
            console.error('Approval reject failed:', err);
            showErrorToast(err?.response?.data?.meta?.message || 'Failed to send rejection');
        }
    };

    // Tampilkan halaman sukses setelah approval dikirim
    if (approvalSent) {
        return (
            <div className="flex flex-col items-center justify-center min-h-screen bg-gray-50">
                <Head title="Approval Terkirim" />
                <Toaster position="top-right" richColors />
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
            <Head title="Detail BAST/BAPP" />
            <Toaster position="top-right" richColors />
            <style>{`
                /* Base styling */

                .row-child {
                    transition: opacity 0.2s ease;
                }

                .row-child:hover {
                    opacity: 0.9;
                }

                /* Alternating styling per DocNum group - Gray dan White */

                /* Group genap (0, 2, 4, 6, 8...) - Abu-abu */
                .docnum-group-0.row-parent,
                .docnum-group-0.row-child,
                .docnum-group-2.row-parent,
                .docnum-group-2.row-child,
                .docnum-group-4.row-parent,
                .docnum-group-4.row-child,
                .docnum-group-6.row-parent,
                .docnum-group-6.row-child,
                .docnum-group-8.row-parent,
                .docnum-group-8.row-child,
                .docnum-group-10.row-parent,
                .docnum-group-10.row-child,
                .docnum-group-12.row-parent,
                .docnum-group-12.row-child,
                .docnum-group-14.row-parent,
                .docnum-group-14.row-child {
                    background-color: #f4f9fe;
                }

                /* Group ganjil (1, 3, 5, 7, 9...) - Putih */
                .docnum-group-1.row-parent,
                .docnum-group-1.row-child,
                .docnum-group-3.row-parent,
                .docnum-group-3.row-child,
                .docnum-group-5.row-parent,
                .docnum-group-5.row-child,
                .docnum-group-7.row-parent,
                .docnum-group-7.row-child,
                .docnum-group-9.row-parent,
                .docnum-group-9.row-child,
                .docnum-group-11.row-parent,
                .docnum-group-11.row-child,
                .docnum-group-13.row-parent,
                .docnum-group-13.row-child,
                .docnum-group-15.row-parent,
                .docnum-group-15.row-child {
                    background-color: #ffffff;
                }

            `}</style>
            <div className="flex justify-center p-2 md:p-4">
                <div className="w-full max-w-7xl">
                    {/* BAST/BAPP INFORMATION */}
                    <div className="mb-4">
                        <div className="bg-[#043952] text-white text-sm md:text-md font-bold h-[25px] pl-2 flex items-center mb-2">
                            BAST/BAPP INFORMATION
                        </div>

                        {/* Desktop View */}
                        <div className="hidden md:block">
                            <table className="w-full">
                                <tbody>
                                    <tr>
                                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                            <strong>Project Name</strong>
                                        </td>
                                        <td>
                                            <div className="border border-gray-300 p-1 text-sm">
                                                {beritaAcara.project?.ProjectName}
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                            <strong>BA Type</strong>
                                        </td>
                                        <td>
                                            <div className="border border-gray-300 p-1 text-sm">
                                                {beritaAcara.BAType}
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                            <strong>Abbreviation</strong>
                                        </td>
                                        <td>
                                            <div className="border border-gray-300 p-1 text-sm">
                                                {beritaAcara.project?.Abbreviation}
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                            <strong>Vendor Name</strong>
                                        </td>
                                        <td>
                                            <div className="border border-gray-300 p-1 text-sm">
                                                {beritaAcara.project?.vendor?.VendorName}
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                            <strong>Project Value</strong>
                                        </td>
                                        <td>
                                            <div className="border border-gray-300 p-1 text-sm">
                                                {formatCurrency(
                                                    beritaAcara.ProgressValue,
                                                    beritaAcara.project?.Currency,
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                    {beritaAcara?.project?.WithRetency == 1 && (
                                        <tr>
                                            <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                                <strong>Retency</strong>
                                            </td>
                                            <td>
                                                <div className="border border-gray-300 p-1 text-sm">
                                                    {beritaAcara?.project?.PercentRetency} %
                                                </div>
                                            </td>
                                        </tr>
                                    )}
                                    <tr>
                                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                            <strong>Document Number</strong>
                                        </td>
                                        <td>
                                            <div className="border border-gray-300 p-1 text-sm">
                                                {beritaAcara.berita_acara_app?.DocNum}
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                                            <strong>Approval Status</strong>
                                        </td>
                                        <td>
                                            <div className="border border-gray-300 p-1 text-sm">
                                                {beritaAcara.berita_acara_app?.ApprovalStatus}
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {/* Mobile View */}
                        <div className="md:hidden space-y-3">
                            <div className="border-b pb-2">
                                <div className="font-medium text-sm text-gray-600 mb-1">Project Name</div>
                                <div className="text-sm bg-gray-50 p-2 rounded border">
                                    {beritaAcara.project?.ProjectName}
                                </div>
                            </div>
                            <div className="border-b pb-2">
                                <div className="font-medium text-sm text-gray-600 mb-1">Abbreviation</div>
                                <div className="text-sm bg-gray-50 p-2 rounded border">
                                    {beritaAcara.project?.Abbreviation}
                                </div>
                            </div>
                            <div className="border-b pb-2">
                                <div className="font-medium text-sm text-gray-600 mb-1">Vendor Name</div>
                                <div className="text-sm bg-gray-50 p-2 rounded border">
                                    {beritaAcara.project?.vendor?.VendorName}
                                </div>
                            </div>
                            <div className="border-b pb-2">
                                <div className="font-medium text-sm text-gray-600 mb-1">Project Value</div>
                                <div className="text-sm bg-gray-50 p-2 rounded border">
                                    {formatCurrency(beritaAcara.ProgressValue, beritaAcara.project?.Currency)}
                                </div>
                            </div>
                            <div className="border-b pb-2">
                                <div className="font-medium text-sm text-gray-600 mb-1">Document Number</div>
                                <div className="text-sm bg-gray-50 p-2 rounded border">
                                    {beritaAcara.berita_acara_app?.DocNum}
                                </div>
                            </div>
                            <div className="border-b pb-2">
                                <div className="font-medium text-sm text-gray-600 mb-1">Approval Status</div>
                                <div className="text-sm bg-gray-50 p-2 rounded border">
                                    {beritaAcara.berita_acara_app?.ApprovalStatus}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* BOQ SECTION */}
                    <div className="mb-4">
                        <div className="bg-[#043952] text-white text-sm md:text-md font-bold h-[25px] pl-2 flex items-center mb-2">
                            BOQ
                        </div>

                        {/* Desktop View */}
                        <div className="hidden lg:block overflow-x-auto">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-[#DFF4FF]">
                                        {beritaAcara?.project?.WithRetency == 1 && (
                                            <th className="border p-1 text-left text-sm">DocNum</th>
                                        )}
                                        <th className="border p-1 text-left text-sm">#</th>
                                        <th className="border p-1 text-left text-sm">Komponen Biaya</th>
                                        <th className="border p-1 text-left text-sm">PO No</th>
                                        <th className="border p-1 text-left text-sm">Total Used</th>
                                        <th className="border p-1 text-left text-sm">Realization</th>
                                        <th className="border p-1 text-left text-sm">Unit</th>
                                        <th className="border p-1 text-left text-sm">Unit Price</th>
                                        <th className="border p-1 text-left text-sm">Invoice</th>
                                        {beritaAcara?.project?.WithRetency == 1 && (
                                            <th className="border p-1 text-left text-sm">Total per BAPP</th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {worksheetBaRows && worksheetBaRows.length > 0 ? (
                                        Object.entries(groupedByDocNum).map(([docNum, rows], docNumIndex) =>
                                            rows.map((row, rowIdx) => {
                                                const originalIndex = worksheetBaRows.findIndex((r) => r === row);
                                                // Tambahkan className berdasarkan index DocNum group
                                                const docNumClass = `docnum-group-${docNumIndex}`;
                                                const rowClass =
                                                    rowIdx === 0
                                                        ? `row-parent ${docNumClass}`
                                                        : `row-child ${docNumClass}`;

                                                return (
                                                    <React.Fragment key={`${docNum}-${rowIdx}`}>
                                                        <tr className={rowClass}>
                                                            {rowIdx === 0 && beritaAcara?.project?.WithRetency == 1 && (
                                                                <td
                                                                    className="border p-2 text-[12px] font-semibold"
                                                                    rowSpan={rows.length}
                                                                >
                                                                    {docNum}
                                                                </td>
                                                            )}
                                                            <td
                                                                className={cn(
                                                                    'border p-2 text-[12px] w-[10px]',
                                                                    parseFloat(row?.worksheet_projects?.Target) === 0 &&
                                                                        !row?.worksheet_projects?.Unit &&
                                                                        !row?.worksheet_projects?.UnitPriceRP
                                                                        ? 'font-bold'
                                                                        : '',
                                                                )}
                                                            >
                                                                {labels[originalIndex]}
                                                            </td>
                                                            <td
                                                                className={cn(
                                                                    'border p-2 text-[12px]',
                                                                    parseFloat(row?.worksheet_projects?.Target) === 0 &&
                                                                        !row?.worksheet_projects?.Unit &&
                                                                        !row?.worksheet_projects?.UnitPriceRP
                                                                        ? 'font-bold'
                                                                        : '',
                                                                )}
                                                            >
                                                                {row?.worksheet_projects?.Group &&
                                                                !row?.worksheet_projects?.CostComponent &&
                                                                (parseFloat(row?.worksheet_projects?.Target) === 0 ||
                                                                    !row?.worksheet_projects?.Target) &&
                                                                !row?.worksheet_projects?.Unit &&
                                                                !row?.worksheet_projects?.UnitPriceRP
                                                                    ? row?.worksheet_projects?.Group
                                                                    : row?.worksheet_projects?.CostComponent}
                                                            </td>
                                                            <td className="border p-2 text-[12px] w-[120px]">
                                                                {row?.PONum}
                                                            </td>
                                                            <td
                                                                className={cn(
                                                                    'border p-2 text-[12px] w-[120px]',
                                                                    parseFloat(row.worksheet_projects?.Target) === 0 &&
                                                                        !row.worksheet_projects?.Unit &&
                                                                        !row.worksheet_projects?.UnitPriceRP
                                                                        ? 'font-bold'
                                                                        : '',
                                                                )}
                                                            >
                                                                {row.worksheet_projects?.Group &&
                                                                !row.worksheet_projects?.CostComponent &&
                                                                (parseFloat(row.worksheet_projects?.Target) === 0 ||
                                                                    !row.worksheet_projects?.Target) &&
                                                                !row.worksheet_projects?.Unit &&
                                                                !row.worksheet_projects?.UnitPriceRP
                                                                    ? ''
                                                                    : formatNumber(row?.SumRealisationByProjectId)}
                                                            </td>
                                                            <td
                                                                className={cn(
                                                                    'border p-2 text-[12px] w-[120px]',
                                                                    parseFloat(row.worksheet_projects?.Target) === 0 &&
                                                                        !row.worksheet_projects?.Unit &&
                                                                        !row.worksheet_projects?.UnitPriceRP
                                                                        ? 'font-bold'
                                                                        : '',
                                                                )}
                                                            >
                                                                {row.worksheet_projects?.Group &&
                                                                !row.worksheet_projects?.CostComponent &&
                                                                (parseFloat(row.worksheet_projects?.Target) === 0 ||
                                                                    !row.worksheet_projects?.Target) &&
                                                                !row.worksheet_projects?.Unit &&
                                                                !row.worksheet_projects?.UnitPriceRP
                                                                    ? ''
                                                                    : formatNumber(row?.Realisation) || ''}
                                                            </td>
                                                            <td
                                                                className={cn(
                                                                    'border p-2 text-[12px] w-[80px]',
                                                                    parseFloat(row.worksheet_projects?.Target) === 0 &&
                                                                        !row.worksheet_projects?.Unit &&
                                                                        !row.worksheet_projects?.UnitPriceRP
                                                                        ? 'font-bold'
                                                                        : '',
                                                                )}
                                                            >
                                                                {row.worksheet_projects?.Group &&
                                                                !row.worksheet_projects?.CostComponent &&
                                                                (parseFloat(row.worksheet_projects?.Target) === 0 ||
                                                                    !row.worksheet_projects?.Target) &&
                                                                !row.worksheet_projects?.Unit &&
                                                                !row.worksheet_projects?.UnitPriceRP
                                                                    ? ''
                                                                    : row.worksheet_projects.Unit}
                                                            </td>
                                                            <td
                                                                className={cn(
                                                                    'border p-2 text-[12px] w-[160px]',
                                                                    parseFloat(row.worksheet_projects?.Target) === 0 &&
                                                                        !row.worksheet_projects?.Unit &&
                                                                        !row.worksheet_projects?.UnitPriceRP
                                                                        ? 'font-bold'
                                                                        : '',
                                                                )}
                                                            >
                                                                {row.worksheet_projects?.Group &&
                                                                !row.worksheet_projects?.CostComponent &&
                                                                (parseFloat(row.worksheet_projects?.Target) === 0 ||
                                                                    !row.worksheet_projects?.Target) &&
                                                                !row.worksheet_projects?.Unit &&
                                                                !row.worksheet_projects?.UnitPriceRP
                                                                    ? ''
                                                                    : formatCurrency(
                                                                          row.worksheet_projects.UnitPriceRP,
                                                                          beritaAcara?.project?.Currency,
                                                                      )}
                                                            </td>
                                                            <td
                                                                className={cn(
                                                                    'border p-2 text-[12px] w-[160px]',
                                                                    parseFloat(row.worksheet_projects?.Target) === 0 &&
                                                                        !row.worksheet_projects?.Unit &&
                                                                        !row.worksheet_projects?.UnitPriceRP
                                                                        ? 'font-bold'
                                                                        : '',
                                                                )}
                                                            >
                                                                {row.worksheet_projects?.Group &&
                                                                !row.worksheet_projects?.CostComponent &&
                                                                (parseFloat(row.worksheet_projects?.Target) === 0 ||
                                                                    !row.worksheet_projects?.Target) &&
                                                                !row.worksheet_projects?.Unit &&
                                                                !row.worksheet_projects?.UnitPriceRP
                                                                    ? ''
                                                                    : formatCurrency(
                                                                          row?.Invoice,
                                                                          beritaAcara?.project?.Currency,
                                                                      )}
                                                            </td>
                                                            {rowIdx === 0 && beritaAcara?.project?.WithRetency == 1 && (
                                                                <td
                                                                    className={cn(
                                                                        'border p-2 text-[12px] font-bold',
                                                                        docNumClass,
                                                                    )}
                                                                    rowSpan={rows.length}
                                                                >
                                                                    {formatCurrency(
                                                                        totalPerDocNum[docNum].toFixed(0),
                                                                        beritaAcara?.project?.Currency,
                                                                    )}
                                                                </td>
                                                            )}
                                                        </tr>
                                                    </React.Fragment>
                                                );
                                            }),
                                        )
                                    ) : (
                                        <tr>
                                            <td colSpan="10" className="border p-4 text-center text-gray-500">
                                                No data available
                                            </td>
                                        </tr>
                                    )}
                                    {beritaAcara?.project?.WithRetency == 1 && (
                                        <>
                                            <tr>
                                                <td className="border p-2 text-[12px] text-right" colSpan="8">
                                                    Total Transaction Value
                                                </td>
                                                <td className="border p-2 text-[12px] text-right font-bold">
                                                    {beritaAcara?.project?.Currency}
                                                </td>
                                                <td className="border p-2 text-[12px] font-bold">
                                                    {formatCurrency(
                                                        beritaAcara?.ProgressValue,
                                                        beritaAcara?.project?.Currency,
                                                    )}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td className="border p-2 text-[12px] text-right" colSpan="8">
                                                    Retency
                                                </td>
                                                <td className="border p-2 text-[12px] text-right font-bold">( % )</td>
                                                <td className="border p-2 text-[12px] font-bold">
                                                    {beritaAcara?.project?.PercentRetency}
                                                </td>
                                            </tr>
                                        </>
                                    )}
                                    <tr>
                                        <td
                                            className="border p-2 text-md text-right font-bold"
                                            colSpan={beritaAcara?.project?.WithRetency == 1 ? '8' : '6'}
                                        >
                                            Total
                                        </td>
                                        <td className="border p-2 text-md text-right font-bold">
                                            {beritaAcara?.project?.Currency}
                                        </td>
                                        <td className="border p-2 text-md font-bold">
                                            {formatCurrency(
                                                calculateFinalTotal().toFixed(0),
                                                beritaAcara?.project?.Currency,
                                            )}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {/* Mobile View - Card Layout */}
                        <div className="lg:hidden space-y-3">
                            {worksheetBaRows && worksheetBaRows.length > 0 ? (
                                Object.entries(groupedByDocNum).map(([docNum, rows]) => (
                                    <div key={docNum} className="space-y-2">
                                        {/* DocNum Header */}
                                        <div className="bg-blue-100 border border-blue-200 rounded-lg p-2 mb-2">
                                            <span className="text-xs font-semibold text-blue-800">
                                                DocNum: {docNum}
                                            </span>
                                        </div>

                                        {/* Worksheet Rows */}
                                        {rows.map((row, rowIdx) => {
                                            const originalIndex = worksheetBaRows.findIndex((r) => r === row);
                                            const isHeader =
                                                parseFloat(row?.worksheet_projects?.Target) === 0 &&
                                                !row?.worksheet_projects?.Unit &&
                                                !row?.worksheet_projects?.UnitPriceRP;

                                            return (
                                                <div
                                                    key={rowIdx}
                                                    className={cn(
                                                        'border rounded-lg p-3',
                                                        isHeader ? 'bg-gray-100 font-bold' : 'bg-white',
                                                    )}
                                                >
                                                    <div className="flex items-center justify-between mb-2">
                                                        <span className="text-xs text-gray-500">
                                                            #{labels[originalIndex]}
                                                        </span>
                                                        {!isHeader && (
                                                            <span className="text-xs text-gray-500">{row?.PONum}</span>
                                                        )}
                                                    </div>

                                                    <div className="mb-2">
                                                        <div className={cn('text-sm', isHeader ? 'font-bold' : '')}>
                                                            {row?.worksheet_projects?.Group &&
                                                            !row?.worksheet_projects?.CostComponent &&
                                                            (parseFloat(row?.worksheet_projects?.Target) === 0 ||
                                                                !row?.worksheet_projects?.Target) &&
                                                            !row?.worksheet_projects?.Unit &&
                                                            !row?.worksheet_projects?.UnitPriceRP
                                                                ? row?.worksheet_projects?.Group
                                                                : row?.worksheet_projects?.CostComponent}
                                                        </div>
                                                    </div>

                                                    {!isHeader && (
                                                        <div className="grid grid-cols-2 gap-2 text-xs">
                                                            <div>
                                                                <span className="text-gray-500">Total Used:</span>
                                                                <div className="font-medium">
                                                                    {formatNumber(row?.SumRealisationByProjectId)}
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <span className="text-gray-500">Realization:</span>
                                                                <div className="font-medium">
                                                                    {formatNumber(row?.Realisation) || ''}
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <span className="text-gray-500">Unit:</span>
                                                                <div className="font-medium">
                                                                    {row.worksheet_projects.Unit}
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <span className="text-gray-500">Unit Price:</span>
                                                                <div className="font-medium">
                                                                    {formatCurrency(
                                                                        row.worksheet_projects.UnitPriceRP,
                                                                        beritaAcara?.project?.Currency,
                                                                    )}
                                                                </div>
                                                            </div>
                                                            <div className="col-span-2">
                                                                <span className="text-gray-500">Invoice:</span>
                                                                <div className="font-medium text-blue-600">
                                                                    {formatCurrency(
                                                                        row?.Invoice,
                                                                        beritaAcara?.project?.Currency,
                                                                    )}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })}

                                        {/* Total per BAPP for this DocNum */}
                                        <div className="bg-blue-50 border border-blue-300 rounded-lg p-3 mt-2">
                                            <div className="flex justify-between items-center">
                                                <span className="text-sm font-bold text-blue-900">Total {docNum}:</span>
                                                <span className="text-sm font-bold text-blue-900">
                                                    {formatCurrency(
                                                        totalPerDocNum[docNum].toFixed(0),
                                                        beritaAcara?.project?.Currency,
                                                    )}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                ))
                            ) : (
                                <div className="bg-gray-50 p-4 rounded-lg text-center text-gray-500">
                                    No data available
                                </div>
                            )}

                            {/* Mobile Subtotal & Retency */}
                            {beritaAcara?.project?.WithRetency == 1 && (
                                <>
                                    <div className="bg-blue-50 text-gray-800 p-3 rounded-lg border border-blue-200">
                                        <div className="flex justify-between items-center">
                                            <span className="font-bold">Total Transaction Value</span>
                                            <span className="font-bold">
                                                {formatCurrency(total.toLocaleString(), beritaAcara?.project?.Currency)}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="bg-yellow-50 text-gray-800 p-3 rounded-lg border border-yellow-200">
                                        <div className="flex justify-between items-center">
                                            <span className="font-bold">Retency</span>
                                            <span className="font-bold">{beritaAcara?.project?.PercentRetency} %</span>
                                        </div>
                                    </div>
                                </>
                            )}

                            {/* Mobile Total */}
                            <div className="bg-[#043952] text-white p-3 rounded-lg">
                                <div className="flex justify-between items-center">
                                    <span className="font-bold">Total</span>
                                    <span className="font-bold text-lg">
                                        {formatCurrency(
                                            calculateFinalTotal().toFixed(0),
                                            beritaAcara?.project?.Currency,
                                        )}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* ATTACHMENTS SECTION */}
                    <div className="mb-4">
                        <div className="bg-[#043952] text-white text-sm md:text-md font-bold h-[25px] pl-2 flex items-center mb-2">
                            ATTACHMENTS
                        </div>

                        {/* Desktop View */}
                        <div className="hidden md:block">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-[#DFF4FF]">
                                        <th className="border p-1 text-left text-sm">No.</th>
                                        <th className="border p-1 text-left text-sm">Document Name</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {beritaAcara.attachments?.map((item, index) => (
                                        <tr key={index}>
                                            <td className="border p-1 text-[13px]">{index + 1}</td>
                                            <td className="border p-1 text-[13px]">
                                                <SharePointFileViewer idAttch={item.id} fileName={item.AttchName} />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {/* Mobile View */}
                        <div className="md:hidden space-y-2">
                            {beritaAcara.attachments?.map((item, index) => (
                                <div key={index} className="bg-gray-50 p-3 rounded border">
                                    <div className="flex items-center space-x-2">
                                        <span className="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded">
                                            {index + 1}
                                        </span>
                                        <div className="flex-1">
                                            <SharePointFileViewer idAttch={item.id} fileName={item.AttchName} />
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="flex gap-2 justify-end mb-4">
                        <Button variant="solid" color="primary" size="md" onClick={() => handleApprove(beritaAcara.id)}>
                            Lanjutkan
                        </Button>
                        <Button size="md" onClick={() => setIsModalOpen(true)}>
                            Kirim Review
                        </Button>
                    </div>

                    <CustomModal
                        // size="xl"
                        textBlack="true"
                        hideCloseButton="true"
                        isOpen={isModalOpen}
                        onClose={() => setIsModalOpen(false)}
                        title="Kirim Review Dokumen"
                        footerContent={
                            <div className="flex justify-end gap-2">
                                <Button variant="flat" color="default" size="md" onClick={() => setIsModalOpen(false)}>
                                    Batal
                                </Button>
                                <Button
                                    variant="solid"
                                    color="primary"
                                    size="md"
                                    onClick={() => handleSendReviewEmail()}
                                >
                                    Kirim
                                </Button>
                            </div>
                        }
                    >
                        <div>
                            <Autocomplete
                                className="max-w-full"
                                label="Approver Reviewer"
                                labelPlacement="outside"
                                placeholder="Pilih Reviewer"
                                onSelectionChange={(selectedValue) => {
                                    const selected = uniqueConvertedDataOrchartApp.find(
                                        (item) => item.value === selectedValue,
                                    );
                                    setSelectedReviewer1(selected || null);
                                }}
                            >
                                {uniqueConvertedDataOrchartApp.map((item) => (
                                    <AutocompleteItem key={item.value} value={item.value}>
                                        {item.label}
                                    </AutocompleteItem>
                                ))}
                            </Autocomplete>
                            {/* <AutocompleteTable
                                        orchartApp={convertedDataOrchartApp}
                                        selected={selectedReviewer1}
                                        onSelect={setSelectedReviewer1}
                                    /> */}
                        </div>
                    </CustomModal>

                    <CustomModal
                        textBlack="true"
                        hideCloseButton="true"
                        isOpen={isModalOpenReject}
                        onClose={() => setIsModalOpenReject(false)}
                        title="Reject"
                        footerContent={
                            <div className="flex justify-end gap-2">
                                <Button
                                    variant="flat"
                                    color="default"
                                    size="md"
                                    onClick={() => setIsModalOpenReject(false)}
                                >
                                    Batal
                                </Button>
                                <Button
                                    variant="solid"
                                    color="danger"
                                    size="md"
                                    onClick={() => handleReject(beritaAcara.id)}
                                >
                                    Reject
                                </Button>
                            </div>
                        }
                    >
                        <Input
                            labelPlacement="outside"
                            label="Nama Approver"
                            value={approverName}
                            placeholder='nama approver'
                            onChange={(e) => setApporverName(e.target.value)}
                        />
                        <Textarea
                            labelPlacement="outside"
                            label="Comment"
                            placeholder="Enter Comment ..."
                            type="text"
                            value={comment}
                            onChange={(e) => setComment(e.target.value)}
                        />
                    </CustomModal>


                    {/* APPROVAL SECTION */}
                    {/* <div className="mb-4">
                        <div className="bg-[#043952] text-white text-sm md:text-md font-bold h-[25px] pl-2 flex items-center mb-2">
                            APPROVAL
                        </div>

                        <table className="w-full border-collapse">
                            <tr>
                                <td className="w-36">Review Dokumen</td>
                                <td className="w-10">:</td>
                                <td>
                                    <AutocompleteTable
                                        orchartApp={convertedDataOrchartApp}
                                        selected={selectedReviewer1}
                                        onSelect={setSelectedReviewer1}
                                    />
                                </td>
                            </tr>
                        </table>

                        <div className="mt-4 flex justify-end">
                            <Button
                                isDisabled={isSendingEmail}
                                color="primary"
                                onPress={handleSendReviewEmail}
                                variant="solid"
                            >
                                Kirim Email Review Dokumen
                            </Button>
                        </div>
                    </div> */}
                </div>
            </div>
        </>
    );
}

export default DetailBastBapp;
