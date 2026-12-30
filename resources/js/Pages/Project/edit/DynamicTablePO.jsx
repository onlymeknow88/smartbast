import { Button, Checkbox, Input } from '@heroui/react';
import { PencilIcon, PlusIcon, TrashIcon, XMarkIcon } from '@heroicons/react/24/outline';
import { formatCurrency, formatDateTime, formatWithoutRupiah } from '@/lib/utils';
import { forwardRef, useEffect, useImperativeHandle, useRef, useState } from 'react';

import { CalendarDate } from '@internationalized/date';
import { CheckIcon } from '@heroicons/react/24/solid';
import CustomDatePicker from '@/Components/CustomDatePicker';
import axios from 'axios';
import { toast } from 'sonner';

const showErrorToast = (message) => toast.error(message);

const isDateDisabled = (date, startDate) => {
    if (!startDate) return false;
    const start = new Date(startDate);
    const checkDate = new Date(date.year, date.month - 1, date.day);
    return checkDate < start;
};

const toCalendarDate = (isoString) => {
    if (!isoString) return null;
    const date = new Date(isoString);
    const year = date.getFullYear();
    const month = date.getMonth() + 1;
    const day = date.getDate();
    return new CalendarDate(year, month, day);
};

const DynamicTablePO = forwardRef(({ setData, data }, ref) => {
    const [errors, setErrors] = useState({});
    const [columns, setColumns] = useState([]);
    const [totalValue, setTotalValue] = useState(0);
    const [rows, setRows] = useState(data?.project_pos || []);
    const [newRow, setNewRow] = useState(null);
    const [editingRow, setEditingRow] = useState(null);
    const [exchangeRate, setExchangeRate] = useState(null);
    const [selectedRows, setSelectedRows] = useState([]);
    
    // Track if we're in the middle of a manual operation (delete, add, edit)
    // This prevents race conditions from parent data sync
    const isManualOperationRef = useRef(false);

    // Expose getCurrentRows method to parent component
    useImperativeHandle(ref, () => ({
        getCurrentRows: () => {
            console.log('📦 DynamicTablePO.getCurrentRows() called, returning:', rows);
            console.log('📦 Current rows IDs:', rows.map(r => r.id));
            return rows;
        }
    }));

    useEffect(() => {
        setColumns([
            '#',
            'Transaction Code',
            <span key="po-no">
                PO No <span className="text-red-500">*</span>
            </span>,
            'Date Order',
            'Date Received',
            'Total Value',
            'Actions',
        ]);
    }, [data.Currency]);

    const handleInputChange = (eOrValue, field, isEditing = false) => {
        const targetState = isEditing ? editingRow : newRow;

        if (field === 'TotalValue') {
            const inputValue = eOrValue.target.value.replace(/[^\d]/g, '');
            const numericValue = inputValue ? parseFloat(inputValue) : 0;
            const maxValue = 999999999999;

            if (numericValue > maxValue) {
                showErrorToast('Warning: The value cannot exceed 999,999,999,999.');
                return;
            }

            const updatedState = { ...targetState, [field]: numericValue };
            isEditing ? setEditingRow(updatedState) : setNewRow(updatedState);
        } else if (field === 'DateReceived' || field === 'DateOrdered') {
            const updatedState = { ...targetState, [field]: eOrValue };
            isEditing ? setEditingRow(updatedState) : setNewRow(updatedState);
        } else {
            const updatedState = {
                ...targetState,
                [field]: eOrValue.target.value,
            };
            isEditing ? setEditingRow(updatedState) : setNewRow(updatedState);
        }
    };

    const startAddingNewRow = () => {
        setNewRow({
            id: Date.now().toString(), // Generate unique ID
            AgreementNum: '',
            PONum: '',
            OrderStatus: '',
            DateOrdered: '',
            DateReceived: '',
            TotalValue: 0,
        });
    };

    const saveNewRow = () => {
        if (validateNewRow()) {
            if (newRow) {
                const formattedRow = {
                    ...newRow,
                    DateReceived: newRow.DateReceived ? formatDateTime(newRow.DateReceived) : '',
                    DateOrdered: newRow.DateOrdered ? formatDateTime(newRow.DateOrdered) : '',
                };

                const updatedRows = [...rows, formattedRow];
                setRows(updatedRows);
                setData('project_pos', updatedRows);
                setNewRow(null);
                // Clear errors after successful save
                setErrors({});
            }
        }
    };

    const cancelNewRow = () => {
        setNewRow(null);
        setErrors({}); // Clear errors when canceling
    };

    const startEditingRow = (row) => {
        setEditingRow({ ...row });
        setErrors({}); // Clear errors when starting edit
    };

    const saveEditedRow = () => {
        if (validateEditRow()) {
            if (editingRow) {
                const formatOrNull = (date) => {
                    try {
                        return date ? formatDateTime(date) : '';
                    } catch (error) {
                        console.error('Invalid date:', date, error);
                        return null;
                    }
                };

                const formattedRow = {
                    ...editingRow,
                    DateReceived: editingRow.DateReceived ? formatOrNull(editingRow.DateReceived) : '',
                    DateOrdered: editingRow.DateOrdered ? formatOrNull(editingRow.DateOrdered) : '',
                };

                const updatedRows = rows.map((row) => (row.id === editingRow.id ? formattedRow : row));

                setRows(updatedRows);
                setData('project_pos', updatedRows);
                setEditingRow(null);
                setErrors({}); // Clear errors after successful save
            }
        }
    };

    const cancelEditRow = () => {
        setEditingRow(null);
        setErrors({}); // Clear errors when canceling
    };

    const deleteProjectPO = async (id) => {
        const url = `/api/demo/transaction/${id}/projectpo/destroy`;
        return callAPI({
            url,
            method: 'DELETE',
            token: true,
            data: data,
        });
    };

    const deleteRow = async (id) => {
        isManualOperationRef.current = true;
        try {
            console.log('🗑️ Deleting row with id:', id);
            console.log('📊 Current rows before delete:', rows);
            console.log('📊 Current data.project_pos before delete:', data?.project_pos);
            
            const rowToDelete = rows.find((row) => row.id === id);
            
            // Check if this is an existing database row (numeric ID) or a new temporary row (string ID from Date.now())
            const isExistingRow = typeof id === 'number' || (typeof id === 'string' && !isNaN(parseInt(id)) && !id.includes('-'));
            
            if (isExistingRow && rowToDelete) {
                console.log('🔄 Calling API to delete existing row from database...');
                const response = await deleteProjectPO(id);
                console.log('✅ API delete response:', response);
            } else {
                console.log('⚡ Skipping API call for new unsaved row');
            }
            
            const updatedRows = rows.filter((row) => row.id !== id);
            
            console.log('✅ Updated rows after filter:', updatedRows);
            console.log('✅ Updated rows IDs:', updatedRows.map(r => r.id));
            console.log('✅ Updating both local and parent state...');
            
            // Update local state first
            setRows(updatedRows);
            
            // CRITICAL: Force immediate parent data update with latest filtered data
            // This ensures handleSubmit gets the correct data
            setData('project_pos', updatedRows);
            
            console.log('✅ Delete operation completed');
            console.log('📊 New rows count:', updatedRows.length);
            console.log('📊 Parent data should now have:', updatedRows.map(r => r.id));
        } catch (error) {
            console.error('❌ Error deleting row:', error);
            console.error('Error details:', error.response?.data || error.message);
            showErrorToast('Failed to delete row. Please try again.');
        } finally {
            // Reset flag after operation completes
            setTimeout(() => {
                isManualOperationRef.current = false;
            }, 100);
        }
    };

    const handleDelete = async (rowIndex) => {
        const rowToDelete = rows[rowIndex];
        if (rowToDelete) {
            await deleteRow(rowToDelete.id);
        }
    };

    const getExchangeRate = async (currency) => {
        try {
            const res = await axios.get('/api/kurs');
            const result = res.data.result;

            const currencyData = result.find((item) => item.Currency === currency);

            if (!currencyData || !currencyData.Value || parseFloat(currencyData.Value) <= 0) {
                throw new Error('Invalid or missing exchange rate');
            }

            return parseFloat(currencyData.Value);
        } catch (error) {
            console.error('Error fetching exchange rate:', error.message);
            showErrorToast('Failed to fetch exchange rate. Please try again.');
            return null;
        }
    };

    // Calculate total value and update ProjectValue based on currency
    useEffect(() => {
        const calculatedTotalValue = rows.reduce((sum, row) => sum + parseFloat(row.TotalValue || 0), 0);
        setData('ProjectValue', calculatedTotalValue);
    }, [rows, setData]);

    const validateNewRow = () => {
        const newErrors = {};
        if (!newRow?.PONum) {
            newErrors['newRow.PONum'] = 'Transaction PO is required';
        }
        if (!newRow?.TotalValue || newRow.TotalValue <= 0) {
            newErrors['newRow.TotalValue'] = 'Total Value must be greater than 0';
        }
        setErrors(newErrors);
        return Object.keys(newErrors).length === 0;
    };

    const validateEditRow = () => {
        const newErrors = {};
        if (!editingRow?.PONum) {
            newErrors['editingRow.PONum'] = 'Transaction PO is required';
        }
        if (!editingRow?.TotalValue || editingRow.TotalValue <= 0) {
            newErrors['editingRow.TotalValue'] = 'Total Value must be greater than 0';
        }
        setErrors(newErrors);
        return Object.keys(newErrors).length === 0;
    };

    const handleSelectAll = (e) => {
        if (e.target.checked) {
            setSelectedRows(rows.map((row) => row.id));
        } else {
            setSelectedRows([]);
        }
    };

    const handleRowSelect = (id) => {
        if (selectedRows.includes(id)) {
            setSelectedRows(selectedRows.filter((rowId) => rowId !== id));
        } else {
            setSelectedRows([...selectedRows, id]);
        }
    };

    const deleteALLProjectPos = async (data) => {
        const url = `/api/demo/transaction/project-po/delete-all`;
        return callAPI({
            url,
            method: 'post',
            token: true,
            data: data,
        });
    };

    const handleBulkDelete = async () => {
        isManualOperationRef.current = true;
        try {
            // Filter to get only existing database rows (not new unsaved rows)
            const existingRowIds = selectedRows.filter(id => {
                const isExisting = typeof id === 'number' || (typeof id === 'string' && !isNaN(parseInt(id)) && !id.includes('-'));
                return isExisting;
            });
            
            // Only call API if there are existing rows to delete
            if (existingRowIds.length > 0) {
                console.log('🔄 Calling API to delete existing rows:', existingRowIds);
                await deleteALLProjectPos({ ids: existingRowIds });
            } else {
                console.log('⚡ No existing rows to delete from database');
            }
            
            const updatedRows = rows.filter((row) => !selectedRows.includes(row.id));
            
            // Update local state and parent data
            setRows(updatedRows);
            setData('project_pos', updatedRows);
            setSelectedRows([]);
            
            console.log(`✅ ${selectedRows.length} row(s) deleted successfully`);
        } catch (error) {
            console.error('❌ Error during bulk delete:', error);
            console.error('Error details:', error.response?.data || error.message);
            showErrorToast('Failed to delete selected rows. Please try again.');
        } finally {
            setTimeout(() => {
                isManualOperationRef.current = false;
            }, 100);
        }
    };

    return (
        <div className="w-full">
            <div className="overflow-x-auto">
                <table className="min-w-full border-collapse border border-gray-300">
                    <thead>
                        <tr className="bg-blue-900">
                            <th className="border border-gray-300 p-2 text-left text-sm font-semibold text-white">
                                <Checkbox
                                    isSelected={selectedRows.length === rows.length && rows.length > 0}
                                    onValueChange={handleSelectAll}
                                    aria-label="Select all rows"
                                />
                            </th>
                            {columns.map((column, index) => (
                                <th
                                    key={index}
                                    className="border border-gray-300 p-2 text-left text-sm font-semibold text-white"
                                >
                                    {column}
                                </th>
                            ))}
                        </tr>
                    </thead>

                    <tbody>
                        {rows.map((row, index) =>
                            editingRow && editingRow.id === row.id ? (
                                // Editing Row
                                <tr key={index} className="hover:bg-gray-50">
                                    <td className="border border-gray-300 p-2 text-md w-10"></td>
                                    <td className="border border-gray-300 p-2 text-md">{index + 1}</td>
                                    <td className="border border-gray-300 p-2">
                                        <Input
                                            size="md"
                                            value={editingRow.AgreementNum || ''}
                                            onValueChange={(value) => {
                                                const e = { target: { value } };
                                                handleInputChange(e, 'AgreementNum', true);
                                            }}
                                            placeholder="Transaction Code"
                                            aria-label="Transaction Code"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2">
                                        <Input
                                            size="md"
                                            value={editingRow.PONum || ''}
                                            onValueChange={(value) => {
                                                const e = { target: { value } };
                                                handleInputChange(e, 'PONum', true);
                                            }}
                                            placeholder="Transaction PO"
                                            isInvalid={!!errors['editingRow.PONum']}
                                            errorMessage={errors['editingRow.PONum']}
                                            aria-label="Transaction PO"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2">
                                        <CustomDatePicker
                                            size="md"
                                            value={toCalendarDate(editingRow.DateOrdered)}
                                            onChange={(date) => handleInputChange(date, 'DateOrdered', true)}
                                            isDateUnavailable={(date) => isDateDisabled(date, data?.ExecutionTimeStart)}
                                            className="w-full"
                                            aria-label="Date Ordered"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2">
                                        <CustomDatePicker
                                            size="md"
                                            value={toCalendarDate(editingRow.DateReceived)}
                                            onChange={(date) => handleInputChange(date, 'DateReceived', true)}
                                            isDateUnavailable={(date) => isDateDisabled(date, data?.ExecutionTimeStart)}
                                            className="w-full"
                                            aria-label="Date Received"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2">
                                        <Input
                                            size="md"
                                            variant="bordered"
                                            value={formatWithoutRupiah(editingRow.TotalValue || 0)}
                                            onValueChange={(value) => {
                                                const e = { target: { value } };
                                                handleInputChange(e, 'TotalValue', true);
                                            }}
                                            placeholder="Total Value"
                                            isInvalid={!!errors['editingRow.TotalValue']}
                                            errorMessage={errors['editingRow.TotalValue']}
                                            aria-label="Total Value"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2">
                                        <div className="flex space-x-1">
                                            <Button
                                                isIconOnly
                                                size="sm"
                                                color="success"
                                                variant="flat"
                                                onPress={saveEditedRow}
                                                aria-label="Save changes"
                                            >
                                                <CheckIcon className="w-4 h-4" />
                                            </Button>
                                            <Button
                                                isIconOnly
                                                size="sm"
                                                color="danger"
                                                variant="flat"
                                                onPress={cancelEditRow}
                                                aria-label="Cancel editing"
                                            >
                                                <XMarkIcon className="w-4 h-4" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ) : (
                                // Regular Row
                                <tr key={index} className="hover:bg-gray-100">
                                    <td className="border border-gray-300 p-2 text-md w-10">
                                        <Checkbox
                                            isSelected={selectedRows.includes(row.id)}
                                            onValueChange={() => handleRowSelect(row.id)}
                                            aria-label={`Select row ${index + 1}`}
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2 text-md w-10">{index + 1}</td>
                                    <td className="border border-gray-300 p-2 text-md w-40">{row.AgreementNum}</td>
                                    <td className="border border-gray-300 p-2 text-md w-40">{row.PONum}</td>
                                    <td className="border border-gray-300 p-2 text-md w-40">{row.DateOrdered}</td>
                                    <td className="border border-gray-300 p-2 text-md w-40">{row.DateReceived}</td>
                                    <td className="border border-gray-300 p-2 text-md w-40">
                                        {formatCurrency(row.TotalValue, data?.Currency)}
                                    </td>
                                    <td className="border border-gray-300 p-2 text-md w-24">
                                        <div className="flex space-x-1">
                                            <Button
                                                isIconOnly
                                                size="sm"
                                                color="primary"
                                                variant="flat"
                                                onPress={() => startEditingRow(row)}
                                                aria-label={`Edit row ${index + 1}`}
                                            >
                                                <PencilIcon className="w-4 h-4" />
                                            </Button>
                                            <Button
                                                isIconOnly
                                                size="sm"
                                                color="danger"
                                                variant="flat"
                                                onPress={() => deleteRow(row.id)}
                                                aria-label={`Delete row ${index + 1}`}
                                            >
                                                <TrashIcon className="w-4 h-4" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ),
                        )}

                        {/* New Row Input */}
                        {newRow && (
                            <tr>
                                <td className="border border-gray-300 p-2 text-md w-10"></td>
                                <td className="border border-gray-300 p-2 text-md w-10">{rows.length + 1}</td>
                                <td className="border border-gray-300 p-2">
                                    <Input
                                        size="md"
                                        value={newRow.AgreementNum || ''}
                                        onValueChange={(value) => {
                                            const e = { target: { value } };
                                            handleInputChange(e, 'AgreementNum');
                                        }}
                                        placeholder="Transaction Code"
                                        className="bg-white"
                                        aria-label="New Transaction Code"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2">
                                    <Input
                                        size="md"
                                        value={newRow.PONum || ''}
                                        onValueChange={(value) => {
                                            const e = { target: { value } };
                                            handleInputChange(e, 'PONum');
                                        }}
                                        placeholder="Transaction PO"
                                        isInvalid={!!errors['newRow.PONum']}
                                        errorMessage={errors['newRow.PONum']}
                                        aria-label="New Transaction PO"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2">
                                    <DatePicker
                                        size="md"
                                        value={toCalendarDate(newRow.DateOrdered)}
                                        onChange={(date) => handleInputChange(date, 'DateOrdered')}
                                        isDateUnavailable={(date) => isDateDisabled(date, data?.ExecutionTimeStart)}
                                        className="w-full"
                                        aria-label="New Date Ordered"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2">
                                    <DatePicker
                                        size="md"
                                        value={toCalendarDate(newRow.DateReceived)}
                                        onChange={(date) => handleInputChange(date, 'DateReceived')}
                                        isDateUnavailable={(date) => isDateDisabled(date, data?.ExecutionTimeStart)}
                                        className="w-full"
                                        aria-label="New Date Received"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2">
                                    <Input
                                        size="md"
                                        value={formatWithoutRupiah(newRow.TotalValue || 0)}
                                        onValueChange={(value) => {
                                            const e = { target: { value } };
                                            handleInputChange(e, 'TotalValue');
                                        }}
                                        placeholder="Total Value"
                                        isInvalid={!!errors['newRow.TotalValue']}
                                        errorMessage={errors['newRow.TotalValue']}
                                        aria-label="New Total Value"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2">
                                    <div className="flex space-x-1">
                                        <Button
                                            isIconOnly
                                            size="sm"
                                            color="success"
                                            variant="flat"
                                            onPress={saveNewRow}
                                            aria-label="Save new row"
                                        >
                                            <CheckIcon className="w-4 h-4" />
                                        </Button>
                                        <Button
                                            isIconOnly
                                            size="sm"
                                            color="danger"
                                            variant="flat"
                                            onPress={cancelNewRow}
                                            aria-label="Cancel new row"
                                        >
                                            <XMarkIcon className="w-4 h-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        )}

                        {/* Total Row */}
                        <tr className="bg-gray-100 font-semibold">
                            <td className="border border-gray-300 p-2 text-md text-right font-bold" colSpan="5">
                                Total
                            </td>
                            <td className="border border-gray-300 p-2 text-md text-right font-bold">
                                {data?.Currency || 'IDR'}
                            </td>
                            <td className="border border-gray-300 p-2 text-md font-bold">
                                {formatCurrency(data?.ProjectValue, data?.Currency)}
                            </td>
                            <td className="border border-gray-300 p-2"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {/* Action Buttons */}
            <div className="flex justify-start mt-4 gap-2">
                <Button
                    color="primary"
                    startContent={<PlusIcon className="w-4 h-4" />}
                    onPress={startAddingNewRow}
                    isDisabled={!!newRow || !!editingRow}
                >
                    Add New Row
                </Button>

                {selectedRows.length > 0 && (
                    <Button color="danger" startContent={<TrashIcon className="w-4 h-4" />} onPress={handleBulkDelete}>
                        Delete Selected ({selectedRows.length})
                    </Button>
                )}
            </div>
        </div>
    );
});

DynamicTablePO.displayName = 'DynamicTablePO';

export default DynamicTablePO;
