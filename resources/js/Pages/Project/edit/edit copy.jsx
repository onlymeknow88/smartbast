import {
    Autocomplete,
    AutocompleteItem,
    Button,
    Checkbox,
    Divider,
    Input,
    Radio,
    RadioGroup,
    useDisclosure,
} from '@heroui/react';
import { formatCurrency, formatDateTime } from '@/lib/utils';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useEffect, useRef, useState } from 'react';

import { CalendarDate } from '@internationalized/date';
import CustomDatePicker from '@/Components/CustomDatePicker';
import CustomModal from '@/Components/CustomModal';
import DatePickerWithRange from '@/Components/DatePickerWithRange';
import DynamicTable from './DynamicTable';
import DynamicTablePO from './DynamicTablePO';
import { IconPencil } from '@tabler/icons-react';
import callAPI from '../../../config/callAPI';
import { toast } from 'sonner';
import { useForm } from '@inertiajs/react';

const toCalendarDate = (isoString) => {
    if (!isoString) return null;
    const date = new Date(isoString);
    const year = date.getFullYear();
    const month = date.getMonth() + 1;
    const day = date.getDate();
    return new CalendarDate(year, month, day);
};

export default function Edit({
    row,
    refreshData,
    vendors,
    project_types,
    units,
    dept_groups,
    currencys,
    companies,
    handleReload,
}) {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [isDraftLoading, setIsDraftLoading] = useState(false);
    const [isSubmitLoading, setIsSubmitLoading] = useState(false);

    // Refs to get latest data from child components
    const dynamicTablePORef = useRef(null);
    const dynamicTableRef = useRef(null);

    const [isWithRetency, setIsWithRetency] = useState(row?.WithRetency);
    const [isWithGuarantee, setIsWithGuarantee] = useState(row?.WithGuarantee);
    const [isContractSign, setIsContractSign] = useState(row?.ContractSign);

    const [isWithPotongDiakhir, setIsWithPotongDiakhir] = useState(row?.WithPotongDiakhir);
    const [isWithPotongProposional, setIsWithPotongProposional] = useState(row?.WithPotongProposional);
    const [isRealisasiSama, setIsRealisasiSama] = useState(row?.RealisasiSama);
    const [isRealisasiTidakSama, setIsRealisasiTidakSama] = useState(row?.RealisasiTidakSama);

    const convertedDataVendor = vendors.map((item) => ({
        value: item.VendorNo,
        label: item.VendorName,
    }));

    const [rateValueKurs, setRateValueKurs] = useState(0);
    const { data, setData } = useForm({
        id: row?.id,
        EmailPIC: row?.EmailPIC || '',
        Company: row?.Company || '',
        PRNum: row?.PRNum || '',
        DeptId: row?.DeptId || '',
        ProjectName: row?.ProjectName || '',
        Abbreviation: row?.Abbreviation || '',
        ProjectValue: row?.ProjectValue || 0,
        VendorId: row?.VendorId || '',
        ProjectType: row?.ProjectType || '',
        CostComponent: row?.CostComponent || '',
        Group: row?.Group || '',
        Unit: row?.Unit || '',
        UnitPriceRP: row?.UnitPriceRP || 0,
        Target: row?.Target || 0,
        DpValue: row?.DpValue || 0,
        Currency: row?.Currency || 'IDR',
        WithRetency: row?.WithRetency || 0,
        WithGuarantee: row?.WithGuarantee || 0,
        PercentRetency: row?.PercentRetency || 0,
        DpValidityPeriodStart: row?.DpValidityPeriodStart || '',
        DpValidityPeriodEnd: row?.DpValidityPeriodEnd || '',
        ExecutionTimeStart: row?.ExecutionTimeStart || '',
        ExecutionTimeEnd: row?.ExecutionTimeEnd || '',
        ValidityPeriodGuaranteeStart: row?.ValidityPeriodGuaranteeStart || '',
        ValidityPeriodGuaranteeEnd: row?.ValidityPeriodGuaranteeEnd || '',
        worksheet_projects: row?.worksheet_projects || [],
        project_pos: row?.project_pos || [],
        ContractSign: row?.ContractSign || 0,
        ContractDateSign: row?.ContractDateSign || '',
        ContractName: row?.ContractName || '',
        WithPotongDiakhir: row?.WithPotongDiakhir || 0,
        PotongDiakhir: row?.PotongDiakhir || 0,
        WithPotongProposional: row?.WithPotongProposional || 0,
        PotongProposional: row?.PotongProposional || 0,
        RealisasiSama: row?.RealisasiSama || 0,
        RealisasiTidakSama: row?.RealisasiTidakSama || 0,
        CustomMaxProgress: row?.CustomMaxProgress || '',
        ContractValue: row?.ContractValue || '',
    });

    const [potonganRetencyType, setPotonganRetencyType] = useState(
        row?.WithPotongDiakhir ? 'diakhir' : row?.WithPotongProposional ? 'proposional' : '',
    );

    useEffect(() => {
        setIsWithPotongDiakhir(!!row?.WithPotongDiakhir);
        setIsWithPotongProposional(!!row?.WithPotongProposional);
        setPotonganRetencyType(row?.WithPotongDiakhir ? 'diakhir' : row?.WithPotongProposional ? 'proposional' : '');
        // eslint-disable-next-line
    }, [row]);

    // Reset form data ONLY when project ID changes (different project opened)
    // NOT when modal opens/closes or during editing session
    // useEffect(() => {
    //     if (row?.id) {
    //         console.log('🔄 Resetting form data for project ID:', row.id);
    //         console.log('📊 Row data:', row);
    //         setData({
    //             id: row?.id,
    //             EmailPIC: row?.EmailPIC || '',
    //             Company: row?.Company || '',
    //             PRNum: row?.PRNum || '',
    //             DeptId: row?.DeptId || '',
    //             ProjectName: row?.ProjectName || '',
    //             Abbreviation: row?.Abbreviation || '',
    //             ProjectValue: row?.ProjectValue || 0,
    //             VendorId: row?.VendorId || '',
    //             ProjectType: row?.ProjectType || '',
    //             CostComponent: row?.CostComponent || '',
    //             Group: row?.Group || '',
    //             Unit: row?.Unit || '',
    //             UnitPriceRP: row?.UnitPriceRP || 0,
    //             Target: row?.Target || 0,
    //             DpValue: row?.DpValue || 0,
    //             Currency: row?.Currency || 'IDR',
    //             WithRetency: row?.WithRetency || 0,
    //             WithGuarantee: row?.WithGuarantee || 0,
    //             PercentRetency: row?.PercentRetency || 0,
    //             DpValidityPeriodStart: row?.DpValidityPeriodStart || '',
    //             DpValidityPeriodEnd: row?.DpValidityPeriodEnd || '',
    //             ExecutionTimeStart: row?.ExecutionTimeStart || '',
    //             ExecutionTimeEnd: row?.ExecutionTimeEnd || '',
    //             ValidityPeriodGuaranteeStart: row?.ValidityPeriodGuaranteeStart || '',
    //             ValidityPeriodGuaranteeEnd: row?.ValidityPeriodGuaranteeEnd || '',
    //             worksheet_projects: row?.worksheet_projects || [],
    //             project_pos: row?.project_pos || [],
    //             ContractSign: row?.ContractSign || 0,
    //             ContractDateSign: row?.ContractDateSign || '',
    //             ContractName: row?.ContractName || '',
    //             WithPotongDiakhir: row?.WithPotongDiakhir || 0,
    //             PotongDiakhir: row?.PotongDiakhir || 0,
    //             WithPotongProposional: row?.WithPotongProposional || 0,
    //             PotongProposional: row?.PotongProposional || 0,
    //             RealisasiSama: row?.RealisasiSama || 0,
    //             RealisasiTidakSama: row?.RealisasiTidakSama || 0,
    //             CustomMaxProgress: row?.CustomMaxProgress || '',
    //             ContractValue: row?.ContractValue || '',
    //         });
    //     }
    // }, [row?.id]);

    const [errors, setErrors] = useState({});
    const [exchangeRate, setExchangeRate] = useState(null);

    const handleCloseDialog = () => {
        setErrors({});
        // Don't reset data when closing, let refreshData handle it
        // This prevents losing delete operations before refresh completes
        onOpenChange(false);
    };

    const handleDpValidityPeriodChange = (selectedDate) => {
        if (selectedDate?.start && selectedDate?.end) {
            const formatToYYYYMMDD = (date) => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            setData({
                ...data,
                DpValidityPeriodStart: formatToYYYYMMDD(selectedDate.start),
                DpValidityPeriodEnd: formatToYYYYMMDD(selectedDate.end),
            });
        }
    };

    const handleExecutionTimeChange = (selectedDate) => {
        if (selectedDate?.start && selectedDate?.end) {
            const formatToYYYYMMDD = (date) => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            setData({
                ...data,
                ExecutionTimeStart: formatToYYYYMMDD(selectedDate.start),
                ExecutionTimeEnd: formatToYYYYMMDD(selectedDate.end),
            });
        }
    };

    const handleValidityPeriodGuaranteeChange = (selectedDate) => {
        if (selectedDate?.start && selectedDate?.end) {
            const formatToYYYYMMDD = (date) => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            setData({
                ...data,
                ValidityPeriodGuaranteeStart: formatToYYYYMMDD(selectedDate.start),
                ValidityPeriodGuaranteeEnd: formatToYYYYMMDD(selectedDate.end),
            });
        }
    };

    const handleDateChangeContractDatesign = (date) => {
        setData((prevData) => ({
            ...prevData,
            ContractDateSign: formatDateTime(date),
        }));
    };

    function updateData(dataToUpdate = data) {
        const url = '/api/demo/transaction/' + row?.id;

        return callAPI({
            url,
            method: 'POST',
            token: true,
            data: dataToUpdate,
        });
    }

    // console.log(data,'  data di edit')

    const handleSubmit = async (type) => {
        // Validasi worksheet_projects dan project_pos
        // if (!data.worksheet_projects || data.worksheet_projects.length === 0) {
        //     showErrorToast('Worksheet projects tidak boleh kosong!');
        //     return;
        // }

        // if (!data.project_pos || data.project_pos.length === 0) {
        //     showErrorToast('Project PO tidak boleh kosong!');
        //     return;
        // }

        // Validasi ContractValue
        // if (!data.ContractValue || data.ContractValue <= 0) {
        //     showErrorToast('Contract Value harus diisi dan lebih besar dari 0!');
        //     return;
        // }

        // Set the appropriate loading state based on type
        if (type === 'draft') {
            setIsDraftLoading(true);
        } else {
            setIsSubmitLoading(true);
        }

        try {
            console.log('🔍 BEFORE getting latest data from children:');
            console.log('  - data.project_pos (stale?):', data.project_pos);
            console.log('  - data.project_pos IDs:', data.project_pos?.map(p => p.id));

            // Get LATEST data directly from child components to avoid stale data from async setData
            const latestProjectPos = dynamicTablePORef.current?.getCurrentRows() || data.project_pos || [];
            const latestWorksheetProjects = dynamicTableRef.current?.getCurrentRows() || data.worksheet_projects || [];

            console.log('✅ AFTER getting latest data from children:');
            console.log('  - latestProjectPos:', latestProjectPos);
            console.log('  - latestProjectPos IDs:', latestProjectPos.map(p => p.id));
            console.log('  - latestProjectPos count:', latestProjectPos.length);

            // Set stsDraft based on the type - use 1/0 instead of true/false for better PHP compatibility
            const updatedData = {
                ...data,
                project_pos: latestProjectPos,
                worksheet_projects: latestWorksheetProjects,
                stsDraft: type === 'draft' ? 1 : 0,
            };

            console.log('📤 FINAL data being sent to server:');
            console.log('  - Type:', type);
            console.log('  - stsDraft:', updatedData.stsDraft);
            console.log('  - project_pos count:', updatedData.project_pos?.length);
            console.log('  - project_pos IDs:', updatedData.project_pos?.map(p => p.id));
            console.log('  - Full project_pos data:', JSON.stringify(updatedData.project_pos, null, 2));

            const res = await updateData(updatedData);

            if (res.error) {
                setErrors(res.data);
                toast.error('Failed Submit Check Form Input');
            } else {
                if (res.data.meta.code === 200) {
                    setTimeout(() => {
                        onOpenChange(false);
                        showSuccessToast(res.data.meta.message);

                        if (refreshData) {
                            refreshData();
                            handleReload();
                        }
                    }, 1000);
                } else {
                    // Handle other response codes
                    toast.error('Unexpected response from server');
                }
            }
        } catch (error) {
            // Handle any unexpected errors
            console.error('Error in handleSubmit:', error);
            toast.error('An unexpected error occurred');
        } finally {
            // Reset the appropriate loading state
            setTimeout(() => {
                if (type === 'draft') {
                    setIsDraftLoading(false);
                } else {
                    setIsSubmitLoading(false);
                }
            }, 1000); // Match the setTimeout delay above for smooth UX
        }
    };

    const handleCheckboxChange = (checked) => {
        setIsWithRetency(checked);
        setData((prevData) => ({ ...prevData, WithRetency: checked ? 1 : 0 }));
        if (!checked) {
            setIsRealisasiSama(false);
            setIsRealisasiTidakSama(false);
            setData((prevData) => ({
                ...prevData,
                PercentRetency: '',
                WithRetency: 0,
                RealisasiSama: 0,
                RealisasiTidakSama: 0,
                CustomMaxProgress: '',
            }));
            setErrors((prevErrors) => ({
                ...prevErrors,
                PercentRetency: null,
                CustomMaxProgress: null,
            }));
        }
    };

    const handleCheckboxChangeGuarantee = (checked) => {
        setIsWithGuarantee(checked);
        setData((prevData) => ({
            ...prevData,
            WithGuarantee: checked ? 1 : 0,
        }));
        if (!checked) {
            setData((prevData) => ({
                ...prevData,
                WithGuarantee: 0,
            }));
        }
    };

    const handleCheckboxChangeContractSign = (checked) => {
        setIsContractSign(checked);
        setData((prevData) => ({ ...prevData, ContractSign: checked ? 1 : 0 }));
        if (!checked) {
            setData((prevData) => ({
                ...prevData,
                ContractSign: 0,
            }));
        }
    };

    const handleVendorEmailPIC = (value) => {
        const selectedVendor = vendors.find((vendor) => vendor.VendorNo === value);

        setData((prevData) => ({
            ...prevData,
            VendorId: value,
            EmailPIC: selectedVendor?.EmailPIC === null ? '' : selectedVendor?.EmailPIC || '',
        }));
    };

    return (
        <>
            <Button isIconOnly size="sm" variant="flat" color="primary" onPress={onOpen} aria-label="Edit transaction">
                <IconPencil className="size-4" />
            </Button>

            <CustomModal
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                size="full"
                scrollBehavior="inside"
                backdrop="blur"
                isDismissable={false}
                isKeyboardDismissDisabled={false}
                hideCloseButton
                onClose={handleCloseDialog}
                title="Add Transaction"
                aria-labelledby="edit-modal-title"
                footerContent={
                    <>
                        <Button
                            color="default"
                            variant="light"
                            onPress={handleCloseDialog}
                            aria-label="Cancel transaction creation"
                        >
                            Cancel
                        </Button>
                        <Button
                            color="default"
                            onPress={() => handleSubmit('draft')}
                            isLoading={isDraftLoading}
                            aria-label="Save transaction as draft"
                            disabled={isDraftLoading}
                        >
                            Save As Draft
                        </Button>
                        <Button
                            color="primary"
                            onPress={() => handleSubmit('submit')}
                            isLoading={isSubmitLoading}
                            aria-label="Submit transaction"
                            disabled={isSubmitLoading}
                        >
                            Submit
                        </Button>
                    </>
                }
            >
                <div className="flex flex-col gap-4 p-2">
                    <div className="grid lg:grid-cols-2 gap-4 w-full">
                        <Input
                            isRequired
                            size="md"
                            labelPlacement="outside"
                            label="Transaction Name"
                            placeholder="Enter transaction name"
                            value={data.ProjectName}
                            onChange={(e) => setData('ProjectName', e.target.value)}
                            isInvalid={!!errors.ProjectName}
                            errorMessage={errors.ProjectName}
                            aria-label="Transaction name input"
                        />

                        <Autocomplete
                            labelPlacement="outside"
                            label="Department"
                            size="md"
                            placeholder="Select department"
                            selectedKey={data.DeptId}
                            onSelectionChange={(value) => setData('DeptId', value)}
                            aria-label="Department selection"
                        >
                            {dept_groups.map((item) => (
                                <AutocompleteItem key={item.value} value={item.value}>
                                    {item.label}
                                </AutocompleteItem>
                            ))}
                        </Autocomplete>

                        {/* <Select
                                            labelPlacement="outside"
                                            size="md"
                                            label="Department"
                                            placeholder="Select department"
                                            selectedKeys={
                                                data.DeptId ? [data.DeptId] : []
                                            }
                                            onSelectionChange={(keys) => {
                                                const value =
                                                    Array.from(keys)[0];
                                                setData("DeptId", value);
                                            }}
                                            aria-label="Department selection"
                                        >
                                            {dept_groups.map((dept) => (
                                                <SelectItem
                                                    key={dept.value}
                                                    value={dept.value}
                                                >
                                                    {dept.label}
                                                </SelectItem>
                                            ))}
                                        </Select> */}
                    </div>

                    <div className="grid lg:grid-cols-3 gap-4 w-full">
                        <Autocomplete
                            labelPlacement="outside"
                            label="Currency"
                            isRequired
                            size="md"
                            placeholder="Select currency"
                            selectedKey={data.Currency}
                            onSelectionChange={(value) => setData('Currency', value)}
                            aria-label="Currency selection"
                        >
                            {currencys.map((item) => (
                                <AutocompleteItem key={item.value} value={item.value}>
                                    {item.label}
                                </AutocompleteItem>
                            ))}
                        </Autocomplete>
                        {/* <Select
                                            labelPlacement="outside"
                                            size="md"
                                            label="Currency"
                                            placeholder="Select currency"
                                            selectedKeys={
                                                data.Currency
                                                    ? [data.Currency]
                                                    : []
                                            }
                                            onSelectionChange={(keys) => {
                                                const value =
                                                    Array.from(keys)[0];
                                                handleCurrencyChange(value);
                                            }}
                                            isRequired
                                            aria-label="Currency selection"
                                        >
                                            {currencys.map((currency) => (
                                                <SelectItem
                                                    key={currency.value}
                                                    value={currency.value}
                                                >
                                                    {currency.label}
                                                </SelectItem>
                                            ))}
                                        </Select> */}

<div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Contract Value
                            </label>
                            <Input
                                size="md"
                                placeholder="Contract value"
                                value={formatCurrency(data.ContractValue || 0, data?.Currency)}
                                isInvalid={!!errors.ContractValue}
                                errorMessage={errors.ContractValue}
                                aria-label="Contract value (read-only)"
                                aria-describedby={errors.ContractValue ? 'contract-value-error' : undefined}
                                onChange={(e) => {
                                    const numericValue = parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                    const maxValue = 999999999999;
                                    if (numericValue > maxValue) {
                                        showErrorToast('Warning: The value cannot exceed 999,999,999,999.');
                                        return;
                                    }
                                    setData('ContractValue', numericValue);
                                }}
                            />
                        </div>
                        <Input
                            size="md"
                            labelPlacement="outside"
                            label="Transaction Value"
                            value={formatCurrency(data.ProjectValue || 0, data.Currency)}
                            isDisabled
                            aria-label="Transaction value display"
                        />
                    </div>

                    <div className="grid lg:grid-cols-2 gap-4 w-full">
                        <Input
                            size="md"
                            labelPlacement="outside"
                            label="DP Value"
                            placeholder="Enter DP value"
                            value={formatCurrency(data.DpValue || 0, data.Currency)}
                            onChange={(e) => {
                                const numericValue = parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                const maxValue = 999999999999;

                                if (numericValue > maxValue) {
                                    showErrorToast('Warning: The value cannot exceed 999,999,999,999.');
                                    return;
                                }
                                setData('DpValue', numericValue);
                            }}
                            aria-label="DP value input"
                        />

                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">Contract Period</label>
                            {/* <DateRangePicker
                                                value={{
                                                    start: data.ExecutionTimeStart
                                                        ? new Date(
                                                              data.ExecutionTimeStart,
                                                          )
                                                        : null,
                                                    end: data.ExecutionTimeEnd
                                                        ? new Date(
                                                              data.ExecutionTimeEnd,
                                                          )
                                                        : null,
                                                }}
                                                onChange={
                                                    handleExecutionTimeChange
                                                }
                                                aria-label="Contract period date range picker"
                                            /> */}
                            <DatePickerWithRange
                                start={data?.ExecutionTimeStart || null}
                                end={data?.ExecutionTimeEnd || null}
                                setData={setData}
                                name="ContractPeriod"
                                disabledStart={data?.ExecutionTimeStart}
                                disabledEnd={data?.ExecutionTimeEnd}
                                onChange={handleExecutionTimeChange}
                                arialabel="Contract period date range"
                            />
                        </div>
                    </div>

                    <div className="grid lg:grid-cols-2 gap-4 w-full">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">Masa Berlaku Jaminan Uang Muka</label>
                            <DatePickerWithRange
                                start={data?.DpValidityPeriodStart || null}
                                end={data?.DpValidityPeriodEnd || null}
                                setData={setData}
                                disabledStart={data?.ExecutionTimeStart}
                                disabledEnd={data?.ExecutionTimeEnd}
                                onChange={handleDpValidityPeriodChange}
                                name="JaminanUangMuka"
                                arialabel="DP guarantee validity period"
                            />
                            {/* <DateRangePicker
                                                value={{
                                                    start: data.DpValidityPeriodStart
                                                        ? new Date(
                                                              data.DpValidityPeriodStart,
                                                          )
                                                        : null,
                                                    end: data.DpValidityPeriodEnd
                                                        ? new Date(
                                                              data.DpValidityPeriodEnd,
                                                          )
                                                        : null,
                                                }}
                                                onChange={
                                                    handleDpValidityPeriodChange
                                                }
                                                aria-label="DP validity period date range picker"
                                            /> */}
                        </div>

                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">Masa Berlaku Jaminan Pelaksanaan</label>
                            <DatePickerWithRange
                                start={data.ValidityPeriodGuaranteeStart || null}
                                end={data.ValidityPeriodGuaranteeEnd || null}
                                setData={setData}
                                name="JaminanPelaksanaan"
                                disabledStart={data?.ExecutionTimeStart}
                                disabledEnd={data?.ExecutionTimeEnd}
                                onChange={handleValidityPeriodGuaranteeChange}
                                arialabel="Execution guarantee validity period"
                            />
                            {/* <DateRangePicker
                                                value={{
                                                    start: data.ValidityPeriodGuaranteeStart
                                                        ? new Date(
                                                              data.ValidityPeriodGuaranteeStart,
                                                          )
                                                        : null,
                                                    end: data.ValidityPeriodGuaranteeEnd
                                                        ? new Date(
                                                              data.ValidityPeriodGuaranteeEnd,
                                                          )
                                                        : null,
                                                }}
                                                onChange={
                                                    handleValidityPeriodGuaranteeChange
                                                }
                                                aria-label="Guarantee validity period date range picker"
                                            /> */}
                        </div>
                    </div>

                    <div className="grid lg:grid-cols-2 gap-4 w-full">
                        <Input
                            isRequired
                            size="md"
                            labelPlacement="outside"
                            label="PR Number"
                            placeholder="Enter PR number"
                            value={data.PRNum}
                            onChange={(e) => {
                                const numericValue = parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                setData('PRNum', numericValue);
                            }}
                            aria-label="PR number input"
                        />

                        <Autocomplete
                            labelPlacement="outside"
                            label="Company"
                            isRequired
                            size="md"
                            placeholder="Select company"
                            selectedKey={data.Company}
                            onSelectionChange={(value) => setData('Company', value)}
                            aria-label="Company selection"
                        >
                            {companies.map((item) => (
                                <AutocompleteItem key={item.value} value={item.value}>
                                    {item.label}
                                </AutocompleteItem>
                            ))}
                        </Autocomplete>

                        {/* <Select
                                            labelPlacement="outside"
                                            size="md"
                                            label="Company"
                                            placeholder="Select company"
                                            selectedKeys={
                                                data.Company
                                                    ? [data.Company]
                                                    : []
                                            }
                                            onSelectionChange={(keys) => {
                                                const value =
                                                    Array.from(keys)[0];
                                                setData("Company", value);
                                            }}
                                            isRequired
                                            isInvalid={!!errors.Company}
                                            errorMessage={errors.Company}
                                            aria-label="Company selection"
                                        >
                                            {companies.map((company) => (
                                                <SelectItem
                                                    key={company.value}
                                                    value={company.value}
                                                >
                                                    {company.label}
                                                </SelectItem>
                                            ))}
                                        </Select> */}
                    </div>

                    <div className="grid lg:grid-cols-2 gap-4 w-full">
                        {/* <Select
                                            labelPlacement="outside"
                                            size="md"
                                            label="Vendor Name"
                                            placeholder="Select vendor"
                                            selectedKeys={
                                                data.VendorId
                                                    ? [data.VendorId]
                                                    : []
                                            }
                                            onSelectionChange={(keys) => {
                                                const value =
                                                    Array.from(keys)[0];
                                                handleVendorEmailPIC(value);
                                            }}
                                            aria-label="Vendor selection"
                                        >
                                            {convertedDataVendor.map(
                                                (vendor) => (
                                                    <SelectItem
                                                        key={vendor.value}
                                                        value={vendor.value}
                                                    >
                                                        {vendor.label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </Select> */}
                        <Autocomplete
                            isRequired
                            labelPlacement="outside"
                            label="Vendor Name"
                            placeholder="Select vendor"
                            size="md"
                            selectedKey={data.VendorId}
                            onSelectionChange={handleVendorEmailPIC}
                            aria-label="Vendor selection"
                        >
                            {convertedDataVendor.map((item) => (
                                <AutocompleteItem key={item.value} value={item.value}>
                                    {item.label}
                                </AutocompleteItem>
                            ))}
                        </Autocomplete>

                        {/* <Select
                                            labelPlacement="outside"
                                            size="md"
                                            label="Transaction Type"
                                            placeholder="Select transaction type"
                                            selectedKeys={
                                                data.ProjectType
                                                    ? [data.ProjectType]
                                                    : []
                                            }
                                            onSelectionChange={(keys) => {
                                                const value =
                                                    Array.from(keys)[0];
                                                setData("ProjectType", value);
                                            }}
                                            aria-label="Transaction type selection"
                                        >
                                            {project_types.map((type) => (
                                                <SelectItem
                                                    key={type.value}
                                                    value={type.value}
                                                >
                                                    {type.label}
                                                </SelectItem>
                                            ))}
                                        </Select> */}
                        <Autocomplete
                            labelPlacement="outside"
                            label="Transaction Type"
                            size="md"
                            isRequired
                            placeholder="Select transaction type"
                            selectedKey={data.ProjectType}
                            onSelectionChange={(value) => setData('ProjectType', value)}
                            aria-label="Transaction type selection"
                        >
                            {project_types.map((item) => (
                                <AutocompleteItem key={item.value} value={item.value}>
                                    {item.label}
                                </AutocompleteItem>
                            ))}
                        </Autocomplete>
                    </div>

                    <div className="grid lg:grid-cols-2 gap-4">
                        <Input
                            size="md"
                            labelPlacement="outside"
                            label="Email PIC"
                            placeholder="Enter PIC email"
                            value={data.EmailPIC}
                            onChange={(e) => setData('EmailPIC', e.target.value)}
                            isInvalid={!!errors.EmailPIC}
                            errorMessage={errors.EmailPIC}
                            aria-label="PIC email input"
                        />
                    </div>

                    <div className="flex flex-col gap-4">
                        <Checkbox
                            isSelected={isContractSign}
                            onValueChange={handleCheckboxChangeContractSign}
                            aria-label="Contract sign checkbox"
                        >
                            Contract Sign
                        </Checkbox>

                        {isContractSign && (
                            <div className="grid lg:grid-cols-2 gap-4 w-full">
                                <Input
                                    size="md"
                                    labelPlacement="outside"
                                    label="Contract Name"
                                    placeholder="Enter contract name"
                                    value={data.ContractName}
                                    onChange={(e) => setData('ContractName', e.target.value)}
                                    isRequired
                                    isInvalid={!!errors.ContractName}
                                    errorMessage={errors.ContractName}
                                    aria-label="Contract name input"
                                />

                                <div className="flex flex-col gap-2">
                                    <label className="text-sm font-medium">
                                        Contract Date Sign<span className="text-red-500">*</span>
                                    </label>
                                    <CustomDatePicker
                                        value={toCalendarDate(data.ContractDateSign || null)}
                                        onChange={handleDateChangeContractDatesign}
                                        aria-label="Contract date sign picker"
                                    />
                                    {errors.ContractDateSign && (
                                        <span className="text-red-500 text-sm">{errors.ContractDateSign}</span>
                                    )}
                                </div>
                            </div>
                        )}

                        <div className="flex flex-col gap-4">
                            <Checkbox
                                isSelected={isWithGuarantee}
                                onValueChange={handleCheckboxChangeGuarantee}
                                aria-label="With retention bond checkbox"
                            >
                                <div className="flex flex-col">
                                    <span>With Retention Bond</span>
                                    <span className="text-xs text-gray-600">if retention bond is required</span>
                                </div>
                            </Checkbox>

                            <Checkbox
                                isSelected={isWithRetency}
                                onValueChange={handleCheckboxChange}
                                aria-label="With retency checkbox"
                            >
                                With Retency
                            </Checkbox>

                            {isWithRetency && (
                                <div className="flex items-center gap-4 w-full max-w-md">
                                    <Input
                                        size="md"
                                        labelPlacement="outside"
                                        label="Percent Retency"
                                        placeholder="Enter percentage"
                                        value={data.PercentRetency}
                                        onChange={(e) => {
                                            const value = e.target.value;
                                            const isValidFormat = /^[0-9]*\.?[0-9]{0,2}$/.test(value);
                                            const numericValue = parseFloat(value);

                                            if (
                                                isValidFormat &&
                                                (value === '' || (numericValue >= 0 && numericValue <= 100))
                                            ) {
                                                setData('PercentRetency', value);
                                            }
                                        }}
                                        endContent={<span className="text-sm text-gray-500">%</span>}
                                        isRequired
                                        isInvalid={!!errors.PercentRetency}
                                        errorMessage={errors.PercentRetency}
                                        aria-label="Percent retency input"
                                    />
                                </div>
                            )}
                        </div>

                        <div className="flex flex-col gap-4">
                            <RadioGroup
                                label="Potongan Retency"
                                value={potonganRetencyType}
                                onValueChange={(value) => {
                                    setPotonganRetencyType(value);
                                    if (value === 'diakhir') {
                                        setIsWithPotongDiakhir(true);
                                        setIsWithPotongProposional(false);
                                        setData((prev) => ({
                                            ...prev,
                                            WithPotongDiakhir: 1,
                                            WithPotongProposional: 0,
                                        }));
                                    } else if (value === 'proposional') {
                                        setIsWithPotongDiakhir(false);
                                        setIsWithPotongProposional(true);
                                        setData((prev) => ({
                                            ...prev,
                                            WithPotongDiakhir: 0,
                                            WithPotongProposional: 1,
                                        }));
                                    } else {
                                        setIsWithPotongDiakhir(false);
                                        setIsWithPotongProposional(false);
                                        setData((prev) => ({
                                            ...prev,
                                            WithPotongDiakhir: 0,
                                            WithPotongProposional: 0,
                                        }));
                                    }
                                }}
                            >
                                <Radio value="diakhir">Di Akhir</Radio>
                                <Radio value="proposional">Proposional</Radio>
                            </RadioGroup>

                            {potonganRetencyType === 'diakhir' && (
                                <div className="flex flex-col gap-2 max-w-xs">
                                    <label className="text-sm font-medium">
                                        Percent Potongan di Akhir <span className="text-red-500">*</span>
                                    </label>
                                    <Input
                                        size="md"
                                        placeholder="Enter percentage"
                                        value={data.PotongDiakhir}
                                        onChange={(e) => {
                                            const value = e.target.value;
                                            const isValidFormat = /^[0-9]*\.?[0-9]{0,2}$/.test(value);
                                            const numericValue = parseFloat(value);

                                            if (
                                                isValidFormat &&
                                                (value === '' || (numericValue >= 0 && numericValue <= 100))
                                            ) {
                                                setData('PotongDiakhir', value);
                                            }
                                        }}
                                        endContent={
                                            <div className="pointer-events-none flex items-center">
                                                <span className="text-default-400 text-small">%</span>
                                            </div>
                                        }
                                        isInvalid={!!errors.PotongDiakhir}
                                        errorMessage={errors.PotongDiakhir}
                                        aria-label="Percent retency input"
                                        aria-describedby={errors.PotongDiakhir ? 'percent-retency-error' : undefined}
                                    />
                                </div>
                            )}

                            {potonganRetencyType === 'proposional' && (
                                <div className="flex flex-col gap-2 max-w-xs">
                                    <label className="text-sm font-medium">
                                        Percent Potongan Proposional <span className="text-red-500">*</span>
                                    </label>
                                    <Input
                                        size="md"
                                        placeholder="Enter percentage"
                                        value={data.PotongProposional}
                                        onChange={(e) => {
                                            const value = e.target.value;
                                            const isValidFormat = /^[0-9]*\.?[0-9]{0,2}$/.test(value);
                                            const numericValue = parseFloat(value);

                                            if (
                                                isValidFormat &&
                                                (value === '' || (numericValue >= 0 && numericValue <= 100))
                                            ) {
                                                setData('PotongProposional', value);
                                            }
                                        }}
                                        endContent={
                                            <div className="pointer-events-none flex items-center">
                                                <span className="text-default-400 text-small">%</span>
                                            </div>
                                        }
                                        isInvalid={!!errors.PotongProposional}
                                        errorMessage={errors.PotongProposional}
                                        aria-label="Percent retency input"
                                        aria-describedby={
                                            errors.PotongProposional ? 'percent-retency-error' : undefined
                                        }
                                    />
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Retention Scheme Configuration - shown when With Retency is checked */}
                    {isWithRetency && (
                        <div className="flex flex-col gap-4">
                            <div className="text-sm font-medium text-gray-700">Retention Scheme Configuration</div>

                            <div className="flex gap-6">
                                <Checkbox
                                    isSelected={isRealisasiSama}
                                    onValueChange={(checked) => {
                                        setIsRealisasiSama(checked);
                                        setData('RealisasiSama', checked ? 1 : 0);
                                        if (checked) {
                                            setIsRealisasiTidakSama(false);
                                            setData('RealisasiTidakSama', 0);
                                        }
                                    }}
                                    aria-label="Realisasi sama dengan planning checkbox"
                                >
                                    Realisasi Sama dengan Planning
                                </Checkbox>

                                <Checkbox
                                    isSelected={isRealisasiTidakSama}
                                    onValueChange={(checked) => {
                                        setIsRealisasiTidakSama(checked);
                                        setData('RealisasiTidakSama', checked ? 1 : 0);
                                        if (checked) {
                                            setIsRealisasiSama(false);
                                            setData('RealisasiSama', 0);
                                        }
                                    }}
                                    aria-label="Realisasi tidak sama dengan planning checkbox"
                                >
                                    Realisasi Tidak Sama dengan Planning
                                </Checkbox>
                            </div>

                            <div className="flex flex-col gap-2 max-w-xs">
                                <label className="text-sm font-medium">Max Progress (%)</label>
                                <Input
                                    size="md"
                                    placeholder="Enter max progress (e.g., 94.5)"
                                    value={data.CustomMaxProgress}
                                    onChange={(e) => {
                                        const value = e.target.value;
                                        const isValidFormat = /^[0-9]*\.?[0-9]{0,2}$/.test(value);
                                        const numericValue = parseFloat(value);

                                        if (
                                            isValidFormat &&
                                            (value === '' || (numericValue >= 0 && numericValue <= 100))
                                        ) {
                                            setData('CustomMaxProgress', value);
                                        }
                                    }}
                                    endContent={
                                        <div className="pointer-events-none flex items-center">
                                            <span className="text-default-400 text-small">%</span>
                                        </div>
                                    }
                                    isInvalid={!!errors.CustomMaxProgress}
                                    errorMessage={errors.CustomMaxProgress}
                                    aria-label="Max progress input"
                                    aria-describedby={
                                        errors.CustomMaxProgress ? 'custom-max-progress-error' : undefined
                                    }
                                />
                            </div>
                        </div>
                    )}
                </div>

                <Divider className="my-4" />

                <div className="w-full">
                    <h3 className="font-bold mb-4">
                        Transaction PO <span className="text-red-500">*</span>
                    </h3>
                    <DynamicTablePO ref={dynamicTablePORef} setData={setData} data={data} errors={errors} refreshData={refreshData} />
                </div>

                <div className="w-full">
                    <h3 className="font-bold mb-4">
                        Proses BOQ <span className="text-red-500">*</span>
                    </h3>
                    <DynamicTable
                        ref={dynamicTableRef}
                        setData={setData}
                        data={data}
                        units={units}
                        errors={errors}
                        refreshData={refreshData}
                    />
                </div>
                <div className="flex flex-col gap-4">
                    <table className="text-sm">
                        <tr>
                            <td className="w-[140px] font-semibold text-13">Created By</td>
                            <td className="w-[20px]">:</td>
                            <td className="text-[13px]">{row?.CreatedBy}</td>
                        </tr>
                        <tr>
                            <td className="w-[140px] font-semibold text-13">Created Date</td>
                            <td className="w-[20px]">:</td>
                            <td className="text-[13px]">{formatDateTime(row?.CreatedDate)}</td>
                        </tr>
                        <tr>
                            <td className="w-[140px] font-semibold text-13">Modified By</td>
                            <td className="w-[20px]">:</td>
                            <td className="text-[13px]">{row?.UpdatedBy}</td>
                        </tr>
                        <tr>
                            <td className="w-[140px] font-semibold text-13">Modified Date</td>
                            <td className="w-[20px]">:</td>
                            <td className="text-[13px]">{formatDateTime(row?.UpdateDate)}</td>
                        </tr>
                    </table>
                </div>
            </CustomModal>
        </>
    );
}
const styles = {
    loadingContainer: {
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '20px',
    },
    spinner: {
        width: '40px',
        height: '40px',
        border: '4px solid #f3f3f3',
        borderTop: '4px solid #3498db',
        borderRadius: '50%',
        animation: 'spin 1s linear infinite',
    },
};

// Add the spinning animation in your CSS file or as a style tag
const spinnerStyles = `
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
`;

// Add this to your HTML or include it in a CSS file dynamically
if (typeof document !== 'undefined') {
    const styleSheet = document.createElement('style');
    styleSheet.type = 'text/css';
    styleSheet.innerText = spinnerStyles;
    document.head.appendChild(styleSheet);
}
