import {
    Accordion,
    AccordionItem,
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
import { formatCurrency, formatDate, formatDateTime } from '@/lib/utils';

import AttachmentModal from './AttachmentModal';
import CustomModal from '@/Components/CustomModal';
import { IconEye } from '@tabler/icons-react';
import axios from 'axios';
import { toast } from 'sonner';
import { useState } from 'react';

const ProjectDetailModal = ({ projectId, triggerButton }) => {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [projectData, setProjectData] = useState(null);
    const [isLoading, setIsLoading] = useState(false);

    const [limitBa, setLimitBa] = useState(10); // Limit berita acara
    const [currentPageBa, setCurrentPageBa] = useState(1); // Current page untuk berita acara
    const [itemsPerPageBa, setItemsPerPageBa] = useState(5); // Items per page untuk berita acara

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

    const handleOpen = () => {
        onOpen();
        setCurrentPageBa(1); // Reset ke halaman pertama
        if (projectId) {
            fetchProjectDetail(projectId);
        }
    };

    const handleClose = () => {
        setProjectData(null);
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
                    case 'PendingSetup':
                        return { color: 'primary', text: 'Submitted For Approval' };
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

    const getBaDisplayStatus = (baApp) => {
        if (baApp?.approval_mode === 'CUSTOM' && baApp?.custom_flow?.status === 'PendingSetup') {
            return 'PendingSetup';
        }
        return baApp?.ApprovalStatus || 'Draft';
    };

    const ProjectInfo = ({ data }) => (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <Card className="p-0" shadow="sm">
                <CardHeader className="pb-2">
                    <div className="flex items-center gap-2">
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

                        <div className="grid grid-cols-2 gap-4">
                        <div>

                            <p className="text-sm text-gray-600">Project Type</p>
                            <Chip color="primary" variant="flat" size="sm">
                                {data.ProjectType}
                            </Chip>
                        </div>
                            <div>
                                <p className="text-sm text-gray-600">Contract Value</p>
                               {data.ContractValue ? (
                                <p className="font-medium text-success">
                                    {formatCurrency(data.ContractValue, data.Currency)}
                                </p>
                               ) : (
                                <p className="font-medium">-</p>
                               )}
                            </div>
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

            <Card className="p-0" shadow="sm">
                <CardHeader className="pb-2">
                    <div className="flex items-center gap-2">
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

            <Card className="p-0" shadow="sm">
                <CardHeader className="pb-2">
                    <div className="flex items-center gap-2">
                        <h4 className="text-lg font-semibold">Contract & Timeline</h4>
                    </div>
                </CardHeader>
                <CardBody className="pt-0">
                    <div className="space-y-4">
                        <div>
                            <p className="text-sm text-gray-600">ContContract Period</p>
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
                            <p className="text-sm text-gray-600">Masa Berlaku Jaminan Uang Muka</p>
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
                            {data.WithPotongDiakhir == 1 && (
                                <Chip color={data.WithPotongDiakhir ? 'success' : 'default'} variant="flat" size="sm">
                                    With Potong Diakhir {data.PotongDiakhir} %
                                </Chip>
                            )}
                            {data.WithPotongProposional == 1 && (
                                <Chip
                                    color={data.WithPotongProposional ? 'success' : 'default'}
                                    variant="flat"
                                    size="sm"
                                >
                                    With Potong Proposional {data.PotongProposional} %
                                </Chip>
                            )}
                            {data.RealisasiSama == 'Y' && (
                                <Chip color="success" variant="flat" size="sm">
                                    Realisasi Sama
                                </Chip>
                            )}
                            {data.RealisasiTidakSama == 'Y' && (
                                <Chip color="success" variant="flat" size="sm">
                                    Realisasi Tidak Sama
                                </Chip>
                            )}
                        </div>

                        {data.WithGuarantee && (
                            <div className="grid grid-cols-2 gap-4">
                                <div>
                                    <p className="text-sm text-gray-600">Masa Berlaku Jaminan Pelaksanaan Start</p>
                                    <p className="font-medium text-xs">
                                        {data.ValidityPeriodGuaranteeStart
                                            ? formatDate(data.ValidityPeriodGuaranteeStart)
                                            : '-'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-sm text-gray-600">Masa Berlaku Jaminan Pelaksanaan End</p>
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
        <Card className="p-0" shadow="sm">
            <CardHeader className="pb-2">
                <div className="flex items-center gap-2">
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
                        th: 'border border-gray-300 bg-blue-900 text-white text-[14px]',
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
                                    <div className="font-semibold">{po.AgreementNum}</div>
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
                                <TableCell></TableCell>
                                <TableCell></TableCell>
                                <TableCell>
                                    <div className="font-bold text-right text-lg">Total</div>
                                </TableCell>
                                <TableCell>
                                    <div className="font-bold text-center text-lg">{projectData?.Currency}</div>
                                </TableCell>
                                <TableCell>
                                    <div className="font-bold text-lg">
                                        {formatCurrency(
                                            pos.reduce((total, po) => {
                                                return total + (parseFloat(po.TotalValue) || 0);
                                            }, 0),
                                            projectData?.Currency,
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
        <Card className="p-0" shadow="sm">
            <CardHeader className="pb-2">
                <div className="flex items-center gap-2">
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
                        th: 'border border-gray-300 bg-blue-900 text-white text-[14px]',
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
                                    <div className="font-medium">
                                        {' '}
                                        {worksheet.Group &&
                                        !worksheet.CostComponent &&
                                        (parseFloat(worksheet.Target) === 0 || !worksheet.Target) &&
                                        !worksheet.Unit &&
                                        !worksheet.UnitPriceRP
                                            ? worksheet.Group
                                            : worksheet.CostComponent}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {' '}
                                    {worksheet.Group &&
                                    !worksheet.CostComponent &&
                                    (parseFloat(worksheet.Target) === 0 || !worksheet.Target) &&
                                    !worksheet.Unit &&
                                    !worksheet.UnitPriceRP
                                        ? ''
                                        : worksheet.Target}
                                </TableCell>
                                <TableCell>
                                    {' '}
                                    {worksheet.Group &&
                                    !worksheet.CostComponent &&
                                    (parseFloat(worksheet.Target) === 0 || !worksheet.Target) &&
                                    !worksheet.Unit &&
                                    !worksheet.UnitPriceRP
                                        ? ''
                                        : worksheet.Unit}
                                </TableCell>
                                <TableCell>
                                    {worksheet.UnitPriceRP ? formatCurrency(worksheet.UnitPriceRP, 'IDR') : '-'}
                                </TableCell>
                                <TableCell>
                                    <div className="font-medium">
                                        {worksheet.UnitPriceRP && worksheet.Target
                                            ? formatCurrency(worksheet.UnitPriceRP * worksheet.Target, 'IDR')
                                            : '-'}
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                        {/* Total Row */}
                        {worksheets && worksheets.length > 0 && (
                            <TableRow className="bg-gray-100">
                                <TableCell></TableCell>
                                <TableCell></TableCell>
                                <TableCell>
                                    {' '}
                                    <div className="font-bold text-right text-lg">Total</div>
                                </TableCell>
                                <TableCell>
                                    <div className="font-bold text-center text-lg">{projectData?.Currency}</div>
                                </TableCell>
                                <TableCell>
                                    <div className="font-bold text-lg">
                                        {formatCurrency(
                                            worksheets.reduce((total, worksheet) => {
                                                const subtotal =
                                                    worksheet.UnitPriceRP && worksheet.Target
                                                        ? worksheet.UnitPriceRP * worksheet.Target
                                                        : 0;
                                                return total + subtotal;
                                            }, 0),
                                            'IDR',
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

    const BeritaAcaraTable = ({ beritaAcara, summary }) => {
        console.log(summary, '<< ini summary');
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
            { key: '5', label: '5' },
            { key: '10', label: '10' },
            { key: '25', label: '25' },
            { key: '100', label: '100' },
        ];

        const [activeBaId, setActiveBaId] = useState(null);

        const handleOpenModal = (baId) => {
            setActiveBaId(baId);
        };

        const handleCloseModal = () => {
            setActiveBaId(null);
        };

        return (
            <Card className="p-0" shadow="sm">
                <CardHeader className="pb-2">
                    <div className="flex items-center justify-between w-full">
                        <div className="flex items-center gap-2">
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
                            th: 'border border-gray-300 bg-blue-900 text-white text-[14px]',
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
                                        <div
                                            className="font-medium text-sm underline text-blue-500 cursor-pointer"
                                            onClick={() => handleOpenModal(ba.id)}
                                        >
                                            {ba.DocNum}
                                        </div>

                                        {activeBaId === ba.id && (
                                            <CustomModal
                                                textBlack={true}
                                                hideCloseButton={true}
                                                isOpen={true}
                                                onClose={handleCloseModal}
                                                size="3xl"
                                                placement="center"
                                                backdrop="blur"
                                                title={`Document Number: ${ba.DocNum}`}
                                                footerContent={
                                                    <div className="flex justify-end w-full">
                                                        <Button variant="light" onPress={handleCloseModal}>
                                                            Close
                                                        </Button>
                                                    </div>
                                                }
                                            >
                                                <div className="max-h-[60vh] overflow-auto">
                                                    <table className="w-full">
                                                        <tbody>
                                                            <tr className="border-b">
                                                                <td className="py-2 px-4 font-semibold">Nama Pekerjaan</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4">{projectData?.ProjectName || '-'}</td>
                                                            </tr>
                                                            <tr className="border-b">
                                                                <td className="py-2 px-4 font-semibold">Nomor PO</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4">{ba.ConcatenatedPONums || ba.PONum || '-'}</td>
                                                            </tr>
                                                            <tr className="border-b">
                                                                <td className="py-2 px-4 font-semibold">Total Progress Pekerjaan</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4">{ba.WorkProgressPercent} %</td>
                                                            </tr>
                                                            <tr className="border-b">
                                                                <td className="py-2 px-4 font-semibold">Nilai PO</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4">{formatCurrency(projectData?.ProjectValue || 0, projectData?.Currency)}</td>
                                                            </tr>
                                                            <tr className="border-b">
                                                                <td className="py-2 px-4 font-semibold">Nilai Periodik Aktual</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4">{formatCurrency(ba.ProgressValue, projectData?.Currency)}</td>
                                                            </tr>
                                                            <tr className="border-b">
                                                                <td className="py-2 px-4 font-semibold">Persentase Nilai Periodik Aktual</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4">{ba.WorkProgressPercent} %</td>
                                                            </tr>
                                                            <tr className="border-b">
                                                                <td className="py-2 px-4 font-semibold">Uang Muka / DP</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4">{formatCurrency(projectData.DpValue, projectData?.Currency)}</td>
                                                            </tr>
                                                            {projectData?.DpValue && (
                                                                <>
                                                                    <tr className="border-b">
                                                                        <td className="py-2 px-4 font-semibold">Potongan Uang Muka ({ba.PotonganUangMuka || 0}%)</td>
                                                                        <td className="py-2 px-2">:</td>
                                                                        <td className="py-2 px-4">
                                                                            {formatCurrency(
                                                                                (parseFloat(ba.PotonganUangMuka || 0) / 100) * parseFloat(ba.NilaiTagihan || 0),
                                                                                projectData?.Currency
                                                                            )}
                                                                        </td>
                                                                    </tr>
                                                                    <tr className="border-b">
                                                                        <td className="py-2 px-4 font-semibold">Sisa Potongan Uang Muka</td>
                                                                        <td className="py-2 px-2">:</td>
                                                                        <td className="py-2 px-4">
                                                                            {formatCurrency(
                                                                                parseFloat(projectData?.DpValue || 0) -
                                                                                ((parseFloat(ba.PotonganUangMuka || 0) / 100) * parseFloat(ba.NilaiTagihan || 0)),
                                                                                projectData?.Currency
                                                                            )}
                                                                        </td>
                                                                    </tr>
                                                                </>
                                                            )}
                                                            {projectData?.WithRetency && (
                                                                <tr className="border-b">
                                                                    <td className="py-2 px-4 font-semibold">Potongan Retensi ({ba.PotonganRetensi}%)</td>
                                                                    <td className="py-2 px-2">:</td>
                                                                    <td className="py-2 px-4">
                                                                        {formatCurrency(
                                                                            projectData?.WithPotongDiakhir != 1
                                                                                ? 0
                                                                                : (parseFloat(ba.PotonganRetensi || 0) / 100) * parseFloat(ba.NilaiTagihan || 0),
                                                                            projectData?.Currency
                                                                        )}
                                                                    </td>
                                                                </tr>
                                                            )}
                                                            <tr className="border-b bg-gray-50">
                                                                <td className="py-2 px-4 font-bold text-lg">Nilai Tagihan</td>
                                                                <td className="py-2 px-2">:</td>
                                                                <td className="py-2 px-4 font-bold text-lg text-success">
                                                                    { formatCurrency(ba.NilaiTagihan, projectData?.Currency)}
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </CustomModal>
                                        )}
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
                                        <div className="text-xs">{ba.ConcatenatedPONums || ba.PONum || '-'}</div>
                                    </TableCell>
                                    <TableCell>
                                        <StatusBadge status={getBaDisplayStatus(ba.berita_acara_app)} type="approval" />
                                    </TableCell>
                                    <TableCell>
                                        <ApproversDialog data={ba} />
                                    </TableCell>
                                    <TableCell>
                                        <ApprovalTracking
                                            beritaAcaraId={ba.id}
                                            docNum={ba.DocNum}
                                            baData={ba}
                                            summary={summary}
                                        />
                                    </TableCell>
                                    <TableCell>
                                        {ba.certificate ? (
                                            <AttachmentModal attachment={ba.certificate} />
                                        ) : ba.attachments && ba.attachments.length > 0 ? (
                                            <AttachmentModal attachment={ba.attachments[0]} />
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

    const ApprovalTracking = ({ beritaAcaraId, docNum, baData, summary, triggerButton }) => {
        const [isOpen, setIsOpen] = useState(false);
        console.log(baData, '<< ini baData di approval tracking');
        const handleOpen = () => {
            console.log('=== BASIC INFO MODAL (NO API) ===');
            console.log('Opening basic info for Berita Acara ID:', beritaAcaraId);
            console.log('Document Number:', docNum);
            console.log('⚠️ NO API CALLS - Pure static data display');
            setIsOpen(true);
        };

        const handleClose = () => {
            console.log('Closing basic info modal');
            setIsOpen(false);
        };

        // Static data display without any API calls
        const displayBasicInfo = () => {
            // Find current document's approval tracking data
            const currentDocTracking = summary?.approval_tracking_data?.find(
                (item) => item.berita_acara_id === beritaAcaraId,
            );

            // Calculate project summary from all approval tracking data
            // const projectSummary = summary?.approval_tracking_data ? {
            //     // total_documents: summary.approval_tracking_data.length,
            //     approved_documents: summary.approval_tracking_data.filter(
            //         (item) => item.approval_tracking?.approval_metrics?.is_fully_approved
            //     ).length,
            //     pending_documents: summary.approval_tracking_data.filter(
            //         (item) => !item.approval_tracking?.approval_metrics?.is_fully_approved
            //     ).length,
            //     total_resubmissions: summary.approval_tracking_data.reduce(
            //         (sum, item) => sum + (item.approval_tracking?.approval_metrics?.resubmission_count || 0), 0
            //     ),
            //     average_approval_days: (() => {
            //         const completedDocs = summary.approval_tracking_data.filter(
            //             (item) => item.approval_tracking?.approval_metrics?.is_fully_approved
            //         );
            //         if (completedDocs.length === 0) return 0;
            //         const totalDays = completedDocs.reduce(
            //             (sum, item) => sum + (item.approval_tracking?.approval_metrics?.total_approval_days || 0), 0
            //         );
            //         return Math.round((totalDays / completedDocs.length) * 10) / 10;
            //     })()
            // } : null;

            return {
                // Current document approval metrics
                approval_metrics: currentDocTracking?.approval_tracking?.approval_metrics
                    ? {
                          first_submitted_at:
                              currentDocTracking.approval_tracking.approval_metrics.first_submitted_at || '-',
                          final_approved_at:
                              currentDocTracking.approval_tracking.approval_metrics.final_approved_at || '-',
                          total_approval_days:
                              currentDocTracking.approval_tracking.approval_metrics.total_approval_days || 0,
                          resubmission_count:
                              currentDocTracking.approval_tracking.approval_metrics.resubmission_count || 0,
                          is_fully_approved:
                              currentDocTracking.approval_tracking.approval_metrics.is_fully_approved || false,
                          current_days_pending:
                              currentDocTracking.approval_tracking.approval_metrics.current_days_pending || 0,
                          status: currentDocTracking.approval_tracking.document_info?.status || 'Unknown',
                      }
                    : {
                          first_submitted_at: '-',
                          final_approved_at: '-',
                          total_approval_days: 0,
                          resubmission_count: 0,
                          is_fully_approved: false,
                          current_days_pending: 0,
                          status: 'Unknown',
                      },

                // Document basic info
                document_info: {
                    doc_num: docNum,
                    ba_type: baData.BAType,
                    progress_percent: baData.WorkProgressPercent,
                    progress_value: baData.ProgressValue,
                    status: getBaDisplayStatus(baData.berita_acara_app),
                    created_date: baData.CreatedDate,
                    po_numbers: baData.ConcatenatedPONums || baData.PONum,
                },

                history_approvals: baData.berita_acara_app?.history_ba_app_wfs || [],

                // Workflow metrics from current berita acara data
                basic_metrics: {
                    total_approvers: baData.berita_acara_app?.ba_app_wfs?.length || 0,
                    approved_count:
                        baData.berita_acara_app?.ba_app_wfs?.filter((wf) => wf.Action === 'APP').length || 0,
                    pending_count:
                        baData.berita_acara_app?.ba_app_wfs?.filter((wf) => wf.Action === 'ONP' || !wf.Action).length ||
                        0,
                    has_attachments: baData.attachments && baData.attachments.length > 0,
                },

                // // Project-wide summary
                // project_summary: projectSummary,

                // Current document timeline from approval tracking
                approval_timeline: baData.berita_acara_app?.ba_app_wfs || [],
            };
        };

        const trackingInfo = displayBasicInfo();

        return (
            <>
                {triggerButton ? (
                    <div onClick={handleOpen} className="cursor-pointer">
                        {triggerButton}
                    </div>
                ) : (
                    <Button
                        size="sm"
                        color="primary"
                        variant="ghost"
                        onPress={handleOpen}
                        className="min-w-0 px-2 text-xs"
                    >
                        View Info
                    </Button>
                )}

                <CustomModal
                    textBlack={true}
                    hideCloseButton={true}
                    isOpen={isOpen}
                    onClose={handleClose}
                    size="3xl"
                    placement="center"
                    backdrop="blur"
                    title={`${docNum}`}
                    footerContent={
                        <div className="flex justify-end w-full">
                            <Button variant="light" onPress={handleClose}>
                                Close
                            </Button>
                        </div>
                    }
                >
                    <div className="max-h-[60vh] overflow-auto">
                        <div className="space-y-6">
                            {/* Document Basic Info */}
                            <Card className="p-4" shadow="none">
                                <h5 className="font-semibold text-lg mb-3 text-primary">Document Information</h5>
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div className="space-y-2 text-sm">
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Document Number:</span>
                                            <span className="font-medium">{trackingInfo.document_info.doc_num}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">BA Type:</span>
                                            <span className="font-medium">{trackingInfo.document_info.ba_type}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Progress:</span>
                                            <span className="font-medium text-primary">
                                                {trackingInfo.document_info.progress_percent}%
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Progress Value:</span>
                                            <span className="font-medium text-success">
                                                {formatCurrency(
                                                    trackingInfo.document_info.progress_value,
                                                    projectData?.Currency,
                                                )}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="space-y-2 text-sm">
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Status:</span>
                                            <StatusBadge status={trackingInfo.document_info.status} type="approval" />
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Created Date:</span>
                                            <span className="font-medium">
                                                {trackingInfo.document_info.created_date
                                                    ? formatDate(trackingInfo.document_info.created_date)
                                                    : '-'}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">PO Numbers:</span>
                                            <span
                                                className="font-medium text-xs"
                                                title={trackingInfo.document_info.po_numbers}
                                            >
                                                {trackingInfo.document_info.po_numbers?.length > 20
                                                    ? `${trackingInfo.document_info.po_numbers.substring(0, 20)}...`
                                                    : trackingInfo.document_info.po_numbers || '-'}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </Card>

                            {/* Approval Metrics */}
                            <Card className="p-4" shadow="none">
                                <h5 className="font-semibold text-lg mb-3 text-primary">Approval Metrics</h5>
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div className="space-y-2 text-sm">
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">First Submitted:</span>
                                            <span className="font-medium text-primary">
                                                {trackingInfo.approval_metrics.first_submitted_at !== '-'
                                                    ? formatDateTime(trackingInfo.approval_metrics.first_submitted_at)
                                                    : 'N/A'}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Final Approved:</span>
                                            <span className="font-medium text-success">
                                                {trackingInfo.approval_metrics.final_approved_at !== '-'
                                                    ? formatDateTime(trackingInfo.approval_metrics.final_approved_at)
                                                    : 'N/A'}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Total Days:</span>
                                            <span className="font-medium text-warning">
                                                {trackingInfo.approval_metrics.total_approval_days} days
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Resubmissions:</span>
                                            <span className="font-medium">
                                                {trackingInfo.approval_metrics.resubmission_count}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="space-y-2 text-sm">
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Fully Approved:</span>
                                            <Chip
                                                size="sm"
                                                color={
                                                    trackingInfo.approval_metrics.is_fully_approved
                                                        ? 'success'
                                                        : 'warning'
                                                }
                                                variant="flat"
                                            >
                                                {trackingInfo.approval_metrics.is_fully_approved ? 'Yes' : 'No'}
                                            </Chip>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Days Pending:</span>
                                            <span className="font-medium text-warning">
                                                {Math.abs(trackingInfo.approval_metrics.current_days_pending).toFixed(
                                                    1,
                                                )}{' '}
                                                days
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Current Status:</span>
                                            <Chip
                                                size="sm"
                                                color={
                                                    trackingInfo.approval_metrics.status === 'Approved'
                                                        ? 'success'
                                                        : trackingInfo.approval_metrics.status === 'OnProgress'
                                                          ? 'warning'
                                                          : 'default'
                                                }
                                                variant="flat"
                                            >
                                                {trackingInfo.approval_metrics.status}
                                            </Chip>
                                        </div>
                                    </div>
                                </div>
                            </Card>

                            {/* Workflow Metrics */}
                            <Card className="p-4" shadow="none">
                                <h5 className="font-semibold text-lg mb-3 text-primary">Workflow Metrics</h5>
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div className="space-y-2 text-sm">
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Total Approvers:</span>
                                            <span className="font-medium text-primary">
                                                {trackingInfo.basic_metrics.total_approvers}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Approved:</span>
                                            <span className="font-medium text-success">
                                                {trackingInfo.basic_metrics.approved_count}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Pending:</span>
                                            <span className="font-medium text-warning">
                                                {trackingInfo.basic_metrics.pending_count}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600">Has Attachments:</span>
                                            <Chip
                                                size="sm"
                                                color={
                                                    trackingInfo.basic_metrics.has_attachments ? 'success' : 'default'
                                                }
                                                variant="flat"
                                            >
                                                {trackingInfo.basic_metrics.has_attachments ? 'Yes' : 'No'}
                                            </Chip>
                                        </div>
                                    </div>
                                </div>
                            </Card>

                            {/* Project Summary */}
                            {/* {trackingInfo.project_summary && (
                                <Card className="p-4" shadow="none">
                                    <h5 className="font-semibold text-lg mb-3 text-primary">Project Summary</h5>
                                    <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
                                        <div className="text-center">
                                            <div className="text-2xl font-bold text-primary">
                                                {trackingInfo.project_summary.total_documents}
                                            </div>
                                            <div className="text-xs text-gray-600">Total Documents</div>
                                        </div>
                                        <div className="text-center">
                                            <div className="text-2xl font-bold text-success">
                                                {trackingInfo.project_summary.approved_documents}
                                            </div>
                                            <div className="text-xs text-gray-600">Approved</div>
                                        </div>
                                        <div className="text-center">
                                            <div className="text-2xl font-bold text-warning">
                                                {trackingInfo.project_summary.pending_documents}
                                            </div>
                                            <div className="text-xs text-gray-600">Pending</div>
                                        </div>
                                        <div className="text-center">
                                            <div className="text-2xl font-bold text-danger">
                                                {trackingInfo.project_summary.total_resubmissions}
                                            </div>
                                            <div className="text-xs text-gray-600">Resubmissions</div>
                                        </div>
                                    </div>
                                    <div className="mt-4 text-center">
                                        <div className="text-lg font-semibold text-gray-700">
                                            Average Approval Time: {trackingInfo.project_summary.average_approval_days} days
                                        </div>
                                    </div>
                                </Card>
                            )} */}

                            {/* Approval Timeline */}
                            {trackingInfo.approval_timeline && trackingInfo.approval_timeline.length > 0 && (
                                <Card className="p-4" shadow="none">
                                    <h5 className="font-semibold text-lg mb-3 text-primary">Approval Timeline</h5>
                                    <div className="space-y-3">
                                        {trackingInfo.approval_timeline.map((step, index) => (
                                            <div key={index} className="flex items-center gap-4 p-3 border rounded-lg">
                                                <div className="flex-shrink-0">
                                                    <Chip
                                                        size="sm"
                                                        color={
                                                            step.Action === 'APP'
                                                                ? 'success'
                                                                : step.Action === 'REJ'
                                                                  ? 'danger'
                                                                  : step.Action === 'ONP'
                                                                    ? 'warning'
                                                                    : 'default'
                                                        }
                                                        variant="flat"
                                                    >
                                                        {step.ApprovalLevel}
                                                    </Chip>
                                                </div>
                                                <div className="flex-1">
                                                    <div className="text-sm font-medium">
                                                        {step.ApproverName || step.HasNameApp || 'N/A'}
                                                    </div>
                                                    <div className="text-xs text-gray-600">
                                                        {step.ActionDate ? formatDateTime(step.ActionDate) : 'Pending'}
                                                        {step.days_taken > 0 && ` (${step.days_taken.toFixed(1)} days)`}
                                                    </div>
                                                    {step.Comment && (
                                                        <div className="text-xs text-gray-500 italic mt-1">
                                                            "{step.Comment}"
                                                        </div>
                                                    )}
                                                </div>
                                                <div className="flex-shrink-0">
                                                    <Chip
                                                        size="sm"
                                                        color={
                                                            step.Action === 'APP'
                                                                ? 'success'
                                                                : step.Action === 'REJ'
                                                                  ? 'danger'
                                                                  : step.Action === 'ONP'
                                                                    ? 'warning'
                                                                    : 'default'
                                                        }
                                                        variant="dot"
                                                    >
                                                        {step.Action === 'APP'
                                                            ? 'Approved'
                                                            : step.Action === 'REJ'
                                                              ? 'Rejected'
                                                              : step.Action === 'ONP'
                                                                ? 'In Progress'
                                                                : 'Waiting'}
                                                    </Chip>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </Card>
                            )}
                            {trackingInfo.history_approvals && trackingInfo.history_approvals.length > 0 && (
                                <Card className="p-4" shadow="none">
                                    <h5 className="font-semibold text-lg mb-3 text-primary">
                                        History Approval Timeline
                                    </h5>
                                    {(() => {
                                        // Group by exact deleted_at timestamp (each timestamp gets its own accordion)
                                        const groupedByTimestamp = trackingInfo.history_approvals.reduce(
                                            (groups, step) => {
                                                const timestampKey = step.deleted_at || 'no_deleted_at';
                                                if (!groups[timestampKey]) {
                                                    groups[timestampKey] = [];
                                                }
                                                groups[timestampKey].push(step);
                                                return groups;
                                            },
                                            {},
                                        );

                                        // Sort timestamps (newest first)
                                        const sortedTimestamps = Object.keys(groupedByTimestamp).sort((a, b) => {
                                            if (a === 'no_deleted_at' && b === 'no_deleted_at') return 0;
                                            if (a === 'no_deleted_at') return 1;
                                            if (b === 'no_deleted_at') return -1;
                                            return new Date(b) - new Date(a);
                                        });

                                        // Always show with accordion for better organization
                                        return (
                                            <Accordion
                                                variant="splitted"
                                                selectionMode="multiple"
                                                defaultExpandedKeys={sortedTimestamps}
                                            >
                                                {sortedTimestamps.map((timestamp, index) => {
                                                    const steps = groupedByTimestamp[timestamp];
                                                    const isValidTimestamp = timestamp !== 'no_deleted_at';

                                                    // Sort steps within each group by ApprovalLevel
                                                    const sortedSteps = steps.sort((a, b) => {
                                                        const levelA = parseInt(a.ApprovalLevel) || 0;
                                                        const levelB = parseInt(b.ApprovalLevel) || 0;
                                                        return levelA - levelB;
                                                    });

                                                    // Extract date and time info for display
                                                    let displayDate = 'No Date';
                                                    let displayTime = '';
                                                    if (isValidTimestamp) {
                                                        const date = new Date(timestamp);
                                                        displayDate = formatDate(timestamp);
                                                        displayTime = formatDateTime(timestamp).split(' ')[1];
                                                    }

                                                    return (
                                                        <AccordionItem
                                                            key={`history-${index}`}
                                                            aria-label={`History ${index + 1}`}
                                                            title={
                                                                <div className="flex items-center gap-3">
                                                                    <span className="text-sm font-medium text-gray-800">
                                                                        History #{index + 1}:
                                                                        <strong className="ml-1">{displayDate}</strong>
                                                                        {displayTime && (
                                                                            <span className="ml-1">
                                                                                @ {displayTime}
                                                                            </span>
                                                                        )}
                                                                        <span className="ml-2 text-gray-600 font-normal">
                                                                            ({steps.length} approval
                                                                            {steps.length > 1 ? 's' : ''})
                                                                        </span>
                                                                    </span>
                                                                </div>
                                                            }
                                                            className="mb-2"
                                                        >
                                                            <div className="space-y-3 pt-2">
                                                                {sortedSteps.map((step, stepIndex) => (
                                                                    <div
                                                                        key={`step-${index}-${stepIndex}`}
                                                                        className="flex items-center gap-4 p-3 border rounded-lg bg-orange-50"
                                                                    >
                                                                        <div className="flex-shrink-0">
                                                                            <Chip
                                                                                size="sm"
                                                                                color={
                                                                                    step.Action === 'APP'
                                                                                        ? 'success'
                                                                                        : step.Action === 'REJ'
                                                                                          ? 'danger'
                                                                                          : step.Action === 'ONP'
                                                                                            ? 'warning'
                                                                                            : 'default'
                                                                                }
                                                                                variant="flat"
                                                                            >
                                                                                Level {step.ApprovalLevel}
                                                                            </Chip>
                                                                        </div>
                                                                        <div className="flex-1">
                                                                            <div className="text-sm font-medium">
                                                                                {step.ApproverName ||
                                                                                    step.HasNameApp ||
                                                                                    'N/A'}
                                                                            </div>
                                                                            <div className="text-xs text-gray-600">
                                                                                {step.ActionDate
                                                                                    ? formatDateTime(step.ActionDate)
                                                                                    : 'Pending'}
                                                                                <span className="ml-2 text-orange-600">
                                                                                    (Deleted:{' '}
                                                                                    {step.deleted_at
                                                                                        ? formatDateTime(
                                                                                              step.deleted_at,
                                                                                          )
                                                                                        : 'N/A'}
                                                                                    )
                                                                                </span>
                                                                            </div>
                                                                            {step.Comment && (
                                                                                <div className="text-xs text-gray-500 italic mt-1">
                                                                                    "{step.Comment}"
                                                                                </div>
                                                                            )}
                                                                        </div>
                                                                        <div className="flex-shrink-0">
                                                                            <Chip
                                                                                size="sm"
                                                                                color={
                                                                                    step.Action === 'APP'
                                                                                        ? 'success'
                                                                                        : step.Action === 'REJ'
                                                                                          ? 'danger'
                                                                                          : step.Action === 'ONP'
                                                                                            ? 'warning'
                                                                                            : 'default'
                                                                                }
                                                                                variant="bordered"
                                                                                className="opacity-70"
                                                                            >
                                                                                {step.Action === 'APP'
                                                                                    ? 'Approved'
                                                                                    : step.Action === 'REJ'
                                                                                      ? 'Rejected'
                                                                                      : step.Action === 'ONP'
                                                                                        ? 'In Progress'
                                                                                        : 'Waiting'}
                                                                            </Chip>
                                                                        </div>
                                                                    </div>
                                                                ))}
                                                            </div>
                                                        </AccordionItem>
                                                    );
                                                })}
                                            </Accordion>
                                        );
                                    })()}
                                </Card>
                            )}
                        </div>
                    </div>
                </CustomModal>
            </>
        );
    };

    const ApproversDialog = ({ data }) => {
        const [isOpen, setIsOpen] = useState(false);
        const approvers = data.berita_acara_app?.ba_app_wfs || [];
        const totalApprovers = approvers.length || 'N/A';

        const handleOpen = () => {
            setIsOpen(true);
        };

        const handleClose = () => {
            setIsOpen(false);
        };
        return (
            <>
                <Link variant="light" className="font-normal text-sm" onPress={handleOpen}>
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
                            <Button variant="light" onPress={handleClose}>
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
                                                  <div>
                                                      {approver.ApproverName === null
                                                          ? approver.HasNameApp || approver.Approver || 'N/A'
                                                          : approver.ApproverName || 'N/A'}
                                                  </div>
                                                  {approver.ApprovalLevel && (
                                                      <div className="text-xs font-normal text-gray-500">
                                                          {approver.ApprovalLevel}
                                                      </div>
                                                  )}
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
        const totalPOValue = data.project_pos?.reduce((sum, po) => sum + parseFloat(po.TotalValue || 0), 0) || 0;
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
                            {data.ContractSign ? (
                                <Chip color={data.ContractSign ? 'success' : 'warning'} variant="flat" size="md">
                                    Contract Signed
                                </Chip>
                            ) : (
                                ''
                            )}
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
                            <BeritaAcaraTable beritaAcara={projectData.berita_acara} summary={projectData.summary} />
                        </div>

                        {/* Audit Information */}
                        <div className="flex flex-col gap-4 mt-6">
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
