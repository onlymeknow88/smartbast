import { Button, Input, Select, SelectItem, useDisclosure, Chip } from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useState, useMemo } from 'react';

import CustomModal from '@/Components/CustomModal';
import { IconPlus } from '@tabler/icons-react';
import callAPI from '@/config/callAPI';
import { useForm } from '@inertiajs/react';

// Custom Autocomplete Multi-select Tag Input to resolve Radix Portal/Modal focus bugs
function CheckerInput({ value = [], onChange, options = [] }) {
    const [inputValue, setInputValue] = useState('');
    const [isFocused, setIsFocused] = useState(false);

    const filteredOptions = useMemo(() => {
        if (!inputValue.trim()) return [];
        return options.filter(opt => 
            (opt.label.toLowerCase().includes(inputValue.toLowerCase()) || 
             opt.value.toLowerCase().includes(inputValue.toLowerCase())) &&
            !value.includes(opt.value)
        ).slice(0, 5);
    }, [inputValue, options, value]);

    const addTag = (email) => {
        const trimmed = email.trim();
        if (!trimmed) return;
        if (!value.includes(trimmed)) {
            onChange([...value, trimmed]);
        }
        setInputValue('');
    };

    const removeTag = (indexToRemove) => {
        onChange(value.filter((_, index) => index !== indexToRemove));
    };

    const handleKeyDown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addTag(inputValue);
        } else if (e.key === 'Backspace' && !inputValue && value.length > 0) {
            removeTag(value.length - 1);
        }
    };

    return (
        <div className="flex flex-col gap-2 w-full">
            <label className="text-sm font-medium text-foreground">Checker</label>
            <div className="relative">
                <Input
                    placeholder="Type email and press Enter to add..."
                    value={inputValue}
                    onChange={(e) => setInputValue(e.target.value)}
                    onKeyDown={handleKeyDown}
                    onFocus={() => setIsFocused(true)}
                    onBlur={() => setTimeout(() => setIsFocused(false), 200)}
                    endContent={
                        inputValue.trim() && (
                            <Button 
                                isIconOnly 
                                size="sm" 
                                variant="light" 
                                onClick={() => addTag(inputValue)}
                            >
                                <IconPlus size={16} />
                            </Button>
                        )
                    }
                />
                
                {isFocused && filteredOptions.length > 0 && (
                    <div className="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-xl shadow-lg max-h-60 overflow-y-auto">
                        {filteredOptions.map((opt) => (
                            <div
                                key={opt.value}
                                className="px-4 py-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 flex justify-between items-center"
                                onMouseDown={() => addTag(opt.value)}
                            >
                                <span>{opt.label}</span>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            <div className="flex flex-wrap gap-1.5 mt-1">
                {value.map((val, idx) => (
                    <Chip
                        key={idx}
                        onClose={() => removeTag(idx)}
                        variant="flat"
                        color="primary"
                        className="text-xs"
                    >
                        {val}
                    </Chip>
                ))}
            </div>
        </div>
    );
}

export function Create({ refreshFunction, checkerOptions = [], companyOptions = [], departmentOptions = [] }) {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const { data, setData, reset } = useForm({
        CompanyId: '',
        DeptId: '',
        DeptHeadName: '',
        DeptHeadEmail: '',
        DeptHeadChecker: [],
        DivHeadName: '',
        DivHeadEmail: '',
        DivHeadChecker: [],
        DirectorName: '',
        DirectorEmail: '',
    });
    const [errors, setErrors] = useState({});
    const [isLoading, setIsLoading] = useState(false);

    const storeData = useCallback(async () => {
        const url = '/api/admin/orchart-approval';
        return callAPI({
            url,
            method: 'POST',
            token: true,
            data: data,
        });
    }, [data]);

    const handleSubmit = async () => {
        if (isLoading) return;

        setIsLoading(true);
        setErrors({});

        try {
            const response = await storeData();

            if (response.error) {
                setErrors(response.data || {});
                showErrorToast('Failed to submit. Please check form inputs.');
            } else if (response.data?.meta?.code === 200) {
                showSuccessToast(response.data.meta.message || 'Data created successfully');

                if (refreshFunction) {
                    refreshFunction();
                }

                handleCloseModal();
            } else {
                showErrorToast('Unexpected error occurred');
            }
        } catch (error) {
            console.error('Submit error:', error);
            showErrorToast('Failed to submit data');
        } finally {
            setIsLoading(false);
        }
    };

    const handleCloseModal = () => {
        setErrors({});
        reset();
        onOpenChange(false);
    };

    return (
        <>
            <Button
                color="primary"
                className="bg-[#366175] text-white shadow-lg"
                variant="solid"
                size="md"
                startContent={<IconPlus size={16} />}
                onPress={onOpen}
            >
                Add
            </Button>
            <CustomModal
                isDismissable={false}
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                title="Add Orchart Approval"
                textBlack={true}
                hideCloseButton
                footerContent={
                    <div className="flex flex-row">
                        <Button variant="ghost" onPress={handleCloseModal} className="mr-2">
                            Close
                        </Button>
                        <Button variant="solid" color="primary" onClick={handleSubmit} isLoading={isLoading}>
                            Submit
                        </Button>
                    </div>
                }
            >
                <div className="max-h-[70vh] overflow-y-auto pr-2">
                    <div className="grid gap-4">
                        {/* Company & Dept Configuration */}
                        <div className="grid grid-cols-2 gap-4 border-b pb-4">
                            <div className="grid gap-2">
                                <Select
                                    label="Company"
                                    labelPlacement="outside"
                                    placeholder="Pilih Company"
                                    selectedKeys={data.CompanyId ? [data.CompanyId] : []}
                                    onSelectionChange={(keys) => {
                                        const selectedKey = Array.from(keys)[0];
                                        setData('CompanyId', selectedKey || '');
                                    }}
                                >
                                    {companyOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </Select>
                                {errors.CompanyId && <span className="text-red-500 text-xs">{errors.CompanyId}</span>}
                            </div>

                            <div className="grid gap-2">
                                <Select
                                    label="Department"
                                    labelPlacement="outside"
                                    placeholder="Pilih Department"
                                    selectedKeys={data.DeptId ? [data.DeptId] : []}
                                    onSelectionChange={(keys) => {
                                        const selectedKey = Array.from(keys)[0];
                                        setData('DeptId', selectedKey || '');
                                    }}
                                >
                                    {departmentOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </Select>
                                {errors.DeptId && <span className="text-red-500 text-xs">{errors.DeptId}</span>}
                            </div>
                        </div>

                        {/* Level 1: Dept Head */}
                        <div className="border-b pb-4">
                            <h4 className="font-semibold text-sm text-[#063D56] mb-3">1. Department Head (DeptHead)</h4>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Input
                                        label="Name"
                                        labelPlacement="outside"
                                        value={data.DeptHeadName}
                                        placeholder="Dept Head Name"
                                        onChange={(e) => setData('DeptHeadName', e.target.value)}
                                    />
                                    {errors.DeptHeadName && <span className="text-red-500 text-xs">{errors.DeptHeadName}</span>}
                                </div>
                                <div className="grid gap-2">
                                    <Input
                                        label="Email"
                                        labelPlacement="outside"
                                        value={data.DeptHeadEmail}
                                        placeholder="Dept Head Email"
                                        onChange={(e) => setData('DeptHeadEmail', e.target.value)}
                                    />
                                    {errors.DeptHeadEmail && <span className="text-red-500 text-xs">{errors.DeptHeadEmail}</span>}
                                </div>
                            </div>
                            <div className="mt-4">
                                <CheckerInput
                                    value={data.DeptHeadChecker}
                                    onChange={(newVal) => setData('DeptHeadChecker', newVal)}
                                    options={checkerOptions}
                                />
                                {errors.DeptHeadChecker && <span className="text-red-500 text-xs">{errors.DeptHeadChecker}</span>}
                            </div>
                        </div>

                        {/* Level 2: Div Head */}
                        <div className="border-b pb-4">
                            <h4 className="font-semibold text-sm text-[#063D56] mb-3">2. Division Head (DivHead)</h4>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Input
                                        label="Name"
                                        labelPlacement="outside"
                                        value={data.DivHeadName}
                                        placeholder="Div Head Name"
                                        onChange={(e) => setData('DivHeadName', e.target.value)}
                                    />
                                    {errors.DivHeadName && <span className="text-red-500 text-xs">{errors.DivHeadName}</span>}
                                </div>
                                <div className="grid gap-2">
                                    <Input
                                        label="Email"
                                        labelPlacement="outside"
                                        value={data.DivHeadEmail}
                                        placeholder="Div Head Email"
                                        onChange={(e) => setData('DivHeadEmail', e.target.value)}
                                    />
                                    {errors.DivHeadEmail && <span className="text-red-500 text-xs">{errors.DivHeadEmail}</span>}
                                </div>
                            </div>
                            <div className="mt-4">
                                <CheckerInput
                                    value={data.DivHeadChecker}
                                    onChange={(newVal) => setData('DivHeadChecker', newVal)}
                                    options={checkerOptions}
                                />
                                {errors.DivHeadChecker && <span className="text-red-500 text-xs">{errors.DivHeadChecker}</span>}
                            </div>
                        </div>

                        {/* Level 3: Director */}
                        <div>
                            <h4 className="font-semibold text-sm text-[#063D56] mb-3">3. Director</h4>
                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Input
                                        label="Name"
                                        labelPlacement="outside"
                                        value={data.DirectorName}
                                        placeholder="Director Name"
                                        onChange={(e) => setData('DirectorName', e.target.value)}
                                    />
                                    {errors.DirectorName && <span className="text-red-500 text-xs">{errors.DirectorName}</span>}
                                </div>
                                <div className="grid gap-2">
                                    <Input
                                        label="Email"
                                        labelPlacement="outside"
                                        value={data.DirectorEmail}
                                        placeholder="Director Email"
                                        onChange={(e) => setData('DirectorEmail', e.target.value)}
                                    />
                                    {errors.DirectorEmail && <span className="text-red-500 text-xs">{errors.DirectorEmail}</span>}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CustomModal>
        </>
    );
}
