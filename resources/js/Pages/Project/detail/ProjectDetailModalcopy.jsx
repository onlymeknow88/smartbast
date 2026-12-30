import {
    Button,
    Card,
    CardBody,
    CardHeader,
    Chip,
    Divider,
    Link,
    Pagination,
    Progress,
    Select,
    SelectItem,
    Spinner,
    Table,
    TableBody,
    TableCell,
    TableColumn,
    TableHeader,
    TableRow,
    useDisclosure,
} from '@heroui/react';
import { IconEye, IconFile, IconFileCheck, IconReceipt, IconUser } from '@tabler/icons-react';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/utils';
import { useEffect, useMemo, useState } from 'react';

import AttachmentModal from './AttachmentModal';
import CustomModal from '@/Components/CustomModal';
import axios from 'axios';
import { toast } from 'sonner';

const ProjectDetailModal = ({ projectId, triggerButton }) => {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [projectData, setProjectData] = useState(null);
    const [isLoading, setIsLoading] = useState(false);

    const [limitBa, setLimitBa] = useState(10); // Limit berita acara
    const [currentPageBa, setCurrentPageBa] = useState(1); // Current page untuk berita acara
    const [itemsPerPageBa, setItemsPerPageBa] = useState(5); // Items per page untuk berita acara
    const [approvalTrackingData, setApprovalTrackingData] = useState(null); // Approval tracking data
    const [isLoadingApproval, setIsLoadingApproval] = useState(false); // Loading state for approval tracking
    const fetchProjectDetail = async (id) => {
        try {
            setIsLoading(true);
            const response = await axios.get(`/api/demo/transaction?id=${id}&ba_limit=${limitBa}`, {
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            console.log('Project Detail Response:', response.data.result);

            if (response.data.meta.code === 200) {
                setProjectData(response.data.result);
            } else {
                toast.error('Failed to fetch project details');
            }
        } catch (error) {
            console.error('Error fetching project details:', error);
            toast.error('Failed to load project details');
        } finally {
            setIsLoading(false);
        }
    };

    const fetchApprovalTracking = async (projectId) => {
        try {
            setIsLoadingApproval(true);
            const response = await axios.get(`/api/demo/transaction/${projectId}/approval-tracking`, {
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            console.log('Approval Tracking Response:', response.data.result);

            if (response.data.meta.code === 200) {
                setApprovalTrackingData(response.data.result);
                return response.data.result; // Return the data
            } else {
                toast.error('Failed to fetch approval tracking data');
                return null;
            }
        } catch (error) {
            console.error('Error fetching approval tracking:', error);
            toast.error('Failed to load approval tracking data');
            return null;
        } finally {
            setIsLoadingApproval(false);
        }
    };



    const handleOpen = () => {
        onOpen();
        setCurrentPageBa(1); // Reset ke halaman pertama
        if (projectId) {
            fetchProjectDetail(projectId);
            fetchApprovalTracking(projectId); // Fetch approval tracking data
        }
    };

    const handleClose = () => {
        setProjectData(null);
        setApprovalTrackingData(null); // Reset approval tracking data
        setCurrentPageBa(1); // Reset ke halaman pertama
        onOpenChange(false);
    };

    // Status badge component
    const StatusBadge = ({ status, type = 'approval' }) => {
        const getStatusConfig = () => {
            if (type === 'approval') {
                switch (status) {
                    case 'Approved':
                        return { color: 'success', text: 'Approved' };
                    case 'Reject':
                        return { color: 'danger', text: 'Rejected' };
                    case 'OnProgress':
                        return { color: 'warning', text: 'OnProgress' };
                    case 'Draft':
                        return { color: 'default', text: 'Draft' };
                    default:
                        return { color: 'primary', text: 'Waiting' };
                }
            } else {
                // keterangan type
                switch (status) {
                    case 'OnTime':
                        return { color: 'success', text: 'OnTime' };
                    case 'Delayed':
                        return { color: 'danger', text: 'Delayed' };
                    case 'Waiting':
                        return { color: 'primary', text: 'Waiting' };
                    case 'NotCompletedSubmit':
                        return { color: 'warning', text: 'NotCompletedSubmit' };
                    default:
                        return { color: 'danger', text: 'Delayed' };
                }
            }
        };

        const config = getStatusConfig();
        return (
            <Chip color={config.color} size="sm" variant="flat">
                {config.text}
            </Chip>
        );
    };

    const ProjectInfo = ({ data }) => (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <Card className="p-0" shadow='sm'>
                <CardHeader className="pb-2">
                    <div className="flex items-center gap-2">
                        {/* <IconUser size={20} className="text-primary" /> */}
                        <h4 className="text-lg font-semibold">Transaction Information</h4>
                    </div>
                </CardHeader>
                <CardBody className="pt-0">
                    <div className="space-y-4">
                        <div>
                            <p className="text-sm text-gray-600">PR Number</p>
                            <p className="font-medium">{data.PRNum || '-'}</p>
                        </div>

                        <div>
                            <p className="text-sm text-gray-600">Transaction Name</p>
                            <p className="font-medium">{data.ProjectName}</p>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <p className="text-sm text-gray-600">Department</p>
                                <p className="font-medium">{data.DeptId}</p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-600">Company</p>
                                <p className="font-medium">{data.Company}</p>
                            </div>
                        </div>

                        <div>
                            <p className="text-sm text-gray-600">Project Type</p>
                            <Chip color="primary" variant="flat" size="sm">
                                {data.ProjectType}
                            </Chip>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <p className="text-sm text-gray-600">Currency</p>
                                <p className="font-medium">{data.Currency}</p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-600">DP Value</p>
                                <p className="font-medium text-success">
                                    {data.DpValue ? formatCurrency(data.DpValue, data.Currency) : '-'}
                                </p>
                            </div>
                        </div>
                    </div>
                </CardBody>
            </Card>

            <Card className="p-0" shadow='sm'>
                <CardHeader className="pb-2">
                    <div className="flex items-center gap-2">
                        {/* <IconUser size={20} className="text-secondary" /> */}
                        <h4 className="text-lg font-semibold">Vendor & PIC Information</h4>
                    </div>
                </CardHeader>
                <CardBody className="pt-0">
                    <div className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <p className="text-sm text-gray-600">Vendor ID</p>
                                <p className="font-medium">{data.VendorId || '-'}</p>
                            </div>
                            <div>
                                <p className="text-sm text-gray-600">Abbreviation</p>
                                <p className="font-medium">{data.Abbreviation || '-'}</p>
                            </div>
                        </div>

                        <div>
                            <p className="text-sm text-gray-600">PIC Name</p>
                            <p className="font-medium">{data.PICName || '-'}</p>
                        </div>

                        <div>
                            <p className="text-sm text-gray-600">PIC Position</p>
                            <p className="font-medium">{data.PICPosition || '-'}</p>
                        </div>

                        <div>
                            <p className="text-sm text-gray-600">PIC Address</p>
                            <p className="font-medium text-sm">{data.PICAddress || '-'}</p>
                        </div>
                    </div>
                </CardBody>
            </Card>

            <Card className="p-0" shadow='sm'>
                <CardHeader className="pb-2">
                    <div className="flex items-center gap-2">
                        {/* <IconReceipt size={20} className="text-warning" /> */}
                        <h4 className="text-lg font-semibold">Contract & Timeline</h4>
                    </div>
                </CardHeader>
                <CardBody className="pt-0">
                    <div className="space-y-4">
                        <div>
                            <p className="text-sm text-gray-600">Contract period date range</p>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="flex justify-between">
                                    <p className="font-medium">
                                        {data.ExecutionTimeStart ? formatDate(data.ExecutionTimeStart) : '-'}
                                    </p>
                                    <p>-</p>
                                    <p className="font-medium">
                                        {data.ExecutionTimeEnd ? formatDate(data.ExecutionTimeEnd) : '-'}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div>
                            <p className="text-sm text-gray-600">DP guarantee validity period</p>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="flex justify-between">
                                    <p className="font-medium">
                                        {data.DpValidityPeriodStart ? formatDate(data.DpValidityPeriodStart) : '-'}
                                    </p>
                                    <p>-</p>
                                    <p className="font-medium">
                                        {data.DpValidityPeriodEnd ? formatDate(data.DpValidityPeriodEnd) : '-'}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div>
                            <p className="text-sm text-gray-600">Masa Berlaku Jaminan Pelaksanaan</p>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="flex justify-between">
                                    <p className="font-medium">
                                        {data.ValidityPeriodGuaranteeStart
                                            ? formatDate(data.ValidityPeriodGuaranteeStart)
                                            : '-'}
                                    </p>
                                    <p>-</p>
                                    <p className="font-medium">
                                        {data.ValidityPeriodGuaranteeEnd
                                            ? formatDate(data.ValidityPeriodGuaranteeEnd)
                                            : '-'}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {data.ContractSign && (
                            <>
                                <div>
                                    <p className="text-sm text-gray-600">Contract Date</p>
                                    <p className="font-medium">
                                        {data.ContractDateSign ? formatDate(data.ContractDateSign) : '-'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-sm text-gray-600">Contract Name</p>
                                    <p className="font-medium text-sm">{data.ContractName || '-'}</p>
                                </div>
                            </>
                        )}

                        <div className="flex gap-2 flex-wrap">
                            <Chip color={data.WithRetency ? 'success' : 'default'} variant="flat" size="sm">
                                {data.WithRetency ? 'With Retention' : 'No Retention'}
                                {data.WithRetency && data.PercentRetency && ` (${data.PercentRetency}%)`}
                            </Chip>
                            <Chip color={data.WithGuarantee ? 'success' : 'default'} variant="flat" size="sm">
                                {data.WithGuarantee ? 'With Guarantee' : 'No Guarantee'}
                            </Chip>
                        </div>

                        {data.WithGuarantee && (
                            <div className="grid grid-cols-2 gap-4">
                                <div>
                                    <p className="text-sm text-gray-600">Guarantee Start</p>
                                    <p className="font-medium text-xs">
                                        {data.ValidityPeriodGuaranteeStart
                                            ? formatDate(data.ValidityPeriodGuaranteeStart)
                                            : '-'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-sm text-gray-600">Guarantee End</p>
                                    <p className="font-medium text-xs">
                                        {data.ValidityPeriodGuaranteeEnd
                                            ? formatDate(data.ValidityPeriodGuaranteeEnd)
                                            : '-'}
                                    </p>
                                </div>
                            </div>
                        )}
                    </div>
                </CardBody>
            </Card>
        </div>
    );

    const ProjectPOTable = ({ pos }) => (
        <Card className="p-0" shadow='sm'>
            <CardHeader className="pb-2" >
                <div className="flex items-center gap-2">
                    {/* <IconReceipt size={20} className="text-warning" /> */}
                    <h4 className="text-lg font-semibold">Transaction PO</h4>
                    <Chip color="secondary" variant="flat" size="sm">
                        {pos?.length || 0} POs
                    </Chip>
                </div>
            </CardHeader>
            <CardBody className="pt-0">
                <Table
                    isStriped
                    aria-label="Project PO table"
                    removeWrapper
                    classNames={{
                        table: 'min-w-full border-collapse border border-gray-300',
                        th: 'border border-gray-300 bg-blue-900 text-white',
                        td: 'border-collapse border border-gray-300',
                    }}
                >
                    <TableHeader>
                        <TableColumn>Transaction Code</TableColumn>
                        <TableColumn>PO No</TableColumn>
                        <TableColumn>Date Order</TableColumn>
                        <TableColumn>Date Received</TableColumn>
                        <TableColumn>Total Value</TableColumn>
                    </TableHeader>
                    <TableBody emptyContent="No purchase orders found">
                        {(pos || []).map((po, index) => (
                            <TableRow key={po.id || index} className="hover:bg-gray-50">
                                <TableCell>
                                    <div className="font-medium">{po.PONum}</div>
                                </TableCell>
                                <TableCell>
                                    <div className="font-semibold">
                                        {po.AgreementNum}
                                    </div>
                                </TableCell>
                                <TableCell>{po.DateOrdered ? formatDateTime(po.DateOrdered) : '-'}</TableCell>
                                <TableCell>{po.DateReceived ? formatDateTime(po.DateReceived) : '-'}</TableCell>
                                <TableCell>
                                    <div className="font-semibold">
                                        {formatCurrency(po.TotalValue, projectData?.Currency)}
                                    </div>
                                </TableCell>

                            </TableRow>
                        ))}
                        {/* Total Row */}
                        {pos && pos.length > 0 && (
                            <TableRow className="bg-gray-100">
                                <TableCell>

                                </TableCell>
                                <TableCell></TableCell>
                                <TableCell><div className="font-bold text-right">Total</div></TableCell>
                                <TableCell><div className="font-bold text-center">{projectData?.Currency}</div></TableCell>
                                <TableCell>
                                    <div className="font-bold">
                                        {formatCurrency(
                                            pos.reduce((total, po) => {
                                                return total + (parseFloat(po.TotalValue) || 0);
                                            }, 0),
                                            projectData?.Currency
                                        )}
                                    </div>
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </CardBody>
        </Card>
    );

    const WorksheetProjectsTable = ({ worksheets }) => (
        <Card className="p-0" shadow='sm'>
            <CardHeader className="pb-2">
                <div className="flex items-center gap-2">
                    {/* <IconFile size={20} className="text-primary" /> */}
                    <h4 className="text-lg font-semibold">Proses BOQ</h4>
                    <Chip color="primary" variant="flat" size="sm">
                        {worksheets?.length || 0} Items
                    </Chip>
                </div>
            </CardHeader>
            <CardBody className="pt-0">
                <Table
                    isStriped
                    aria-label="Worksheet projects table"
                    removeWrapper
                    classNames={{
                        table: 'min-w-full border-collapse border border-gray-300',
                        th: 'border border-gray-300 bg-blue-900 text-white',
                        td: 'border-collapse border border-gray-300',
                    }}
                >
                    <TableHeader>
                        <TableColumn>Komponen Biaya</TableColumn>
                        <TableColumn>Quantity</TableColumn>
                        <TableColumn>Unit</TableColumn>
                        <TableColumn>Unit Price</TableColumn>
                        <TableColumn>Sub Total</TableColumn>
                    </TableHeader>
                    <TableBody emptyContent="No worksheet projects found">
                        {(worksheets || []).map((worksheet, index) => (
                            <TableRow key={worksheet.id || index} className="hover:bg-gray-50">
                                <TableCell>
                                    <div className="font-medium">{worksheet.Group}</div>
                                </TableCell>
                                <TableCell>{worksheet.Target || '0'}</TableCell>
                                <TableCell>{worksheet.Unit}</TableCell>
                                <TableCell>
                                    {worksheet.UnitPriceRP ? formatCurrency(worksheet.UnitPriceRP, 'IDR') : '-'}
                                </TableCell>
                                <TableCell>
                                    <div className="font-medium">
                                        {worksheet.UnitPriceRP && worksheet.Target
                                            ? formatCurrency(worksheet.UnitPriceRP * worksheet.Target, 'IDR')
                                            : '-'
                                        }
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                        {/* Total Row */}
                        {worksheets && worksheets.length > 0 && (
                            <TableRow className="bg-gray-100">
                                <TableCell>

                                </TableCell>
                                <TableCell></TableCell>
                                <TableCell> <div className="font-bold text-right">Total</div></TableCell>
                                <TableCell>
                                    <div className="font-bold text-center">{projectData?.Currency}</div>
                                </TableCell>
                                <TableCell>
                                    <div className="font-bold">
                                        {formatCurrency(
                                            worksheets.reduce((total, worksheet) => {
                                                const subtotal = worksheet.UnitPriceRP && worksheet.Target
                                                    ? worksheet.UnitPriceRP * worksheet.Target
                                                    : 0;
                                                return total + subtotal;
                                            }, 0),
                                            'IDR'
                                        )}
                                    </div>
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </CardBody>
        </Card>
    );

    const BeritaAcaraTable = ({ beritaAcara }) => {
        // Calculate pagination
        const totalItems = beritaAcara?.length || 0;
        const totalPages = Math.ceil(totalItems / itemsPerPageBa);
        const startIndex = (currentPageBa - 1) * itemsPerPageBa;
        const endIndex = startIndex + itemsPerPageBa;
        const currentItems = beritaAcara?.slice(startIndex, endIndex) || [];

        const handlePageChange = (page) => {
            setCurrentPageBa(page);
        };

        const handleItemsPerPageChange = (value) => {
            const newItemsPerPage = parseInt(value);
            setItemsPerPageBa(newItemsPerPage);
            setCurrentPageBa(1); // Reset ke halaman pertama ketika mengubah items per page
        };

        const itemsPerPageOptions = [
            { key: "5", label: "5" },
            { key: "10", label: "10" },
            { key: "25", label: "25" },
            { key: "100", label: "100" }
        ];

        return (
            <Card className="p-0" shadow='sm'>
                <CardHeader className="pb-2">
                    <div className="flex items-center justify-between w-full">
                        <div className="flex items-center gap-2">
                            {/* <IconFileCheck size={20} className="text-success" /> */}
                            <h4 className="text-lg font-semibold">Berita Acara</h4>
                            <Chip color="success" variant="flat" size="sm">
                                {totalItems} Documents
                            </Chip>
                        </div>
                        <div className="flex items-center gap-4">
                            {/* Items per page selector */}
                            <div className="flex items-center gap-2">
                                <span className="text-sm text-gray-600">Show:</span>
                                <Select
                                    size="sm"
                                    selectedKeys={[itemsPerPageBa.toString()]}
                                    onSelectionChange={(keys) => {
                                        const selectedValue = Array.from(keys)[0];
                                        handleItemsPerPageChange(selectedValue);
                                    }}
                                    className="w-32"
                                    aria-label="Items per page"
                                >
                                    {itemsPerPageOptions.map((option) => (
                                        <SelectItem key={option.key} value={option.key}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </Select>
                            </div>
                        </div>
                    </div>
                </CardHeader>
                <CardBody className="pt-0">
                    <Table
                        isStriped
                        aria-label="Berita Acara table"
                        removeWrapper
                        classNames={{
                            table: 'min-w-full border-collapse border border-gray-300',
                            th: 'border border-gray-300 bg-blue-900 text-white',
                            td: 'border-collapse border border-gray-300',
                        }}
                    >
                        <TableHeader>
                            <TableColumn>Document Number</TableColumn>
                            <TableColumn>BA Type</TableColumn>
                            <TableColumn>Progress %</TableColumn>
                            <TableColumn>Progress Value</TableColumn>
                            <TableColumn>PO Numbers</TableColumn>
                            <TableColumn>Status</TableColumn>
                            <TableColumn>Total Approvers</TableColumn>
                            <TableColumn>Approval Tracking</TableColumn>
                            <TableColumn>Sertifikat BAPP/BAST</TableColumn>
                        </TableHeader>
                        <TableBody emptyContent="No data found">
                            {currentItems.map((ba, index) => (
                                <TableRow key={ba.id || index} className="hover:bg-gray-50">
                                    <TableCell>
                                        <div className="font-medium text-sm">{ba.DocNum}</div>
                                    </TableCell>
                                    <TableCell>{ba.BAType}</TableCell>
                                    <TableCell>
                                        <div className="flex flex-col gap-1 min-w-[100px]">
                                            <div className="font-semibold">{ba.WorkProgressPercent}%</div>
                                            <Progress
                                                value={ba.WorkProgressPercent || 0}
                                                className="w-full"
                                                size="sm"
                                                color={
                                                    (ba.WorkProgressPercent || 0) >= 80
                                                        ? 'success'
                                                        : (ba.WorkProgressPercent || 0) >= 50
                                                          ? 'warning'
                                                          : 'danger'
                                                }
                                            />
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <div className="font-semibold">
                                            {formatCurrency(ba.ProgressValue, projectData?.Currency)}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <div className="text-xs">{ba.ConcatenatedPONums || '-'}</div>
                                    </TableCell>
                                    <TableCell>
                                        <StatusBadge status={ba.berita_acara_app.ApprovalStatus} type="approval" />
                                    </TableCell>
                                    <TableCell>
                                        <ApproversDialog data={ba} />
                                    </TableCell>
                                    <TableCell>
                                        <ApprovalTrackingModal
                                            beritaAcaraId={ba.id}
                                            docNum={ba.DocNum}
                                        />
                                    </TableCell>
                                    <TableCell>
                                        {ba.attachments && ba.attachments.length > 0 ? (
                                            <div className="flex gap-1">
                                                {ba.attachments.map((attachment, attIndex) => (
                                                    <AttachmentModal key={attIndex} attachment={attachment} />
                                                ))}
                                            </div>
                                        ) : (
                                            <span className="text-gray-400">No attachments</span>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>


                    {/* Pagination */}
                        <div className="flex justify-between items-center mt-4">
                            <div className="text-sm text-gray-600">
                                Showing {startIndex + 1} to {Math.min(endIndex, totalItems)} of {totalItems} entries
                            </div>
                            <Pagination
                                total={totalPages}
                                page={currentPageBa}
                                onChange={handlePageChange}
                                showControls
                                showShadow
                                color="primary"
                                size="sm"
                            />
                        </div>
                </CardBody>
            </Card>
        );
    };

    const ApprovalTrackingModal = ({ beritaAcaraId, docNum, triggerButton }) => {
        const [isOpen, setIsOpen] = useState(false);
        const [trackingData, setTrackingData] = useState(null);
        const [isLoadingModal, setIsLoadingModal] = useState(false);

        // Debug useEffect untuk tracking state changes
        useEffect(() => {
            console.log('🔍 ApprovalTrackingModal state changed:', {
                beritaAcaraId,
                docNum,
                isOpen,
                hasTrackingData: !!trackingData,
                isLoadingModal
            });
        }, [isOpen, trackingData, isLoadingModal, beritaAcaraId, docNum]);

        // Local fetchApprovalTracking untuk ApprovalTrackingModal
        const fetchApprovalTracking = async (projectId) => {
            try {
                console.log('🌐 Fetching approval tracking from API for project:', projectId);
                const response = await axios.get(`/api/demo/transaction/${projectId}/approval-tracking`, {
                    headers: {
                        Authorization: `Bearer ${localStorage.getItem('token')}`,
                    },
                });

                console.log('📡 API Response:', response.data);

                if (response.data.meta?.code === 200) {
                    console.log('✅ API Success - Response data:', response.data.result);
                    return response.data.result;
                } else {
                    console.error('❌ API Error - Code:', response.data.meta?.code, 'Message:', response.data.meta?.message);
                    toast.error(`Failed to fetch approval tracking data: ${response.data.meta?.message || 'Unknown error'}`);
                    return null;
                }
            } catch (error) {
                console.error('❌ Network/Request Error:', error);
                if (error.response) {
                    console.error('Error response:', error.response.data);
                    toast.error(`API Error: ${error.response.data?.message || error.response.statusText}`);
                } else {
                    toast.error(`Network Error: ${error.message}`);
                }
                return null;
            }
        };

        const loadTrackingData = async () => {
            console.log('=== LOADING TRACKING DATA ===');
            console.log('⚠️ IMPORTANT: Using READ-ONLY mode - database will NOT be modified');
            console.log('Starting to load data for BA ID:', beritaAcaraId);
            console.log('Project ID to fetch:', projectId);

            setIsLoadingModal(true);
            setTrackingData(null);

            try {
                // Validate inputs
                if (!projectId) {
                    console.error('❌ No project ID provided');
                    toast.error('Project ID is required');
                    return;
                }

                if (!beritaAcaraId) {
                    console.error('❌ No Berita Acara ID provided');
                    toast.error('Document ID is required');
                    return;
                }

                console.log('Fetching approval tracking data for project:', projectId);
                const freshData = await fetchApprovalTracking(projectId);

                console.log('Received fresh data:', freshData);

                if (freshData?.documents && Array.isArray(freshData.documents)) {
                    console.log('Found documents in response:', freshData.documents.length);

                    const docData = freshData.documents.find(
                        doc => {
                            console.log('Checking document BA ID:', doc.berita_acara_id, 'against target:', beritaAcaraId);
                            return parseInt(doc.berita_acara_id) === parseInt(beritaAcaraId);
                        }
                    );

                    console.log('Found matching document:', docData);

                    if (docData?.approval_tracking) {
                        setTrackingData(docData.approval_tracking);
                        console.log('✅ Set tracking data successfully');
                        console.log('📊 Metrics:', docData.approval_tracking.approval_metrics);
                        console.log('📅 Timeline steps:', docData.approval_tracking.timeline?.length || 0);
                    } else {
                        console.log('❌ No approval tracking data in matching document');
                        setTrackingData(null);
                        toast.info('No approval tracking data available for this document');
                    }
                } else {
                    console.log('❌ No documents found in response or response format invalid');
                    console.log('Response format:', typeof freshData, freshData);
                    setTrackingData(null);
                    toast.info('No documents found with approval tracking data');
                }
            } catch (error) {
                console.error('❌ Error loading tracking data:', error);
                setTrackingData(null);
                toast.error(`Failed to load tracking data: ${error.message}`);
            } finally {
                setIsLoadingModal(false);
                console.log('=== LOADING COMPLETE ===');
            }
        };

        const handleOpen = () => {
            console.log('=== APPROVAL TRACKING MODAL DEBUG ===');
            console.log('Opening modal for Berita Acara ID:', beritaAcaraId);
            console.log('Document Number:', docNum);
            console.log('Project ID:', projectId);
            console.log('Current isOpen state:', isOpen);

            // Validate required data before opening
            if (!projectId) {
                console.error('❌ Cannot open modal: Project ID is missing');
                toast.error('Project ID is required to load tracking data');
                return;
            }

            if (!beritaAcaraId) {
                console.error('❌ Cannot open modal: Berita Acara ID is missing');
                toast.error('Document ID is required to load tracking data');
                return;
            }

            setIsOpen(true);
            console.log('Set isOpen to true');

            // Load data after modal is opened
            setTimeout(() => {
                loadTrackingData();
            }, 100); // Small delay to ensure modal is rendered
        };

        const handleRefresh = () => {
            console.log('Manually refreshing approval tracking data...');
            loadTrackingData();
        };

        const handleClose = () => {
            console.log('Closing approval tracking modal');
            setIsOpen(false);
            setTrackingData(null);
        };

        const formatDays = (days) => {
            if (days === null || days === undefined) return 'N/A';
            return Math.round(days * 10) / 10; // Round to 1 decimal place
        };

        const formatDate = (dateString) => {
            if (!dateString) return 'N/A';
            return new Date(dateString).toLocaleDateString('id-ID', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        };

        return (
            <>
                {triggerButton ? (
                    <div onClick={handleOpen} className="cursor-pointer">
                        {triggerButton}
                    </div>
                ) : (
                    <Button
                        size="sm"
                        color="secondary"
                        variant="flat"
                        onPress={() => {
                            console.log('🔥 TRACKING BUTTON PRESSED!', {
                                beritaAcaraId,
                                docNum,
                                projectId,
                                currentIsOpen: isOpen
                            });
                            handleOpen();
                        }}
                        className="min-w-0 px-2 text-xs"
                        isDisabled={isLoadingModal}
                    >
                        {isLoadingModal ? "Loading..." : "📊 Tracking"}
                    </Button>
                )}

                <CustomModal
                    textBlack={true}
                    hideCloseButton={true}
                    isOpen={isOpen}
                    onClose={handleClose}
                    size="5xl"
                    placement="center"
                    backdrop="blur"
                    title={`Approval Tracking - ${docNum}`}
                    footerContent={
                        <div className="flex justify-between w-full">
                            <Button
                                color="primary"
                                variant="flat"
                                onPress={handleRefresh}
                                isLoading={isLoadingModal}
                                startContent={!isLoadingModal ? "🔄" : null}
                            >
                                {isLoadingModal ? "Refreshing..." : "Refresh Data"}
                            </Button>
                            <Button variant="light" onPress={handleClose}>
                                Close
                            </Button>
                        </div>
                    }
                    // classNames={{
                    //     backdrop: 'bg-gradient-to-t from-zinc-900 to-zinc-900/10 backdrop-opacity-20',
                    // }}
                >
 <div className="max-h-[70vh] overflow-auto">
                        {isLoadingModal ? (
                            <div className="flex items-center justify-center h-32">
                                <div className="flex flex-col items-center gap-3">
                                    <Spinner color="primary" size="lg" />
                                    <p className="text-sm text-gray-500">Loading fresh approval tracking data...</p>
                                </div>
                            </div>
                        ) : trackingData ? (
                            <div className="space-y-6">
                                {/* Document Info */}
                                <Card className="p-4">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <h5 className="font-semibold text-lg mb-3">Document Information</h5>
                                            <div className="space-y-2 text-sm">
                                                <div className="flex justify-between">
                                                    <span className="text-gray-600">Document:</span>
                                                    <span className="font-medium">{trackingData.document_info?.doc_num || docNum}</span>
                                                </div>
                                                <div className="flex justify-between">
                                                    <span className="text-gray-600">Type:</span>
                                                    <span className="font-medium">{trackingData.document_info?.approval_name || 'N/A'}</span>
                                                </div>
                                                <div className="flex justify-between">
                                                    <span className="text-gray-600">Status:</span>
                                                    <Chip
                                                        size="sm"
                                                        color={trackingData.approval_metrics?.is_fully_approved ? 'success' : 'warning'}
                                                        variant="flat"
                                                    >
                                                        {trackingData.approval_metrics?.is_fully_approved ? 'Fully Approved' : 'Pending'}
                                                    </Chip>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <h5 className="font-semibold text-lg mb-3">Approval Metrics</h5>
                                            <div className="space-y-2 text-sm">
                                                <div className="flex justify-between">
                                                    <span className="text-gray-600">Total Days:</span>
                                                    <span className="font-medium text-primary">
                                                        {formatDays(trackingData.approval_metrics?.total_approval_days)} days
                                                    </span>
                                                </div>
                                                <div className="flex justify-between">
                                                    <span className="text-gray-600">Resubmissions:</span>
                                                    <span className="font-medium text-warning">
                                                        {trackingData.approval_metrics?.resubmission_count || 0}
                                                    </span>
                                                </div>
                                                <div className="flex justify-between">
                                                    <span className="text-gray-600">First Submitted:</span>
                                                    <span className="font-medium">
                                                        {formatDate(trackingData.approval_metrics?.first_submitted_at)}
                                                    </span>
                                                </div>
                                                <div className="flex justify-between">
                                                    <span className="text-gray-600">Final Approved:</span>
                                                    <span className="font-medium">
                                                        {formatDate(trackingData.approval_metrics?.final_approved_at)}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </Card>

                                {/* Timeline */}
                                {trackingData.timeline && trackingData.timeline.length > 0 && (
                                    <Card className="p-4">
                                        <h5 className="font-semibold text-lg mb-4">Approval Timeline</h5>
                                        <Table aria-label="Approval timeline" removeWrapper isStriped>
                                            <TableHeader>
                                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                    Level
                                                </TableColumn>
                                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                    Approver
                                                </TableColumn>
                                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                    Action
                                                </TableColumn>
                                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                    Date
                                                </TableColumn>
                                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                    Days Taken
                                                </TableColumn>
                                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                    Comment
                                                </TableColumn>
                                            </TableHeader>
                                            <TableBody>
                                                {trackingData.timeline.map((step, index) => (
                                                    <TableRow key={`timeline-${index}`}>
                                                        <TableCell className="p-3 text-sm">
                                                            {step.level || 'N/A'}
                                                        </TableCell>
                                                        <TableCell className="p-3 text-sm font-medium">
                                                            {step.approver_name || step.approver || 'System'}
                                                        </TableCell>
                                                        <TableCell className="p-3">
                                                            <Chip
                                                                size="sm"
                                                                color={
                                                                    step.action === 'APP' || step.event === 'APP'
                                                                        ? 'success'
                                                                        : step.action === 'REJ' || step.event === 'REJ'
                                                                        ? 'danger'
                                                                        : step.event === 'SUBMITTED'
                                                                        ? 'primary'
                                                                        : 'default'
                                                                }
                                                                variant="flat"
                                                            >
                                                                {step.event === 'SUBMITTED' ? 'Submitted' :
                                                                 step.action === 'APP' || step.event === 'APP' ? 'Approved' :
                                                                 step.action === 'REJ' || step.event === 'REJ' ? 'Rejected' :
                                                                 step.action || step.event || 'N/A'}
                                                            </Chip>
                                                        </TableCell>
                                                        <TableCell className="p-3 text-sm">
                                                            {formatDate(step.date)}
                                                        </TableCell>
                                                        <TableCell className="p-3 text-sm font-medium text-primary">
                                                            {formatDays(step.days_at_level || step.days_taken)} days
                                                        </TableCell>
                                                        <TableCell className="p-3 text-sm max-w-xs">
                                                            <div className="truncate" title={step.comment || 'N/A'}>
                                                                {step.comment || 'N/A'}
                                                            </div>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </Card>
                                )}
                            </div>
                        ) : (
                            <div className="flex items-center justify-center h-32">
                                <div className="text-center text-gray-500">
                                    <p>No approval tracking data available</p>
                                    <Button
                                        color="primary"
                                        variant="flat"
                                        onPress={() => fetchApprovalTracking(projectId)}
                                        className="mt-2"
                                    >
                                        Reload Data
                                    </Button>
                                </div>
                            </div>
                        )}
                    </div>
                </CustomModal>
            </>
        );
    };

    const ApproversDialog = ({ data }) => {
        const [isOpen, setIsOpen] = useState(false);
        const approvers = data.berita_acara_app?.ba_app_wfs || [];
        const totalApprovers = data.berita_acara_app?.ba_app_wfs.length || 'N/A';

        const handleOpen = () => {
            setIsOpen(true);
        };

        const handleClose = () => {
            setIsOpen(false);
        };
        return (
            <>
                <Link
                    variant="light"
                    // isIconOnly
                    className="font-normal text-sm"
                    onPress={handleOpen} // Use onPress instead of onClick for HeroUI
                >
                    <Chip color="primary" size="sm">
                        {totalApprovers}
                    </Chip>
                </Link>
                <CustomModal
                    textBlack={true}
                    hideCloseButton={true}
                    isOpen={isOpen}
                    onOpenChange={setIsOpen}
                    size="5xl"
                    placement="center"
                    backdrop="blur"
                    title="Approver Details "
                    footerContent={
                        <>
                            <Button
                                // color="danger"
                                variant="light"
                                onPress={handleClose}
                            >
                                Close
                            </Button>
                        </>
                    }
                    classNames={{
                        backdrop: 'bg-gradient-to-t from-zinc-900 to-zinc-900/10 backdrop-opacity-20 ',
                    }}
                >
                    <div className="max-h-[60vh] overflow-auto">
                        <Table aria-label="Approvers table" removeWrapper isStriped>
                            <TableHeader>
                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                    Approver Name
                                </TableColumn>
                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                    Action
                                </TableColumn>
                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                    Comment
                                </TableColumn>
                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                    Action Date
                                </TableColumn>
                                <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                    Keterangan
                                </TableColumn>
                            </TableHeader>

                            <TableBody emptyContent="No approver data available">
                                {approvers.length > 0
                                    ? approvers.map((approver, index) => (
                                          <TableRow key={`approver-${index}`}>
                                              <TableCell className="font-medium text-sm p-3">
                                                  {approver.ApproverName === null
                                                      ? approver.HasNameApp || approver.Approver || 'N/A'
                                                      : approver.ApproverName || 'N/A'}
                                              </TableCell>
                                              <TableCell className="text-sm p-3">
                                                  <Chip
                                                      size="sm"
                                                      color={
                                                          approver.Action === 'APP'
                                                              ? 'success'
                                                              : approver.Action === 'REJ'
                                                                ? 'danger'
                                                                : approver.Action === 'ONP'
                                                                  ? 'warning'
                                                                  : 'default'
                                                      }
                                                      variant="flat"
                                                  >
                                                      {approver.Action === 'APP'
                                                          ? 'Approved'
                                                          : approver.Action === 'REJ'
                                                            ? 'Rejected'
                                                            : approver.Action === 'ONP'
                                                              ? 'On Progress'
                                                              : 'Waiting'}
                                                  </Chip>
                                              </TableCell>
                                              <TableCell className="text-sm p-3 max-w-xs">
                                                  <div className="truncate" title={approver.Comment || 'N/A'}>
                                                      {approver.Comment || 'N/A'}
                                                  </div>
                                              </TableCell>
                                              <TableCell className="text-sm p-3">
                                                  {approver.ActionDate || 'N/A'}
                                              </TableCell>
                                              <TableCell className="text-sm p-3">
                                                  {approver.individual_approver_status || 'N/A'}
                                              </TableCell>
                                          </TableRow>
                                      ))
                                    : []}
                            </TableBody>
                        </Table>
                    </div>
                </CustomModal>
            </>
        );
    };

    const ProgressSummary = ({ data }) => {
        const totalPOValue = data.project_p_os?.reduce((sum, po) => sum + parseFloat(po.TotalValue || 0), 0) || 0;
        const progressPercent = parseFloat(data.SumWorkProgressPercent) || 0;
        const progressValue = data.berita_acara?.reduce((sum, ba) => sum + parseFloat(ba.ProgressValue || 0), 0) || 0;

        return (
            <Card className="p-0 w-full">
                <CardHeader className="pb-2">
                    <div className="flex items-center justify-between w-full">
                        <h4 className="text-xl font-bold">Transaction Progress Summary</h4>
                        <div className="flex items-center gap-2">
                            {data.stsDraft === 1 && (
                                <Chip color="warning" variant="flat" size="md">
                                    DRAFT
                                </Chip>
                            )}
                             {data.ContractSign ? <Chip color={data.ContractSign ? 'success' : 'warning'} variant="flat" size="md">
                               Contract Signed
                            </Chip> : ''}
                            {/* <Chip color={data.ContractSign ? 'success' : 'warning'} variant="flat" size="md">
                                {data.ContractSign ? 'Contract Signed' : 'No Contract'}
                            </Chip> */}
                        </div>
                    </div>
                </CardHeader>
                <CardBody className="pt-0">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div className="text-center">
                            <div className="text-3xl font-bold text-primary mb-2">
                                {formatCurrency(data.ProjectValue, data.Currency)}
                            </div>
                            <div className="text-sm text-gray-600">Total Transaction Value</div>
                        </div>
                        <div className="text-center">
                            <div className="text-3xl font-bold text-success mb-2">
                                {formatCurrency(totalPOValue, data.Currency)}
                            </div>
                            <div className="text-sm text-gray-600">Total Transaction PO</div>
                        </div>
                        <div className="text-center">
                            <div className="text-3xl font-bold text-warning mb-2">
                                {formatCurrency(progressValue, data.Currency)}
                            </div>
                            <div className="text-sm text-gray-600">Transaction Value</div>
                        </div>
                    </div>
                    {progressPercent > 0 && (
                        <div className="mt-6">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-lg font-semibold">Overall Progress</span>
                                <span className="text-lg font-semibold text-primary">
                                    {progressPercent.toFixed(2)}%
                                </span>
                            </div>
                            <div className="w-full bg-gray-200 rounded-full h-4">
                                <div
                                    className="bg-gradient-to-r from-primary to-success h-4 rounded-full transition-all duration-500"
                                    style={{ width: `${Math.min(progressPercent, 100)}%` }}
                                ></div>
                            </div>
                        </div>
                    )}
                </CardBody>
            </Card>
        );
    };

    return (
        <>
            {triggerButton ? (
                <div onClick={handleOpen}>{triggerButton}</div>
            ) : (
                <Button
                    isIconOnly
                    color="primary"
                    variant="flat"
                    size="sm"
                    onPress={handleOpen}
                    aria-label="View Details"
                >
                    <IconEye size={16} />
                </Button>
            )}

            <CustomModal
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                size="full"
                scrollBehavior="inside"
                backdrop="blur"
                isDismissable={false}
                isKeyboardDismissDisabled={false}
                hideCloseButton
                onClose={handleClose}
                title="Transaction Details"
                aria-labelledby="transaction-detail-modal-title"
                footerContent={
                    <Button color="default" variant="flat" onPress={handleClose}>
                        Close
                    </Button>
                }
            >
                {isLoading ? (
                    <div className="flex items-center justify-center h-64">
                        <Spinner color="primary" size="lg" />
                    </div>
                ) : projectData ? (
                    <div className="flex flex-col gap-6 p-2">
                        {/* Progress Summary Section */}
                        <ProgressSummary data={projectData} />

                        {/* Project Information Section */}
                        <div className="space-y-6">
                            <ProjectInfo data={projectData} />
                        </div>

                        <Divider className="my-4" />

                        {/* Purchase Orders Section */}
                        <div className="w-full">
                            <ProjectPOTable pos={projectData.project_pos} />
                        </div>

                        <Divider className="my-4" />

                        {/* Worksheet Projects Section */}
                        <div className="w-full">
                            <WorksheetProjectsTable worksheets={projectData.worksheet_projects} />
                        </div>

                        <Divider className="my-4" />

                        {/* Berita Acara Section */}
                        <div className="w-full">
                            <BeritaAcaraTable beritaAcara={projectData.berita_acara} />
                        </div>

                        {/* Audit Information */}
                        <div className="flex flex-col gap-4 mt-6">
                            {/* <h3 className="font-bold text-lg">Audit Information</h3> */}
                            <table className="text-sm">
                                <tbody>
                                    <tr>
                                        <td className="w-[140px] font-semibold text-13">Created By</td>
                                        <td className="w-[20px]">:</td>
                                        <td className="text-[13px]">{projectData?.CreatedBy || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td className="w-[140px] font-semibold text-13">Created Date</td>
                                        <td className="w-[20px]">:</td>
                                        <td className="text-[13px]">
                                            {projectData?.created_at ? formatDateTime(projectData.created_at) : '-'}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="w-[140px] font-semibold text-13">Modified By</td>
                                        <td className="w-[20px]">:</td>
                                        <td className="text-[13px]">{projectData?.UpdatedBy || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td className="w-[140px] font-semibold text-13">Modified Date</td>
                                        <td className="w-[20px]">:</td>
                                        <td className="text-[13px]">
                                            {projectData?.updated_at ? formatDateTime(projectData.updated_at) : '-'}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                ) : (
                    <div className="flex items-center justify-center h-64 text-gray-500">
                        <div className="text-center">
                            <p>Failed to load project details</p>
                            <Button
                                color="primary"
                                variant="flat"
                                onPress={() => fetchProjectDetail(projectId)}
                                className="mt-2"
                            >
                                Retry
                            </Button>
                        </div>
                    </div>
                )}
            </CustomModal>
        </>
    );
};

export default ProjectDetailModal;
