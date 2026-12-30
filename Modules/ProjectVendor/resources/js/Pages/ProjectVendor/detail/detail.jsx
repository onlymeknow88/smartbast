import {
    Autocomplete,
    AutocompleteItem,
    Button,
    Checkbox,
    Divider,
    Input,
    Link,
    Textarea,
    useDisclosure,
} from '@heroui/react';
import { cn, formatCurrency } from '@/lib/utils';
import { useCallback, useEffect, useState, useMemo } from 'react';
import { useForm, usePage } from '@inertiajs/react';

import CustomModal from '@/Components/CustomModal';
import DynamicTable from './Partials/DynamicTable';
import SharePointFileViewer from './Partials/SharePointFileViewer';
import { X } from 'lucide-react';
import callAPI from '@/config/callAPI';
import { useLanguage } from '@/hooks/useLanguage';

export default function Detail({ id, row, refreshFunction }) {
    const { t } = useLanguage();
    const props = usePage().props;
    const { data: projects } = props.projects;
    const ba_types = props.ba_types;

    // State management
    const [isLoading, setIsLoading] = useState(false);
    const [errors, setErrors] = useState({});
    const [isTableVisible, setIsTableVisible] = useState(false);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedRows, setSelectedRows] = useState([]);
    const [deletedTypes, setDeletedTypes] = useState(new Set());
    const [approvalHistory, setApprovalHistory] = useState(false);
    const [isActiveSubmit, setActiveSubmit] = useState(false);
    const [totalBAPPPercentage, setTotalBAPPPercentage] = useState(0);
    const [percentRetency, setPercentRetency] = useState(0);
    const [isWithDeviasi, setIsWithDeviasi] = useState(row?.WithDeviasi);
    const [sumPercentage, setSumPercentage] = useState(0);
    const [deviasiPercent, setDeviasiPercent] = useState(0);
    const [totalProgressCorective, setTotalProgressCorective] = useState(0);
    const [totalBOQ, setTotalBOQ] = useState(0);

    const [worksheetBa, setWorksheetBa] = useState([]);

    const [dataBast, setDataBast] = useState(null);

    const user = atob(localStorage.getItem('user'));

    const filteredProjects = useMemo(() => {
        const type = localStorage.getItem('type') ? atob(localStorage.getItem('type')) : null;
        const uname = localStorage.getItem('uname') ? atob(localStorage.getItem('uname')) : null;
        return type === 'vendor'
            ? projects.filter((project) => 
                String(project.VendorId) === String(user) || 
                (uname && String(project.VendorId) === String(uname)) ||
                String(project.VendorName).trim().toLowerCase() === String(user).trim().toLowerCase()
              )
            : projects;
    }, [projects, user]);

    const project_pos = useMemo(() => {
        return filteredProjects.map((project) => project.project_pos).flat();
    }, [filteredProjects]);

    // Data processing
    const groupedByProjectId = project_pos.reduce((acc, item) => {
        if (!acc[item.project_id]) {
            acc[item.project_id] = [];
        }
        acc[item.project_id].push(item.PONum);
        return acc;
    }, {});

    const convertedDataProjectPOs = Object.keys(groupedByProjectId).map((project_id) => {
        const ponums = groupedByProjectId[project_id];
        return {
            project_id: project_id,
            pos: { value: ponums.join(', '), label: ponums.join(', ') },
        };
    });

    const convertedDataBAType = ba_types.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    const { data, setData } = useForm({
        idBeritaAcara: row.id,
        idProject: row.project_id || '',
        Currency: row.Currency || '',
        BAType: row.BAType || '',
        ProjectType: row.ProjectType || '',
        ProjectName: row.ProjectName || '',
        VendorName: row.VendorName || '',
        ProjectValue: row.ProjectValue || '',
        ProgressValue: row.ProgressValue || '',
        WorkProgressPercent: row.WorkProgressPercent || '',
        PICName: row.PICName || '',
        PICPosition: row.PICPosition || '',
        PICAddress: row.PICAddress || '',
        WithGuarantee: row.WithGuarantee || '',
        worksheet_bas: row.worksheet_ba || [],
        attachments: row.attachments || [],
        project_pos: row.project_pos || [],
        berita_acara: row.berita_acara || [],
        WithDeviasi: row.WithDeviasi || 0,
        KetDeviasi: row.KetDeviasi || '',
        WithRetency: row.WithRetency || '',
        PercentRetency: row.PercentRetency || '',
        is_progress_pekerjaan: row.is_progress_pekerjaan !== null && row.is_progress_pekerjaan !== undefined ? row.is_progress_pekerjaan : 1,
        summary: row.summary || null, // Summary dari BAST yang sedang di-edit
        ContractSign: row.ContractSign || 0,
        WithPotongProposional: row.WithPotongProposional || 0,
        PotongProposional: row.PotongProposional || '',
        WithPotongDiakhir: row.WithPotongDiakhir || 0,
        PotongDiakhir: row.PotongDiakhir || '',
        RealisasiSama: row.RealisasiSama || 0,
        RealisasiTidakSama: row.RealisasiTidakSama || 0,
        CustomMaxProgress: row.CustomMaxProgress || '',
        DpValue: row.DpValue || '',
        DpValidityPeriodStart: row.DpValidityPeriodStart || '',
        DpValidityPeriodEnd: row.DpValidityPeriodEnd || '',
        PotonganUangMuka: row.PotonganUangMuka || '',
        PotonganRetensi: row.PotonganRetensi || '',
        NilaiTagihan: row.NilaiTagihan || '',
        isAdjusmentActive: row.isAdjusmentActive || false,
        adjusment: row.adjusment || 0,
        adjusmentMode: row.adjusmentMode || 'plus',
    });

    const attachments = Array.isArray(data?.attachments) ? data.attachments : Object.values(data?.attachments || []);

    // Utility functions
    const docNum = (docNum) => {
        return docNum.split('/')[0];
    };

    const showDataProject = (PONum) => {
        const url = `/api/vendor/transaction-vendor/${PONum}/show-project`;
        return callAPI({
            url,
            method: 'GET',
            token: true,
        });
    };

    const handleActive = (value) => {
        setActiveSubmit(value);
    };

    const calculateRemainingValues = useCallback(() => {
        return data.project_pos?.map((projectPo) => {
            const { PONum, TotalValue } = projectPo;
            const matchingRows = data.worksheet_bas?.filter((row) => row.PONum === PONum);
            const totalInvoice = matchingRows.reduce((sum, row) => sum + parseFloat(row.Invoice || 0), 0);
            const remainingValue = Math.round(((parseFloat(projectPo.TotalValue) || 0) - totalInvoice) * 100) / 100;

            return {
                ...projectPo,
                RemainingValue: remainingValue,
            };
        });
    }, [data.project_pos, data.worksheet_bas]);

    const checkProject = async () => {
        if (!data.idProject) return;

        const res = await showDataProject(data.idProject);

        if (res.data.result?.berita_acara) {
            const total = res.data.result.berita_acara.reduce(
                (sum, ba) => sum + (parseFloat(ba.WorkProgressPercent) || 0),
                0,
            );
            setTotalBAPPPercentage(parseFloat(total.toFixed(2)));
        }

        const SumTotalValueBOQ = data.worksheet_bas?.reduce((acc, item) => acc + (parseFloat(item.Invoice) || 0), 0);
        setTotalBOQ(SumTotalValueBOQ);

        // Set worksheetBa jika worksheet_bas kosong
        if (res.data.result) {
            if (!data.worksheet_bas || data.worksheet_bas.length === 0) {
                setWorksheetBa(res.data.result.worksheet_ba || []);
            } else {
                setWorksheetBa([]);
            }

            // Load dataBast from bast_first (BAST I data with summary)
            if (res.data.result.bast_first && data.BAType === 'BAST') {
                setDataBast({
                    id: res.data.result.bast_first.id,
                    BAType: res.data.result.bast_first.BAType,
                    DocNum: res.data.result.bast_first.DocNum,
                    summary: res.data.result.bast_first.summary || null,
                });
            } else {
                setDataBast(null);
            }
        }
    };


    // Removed debounce - checkProject now called manually on button click only

    const handleCloseDialog = () => {
        setErrors({});
        setData({
            idBeritaAcara: row.id,
            idProject: row.project_id || '',
            Currency: row.Currency || '',
            BAType: row.BAType || '',
            ProjectType: row.ProjectType || '',
            ProjectName: row.ProjectName || '',
            VendorName: row.VendorName || '',
            ProjectValue: row.ProjectValue || '',
            ProgressValue: row.ProgressValue || '',
            WorkProgressPercent: row.WorkProgressPercent || '',
            PICName: row.PICName || '',
            PICPosition: row.PICPosition || '',
            PICAddress: row.PICAddress || '',
            WithGuarantee: row.WithGuarantee || '',
            worksheet_bas: row.worksheet_ba || [],
            attachments: row.attachments || [],
            project_pos: row.project_pos || [],
            berita_acara: row.berita_acara || [],
            WithDeviasi: row.WithDeviasi || 0,
            KetDeviasi: row.KetDeviasi || '',
            WithRetency: row.WithRetency || '',
            PercentRetency: row.PercentRetency || '',
            is_progress_pekerjaan: row.is_progress_pekerjaan !== null && row.is_progress_pekerjaan !== undefined ? row.is_progress_pekerjaan : 1,
            summary: row.summary || null, // Summary dari BAST yang sedang di-edit
            ContractSign: row.ContractSign || 0,
            WithPotongProposional: row.WithPotongProposional || 0,
            PotongProposional: row.PotongProposional || '',
            WithPotongDiakhir: row.WithPotongDiakhir || 0,
            PotongDiakhir: row.PotongDiakhir || '',
            RealisasiSama: row.RealisasiSama || 0,
            RealisasiTidakSama: row.RealisasiTidakSama || 0,
            CustomMaxProgress: row.CustomMaxProgress || '',
            DpValue: row.DpValue || '',
            DpValidityPeriodStart: row.DpValidityPeriodStart || '',
            DpValidityPeriodEnd: row.DpValidityPeriodEnd || '',
            PotonganUangMuka: row.PotonganUangMuka || '',
            PotonganRetensi: row.PotonganRetensi || '',
            NilaiTagihan: row.NilaiTagihan || '',
            isAdjusmentActive: row.isAdjusmentActive || false,
            adjusment: row.adjusment || 0,
            adjusmentMode: row.adjusmentMode || 'plus',
        });
    };

    const handleCheckboxChangeWithDeviasi = (checked) => {
        setIsWithDeviasi(checked);
        setData((prev) => ({ ...prev, WithDeviasi: checked ? 1 : 0 }));
        if (!checked) {
            setData((prev) => ({ ...prev, KetDeviasi: '' }));
        }
    };

    const handleChange = (e) => {
        const value = e.target.value;
        if (value.length <= 400) {
            setData('KetDeviasi', value);
        }
    };

    const handleDelete = async (nameType, id) => {
        try {
            const url = `/api/vendor/transaction-vendor/delete-file/${id}`;
            const res = await callAPI({
                url,
                method: 'DELETE',
                token: true,
            });

            if (res.data.meta.code === 200) {
                const updatedAttachments = attachments.filter((item) => item.NameType !== nameType);
                setData('attachments', updatedAttachments);

                setDeletedTypes((prev) => {
                    const newSet = new Set(prev);
                    newSet.add(nameType);
                    return newSet;
                });
            }
        } catch (error) {
            console.error('Error deleting file:', error);
        }
    };

    // Effects
    useEffect(() => {
        if (Array.isArray(data.project_pos) && Array.isArray(data.worksheet_bas)) {
            const updatedProjectPos = calculateRemainingValues();

            if (JSON.stringify(data.project_pos) !== JSON.stringify(updatedProjectPos)) {
                setData((prevData) => ({
                    ...prevData,
                    project_pos: updatedProjectPos,
                }));
            }
        }
    }, [calculateRemainingValues, setData, data.project_pos, data.worksheet_bas]);

    useEffect(() => {
        if (data.WorkProgressPercent !== undefined && totalBAPPPercentage !== undefined) {
            const sum = parseFloat(data.WorkProgressPercent || 0) + parseFloat(totalBAPPPercentage || 0);
            const roundedSum = parseFloat(sum.toFixed(2));
            setSumPercentage(roundedSum);
        } else {
            setSumPercentage(0);
        }
    }, [data.WorkProgressPercent, totalBAPPPercentage]);

    return (
        <>
            <Button
                as={Link}
                onPress={() => {
                    // Call checkProject when detail modal opens
                    checkProject();
                    onOpen();
                }}
                size="sm"
                variant="link"
            >
                <span className="text-[13px] text-blue-500 underline cursor-pointer">{row.DocNum.toUpperCase()}</span>
            </Button>

            <CustomModal
                placement="center"
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                size="full"
                scrollBehavior="inside"
                backdrop="blur"
                isDismissable={false}
                isKeyboardDismissDisabled={false}
                hideCloseButton
                onClose={onOpenChange}
                title="Detail Transaction"
                aria-labelledby="edit-modal-title"
            >
                <div className="space-y-6">
                    {/* Basic Information */}
                    <div className="grid lg:grid-cols-2 gap-4">
                        <Autocomplete
                            isReadOnly
                            label="PO Number"
                            labelPlacement="outside"
                            placeholder="Select PO"
                            isDisabled={isLoading}
                            selectedKey={data?.idProject ? String(data.idProject) : undefined}
                            aria-label="Select PO Number"
                            size="md"
                            className="flex-grow"
                        >
                            {convertedDataProjectPOs.map((item) => (
                                <AutocompleteItem key={item.project_id} value={item.project_id}>
                                    {item.pos.label}
                                </AutocompleteItem>
                            ))}
                        </Autocomplete>

                        <Autocomplete
                            isReadOnly
                            label="BA Type"
                            placeholder="Select BA Type"
                            labelPlacement="outside"
                            aria-label="Select BA Type"
                            size="md"
                            selectedKey={`${data?.BAType}`}
                        >
                            {convertedDataBAType.map((item) => (
                                <AutocompleteItem key={item.value}>{item.label}</AutocompleteItem>
                            ))}
                        </Autocomplete>

                        <Input
                            size="md"
                            isReadOnly
                            value={data?.ProjectName}
                            label="Transaction Name"
                            labelPlacement="outside"
                            placeholder="Enter Transaction Name"
                        />

                        <Input
                            size="md"
                            isReadOnly
                            value={data?.VendorName}
                            label="Vendor Name"
                            labelPlacement="outside"
                            placeholder="Enter Vendor Name"
                        />

                        <Input
                            size="md"
                            isReadOnly
                            value={formatCurrency(data?.ProjectValue, data?.Currency)}
                            label="Transaction Value"
                            labelPlacement="outside"
                            placeholder="Enter Transaction Value"
                        />

                        <Input
                            size="md"
                            isReadOnly
                            value={formatCurrency(data?.ProgressValue, data?.Currency)}
                            label="Progress Value"
                            labelPlacement="outside"
                            placeholder="Enter Progress Value"
                        />

                        <Input
                            size="md"
                            isReadOnly
                            value={data?.WorkProgressPercent}
                            label="Progress Work"
                            labelPlacement="outside"
                            placeholder="Enter Progress Work"
                        />
                    </div>

                    {/* PO Details Table */}
                    <div className="flex items-center space-x-2">
                        <div className="grid lg:grid-cols-2 gap-4 w-full">
                            <div className="grid flex-1 gap-2">
                                <Button
                                    size="md"
                                    as={Link}
                                    variant="light"
                                    className="items-start justify-start p-0"
                                    onClick={() => setIsTableVisible(!isTableVisible)}
                                >
                                    * Click for detailed information on the value of each PO
                                </Button>

                                {isTableVisible && (
                                    <div className="flex items-center gap-4">
                                        <table className="border-collapse">
                                            <thead>
                                                <tr>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        No
                                                    </th>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        PO Number
                                                    </th>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        Value
                                                    </th>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        Remaining Value
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {data?.project_pos?.map((row, index) => (
                                                    <tr key={index}>
                                                        <td className="border border-gray-300 text-md p-2">
                                                            {index + 1}
                                                        </td>
                                                        <td className="border border-gray-300 text-md p-2">
                                                            {row.PONum}
                                                        </td>
                                                        <td className="border border-gray-300 text-md p-2">
                                                            {formatCurrency(row.TotalValue, data.Currency)}
                                                        </td>
                                                        <td className="border border-gray-300 text-md p-2 bg-gray-100">
                                                            {formatCurrency(row.RemainingValue, data.Currency)}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* PIC Information */}
                    <div className="space-y-2">
                        <h3 className="text-lg font-semibold">PIC Information</h3>
                        <div className="grid lg:grid-cols-2 gap-4">
                            <Input
                                isReadOnly
                                size="md"
                                labelPlacement="outside"
                                label="PIC Name"
                                placeholder="Enter PIC name"
                                value={data.PICName}
                                onChange={(e) => setData('PICName', e.target.value)}
                                required
                            />
                            <Input
                                isReadOnly
                                size="md"
                                labelPlacement="outside"
                                label="PIC Position"
                                placeholder="Enter PIC position"
                                value={data.PICPosition}
                                onChange={(e) => setData('PICPosition', e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid lg:grid-cols-2 gap-4">
                            <Textarea
                                isReadOnly
                                size="md"
                                labelPlacement="outside"
                                label="PIC Address"
                                placeholder="Enter PIC address"
                                value={data.PICAddress}
                                onChange={(e) => setData('PICAddress', e.target.value)}
                                minRows={3}
                                maxRows={3}
                                required
                            />
                        </div>
                    </div>
                </div>

                <Divider className="my-4" />

                {/* BoQ Section */}
                <div className="w-full">
                    <h1 className="font-bold mb-2">
                        BoQ <span className="text-red-500">*</span>
                    </h1>
                    <DynamicTable
                        closeModal={() => setIsModalOpen(false)}
                        setData={setData}
                        isActiveSubmit={isActiveSubmit}
                        data={data}
                        worksheetBa={
                            data.worksheet_bas && data.worksheet_bas.length > 0 ? data.worksheet_bas : worksheetBa
                        }
                        dataBast={dataBast}
                        currentSummary={row.summary}
                        handleCloseDialog={handleCloseDialog}
                        setActiveSubmit={setActiveSubmit}
                    />
                </div>

                {/* Progress Percentage Check for BAST */}
                {data.BAType === 'BAST' && (
                    <div className="flex items-center space-x-2">
                        <div className="grid lg:grid-cols-2 gap-4 w-full">
                            <div className="grid flex-1 gap-2">
                                <h1 className="font-bold">Check Progress Percentage BAST</h1>
                                <div className="flex items-center gap-4">
                                    <table className="border-collapse">
                                        <thead>
                                            <tr>
                                                <th className="text-md p-2"></th>
                                                <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                    %
                                                </th>
                                                <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                    Value
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                    Total All BAPP
                                                </th>
                                                <td className="border border-gray-300 text-md p-2">
                                                    {totalBAPPPercentage}
                                                </td>
                                                <td className="border border-gray-300 text-md p-2">
                                                    {formatCurrency(
                                                        (totalBAPPPercentage * totalBOQ) / 100,
                                                        data.Currency,
                                                    )}
                                                </td>
                                            </tr>
                                            <tr>
                                                <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                    Progress Work
                                                </th>
                                                <td className="border border-gray-300 text-md p-2">
                                                    {data.WorkProgressPercent}
                                                </td>
                                                <td className="border border-gray-300 text-md p-2">
                                                    {formatCurrency(
                                                        (data.WorkProgressPercent * totalBOQ) / 100,
                                                        data.Currency,
                                                    )}
                                                </td>
                                            </tr>
                                            <tr>
                                                <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                    Retency
                                                </th>
                                                <td className="border border-gray-300 text-md p-2">{percentRetency}</td>
                                                <td className="border border-gray-300 text-md p-2">
                                                    {formatCurrency(
                                                        (percentRetency * data.ProjectValue) / 100,
                                                        data.Currency,
                                                    )}
                                                </td>
                                            </tr>
                                            <tr>
                                                <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                    Total Progress
                                                </th>
                                                <td className="border border-gray-300 text-md p-2">
                                                    <span
                                                        className={cn(
                                                            'text-md',
                                                            sumPercentage !== 100 && 'text-red-500',
                                                            sumPercentage === 100 && 'text-green-500',
                                                        )}
                                                    >
                                                        {sumPercentage}
                                                    </span>
                                                </td>
                                                <td className="border border-gray-300 text-md p-2">
                                                    {formatCurrency(
                                                        (totalBAPPPercentage * totalBOQ) / 100 +
                                                        (data.WorkProgressPercent * totalBOQ) / 100,
                                                        data.Currency,
                                                    )}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                )}

                {/* Deviation Section */}
                {(sumPercentage < 100 || sumPercentage > 100) && data.BAType === 'BAST' && (
                    <div className="flex items-center space-x-2">
                        <div className="grid lg:grid-cols-2 gap-2 w-full">
                            <div className="grid flex-1 gap-2">
                                <div className="flex items-center space-x-2">
                                    <Checkbox
                                        isReadOnly
                                        isSelected={isWithDeviasi}
                                        onValueChange={handleCheckboxChangeWithDeviasi}
                                        size="md"
                                        color="primary"
                                    >
                                        With Deviasi
                                    </Checkbox>
                                </div>
                            </div>
                        </div>
                    </div>
                )}

                {isWithDeviasi && (
                    <div className="flex items-center space-x-2">
                        <div className="grid lg:grid-cols-1 gap-4 w-full">
                            <div className="grid flex-1 gap-2">
                                <Textarea
                                    isReadOnly
                                    label={t('deviationNotes')}
                                    labelPlacement="outside"
                                    maxLength="400"
                                    value={data.KetDeviasi}
                                    className="mt-1 block w-full h-[140px]"
                                    isFocused={true}
                                    size="md"
                                    onChange={handleChange}
                                />
                                <div className="flex justify-between text-[12px] text-gray-500 mt-1">
                                    <span>{data.KetDeviasi?.length ?? 0}/400</span>
                                    {data.KetDeviasi?.length === 400 && (
                                        <span className="text-red-500">Maximum limit reached</span>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                )}

                {/* Attachments Section */}
                <div className="flex flex-col gap-4">
                    <h1 className="font-bold">List Attachment</h1>
                    <div className="lg:w-1/2">
                        <table className="border-collapse">
                            <thead>
                                <tr className="bg-blue-900" role="row">
                                    <th className="border p-2 text-left text-md text-white">No</th>
                                    <th className="border p-2 text-left text-md text-white">Name Document</th>
                                    <th className="border p-2 text-left text-md text-white">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                {attachments?.map((item, index) => (
                                    <tr key={item.id || index} className="hover:bg-gray-50">
                                        <td className="border p-2 text-md text-center">{index + 1}</td>
                                        <td className="border p-2 text-md">
                                            <SharePointFileViewer idAttch={item.id} fileName={item.AttchName} />
                                        </td>
                                        <td className="border p-2 text-md">
                                            <Button
                                                isIconOnly
                                                variant="light"
                                                onClick={() => handleDelete(item.NameType, item.id)}
                                            >
                                                <X className="h-4 w-4 text-red-500" />
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
                <div className="flex flex-col gap-4">
                    <div className="flex flex-row justify-start items-center gap-2">
                        <h1 className="font-bold">Approval</h1>
                        <Button
                            variant="link"
                            onClick={() => setApprovalHistory((prev) => !prev)}
                            className="p-0 text-[11px] text-gray-500"
                        >
                            (Approval History)
                        </Button>
                    </div>
                    {approvalHistory && (
                        <div className="lg:w-full">
                            <table className="border-collapse">
                                <thead>
                                    <tr className="bg-blue-900">
                                        <th className="border p-2 text-left text-sm text-white">No</th>
                                        <th className="border p-2 text-left text-sm text-white">Name</th>
                                        <th className="border p-2 text-left text-sm text-white">Approval Level</th>
                                        <th className="border p-2 text-left text-sm text-white">Action Date</th>
                                        <th className="border p-2 text-left text-sm text-white">Status</th>
                                        <th className="border p-2 text-left text-sm text-white">Comment</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {row.ba_apps?.history_ba_app_wfs?.map((item, index) => (
                                        <tr key={item.id || index}>
                                            <td className="border p-2 text-[13px] text-center">{index + 1}</td>
                                            <td className="border p-2 text-[13px]">{item.ApproverName || item.Approver || '-'}</td>
                                            <td className="border p-2 text-[13px]">
                                                {(() => {
                                                    switch (item.ApprovalLevel) {
                                                        case 'Checker':
                                                            return 'Reviewer';
                                                        case 'Depthead':
                                                            return 'Department Head';
                                                        case 'Divhead':
                                                            return 'Division Head';
                                                        case 'Director':
                                                            return 'Director';
                                                        default:
                                                            return item.ApprovalLevel || '-';
                                                    }
                                                })()}
                                            </td>
                                            <td className="border p-2 text-[13px]">{item.ActionDate}</td>
                                            <td className="border p-2 text-[13px]">
                                                {(() => {
                                                    switch (item.Action) {
                                                        case 'APP':
                                                            return 'Approved';
                                                        case 'REJ':
                                                            return 'Rejected';
                                                        case 'ONP':
                                                            return 'OnProgress';
                                                        default:
                                                            return 'Waiting';
                                                    }
                                                })()}{' '}
                                            </td>
                                            <td className="border p-2 text-[13px]">{item.Comment}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <div className="lg:w-full">
                        <table className="border-collapse">
                            <thead>
                                <tr className="bg-blue-900">
                                    <th className="border p-2 text-left text-sm text-white">No</th>
                                    <th className="border p-2 text-left text-sm text-white">Name</th>
                                    <th className="border p-2 text-left text-sm text-white">Approval Level</th>
                                    <th className="border p-2 text-left text-sm text-white">Action Date</th>
                                    <th className="border p-2 text-left text-sm text-white">Status</th>
                                    <th className="border p-2 text-left text-sm text-white">Comment</th>
                                </tr>
                            </thead>
                            <tbody>
                                {row.ba_apps?.ba_app_wfs?.map((item, index) => (
                                    <tr key={item.id || index}>
                                        <td className="border p-2 text-[13px] text-center">{index + 1}</td>
                                        <td className="border p-2 text-[13px]">{item.ApproverName || item.Approver || '-'}</td>
                                        <td className="border p-2 text-[13px]">
                                            {(() => {
                                                switch (item.ApprovalLevel) {
                                                    case 'Checker':
                                                        return 'Reviewer';
                                                    case 'Depthead':
                                                        return 'Department Head';
                                                    case 'Divhead':
                                                        return 'Division Head';
                                                    case 'Director':
                                                        return 'Director';
                                                    default:
                                                        return item.ApprovalLevel || '-';
                                                }
                                            })()}
                                        </td>
                                        <td className="border p-2 text-[13px]">{item.ActionDate}</td>
                                        <td className="border p-2 text-[13px]">
                                            {(() => {
                                                switch (item.Action) {
                                                    case 'APP':
                                                        return 'Approved';
                                                    case 'REJ':
                                                        return 'Rejected';
                                                    case 'ONP':
                                                        return 'OnProgress';
                                                    default:
                                                        return 'Waiting';
                                                }
                                            })()}{' '}
                                        </td>
                                        <td className="border p-2 text-[13px]">{item.Comment}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </CustomModal>
        </>
    );
}
