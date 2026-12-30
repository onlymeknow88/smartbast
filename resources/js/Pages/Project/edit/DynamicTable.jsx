import { formatCurrency, formatWithoutRupiah } from '@/lib/utils';
import {
    ArrowDownTrayIcon,
    ArrowUpTrayIcon,
    PencilIcon,
    PlusIcon,
    TrashIcon,
    XMarkIcon,
} from '@heroicons/react/24/outline';
import { Button, Card, CardBody, Checkbox, Input, Select, SelectItem, Spinner, Autocomplete, AutocompleteItem } from '@heroui/react';
import { forwardRef, useCallback, useEffect, useImperativeHandle, useRef, useState } from 'react';

import { CheckIcon } from '@heroicons/react/24/solid';
import axios from 'axios';
import { toast } from 'sonner';

const cn = (...classes) => classes.filter(Boolean).join(' ');

const showErrorToast = (message) => toast.error(message);

const DynamicTable = forwardRef(({ setData, data, units }, ref) => {
    const [errors, setErrors] = useState({});
    const [columns, setColumns] = useState([]);
    const [isLoading, setIsLoading] = useState(false);
    const generateId = () => `${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
    const fileInputRef = useRef(null);

    // Expose getCurrentRows method to parent component
    useImperativeHandle(ref, () => ({
        getCurrentRows: () => {
            console.log('📦 DynamicTable.getCurrentRows() called, returning:', rows);
            console.log('📦 Current rows IDs:', rows.map(r => r.id));
            return rows;
        }
    }));

    useEffect(() => {
        setColumns([
            '#',
            <span key="group">
                Komponen Biaya <span className="text-red-500">*</span>
            </span>,
            'Quantity',
            <span key="unit">
                Unit <span className="text-red-500">*</span>
            </span>,
            <span key="unit-price">
                {`Unit Price ${data?.Currency === 'IDR' ? '(Rp)' : '(USD)'}`} <span className="text-red-500">*</span>
            </span>,
            <span key="subtotal">
                {`Sub Total ${data?.Currency === 'IDR' ? '(Rp)' : '(USD)'}`} <span className="text-red-500">*</span>
            </span>,
            'Actions',
        ]);
    }, [data?.Currency]);

    // Function to calculate Subtotal
    const calculateSubtotal = useCallback((target, unitPriceRP) => {
        const parsedTarget = parseFloat(target) || 0;
        const parsedUnitPriceRP = parseFloat(unitPriceRP) || 0;
        return parsedTarget * parsedUnitPriceRP;
    }, []);

    // Initialize rows from props once on mount
    const [rows, setRows] = useState(() => {
        if (data?.worksheet_projects && Array.isArray(data.worksheet_projects)) {
            return data.worksheet_projects.map((row) => ({
                ...row,
                SubTotal: (parseFloat(row.Target || 0) * parseFloat(row.UnitPriceRP || 0)) || 0,
            }));
        }
        return [];
    });

    const [newRow, setNewRow] = useState(null);
    const [editingRow, setEditingRow] = useState(null);
    const [isEditActive, setEditActive] = useState(false);
    const [totalAmount, setTotalAmount] = useState(0);

    useEffect(() => {
        const newTotal = rows.reduce((sum, row) => sum + (row.SubTotal || 0), 0);
        setTotalAmount(newTotal);
    }, [rows]);

    const handleInputChange = (eOrValue, field, isEditing = false) => {
        const targetState = isEditing ? editingRow : newRow;

        if (field === 'Unit') {
            const isValidValue = units.some((unit) => unit.value === eOrValue);
            const updatedState = {
                ...targetState,
                [field]: isValidValue ? eOrValue : units[0]?.value || '',
            };
            isEditing ? setEditingRow(updatedState) : setNewRow(updatedState);
        } else if (field === 'UnitPriceRP') {
            const inputValue = eOrValue.target.value.replace(/[^\d]/g, '');
            const numericValue = inputValue ? parseFloat(inputValue) : null;

            const maxValue = 999999999999;
            if (numericValue > maxValue) {
                showErrorToast('Warning: The value cannot exceed 999,999,999,999.', {
                    style: {
                        background: '#f31260',
                        color: '#FFFFFF',
                        border: '1px solid #FF0000',
                    },
                    className: 'custom-error-toast',
                });
                return;
            }

            const Target = targetState.Target || 0;
            const subTotal = numericValue * Target;

            const updatedState = {
                ...targetState,
                [field]: numericValue,
                SubTotal: subTotal || 0,
            };

            isEditing ? setEditingRow(updatedState) : setNewRow(updatedState);
        } else if (field === 'Target') {
            const inputValue = eOrValue.target.value.replace(/[^\d]/g, '');
            const numericValue = inputValue ? parseFloat(inputValue) : 0;

            const unitPriceRP = targetState.UnitPriceRP || 0;
            const total = numericValue * unitPriceRP;

            const updatedState = {
                ...targetState,
                [field]: numericValue,
                SubTotal: total || 0,
            };

            isEditing ? setEditingRow(updatedState) : setNewRow(updatedState);
        } else if (field === 'Group' || field === 'CostComponent') {
            const value = eOrValue.target.value;

            let updatedState;
            if (field === 'Group') {
                updatedState = {
                    ...targetState,
                    [field]: value,
                    CostComponent: value ? targetState.CostComponent : '',
                };
            } else if (field === 'CostComponent') {
                updatedState = {
                    ...targetState,
                    [field]: value,
                    Group: !value && targetState.Group ? '' : targetState.Group,
                };
            }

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
            id: '',
            Group: '',
            CostComponent: '',
            Target: '',
            Unit: '',
            UnitPriceRP: 0,
        });
    };

    const saveNewRow = () => {
        if (validateNewRow()) {
            if (newRow) {
                const isGroupHeader =
                    newRow.CostComponent &&
                    (newRow.Target === '' || newRow.Target === 0) &&
                    !newRow.Unit &&
                    (!newRow.UnitPriceRP || newRow.UnitPriceRP === 0);

                let updatedGroup;

                if (isGroupHeader) {
                    updatedGroup = newRow.CostComponent;
                } else {
                    const currentGroup =
                        rows
                            .slice()
                            .reverse()
                            .find((row) => row.Group)?.Group || '';

                    updatedGroup =
                        newRow.CostComponent && newRow.Target !== '' && newRow.Unit && newRow.UnitPriceRP !== 0
                            ? currentGroup
                            : newRow.CostComponent === ''
                              ? currentGroup
                              : '';
                }

                const formattedRow = {
                    ...newRow,
                    id: generateId(),
                    Group: updatedGroup,
                    CostComponent:
                        updatedGroup && newRow.Target === '' && !newRow.Unit && newRow.UnitPriceRP === 0
                            ? ''
                            : newRow.CostComponent,
                    Target: newRow.Target === '' ? 0 : parseFloat(newRow.Target),
                    UnitPriceRP: newRow.UnitPriceRP === 0 ? null : parseFloat(newRow.UnitPriceRP),
                };

                const updatedRows = [...rows, formattedRow];
                setRows(updatedRows);
                setData('worksheet_projects', updatedRows);
                setNewRow(null);
            }
        }
    };

    const cancelNewRow = () => {
        setNewRow(null);
    };

    const startEditingRow = (row) => {
        setEditActive(true);
        setEditingRow({ ...row });
    };

    const saveEditedRow = () => {
        if (!editingRow) {
            console.error('No row is currently being edited');
            return;
        }

        const isGroupHeader =
            editingRow.CostComponent &&
            (editingRow.Target === '' || editingRow.Target === 0) &&
            !editingRow.Unit &&
            (!editingRow.UnitPriceRP || editingRow.UnitPriceRP === 0);

        let updatedGroup;

        if (isGroupHeader) {
            updatedGroup = editingRow.Group || editingRow.CostComponent;
        } else {
            const currentGroup =
                rows
                    .slice()
                    .reverse()
                    .find((row) => row.Group)?.Group || '';

            if (
                editingRow.CostComponent &&
                editingRow.Target !== '' &&
                editingRow.Unit &&
                editingRow.UnitPriceRP !== 0
            ) {
                updatedGroup = editingRow.Group || currentGroup;
            } else if (editingRow.CostComponent === '') {
                updatedGroup = editingRow.Group || currentGroup;
            } else {
                updatedGroup = editingRow.Group || '';
            }
        }

        const formattedRow = {
            ...editingRow,
            Group: updatedGroup,
            CostComponent: editingRow.CostComponent,
            Target: editingRow.Target === '' ? 0 : parseFloat(editingRow.Target),
            UnitPriceRP: editingRow.UnitPriceRP === 0 ? null : parseFloat(editingRow.UnitPriceRP),
        };

        const updatedRows = rows.map((row) => (row.id === editingRow.id ? formattedRow : row));

        setRows(updatedRows);
        setData('worksheet_projects', updatedRows);
        setEditingRow(null);
        setEditActive(false);
    };

    const cancelEditRow = () => {
        setEditingRow(null);
        setEditActive(false);
    };

    // Fixed deleteRow function
    const deleteRow = async (rowId) => {
        try {
            console.log('🗑️ Deleting worksheet row with id:', rowId);
            console.log('📊 Current rows before delete:', rows);
            console.log('📊 Current data.worksheet_projects before delete:', data?.worksheet_projects);
            
            const rowToDelete = rows.find((row) => row.id === rowId);
            if (rowToDelete) {
                // Check if this is an existing database row (numeric ID) or new row (string ID with timestamp/uuid pattern)
                const isExistingRow = typeof rowId === 'number' || (typeof rowId === 'string' && !isNaN(parseInt(rowId)) && !rowId.includes('-'));
                
                if (isExistingRow) {
                    console.log('🔄 Calling API to delete existing row from database...');
                    await deleteWorksheetProject(rowId);
                } else {
                    console.log('⚡ Skipping API call for new unsaved row');
                }

                // Update local state
                const updatedRows = rows.filter((row) => row.id !== rowId);
                console.log('✅ Updated rows after filter:', updatedRows);
                
                // Update local state and parent data
                setRows(updatedRows);
                setData('worksheet_projects', updatedRows);
                
                console.log('✅ Delete completed successfully');
            }
        } catch (error) {
            console.error('❌ Error deleting row:', error);
            console.error('Error details:', error.response?.data || error.message);
            showErrorToast('Failed to delete row. Please try again.');
        }
    };

    async function deleteWorksheetProject(rowId) {
        const url = `/api/demo/transaction/${rowId}/worksheet-project/destroy`;
        return callAPI({
            url,
            method: 'DELETE',
            token: true,
        });
    }

    const handleDelete = async (rowIndex) => {
        const rowToDelete = rows[rowIndex];
        if (rowToDelete) {
            await deleteRow(rowToDelete.id);
        }
    };

    const validateNewRow = () => {
        const newErrors = {};
        if (!newRow.Group && !newRow.CostComponent) {
            newErrors['newRow.Group'] = 'Group is required';
        }
        setErrors(newErrors);
        return Object.keys(newErrors).length === 0;
    };

    const validateEditRow = () => {
        const newErrors = {};
        if (!editingRow.CostComponent) {
            newErrors['editingRow.CostComponent'] = 'Komponen Biaya is required';
        }
        setErrors(newErrors);
        return Object.keys(newErrors).length === 0;
    };

    const handleFileUpload = async (event) => {
        const file = event.target.files[0];
        if (!file) return;

        setIsLoading(true);

        const formData = new FormData();
        formData.append('file', file);

        const token = localStorage.getItem('token');

        try {
            const response = await axios.post('/api/parse-excel', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    Authorization: `Bearer ${token}`,
                },
            });

            if (response.data.success) {
                const excelData = response.data.data;
                let currentGroup = null;

                const formattedRows = excelData.map((row) => {
                    const Target = row['Quantity'] || 0;
                    const unitPrice = row['Unit Rate'] || null;
                    const subTotal = Target * unitPrice;

                    if (row['Komponen Biaya'] && Target === 0 && !row['Unit'] && !unitPrice) {
                        currentGroup = row['Komponen Biaya'];
                        return {
                            id: generateId(),
                            Group: currentGroup,
                            CostComponent: '',
                            Target: 0,
                            Unit: null,
                            UnitPriceRP: null,
                            SubTotal: null,
                        };
                    } else {
                        return {
                            id: generateId(),
                            Group: currentGroup || '',
                            CostComponent: row['Komponen Biaya'] || '',
                            Target: Target,
                            Unit: row['Unit'] || '',
                            UnitPriceRP: unitPrice,
                            SubTotal: subTotal,
                        };
                    }
                });

                const newTotal = formattedRows.reduce((sum, row) => sum + (row.SubTotal || 0), 0);
                setTotalAmount(newTotal);

                setRows((prevRows) => {
                    const updatedRows = [...prevRows, ...formattedRows];
                    return updatedRows;
                });

                setData('worksheet_projects', [...rows, ...formattedRows]);

                if (fileInputRef.current) {
                    fileInputRef.current.value = '';
                }
                setNewRow(null);
            } else {
                setErrors({ file: response.data.message || 'Error parsing Excel file' });
            }
        } catch (error) {
            setErrors({ file: error.response?.data?.message || 'Error uploading file' });
        } finally {
            setIsLoading(false);
        }
    };

    const [selectedRows, setSelectedRows] = useState([]);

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

    async function deleteALLWorksheetProject(data) {
        const url = `/api/demo/transaction/worksheet-project/delete-all`;
        return callAPI({
            url,
            method: 'post',
            token: true,
            data: data,
        });
    }

    const handleBulkDelete = async () => {
        try {
            // Filter to get only existing database rows (not new unsaved rows)
            const existingRowIds = selectedRows.filter(id => {
                const isExisting = typeof id === 'number' || (typeof id === 'string' && !isNaN(parseInt(id)) && !id.includes('-'));
                return isExisting;
            });
            
            // Only call API if there are existing rows to delete
            if (existingRowIds.length > 0) {
                console.log('🔄 Calling API to delete existing rows:', existingRowIds);
                await deleteALLWorksheetProject({ ids: existingRowIds });
            } else {
                console.log('⚡ No existing rows to delete from database');
            }
            
            const updatedRows = rows.filter((row) => !selectedRows.includes(row.id));
            
            // Update local state and parent data
            setRows(updatedRows);
            setData('worksheet_projects', updatedRows);
            setSelectedRows([]);
            
            console.log(`✅ ${selectedRows.length} row(s) deleted successfully`);
        } catch (error) {
            console.error('❌ Error during bulk delete:', error);
            console.error('Error details:', error.response?.data || error.message);
            showErrorToast('Failed to delete selected rows. Please try again.');
        }
    };

    const handleDownload = async () => {
        try {
            await axios({
                url: '/api/download-excel',
                method: 'GET',
                responseType: 'blob',
            })
                .then((response) => {
                    const url = window.URL.createObjectURL(new Blob([response.data]));
                    const link = document.createElement('a');
                    link.href = url;
                    link.setAttribute('download', 'Template Proses BOQ.xlsx');
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    window.URL.revokeObjectURL(url);
                })
                .catch((error) => {
                    console.error('Error downloading the file:', error);
                });
        } catch (error) {
            console.error('Download failed:', error);
            showErrorToast('Failed to download file. Please try again.');
        }
    };

    const getLabels = (rows) => {
        let alphabetIndex = 0;
        let numberIndex = 1;
        let currentSectionLabel = '';

        return rows.map((row) => {
            if (row.Group && (parseFloat(row.Target) === 0 || !row.Target) && !row.Unit && !row.UnitPriceRP) {
                const alphabetLabel = String.fromCharCode(65 + alphabetIndex);
                alphabetIndex++;
                currentSectionLabel = alphabetLabel;
                numberIndex = 1;
                return alphabetLabel;
            } else if (
                currentSectionLabel &&
                parseFloat(row.Target) !== 0 &&
                row.Unit &&
                parseFloat(row.UnitPriceRP) !== 0
            ) {
                const numericLabel = `${currentSectionLabel}.${numberIndex}`;
                numberIndex++;
                return numericLabel;
            } else {
                return '';
            }
        });
    };

    const getNewLabel = () => {
        let alphabetIndex = 0;
        let numberIndex = 1;
        let currentSectionLabel = '';

        for (let row of rows) {
            if (parseFloat(row.Target) === 0 && !row.Unit && !row.UnitPriceRP) {
                alphabetIndex++;
                currentSectionLabel = String.fromCharCode(65 + alphabetIndex - 1);
                numberIndex = 1;
            } else if (parseFloat(row.Target) !== 0) {
                numberIndex++;
            }
        }

        if (parseFloat(newRow?.Target) === 0 && !newRow?.Unit && parseFloat(newRow?.UnitPriceRP) === 0) {
            return String.fromCharCode(65 + alphabetIndex);
        } else {
            return `${currentSectionLabel}.${numberIndex}`;
        }
    };

    const labels = getLabels(rows);

    const [searchQuery, setSearchQuery] = useState('');
    const [selectedGroup, setSelectedGroup] = useState('All Group');

    const uniqueGroups = ['All Group', ...new Set(rows.map((row) => row.Group).filter(Boolean))];

    const filteredRows = rows.filter((row) => {
        const matchesGroup = selectedGroup === 'All Group' || (row.Group && row.Group === selectedGroup);

        const matchesSearch =
            !searchQuery || (row.CostComponent && row.CostComponent.toLowerCase().includes(searchQuery.toLowerCase()));

        return matchesGroup && matchesSearch;
    });

    return (
        <div className="w-full">
            <Card className="mb-4">
                <CardBody>
                    <div className="flex items-center space-x-4 mb-4">
                        <Button
                            color="primary"
                            startContent={
                                isLoading ? (
                                    <Spinner size="sm" aria-label="Processing file" />
                                ) : (
                                    <ArrowUpTrayIcon className="w-4 h-4" />
                                )
                            }
                            onPress={() => fileInputRef.current?.click()}
                            isLoading={isLoading}
                            isDisabled={isLoading}
                            aria-label="Import Excel file"
                        >
                            {isLoading ? 'Processing...' : 'Import Excel'}
                        </Button>

                        <input
                            type="file"
                            accept=".xlsx, .xls, .csv"
                            onChange={handleFileUpload}
                            className="hidden"
                            disabled={isLoading}
                            ref={fileInputRef}
                            aria-label="Select Excel file to import"
                        />

                        <Button
                            variant="light"
                            startContent={<ArrowDownTrayIcon className="w-4 h-4" />}
                            onPress={handleDownload}
                            aria-label="Download Excel template"
                        >
                            Download Template
                        </Button>

                        {errors?.file && (
                            <p className="text-red-500 text-sm" role="alert" aria-live="polite">
                                {errors.file}
                            </p>
                        )}
                    </div>

                    <div className="flex gap-4 mb-4">
                        <Select
                            placeholder="Select Group"
                            selectedKeys={[selectedGroup]}
                            onSelectionChange={(keys) => setSelectedGroup(Array.from(keys)[0])}
                            className="max-w-xs"
                            aria-label="Filter by group"
                        >
                            {uniqueGroups.map((group) => (
                                <SelectItem key={group} value={group}>
                                    {group}
                                </SelectItem>
                            ))}
                        </Select>

                        <Input
                            type="text"
                            placeholder="Search components..."
                            value={searchQuery}
                            onValueChange={setSearchQuery}
                            className="max-w-xs"
                            aria-label="Search cost components"
                        />
                    </div>
                </CardBody>
            </Card>

            <div className="overflow-x-auto" role="region" aria-label="Project worksheet table">
                <table className="min-w-full border-collapse border border-gray-300" role="table">
                    <thead>
                        <tr className="bg-blue-900" role="row">
                            <th
                                className="border border-gray-300 p-2 text-left text-sm font-semibold text-white"
                                role="columnheader"
                            >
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
                                    role="columnheader"
                                >
                                    {column}
                                </th>
                            ))}
                        </tr>
                    </thead>

                    <tbody>
                        {filteredRows.map((row, index) =>
                            editingRow && editingRow.id === row.id ? (
                                // Editing Row
                                <tr key={`edit-${row.id}`} className="hover:bg-gray-50" role="row">
                                    <td className="border border-gray-300 p-2 text-md w-10" role="cell"></td>
                                    <td
                                        className={cn(
                                            'border border-gray-300 p-2 text-md w-10',
                                            parseFloat(row.Target) === 0 && !row.Unit && !row.UnitPriceRP
                                                ? 'font-bold'
                                                : '',
                                        )}
                                        role="cell"
                                    >
                                        {labels[index]}
                                    </td>
                                    <td className="border border-gray-300 p-2" role="cell">
                                        <Input
                                            size="sm"
                                            value={
                                                row.Group &&
                                                !row.CostComponent &&
                                                (parseFloat(row.Target) === 0 || !row.Target) &&
                                                !row.Unit &&
                                                !row.UnitPriceRP
                                                    ? editingRow.Group
                                                    : editingRow.CostComponent || ''
                                            }
                                            onChange={(e) =>
                                                handleInputChange(
                                                    e,
                                                    row.Group &&
                                                        !row.CostComponent &&
                                                        (parseFloat(row.Target) === 0 || !row.Target) &&
                                                        !row.Unit &&
                                                        !row.UnitPriceRP
                                                        ? 'Group'
                                                        : 'CostComponent',
                                                    true,
                                                )
                                            }
                                            aria-label="Edit cost component"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2" role="cell">
                                        <Input
                                            size="sm"
                                            value={editingRow.Target || ''}
                                            onChange={(e) => handleInputChange(e, 'Target', true)}
                                            placeholder="Target"
                                            aria-label="Edit quantity"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2" role="cell">
                                        <Autocomplete
                                            placeholder="Search unit..."
                                            selectedKey={editingRow.Unit || null}
                                            onSelectionChange={(key) =>
                                                handleInputChange(key, 'Unit', true)
                                            }
                                            size="sm"
                                            aria-label="Edit unit"
                                            defaultItems={units}
                                        >
                                            {(unit) => (
                                                <AutocompleteItem key={unit.value} value={unit.value}>
                                                    {unit.label}
                                                </AutocompleteItem>
                                            )}
                                        </Autocomplete>
                                    </td>
                                    <td className="border border-gray-300 p-2 w-32" role="cell">
                                        <Input
                                            size="sm"
                                            value={formatWithoutRupiah(editingRow.UnitPriceRP || 0)}
                                            onChange={(e) => handleInputChange(e, 'UnitPriceRP', true)}
                                            placeholder="Unit Price"
                                            aria-label="Edit unit price"
                                        />
                                    </td>
                                    <td className="border border-gray-300 p-2 w-32" role="cell">
                                        <div className="text-md" aria-label="Subtotal">
                                            {formatWithoutRupiah(editingRow.SubTotal || 0)}
                                        </div>
                                    </td>
                                    <td className="border border-gray-300 p-2 w-24" role="cell">
                                        <div className="flex space-x-1" role="group" aria-label="Edit actions">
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
                                <tr key={`row-${row.id}`} className="hover:bg-gray-100" role="row">
                                    <td className="border border-gray-300 p-2 text-md w-10" role="cell">
                                        <Checkbox
                                            isSelected={selectedRows.includes(row.id)}
                                            onValueChange={() => handleRowSelect(row.id)}
                                            aria-label={`Select row ${index + 1}`}
                                        />
                                    </td>
                                    <td
                                        className={cn(
                                            'border border-gray-300 p-2 text-md w-10',
                                            (parseFloat(row.Target) === 0 || !row.Target) &&
                                                !row.Unit &&
                                                !row.UnitPriceRP
                                                ? 'font-bold'
                                                : '',
                                        )}
                                        role="cell"
                                    >
                                        {labels[index]}
                                    </td>
                                    <td
                                        className={cn(
                                            'border border-gray-300 p-2 text-md',
                                            (parseFloat(row.Target) === 0 || !row.Target) &&
                                                !row.Unit &&
                                                !row.UnitPriceRP
                                                ? 'font-bold'
                                                : '',
                                        )}
                                        role="cell"
                                    >
                                        {row.Group &&
                                        !row.CostComponent &&
                                        (parseFloat(row.Target) === 0 || !row.Target) &&
                                        !row.Unit &&
                                        !row.UnitPriceRP
                                            ? row.Group
                                            : row.CostComponent}
                                    </td>
                                    <td className="border border-gray-300 p-2 text-md w-10" role="cell">
                                        {row.Group &&
                                        !row.CostComponent &&
                                        (parseFloat(row.Target) === 0 || !row.Target) &&
                                        !row.Unit &&
                                        !row.UnitPriceRP
                                            ? ''
                                            : row.Target}
                                    </td>
                                    <td className="border border-gray-300 p-2 text-md w-64" role="cell">
                                        {row.Group &&
                                        !row.CostComponent &&
                                        (parseFloat(row.Target) === 0 || !row.Target) &&
                                        !row.Unit &&
                                        !row.UnitPriceRP
                                            ? ''
                                            : row.Unit}
                                    </td>
                                    <td className="border border-gray-300 p-2 text-md w-40" role="cell">
                                        {row.Group &&
                                        !row.CostComponent &&
                                        (parseFloat(row.Target) === 0 || !row.Target) &&
                                        !row.Unit &&
                                        !row.UnitPriceRP
                                            ? ''
                                            : formatCurrency(row?.UnitPriceRP, data?.Currency)}
                                    </td>
                                    <td className="border border-gray-300 p-2 text-md w-40" role="cell">
                                        {row.Group &&
                                        !row.CostComponent &&
                                        (parseFloat(row.Target) === 0 || !row.Target) &&
                                        !row.Unit &&
                                        !row.UnitPriceRP
                                            ? ''
                                            : formatCurrency(row?.SubTotal, data?.Currency)}
                                    </td>
                                    <td className="border border-gray-300 p-2 w-24" role="cell">
                                        <div className="flex space-x-1" role="group" aria-label="Row actions">
                                            <Button
                                                isIconOnly
                                                size="sm"
                                                color="primary"
                                                variant="flat"
                                                onPress={() => startEditingRow(row)}
                                                isDisabled={isEditActive}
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
                                                isDisabled={isEditActive}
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
                            <tr key="new-row" role="row">
                                <td className="border border-gray-300 p-2 text-md w-10" role="cell"></td>
                                <td className="border border-gray-300 p-2 text-md" role="cell">
                                    {getNewLabel()}
                                </td>
                                <td className="border border-gray-300 p-2" role="cell">
                                    <Input
                                        size="md"
                                        value={newRow.CostComponent || ''}
                                        onChange={(e) => handleInputChange(e, 'CostComponent')}
                                        isInvalid={!!errors['newRow.Group']}
                                        errorMessage={errors['newRow.Group']}
                                        aria-label="New cost component"
                                    />
                                </td>
                                <td className="border border-gray-300 p-2 w-32" role="cell">
                                    {rows && rows.length > 0 && rows[0].Group ? (
                                        <Input
                                            size="md"
                                            value={newRow.Target || ''}
                                            onChange={(e) => handleInputChange(e, 'Target')}
                                            placeholder="Target"
                                            aria-label="New quantity"
                                        />
                                    ) : (
                                        <></>
                                    )}
                                </td>
                                <td className="border border-gray-300 p-2 w-62" role="cell">
                                    {rows && rows.length > 0 && rows[0].Group ? (
                                        <Autocomplete
                                            placeholder="Search unit..."
                                            selectedKey={newRow.Unit || null}
                                            onSelectionChange={(key) => handleInputChange(key, 'Unit')}
                                            size="md"
                                            isInvalid={!!errors['newRow.Unit']}
                                            errorMessage={errors['newRow.Unit']}
                                            aria-label="New unit"
                                            defaultItems={units}
                                        >
                                            {(unit) => (
                                                <AutocompleteItem key={unit.value} value={unit.value}>
                                                    {unit.label}
                                                </AutocompleteItem>
                                            )}
                                        </Autocomplete>
                                    ) : (
                                        <></>
                                    )}
                                </td>
                                <td className="border border-gray-300 p-2 w-40" role="cell">
                                    {rows && rows.length > 0 && rows[0].Group ? (
                                        <Input
                                            size="sm"
                                            value={formatWithoutRupiah(newRow.UnitPriceRP || 0)}
                                            onChange={(e) => handleInputChange(e, 'UnitPriceRP')}
                                            placeholder="Unit Price"
                                            isInvalid={!!errors['newRow.UnitPriceRP']}
                                            errorMessage={errors['newRow.UnitPriceRP']}
                                            aria-label="New unit price"
                                        />
                                    ) : (
                                        <></>
                                    )}
                                </td>
                                <td className="border border-gray-300 p-2 w-40" role="cell">
                                    {rows && rows.length > 0 && rows[0].Group ? (
                                        <div className="text-md" aria-label="New subtotal">
                                            {formatCurrency(newRow.SubTotal || 0, data?.Currency)}
                                        </div>
                                    ) : (
                                        <></>
                                    )}
                                </td>
                                <td className="border border-gray-300 p-2 w-24" role="cell">
                                    <div className="flex space-x-1" role="group" aria-label="New row actions">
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
                        <tr className="bg-gray-100 font-semibold" role="row">
                            <td
                                className="border border-gray-300 p-2 text-md text-right font-bold"
                                colSpan="5"
                                role="cell"
                            >
                                Total
                            </td>
                            <td className="border border-gray-300 p-2 text-md text-right font-bold" role="cell">
                                {data?.Currency || 'IDR'}
                            </td>
                            <td
                                className="border border-gray-300 p-2 text-md font-bold"
                                role="cell"
                                aria-label="Total amount"
                            >
                                {formatCurrency(totalAmount, data?.Currency)}
                            </td>
                            <td className="border border-gray-300 p-2" role="cell"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {/* Action Buttons */}
            <div className="flex justify-start mt-4 gap-2" role="group" aria-label="Table actions">
                <Button
                    color="primary"
                    startContent={<PlusIcon className="w-4 h-4" />}
                    onPress={startAddingNewRow}
                    isDisabled={!!newRow || !!editingRow}
                    aria-label="Add new row to table"
                >
                    Add New Row
                </Button>

                {selectedRows.length > 0 && (
                    <Button
                        color="danger"
                        startContent={<TrashIcon className="w-4 h-4" />}
                        onPress={handleBulkDelete}
                        aria-label={`Delete ${selectedRows.length} selected rows`}
                    >
                        Delete Selected ({selectedRows.length})
                    </Button>
                )}
            </div>

            {/* Error Messages */}
            {errors.worksheet_projects && (
                <p className="text-red-500 text-sm mt-2" role="alert" aria-live="polite">
                    {errors.worksheet_projects}
                </p>
            )}
        </div>
    );
});

DynamicTable.displayName = 'DynamicTable';

export default DynamicTable;
