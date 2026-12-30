import { Autocomplete, AutocompleteItem, Button, Input, Select, SelectItem, useDisclosure, Chip } from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useEffect, useState, useMemo } from 'react';

import CustomModal from '@/Components/CustomModal';
import { IconPencil, IconPlus } from '@tabler/icons-react';
import axios from 'axios';
import callAPI from '@/config/callAPI';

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

export default function Edit({
    rt1,
    rt2,
    rt3,
    rowCompanyId,
    rowDeptId,
    refreshFunction,
    handleReload,
    checkerOptions = [],
    companyOptions = [],
    departmentOptions = []
}) {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [formData, setFormData] = useState({
        leafId: null,
        CompanyId: rowCompanyId || '',
        DeptId: rowDeptId || '',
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

    useEffect(() => {
        if (isOpen) {
            const fetchPromises = [];
            
            if (rt1) {
                // Fetch DeptHead
                fetchPromises.push(
                    axios.get(`/api/admin/orchart-approval`, {
                        params: { id: rt1 },
                        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
                    }).then(res => ({ type: 'rt1', data: res.data.result }))
                );

                // Fetch leaf node (where ReportTo = rt1) to get the leafId
                fetchPromises.push(
                    axios.get(`/api/admin/orchart-approval`, {
                        params: { report_to: rt1 },
                        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
                    }).then(res => ({ type: 'leaf', data: res.data.result }))
                );
            }
            if (rt2) {
                // Fetch DivHead
                fetchPromises.push(
                    axios.get(`/api/admin/orchart-approval`, {
                        params: { id: rt2 },
                        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
                    }).then(res => ({ type: 'rt2', data: res.data.result }))
                );
            }
            if (rt3) {
                // Fetch Director
                fetchPromises.push(
                    axios.get(`/api/admin/orchart-approval`, {
                        params: { id: rt3 },
                        headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
                    }).then(res => ({ type: 'rt3', data: res.data.result }))
                );
            }

            Promise.all(fetchPromises).then(results => {
                const newFormData = {
                    leafId: null,
                    CompanyId: rowCompanyId || '',
                    DeptId: rowDeptId || '',
                    DeptHeadName: '',
                    DeptHeadEmail: '',
                    DeptHeadChecker: [],
                    DivHeadName: '',
                    DivHeadEmail: '',
                    DivHeadChecker: [],
                    DirectorName: '',
                    DirectorEmail: '',
                };

                results.forEach(res => {
                    if (res.type === 'leaf' && res.data) {
                        newFormData.leafId = res.data.id;
                        if (res.data.CompanyId) newFormData.CompanyId = res.data.CompanyId;
                        if (res.data.DeptId) newFormData.DeptId = res.data.DeptId;
                    }
                    if (res.type === 'rt1' && res.data) {
                        newFormData.DeptHeadName = res.data.Name || '';
                        newFormData.DeptHeadEmail = res.data.Email || '';
                        newFormData.DeptHeadChecker = res.data.Checker ? res.data.Checker.split('; ').map(c => c.trim()) : [];
                    }
                    if (res.type === 'rt2' && res.data) {
                        newFormData.DivHeadName = res.data.Name || '';
                        newFormData.DivHeadEmail = res.data.Email || '';
                        newFormData.DivHeadChecker = res.data.Checker ? res.data.Checker.split('; ').map(c => c.trim()) : [];
                    }
                    if (res.type === 'rt3' && res.data) {
                        newFormData.DirectorName = res.data.Name || '';
                        newFormData.DirectorEmail = res.data.Email || '';
                    }
                });

                setFormData(newFormData);
            }).catch(err => {
                console.error('Failed to load levels data:', err);
            });
        }
    }, [isOpen, rt1, rt2, rt3, rowCompanyId, rowDeptId]);

    const handleUpdate = async () => {
        setIsLoading(true);
        setErrors({});

        try {
            const updatePromises = [];

            // 1. Update the Leaf record with the chosen CompanyId and DeptId
            if (formData.leafId) {
                updatePromises.push(
                    callAPI({
                        url: `/api/admin/orchart-approval/${formData.leafId}`,
                        method: 'POST',
                        token: true,
                        data: {
                            CompanyId: formData.CompanyId,
                            DeptId: formData.DeptId,
                            Name: '-',
                            Email: '-',
                            Position: '-',
                        }
                    })
                );
            }

            // 2. Update DeptHead, DivHead, and Director records
            // We set CompanyId and DeptId to null/empty for these parent nodes to prevent view duplication
            if (rt1) {
                updatePromises.push(
                    callAPI({
                        url: `/api/admin/orchart-approval/${rt1}`,
                        method: 'POST',
                        token: true,
                        data: {
                            CompanyId: '',
                            DeptId: '',
                            Name: formData.DeptHeadName,
                            Email: formData.DeptHeadEmail,
                            Position: 'DeptHead',
                            Checker: formData.DeptHeadChecker,
                        }
                    })
                );
            }

            if (rt2) {
                updatePromises.push(
                    callAPI({
                        url: `/api/admin/orchart-approval/${rt2}`,
                        method: 'POST',
                        token: true,
                        data: {
                            CompanyId: '',
                            DeptId: '',
                            Name: formData.DivHeadName,
                            Email: formData.DivHeadEmail,
                            Position: 'DivHead',
                            Checker: formData.DivHeadChecker,
                        }
                    })
                );
            }

            if (rt3) {
                updatePromises.push(
                    callAPI({
                        url: `/api/admin/orchart-approval/${rt3}`,
                        method: 'POST',
                        token: true,
                        data: {
                            CompanyId: '',
                            DeptId: '',
                            Name: formData.DirectorName,
                            Email: formData.DirectorEmail,
                            Position: 'Director',
                        }
                    })
                );
            }

            const responses = await Promise.all(updatePromises);
            const errorResponse = responses.find(r => r.error);

            if (errorResponse) {
                setErrors(errorResponse.data || {});
                showErrorToast('Failed to update. Please check form inputs.');
            } else {
                showSuccessToast('All approval levels updated successfully');
                if (refreshFunction) refreshFunction();
                if (handleReload) handleReload();
                onOpenChange(false);
            }
        } catch (error) {
            console.error('Update error:', error);
            showErrorToast('Failed to update data');
        } finally {
            setIsLoading(false);
        }
    };

    const handleCloseDialog = () => {
        setErrors({});
        onOpenChange(false);
    };

    return (
        <>
            <Button
                isIconOnly
                size="sm"
                variant="flat"
                color="primary"
                onPress={onOpen}
                aria-label="Edit Orchart Approval"
            >
                <IconPencil className="size-4" />
            </Button>
            <CustomModal
                isDismissable={false}
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                title="Update Orchart Approval"
                textBlack={true}
                hideCloseButton
                footerContent={
                    <div className="flex flex-row">
                        <Button variant="ghost" onPress={handleCloseDialog} className="mr-2">
                            Close
                        </Button>
                        <Button variant="solid" color="primary" onClick={handleUpdate} isLoading={isLoading}>
                            Update
                        </Button>
                    </div>
                }
            >
                <div className="max-h-[70vh] overflow-y-auto pr-2">
                    <div className="grid gap-4">
                        {/* Company & Dept Configuration */}
                        <div className="grid grid-cols-2 gap-4 border-b pb-4">
                            <Select
                                label="Company"
                                labelPlacement="outside"
                                placeholder="Pilih Company"
                                selectedKeys={formData.CompanyId ? [formData.CompanyId] : []}
                                onSelectionChange={(keys) => {
                                    const selectedKey = Array.from(keys)[0];
                                    setFormData(prev => ({ ...prev, CompanyId: selectedKey || '' }));
                                }}
                            >
                                {companyOptions.map((option) => (
                                    <SelectItem key={option.value} value={option.value}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </Select>

                            <Select
                                label="Department"
                                labelPlacement="outside"
                                placeholder="Pilih Department"
                                selectedKeys={formData.DeptId ? [formData.DeptId] : []}
                                onSelectionChange={(keys) => {
                                    const selectedKey = Array.from(keys)[0];
                                    setFormData(prev => ({ ...prev, DeptId: selectedKey || '' }));
                                }}
                            >
                                {departmentOptions.map((option) => (
                                    <SelectItem key={option.value} value={option.value}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </Select>
                        </div>

                        {/* Level 1: Dept Head */}
                        {rt1 && (
                            <div className="border-b pb-4">
                                <h4 className="font-semibold text-sm text-[#063D56] mb-3">1. Department Head (DeptHead)</h4>
                                <div className="grid grid-cols-2 gap-4">
                                    <Input
                                        label="Name"
                                        labelPlacement="outside"
                                        value={formData.DeptHeadName}
                                        placeholder="Dept Head Name"
                                        onChange={(e) => setFormData(prev => ({ ...prev, DeptHeadName: e.target.value }))}
                                    />
                                    <Input
                                        label="Email"
                                        labelPlacement="outside"
                                        value={formData.DeptHeadEmail}
                                        placeholder="Dept Head Email"
                                        onChange={(e) => setFormData(prev => ({ ...prev, DeptHeadEmail: e.target.value }))}
                                    />
                                </div>
                                <div className="mt-4">
                                    <CheckerInput
                                        value={formData.DeptHeadChecker}
                                        onChange={(newVal) => setFormData(prev => ({ ...prev, DeptHeadChecker: newVal }))}
                                        options={checkerOptions}
                                    />
                                </div>
                            </div>
                        )}

                        {/* Level 2: Div Head */}
                        {rt2 && (
                            <div className="border-b pb-4">
                                <h4 className="font-semibold text-sm text-[#063D56] mb-3">2. Division Head (DivHead)</h4>
                                <div className="grid grid-cols-2 gap-4">
                                    <Input
                                        label="Name"
                                        labelPlacement="outside"
                                        value={formData.DivHeadName}
                                        placeholder="Div Head Name"
                                        onChange={(e) => setFormData(prev => ({ ...prev, DivHeadName: e.target.value }))}
                                    />
                                    <Input
                                        label="Email"
                                        labelPlacement="outside"
                                        value={formData.DivHeadEmail}
                                        placeholder="Div Head Email"
                                        onChange={(e) => setFormData(prev => ({ ...prev, DivHeadEmail: e.target.value }))}
                                    />
                                </div>
                                <div className="mt-4">
                                    <CheckerInput
                                        value={formData.DivHeadChecker}
                                        onChange={(newVal) => setFormData(prev => ({ ...prev, DivHeadChecker: newVal }))}
                                        options={checkerOptions}
                                    />
                                </div>
                            </div>
                        )}

                        {/* Level 3: Director */}
                        {rt3 && (
                            <div className="pb-2">
                                <h4 className="font-semibold text-sm text-[#063D56] mb-3">3. Director</h4>
                                <div className="grid grid-cols-2 gap-4">
                                    <Input
                                        label="Name"
                                        labelPlacement="outside"
                                        value={formData.DirectorName}
                                        placeholder="Director Name"
                                        onChange={(e) => setFormData(prev => ({ ...prev, DirectorName: e.target.value }))}
                                    />
                                    <Input
                                        label="Email"
                                        labelPlacement="outside"
                                        value={formData.DirectorEmail}
                                        placeholder="Director Email"
                                        onChange={(e) => setFormData(prev => ({ ...prev, DirectorEmail: e.target.value }))}
                                    />
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </CustomModal>
        </>
    );
}
