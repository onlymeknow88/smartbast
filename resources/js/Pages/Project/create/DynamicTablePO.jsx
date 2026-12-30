import { Button, Checkbox, DatePicker, Input } from '@heroui/react';
import { PencilIcon, PlusIcon, TrashIcon, XMarkIcon } from '@heroicons/react/24/outline';
import { formatCurrency, formatDateTime, formatWithoutRupiah } from '@/lib/utils';
import { useEffect, useRef, useState } from 'react';

import { CalendarDate } from '@internationalized/date';
import { CheckIcon } from '@heroicons/react/24/solid';
import CustomDatePicker from '@/Components/CustomDatePicker';
import axios from 'axios';

// Utility functions (you'll need to implement these based on your needs)
// // const formatCurrency = (value, currency = 'IDR') => {
// //   if (!value) return '0';
// //   return new Intl.NumberFormat('id-ID', {
// //     style: 'currency',
// //     currency: currency === 'IDR' ? 'IDR' : 'USD',
// //     minimumFractionDigits: 0,
// //     maximumFractionDigits: 0,
// //   }).format(value);
// // };

// // const formatWithoutRupiah = (value) => {
// //   if (!value) return '0';
// //   return new Intl.NumberFormat('id-ID').format(value);
// // };

// // const formatDateTime = (date) => {
// //   if (!date) return '';
// //   const d = new Date(date);
// //   const year = d.getFullYear();
// //   const month = String(d.getMonth() + 1).padStart(2, '0');
// //   const day = String(d.getDate()).padStart(2, '0');
// //   const hours = String(d.getHours()).padStart(2, '0');
// //   const minutes = String(d.getMinutes()).padStart(2, '0');
// //   const seconds = String(d.getSeconds()).padStart(2, '0');
// //   return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
// // };

// const showErrorToast = (message, options = {}) => {
//   console.error(message);
//   // Implement your toast notification here
//   alert(message);
// };

const toCalendarDate = (isoString) => {
    if (!isoString) return null;
    const date = new Date(isoString);
    const year = date.getFullYear();
    const month = date.getMonth() + 1;
    const day = date.getDate();
    return new CalendarDate(year, month, day);
};

const DynamicTablePO = ({ setData, data, errorss = {}, onDataChange, saveImmediately }) => {
    const [columns, setColumns] = useState([]);
    const [errors, setErrors] = useState({});
    const [exchangeRate, setExchangeRate] = useState(null);
    const isInitialRender = useRef(true);

    // Initialize state with localStorage data
    const getInitialState = () => {
        try {
            const savedProject = JSON.parse(localStorage.getItem('Project')) || {};
            const savedRows = savedProject.project_pos || [];

            if (!Array.isArray(savedRows)) {
                console.warn('Invalid project_pos data in localStorage. Initializing as an empty array.');
                return [];
            }

            return savedRows;
        } catch (error) {
            console.error('Error parsing localStorage data:', error);
            return [];
        }
    };

    const generateId = () => `${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;

    const [rows, setRows] = useState(getInitialState);
    const [newRow, setNewRow] = useState({
        id: '',
        AgreementNum: '',
        PONum: '',
        OrderStatus: '',
        DateOrdered: '',
        DateReceived: '',
        TotalValue: 0,
    });
    const [editingRow, setEditingRow] = useState(null);
    const [selectedRows, setSelectedRows] = useState([]);

    // Set up columns
    useEffect(() => {
        setColumns([
            '#',
            'Transaction Code',
            <span key="po-no">
                PO No <span className="text-red-500">*</span>
            </span>,
            'Date Order',
            'Date Received',
            <span key="total-value">
                Total Value <span className="text-red-500">*</span>
            </span>,
            'Actions',
        ]);
    }, [data?.Currency]);

    // Update rows when data changes
    useEffect(() => {
        if (data?.project_pos) {
            setRows(data.project_pos);
            const totalValue = data.project_pos.reduce((sum, row) => sum + parseFloat(row.TotalValue || 0), 0);
            setData('ProjectValue', totalValue);
        }
    }, [data?.project_pos]);

    // Sync state with localStorage on changes
    useEffect(() => {
        const savedProject = JSON.parse(localStorage.getItem('Project')) || {};
        savedProject.project_pos = rows;
        localStorage.setItem('Project', JSON.stringify(savedProject));
    }, [rows]);

    const handleInputChange = (eOrValue, field, isEditing = false) => {
        const targetState = isEditing ? editingRow : newRow;
        const setState = isEditing ? setEditingRow : setNewRow;

        if (field === 'TotalValue') {
            const inputValue = eOrValue.target.value.replace(/[^\d]/g, '');
            const numericValue = inputValue ? parseFloat(inputValue) : 0;
            const maxValue = 999999999999;

            if (numericValue > maxValue) {
                showErrorToast('Warning: The value cannot exceed 999,999,999,999.');
                return;
            }

            const updatedState = { ...targetState, [field]: numericValue };
            setState(updatedState);
        } else if (field === 'DateReceived' || field === 'DateOrdered') {
            const updatedState = { ...targetState, [field]: eOrValue };
            setState(updatedState);
        } else {
            const updatedState = {
                ...targetState,
                [field]: eOrValue.target.value,
            };
            setState(updatedState);
        }
    };

    const startAddingNewRow = () => {
        setNewRow({
            id: generateId(),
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
                    DateReceived: newRow.DateReceived ? formatDateTime(newRow.DateReceived) : null,
                    DateOrdered: newRow.DateOrdered ? formatDateTime(newRow.DateOrdered) : null,
                };

                const updatedRows = [...rows, formattedRow];
                setRows(updatedRows);
                setData('project_pos', updatedRows);

                const newProjectValue = updatedRows.reduce((sum, row) => sum + parseFloat(row.TotalValue || 0), 0);

                if (saveImmediately) saveImmediately();
                setData('ProjectValue', newProjectValue);
                if (onDataChange) onDataChange(updatedRows);
                setNewRow(null);
            }
        }
    };

    const cancelNewRow = () => {
        setNewRow(null);
    };

    const startEditingRow = (row) => {
        setEditingRow({ ...row });
    };

    const saveEditedRow = () => {
        if (validateEditRow()) {
            if (editingRow) {
                const formatOrNull = (date) => {
                    try {
                        return date ? formatDateTime(date) : null;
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
                const newProjectValue = updatedRows.reduce((sum, row) => sum + parseFloat(row.TotalValue || 0), 0);

                setRows(updatedRows);
                if (saveImmediately) saveImmediately();
                setData('project_pos', updatedRows);
                setData('ProjectValue', newProjectValue);

                if (onDataChange) onDataChange(updatedRows);
                setEditingRow(null);
            }
        }
    };

    const cancelEditRow = () => {
        setEditingRow(null);
    };

    const deleteRow = (id) => {
        const updatedRows = rows.filter((row) => row.id !== id);
        setRows(updatedRows);
        if (onDataChange) onDataChange(updatedRows);
    };

    const validateNewRow = () => {
        const newErrors = {};
        if (!newRow.PONum) {
            newErrors['newRow.PONum'] = 'Transaction PO is required';
        }
        if (!newRow.TotalValue || newRow.TotalValue <= 0) {
            newErrors['newRow.TotalValue'] = 'Total Value must be greater than 0';
        }
        setErrors(newErrors);
        return Object.keys(newErrors).length === 0;
    };

    const validateEditRow = () => {
        const newErrors = {};
        if (!editingRow.PONum) {
            newErrors['editingRow.PONum'] = 'Transaction PO is required';
        }
        if (!editingRow.TotalValue || editingRow.TotalValue <= 0) {
            newErrors['editingRow.TotalValue'] = 'Total Value must be greater than 0';
        }
        setErrors(newErrors);
        return Object.keys(newErrors).length === 0;
    };

    const handleSelectAll = (checked) => {
        if (checked) {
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

    const handleBulkDelete = () => {
        const updatedRows = rows.filter((row) => !selectedRows.includes(row.id));
        setRows(updatedRows);
        setData('project_pos', updatedRows);

        const savedProject = JSON.parse(localStorage.getItem('Project')) || {};
        savedProject.project_pos = updatedRows;
        localStorage.setItem('Project', JSON.stringify(savedProject));

        setSelectedRows([]);
    };

    const getExchangeRate = async (currency) => {
        try {
            const res = await axios.get('/api/kurs');
            const result = res.data.result;

            const currencyData = result.find((item) => item.Currency === currency);

            if (!currencyData || !currencyData.Value || parseFloat(currencyData.Value) <= 0) {
                throw new Error('Invalid or missing exchange rate');
            }

            const rateValue = parseFloat(currencyData.Value);
            setExchangeRate(rateValue);
            return rateValue;
        } catch (error) {
            console.error('Error fetching exchange rate:', error.message);
            showErrorToast('Failed to fetch exchange rate. Please try again.');
            return null;
        }
    };

    // Helper function for date validation
    const isDateDisabled = (day, startDate) => {
        const normalizeDate = (date) => {
            if (!date) return null;
            const d = new Date(date);
            if (isNaN(d.getTime())) return null;
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        };

        const start = normalizeDate(startDate);
        const normalizedDay = normalizeDate(day);

        if (start && normalizedDay) {
            return normalizedDay < start;
        }
        return false;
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
                                            ariaLabel="Date Ordered"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2">
                                        <CustomDatePicker
                                            size="md"
                                            value={toCalendarDate(editingRow.DateReceived)}
                                            onChange={(date) => handleInputChange(date, 'DateReceived', true)}
                                            isDateUnavailable={(date) => isDateDisabled(date, data?.ExecutionTimeStart)}
                                            className="w-full"
                                            ariaLabel="Date Received"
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
                                                size="md"
                                                color="primary"
                                                variant="flat"
                                                onPress={() => startEditingRow(row)}
                                                aria-label={`Edit row ${index + 1}`}
                                            >
                                                <PencilIcon className="w-4 h-4" />
                                            </Button>
                                            <Button
                                                isIconOnly
                                                size="md"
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
                                        isInvalid={!!errors['newRow.PONum'] || !!errorss['project_pos.0.PONum']}
                                        errorMessage={
                                            errors['newRow.PONum'] ||
                                            (errorss['project_pos.0.PONum'] &&
                                                'The ProjectPO PO Num field is required.')
                                        }
                                        aria-label="New Transaction PO"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2">
                                    <CustomDatePicker
                                        size="md"
                                        value={toCalendarDate(newRow.DateOrdered)}
                                        onChange={(date) => handleInputChange(date, 'DateOrdered')}
                                        isDateUnavailable={(date) => isDateDisabled(date, data?.ExecutionTimeStart)}
                                        className="w-full"
                                        ariaLabel="New Date Ordered"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2">
                                    <CustomDatePicker
                                        size="md"
                                        value={toCalendarDate(newRow.DateReceived)}
                                        onChange={(date) => handleInputChange(date, 'DateReceived')}
                                        isDateUnavailable={(date) => isDateDisabled(date, data?.ExecutionTimeStart)}
                                        className="w-full"
                                        ariaLabel="New Date Received"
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
};

export default DynamicTablePO;
