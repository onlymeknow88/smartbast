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

import CustomDatePicker from '@/Components/CustomDatePicker';
import CustomModal from '@/Components/CustomModal';
import DatePickerWithRange from '@/Components/DatePickerWithRange';
import DynamicTable from './DynamicTable';
import DynamicTablePO from './DynamicTablePO';
import { IconPlus } from '@tabler/icons-react';
import callAPI from '../../../config/callAPI';
import { useForm, usePage } from '@inertiajs/react';

// Add spinner animation styles
if (typeof document !== 'undefined') {
    const styleSheet = document.createElement('style');
    styleSheet.type = 'text/css';
    styleSheet.innerText = `
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .animate-spin {
            animation: spin 1s linear infinite;
        }
    `;
    document.head.appendChild(styleSheet);
}

export function Create({ vendors, project_types, units, refreshFunction, dept_groups, currencys, companies }) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const isPmOrAdmin = (() => {
        if (auth?.is_system_admin || user?.id === 1) return true;
        const propsDept = user?.DeptId?.toUpperCase();
        const propsUname = user?.username?.toLowerCase();
        if (propsDept === 'PM' || propsDept === 'ADMIN' || propsUname === 'ADMIN') return true;

        if (typeof window !== 'undefined') {
            if (localStorage.getItem('is_system_admin') === 'true') return true;

            const rawRoles = localStorage.getItem('roles');
            if (rawRoles) {
                try {
                    const roles = JSON.parse(rawRoles);
                    if (roles.some((r) => ['admin', 'pm', 'system-admin'].includes(r.slug?.toLowerCase()) || ['admin', 'pm'].includes(r.name?.toLowerCase()))) {
                        return true;
                    }
                } catch (e) {}
            }

            const encodedUname = localStorage.getItem('uname');
            if (encodedUname) {
                try {
                    const uname = atob(encodedUname).toLowerCase();
                    if (uname === 'admin' || uname === 'pm') return true;
                } catch (e) {}
            }
        }
        return false;
    })();

    const convertedDataVendor = (vendors || []).map((item) => ({
        value: item.VendorNo,
        label: item.VendorName,
    }));

    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const { isOpen: isLoadingOpen, onOpen: onLoadingOpen, onOpenChange: onLoadingOpenChange } = useDisclosure();

    const [isLoading, setIsLoading] = useState(false);
    const [isWithRetency, setIsWithRetency] = useState(false);
    const [isWithGuarantee, setIsWithGuarantee] = useState(false);
    const [isContractSign, setIsContractSign] = useState(false);

    const [isWithPotongDiakhir, setIsWithPotongDiakhir] = useState(false);
    const [isWithPotongProposional, setIsWithPotongProposional] = useState(false);
    const [isRealisasiSama, setIsRealisasiSama] = useState(false);
    const [isRealisasiTidakSama, setIsRealisasiTidakSama] = useState(false);

    // Bug 5 fix: read localStorage inside component so it's fresh on each mount
    const getInitialData = () => JSON.parse(localStorage.getItem('Project')) || {
        PRNum: '',
        EmailPIC: '',
        Company: '',
        ProjectName: '',
        DeptId: user?.DeptId || (dept_groups && dept_groups.length === 1 ? dept_groups[0].value : ''),
        ProjectValue: '',
        VendorId: '',
        ProjectType: '',
        DpValue: '',
        DpValidityPeriodStart: '',
        DpValidityPeriodEnd: '',
        ExecutionTimeStart: '',
        ExecutionTimeEnd: '',
        ValidityPeriodGuaranteeStart: '',
        ValidityPeriodGuaranteeEnd: '',
        Currency: 'IDR',
        WithRetency: '',
        WithPotongDiakhir: '',
        WithPotongProposional: '',
        PotongDiakhir: '',
        PotongProposional: '',
        PercentRetency: '',
        ContractSign: '',
        ContractDateSign: '',
        ContractName: '',
        stsDraft: '',
        RealisasiSama: '',
        RealisasiTidakSama: '',
        CustomMaxProgress: '',
        ContractValue: '',
        worksheet_projects: [],
        project_pos: [],
    };

    const { data, setData, reset } = useForm(getInitialData);
    const [errors, setErrors] = useState({});
    const saveTimeoutRef = useRef(null);

    // Bug 6 fix: use a ref to always access latest data in saveImmediately
    const dataRef = useRef(data);
    useEffect(() => { dataRef.current = data; }, [data]);

    const [potonganRetencyType, setPotonganRetencyType] = useState(
        data.WithPotongDiakhir === 1 ? 'diakhir' : data.WithPotongProposional === 1 ? 'proposional' : '',
    );

    // Bug 6 fix: saveImmediately reads from ref, not stale closure
    const saveImmediately = () => {
        localStorage.setItem('Project', JSON.stringify(dataRef.current));
    };

    const saveToLocalStorageDebounced = () => {
        if (saveTimeoutRef.current) {
            clearTimeout(saveTimeoutRef.current);
        }
        saveTimeoutRef.current = setTimeout(() => {
            localStorage.setItem('Project', JSON.stringify(dataRef.current));
        }, 500);
    };

    useEffect(() => {
        if (Object.keys(data).length > 0) {
            saveToLocalStorageDebounced();
        }
        return () => {
            if (saveTimeoutRef.current) {
                clearTimeout(saveTimeoutRef.current);
                localStorage.setItem('Project', JSON.stringify(dataRef.current));
            }
        };
    }, [data]);

    const saveToLocalStorage = (updatedData) => {
        localStorage.setItem('Project', JSON.stringify(updatedData));
    };

    const handleTableDataChange = (updatedRows) => {
        const updatedData = { ...data, project_pos: updatedRows };
        setData(updatedData);
        saveToLocalStorage(updatedData);
    };

    const handleTableDataProsesBOQChange = (updatedRows) => {
        const updatedData = { ...data, worksheet_projects: updatedRows };
        setData(updatedData);
        saveToLocalStorage(updatedData);
    };

    function storeData() {
        const url = '/api/demo/transaction';
        return callAPI({ url, method: 'POST', token: true, data: data });
    }

    function storeDataWithPayload(payload) {
        const url = '/api/demo/transaction';
        return callAPI({ url, method: 'POST', token: true, data: payload });
    }

    // Complete empty form state used for both reset and close
    const emptyForm = {
        PRNum: '',
        EmailPIC: '',
        Company: '',
        ProjectName: '',
        DeptId: '',
        ProjectValue: '',
        VendorId: '',
        ProjectType: '',
        DpValue: '',
        DpValidityPeriodStart: '',
        DpValidityPeriodEnd: '',
        ExecutionTimeStart: '',
        ExecutionTimeEnd: '',
        ValidityPeriodGuaranteeStart: '',
        ValidityPeriodGuaranteeEnd: '',
        Currency: 'IDR',
        WithRetency: 0,
        PercentRetency: '',
        WithGuarantee: 0,
        ContractSign: 0,
        ContractDateSign: '',
        ContractName: '',
        WithPotongDiakhir: 0,
        PotongDiakhir: '',
        WithPotongProposional: 0,
        PotongProposional: '',
        RealisasiSama: 0,
        RealisasiTidakSama: 0,
        CustomMaxProgress: '',
        ContractValue: '',
        stsDraft: '',
        worksheet_projects: [],
        project_pos: [],
    };

    const handleSubmit = async (type) => {
        if (!data.worksheet_projects || data.worksheet_projects.length === 0) {
            showErrorToast('Worksheet projects tidak boleh kosong!');
            return;
        }
        if (!data.project_pos || data.project_pos.length === 0) {
            showErrorToast('Project PO tidak boleh kosong!');
            return;
        }

        setIsLoading(true);
        onLoadingOpen();

        // Bug fix: build stsDraft synchronously
        const submitData = { ...data, stsDraft: type === 'submit' ? 1 : 0 };
        const res = await storeDataWithPayload(submitData);

        if (res.error) {
            setErrors(res.data);
            showErrorToast('Failed Submit Check Form Input');
            setIsLoading(false);
            onLoadingOpenChange(false);
        } else {
            if (res.data.meta.code === 200) {
                setTimeout(() => {
                    onOpenChange(false);
                    showSuccessToast(res.data.meta.message);
                    if (refreshFunction) refreshFunction();
                    // Bug 4 fix: use complete emptyForm for reset
                    setData(emptyForm);
                    setIsWithRetency(false);
                    setIsWithGuarantee(false);
                    setIsContractSign(false);
                    setIsWithPotongDiakhir(false);
                    setIsWithPotongProposional(false);
                    setIsRealisasiSama(false);
                    setIsRealisasiTidakSama(false);
                    setPotonganRetencyType('');
                    localStorage.removeItem('Project');
                    setIsLoading(false);
                    onLoadingOpenChange(false);
                }, 1000);
            }
        }
    };

    // Bug 7 fix: use functional setData to avoid stale spread
    const handleDpValidityPeriodChange = (selectedDate) => {
        if (selectedDate?.from && selectedDate?.to) {
            const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
            setData((prev) => ({
                ...prev,
                DpValidityPeriodStart: fmt(selectedDate.from),
                DpValidityPeriodEnd: fmt(selectedDate.to),
            }));
        }
    };

    const handleExecutionTimeChange = (selectedDate) => {
        if (selectedDate?.from && selectedDate?.to) {
            const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
            setData((prev) => ({
                ...prev,
                ExecutionTimeStart: fmt(selectedDate.from),
                ExecutionTimeEnd: fmt(selectedDate.to),
            }));
        }
    };

    const handleValidityPeriodGuaranteeChange = (selectedDate) => {
        if (selectedDate?.from && selectedDate?.to) {
            const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
            setData((prev) => ({
                ...prev,
                ValidityPeriodGuaranteeStart: fmt(selectedDate.from),
                ValidityPeriodGuaranteeEnd: fmt(selectedDate.to),
            }));
        }
    };

    const handleDateChangeContractDatesign = (date) => {
        setData((prevData) => ({ ...prevData, ContractDateSign: formatDateTime(date) }));
    };

    // Bug 3 fix: handleCloseDialog uses complete emptyForm
    const handleCloseDialog = () => {
        setErrors({});
        setData(emptyForm);
        setIsWithRetency(false);
        setIsWithGuarantee(false);
        setIsContractSign(false);
        setIsWithPotongDiakhir(false);
        setIsWithPotongProposional(false);
        setIsRealisasiSama(false);
        setIsRealisasiTidakSama(false);
        setPotonganRetencyType('');
        onOpenChange(false);
    };

    const handleCheckboxChange = (checked) => {
        setIsWithRetency(checked);
        if (!checked) {
            setPotonganRetencyType('');
            setIsWithPotongDiakhir(false);
            setIsWithPotongProposional(false);
            setIsRealisasiSama(false);
            setIsRealisasiTidakSama(false);
            setData((prevData) => ({
                ...prevData,
                WithRetency: 0,
                PercentRetency: '',
                WithPotongDiakhir: 0,
                WithPotongProposional: 0,
                PotongDiakhir: '',
                PotongProposional: '',
                RealisasiSama: 0,
                RealisasiTidakSama: 0,
                CustomMaxProgress: '',
            }));
            setErrors((prevErrors) => ({
                ...prevErrors,
                PercentRetency: null,
                PotongDiakhir: null,
                PotongProposional: null,
                CustomMaxProgress: null,
            }));
        } else {
            setData((prevData) => ({ ...prevData, WithRetency: 1 }));
        }
    };

    // Bug 1 fix: single setData call for guarantee
    const handleCheckboxChangeGuarantee = (checked) => {
        setIsWithGuarantee(checked);
        setData((prevData) => ({ ...prevData, WithGuarantee: checked ? 1 : 0 }));
    };

    // Bug 2 fix: single setData call for contract sign
    const handleCheckboxChangeContractSign = (checked) => {
        setIsContractSign(checked);
        setData((prevData) => ({ ...prevData, ContractSign: checked ? 1 : 0 }));
    };

    const handleVendorEmailPIC = (value) => {
        const selectedVendor = vendors.find((vendor) => vendor.VendorNo === value);
        setData((prevData) => ({
            ...prevData,
            VendorId: value,
            EmailPIC: selectedVendor?.EmailPIC ?? '',
        }));
    };

    return (
        <>
            <Button
                // color="primary"
                className="bg-[#366175] text-white shadow-lg"
                size="md"
                onPress={onOpen}
                startContent={<IconPlus size={16} />}
                aria-label="Add new transaction"
            >
                Add
            </Button>

            <CustomModal
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                size="full"
                scrollBehavior="inside"
                backdrop="blur"
                isDismissable={false}
                isKeyboardDismissDisabled={false}
                aria-labelledby="add-transaction-modal"
                hideCloseButton
                onClose={handleCloseDialog}
                title="Add Transaction"
                footerContent={
                    <>
                        <Button
                            size="md"
                            color="default"
                            variant="light"
                            onPress={handleCloseDialog}
                            aria-label="Cancel transaction creation"
                        >
                            Cancel
                        </Button>
                        <Button
                            size="md"
                            color="default"
                            onPress={() => handleSubmit('draft')}
                            isLoading={isLoading}
                            aria-label="Save transaction as draft"
                            disabled={isLoading}
                        >
                            Save As Draft
                        </Button>
                        <Button
                            size="md"
                            color="primary"
                            onPress={() => handleSubmit('submit')}
                            isLoading={isLoading}
                            aria-label="Submit transaction"
                            disabled={isLoading}
                        >
                            Submit
                        </Button>
                    </>
                }
            >
                <div className="flex flex-col gap-4 p-2">
                    {/* Transaction Name and Department */}
                    <div className="grid lg:grid-cols-2 gap-4">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Transaction Name <span className="text-red-500">*</span>
                            </label>
                            <Input
                                size="md"
                                placeholder="Enter transaction name"
                                value={data.ProjectName}
                                onChange={(e) => setData('ProjectName', e.target.value)}
                                isInvalid={!!errors.ProjectName}
                                errorMessage={errors.ProjectName}
                                aria-label="Transaction name input"
                                aria-describedby={errors.ProjectName ? 'project-name-error' : undefined}
                            />
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">Department</label>
                            <Autocomplete
                                size="md"
                                placeholder="Select department"
                                selectedKey={data.DeptId || null}
                                onSelectionChange={(value) => setData('DeptId', value || '')}
                                aria-label="Department selection"
                            >
                                {dept_groups.map((item) => (
                                    <AutocompleteItem key={item.value} value={item.value}>
                                        {item.label}
                                    </AutocompleteItem>
                                ))}
                            </Autocomplete>
                        </div>
                    </div>


                    {/* Currency and Transaction Value */}
                    <div className="grid lg:grid-cols-3 gap-4">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Currency
                            </label>
                            <Autocomplete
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
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Contract Value
                            </label>
                            <Input
                                size="md"
                                placeholder="Contract value"
                                value={formatCurrency(data.ContractValue || 0, data?.Currency)}
                                // isInvalid={!!errors.ContractValue}
                                // errorMessage={errors.ContractValue}
                                aria-label="Contract value (read-only)"
                                aria-describedby={'contract-value-error'}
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
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Transaction Value <span className="text-red-500">*</span>
                            </label>
                            <Input
                                size="md"
                                placeholder="Transaction value"
                                value={formatCurrency(data.ProjectValue || 0, data?.Currency)}
                                isDisabled={true}
                                isInvalid={!!errors.ProjectValue}
                                errorMessage={errors.ProjectValue}
                                aria-label="Transaction value (read-only)"
                                aria-describedby={errors.ProjectValue ? 'project-value-error' : undefined}
                            />
                        </div>
                    </div>

                    {/* DP Value and Contract Period */}
                    <div className="grid lg:grid-cols-2 gap-4">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">DP Value</label>
                            <Input
                                size="md"
                                placeholder="Enter DP value"
                                value={formatCurrency(data.DpValue || 0, data?.Currency)}
                                onChange={(e) => {
                                    const numericValue = parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                    const maxValue = 999999999999;
                                    if (numericValue > maxValue) {
                                        showErrorToast('Warning: The value cannot exceed 999,999,999,999.');
                                        return;
                                    }
                                    setData('DpValue', numericValue);
                                }}
                                isInvalid={!!errors.DpValue}
                                errorMessage={errors.DpValue}
                                aria-label="DP value input"
                                aria-describedby={errors.DpValue ? 'dp-value-error' : undefined}
                            />
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">Contract Period</label>
                            <DatePickerWithRange
                                start={data?.ExecutionTimeStart}
                                end={data?.ExecutionTimeEnd}
                                setData={setData}
                                name="ContractPeriod"
                                disabledStart={data?.ExecutionTimeStart}
                                disabledEnd={data?.ExecutionTimeEnd}
                                onChange={handleExecutionTimeChange}
                                arialabel="Contract period date range"
                            />
                        </div>
                    </div>

                    {/* Guarantee Periods */}
                    <div className="grid lg:grid-cols-2 gap-4">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">Masa Berlaku Jaminan Uang Muka</label>
                            <DatePickerWithRange
                                start={data?.DpValidityPeriodStart}
                                end={data?.DpValidityPeriodEnd}
                                disabledStart={data?.ExecutionTimeStart}
                                disabledEnd={data?.ExecutionTimeEnd}
                                onChange={handleDpValidityPeriodChange}
                                name="JaminanUangMuka"
                                arialabel="DP guarantee validity period"
                            />
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">Masa Berlaku Jaminan Pelaksanaan</label>
                            <DatePickerWithRange
                                start={data?.ValidityPeriodGuaranteeStart}
                                end={data?.ValidityPeriodGuaranteeEnd}
                                setData={setData}
                                disabledStart={data?.ExecutionTimeStart}
                                disabledEnd={data?.ExecutionTimeEnd}
                                name="JaminanPelaksanaan"
                                onChange={handleValidityPeriodGuaranteeChange}
                                arialabel="Execution guarantee validity period"
                            />
                        </div>
                    </div>

                    {/* PR Number and Company */}
                    <div className="grid lg:grid-cols-2 gap-4">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                PR Number <span className="text-red-500">*</span>
                            </label>
                            <Input
                                size="md"
                                placeholder="Enter PR number"
                                value={data.PRNum}
                                onChange={(e) => {
                                    const numericValue = parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                    setData('PRNum', numericValue);
                                }}
                                isInvalid={!!errors.PRNum}
                                errorMessage={errors.PRNum}
                                aria-label="PR number input"
                                aria-describedby={errors.PRNum ? 'pr-number-error' : undefined}
                            />
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Company <span className="text-red-500">*</span>
                            </label>
                            <Autocomplete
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
                        </div>
                    </div>

                    {/* Vendor and Transaction Type */}
                    <div className="grid lg:grid-cols-2 gap-4">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Vendor Name <span className="text-red-500">*</span>
                            </label>
                            <Autocomplete
                                size="md"
                                placeholder="Select vendor"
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
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Transaction Type <span className="text-red-500">*</span>
                            </label>
                            <Autocomplete
                                size="md"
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
                    </div>

                    {/* Email PIC */}
                    <div className="grid lg:grid-cols-2 gap-4">
                        <div className="flex flex-col gap-2">
                            <label className="text-sm font-medium">
                                Email PIC <span className="text-red-500">*</span>
                            </label>
                            <Input
                                size="md"
                                placeholder="Enter email PIC"
                                value={data.EmailPIC}
                                onChange={(e) => setData('EmailPIC', e.target.value)}
                                isInvalid={!!errors.EmailPIC}
                                errorMessage={errors.EmailPIC}
                                aria-label="Email PIC input"
                                aria-describedby={errors.EmailPIC ? 'email-pic-error' : undefined}
                            />
                        </div>
                    </div>

                    {/* Contract Sign Checkbox */}
                    <div className="flex flex-col gap-4">
                        <Checkbox
                            isSelected={isContractSign}
                            onValueChange={handleCheckboxChangeContractSign}
                            aria-label="Contract sign checkbox"
                        >
                            Contract Sign
                        </Checkbox>

                        {/* Contract Details - shown when Contract Sign is checked */}
                        {isContractSign && (
                            <div className="grid lg:grid-cols-2 gap-4">
                                <div className="flex flex-col gap-2">
                                    <label className="text-sm font-medium">
                                        Contract Name <span className="text-red-500">*</span>
                                    </label>
                                    <Input
                                        size="md"
                                        placeholder="Enter contract name"
                                        value={data.ContractName}
                                        onChange={(e) => setData('ContractName', e.target.value)}
                                        isInvalid={!!errors.ContractName}
                                        errorMessage={errors.ContractName}
                                        aria-label="Contract name input"
                                        aria-describedby={errors.ContractName ? 'contract-name-error' : undefined}
                                    />
                                </div>
                                <div className="flex flex-col gap-2">
                                    <label className="text-sm font-medium">
                                        Contract Date Sign <span className="text-red-500">*</span>
                                    </label>
                                    <CustomDatePicker
                                        className="w-full"
                                        selected={data?.ContractDateSign || ''}
                                        onChange={handleDateChangeContractDatesign}
                                        aria-label="Contract date sign picker"
                                    />
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Guarantees and Retency */}
                    <div className="flex flex-col gap-4">
                        <Checkbox
                            isSelected={isWithGuarantee}
                            onValueChange={handleCheckboxChangeGuarantee}
                            aria-label="With retention bond checkbox"
                        >
                            <div className="flex flex-col">
                                <span>With Retention Bond</span>
                                <span className="text-xs text-gray-500">if retention bond is required</span>
                            </div>
                        </Checkbox>

                        <Checkbox
                            isSelected={isWithRetency}
                            onValueChange={handleCheckboxChange}
                            aria-label="With retency checkbox"
                        >
                            With Retency
                        </Checkbox>

                        {/* Retency Percentage - shown when With Retency is checked */}
                        {isWithRetency && (
                            <div className="flex flex-col gap-2 max-w-xs">
                                <label className="text-sm font-medium">
                                    Percent Retency <span className="text-red-500">*</span>
                                </label>
                                <Input
                                    size="md"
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
                                    endContent={
                                        <div className="pointer-events-none flex items-center">
                                            <span className="text-default-400 text-small">%</span>
                                        </div>
                                    }
                                    isInvalid={!!errors.PercentRetency}
                                    errorMessage={errors.PercentRetency}
                                    aria-label="Percent retency input"
                                    aria-describedby={errors.PercentRetency ? 'percent-retency-error' : undefined}
                                />
                            </div>
                        )}
                    </div>

                    {isWithRetency && (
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
                                            PotongDiakhir: '5',
                                            PotongProposional: '',
                                        }));
                                    } else if (value === 'proposional') {
                                        setIsWithPotongDiakhir(false);
                                        setIsWithPotongProposional(true);
                                        setData((prev) => ({
                                            ...prev,
                                            WithPotongDiakhir: 0,
                                            WithPotongProposional: 1,
                                            PotongDiakhir: '',
                                            PotongProposional: '5',
                                        }));
                                    } else {
                                        setIsWithPotongDiakhir(false);
                                        setIsWithPotongProposional(false);
                                        setData((prev) => ({
                                            ...prev,
                                            WithPotongDiakhir: 0,
                                            WithPotongProposional: 0,
                                            PotongDiakhir: '',
                                            PotongProposional: '',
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
                    )}

                    {/* Retention Scheme Configuration - shown when With Retency is checked */}
                    {isWithRetency && (
                        <div className="flex flex-col gap-4">
                            {/* <div className="text-sm font-medium text-gray-700">Retention</div> */}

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
                                <label className="text-sm font-medium">Max percent (%)</label>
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
                {/* Dynamic Tables */}
                <div className="w-full">
                    <h3 className="font-semibold text-lg mb-4">
                        Transaction PO <span className="text-red-500">*</span>
                    </h3>
                    <DynamicTablePO
                        setData={setData}
                        data={data}
                        errorss={errors}
                        saveImmediately={saveImmediately}
                        onDataChange={handleTableDataChange}
                        aria-label="Transaction PO table"
                    />
                </div>

                <div className="w-full">
                    <h3 className="font-semibold text-lg mb-4">
                        Proses BOQ <span className="text-red-500">*</span>
                    </h3>
                    <DynamicTable
                        setData={setData}
                        data={data}
                        units={units}
                        errorss={errors}
                        saveImmediately={saveImmediately}
                        onDataChange={handleTableDataProsesBOQChange}
                        aria-label="Proses BOQ table"
                    />
                </div>

                {/* Created/Modified Info */}
                <div className="flex flex-col gap-2 mt-4">
                    <table className="text-sm" aria-label="Transaction audit information">
                        <tbody>
                            <tr>
                                <td className="w-32 font-semibold">Created By</td>
                                <td className="w-4">:</td>
                                <td>{user}</td>
                            </tr>
                            <tr>
                                <td className="w-32 font-semibold">Created Date</td>
                                <td className="w-4">:</td>
                                <td>{formatDateTime(new Date())}</td>
                            </tr>
                            <tr>
                                <td className="w-32 font-semibold">Modified By</td>
                                <td className="w-4">:</td>
                                <td></td>
                            </tr>
                            <tr>
                                <td className="w-32 font-semibold">Modified Date</td>
                                <td className="w-4">:</td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CustomModal>
        </>
    );
}
