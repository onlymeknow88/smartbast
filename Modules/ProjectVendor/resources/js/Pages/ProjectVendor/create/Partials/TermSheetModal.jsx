import {
    Button,
    Checkbox,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Table,
    TableBody,
    TableCell,
    TableColumn,
    TableHeader,
    TableRow,
} from '@heroui/react';
import { useEffect, useState } from 'react';

import { formatCurrency } from '@/lib/utils';

// Utility functions (you may need to adjust these based on your actual implementation)

function TermSheetModal({
    isModalOpen,
    closeModal,
    termSheet = [],
    setSelectedRows,
    setData,
    currency = 'USD',
    project_pos = [],
    worksheet_projects = [],
}) {
    const [columns] = useState([
        '#',
        'Komponen Biaya',
        'Unit',
        `Unit Price ${currency === 'IDR' || currency?.startsWith('IDR') ? '(Rp)' : '(USD)'} *`,
    ]);
    const [localSelectedRows, setLocalSelectedRows] = useState([]);
    const [selectAll, setSelectAll] = useState(false);

    // Convert project_pos to options format
    const convertedDataPONum =
        project_pos?.map((item) => ({
            value: item.PONum,
            label: item.PONum,
        })) || [];

    useEffect(() => {
        if (termSheet.length === 0) {
            setLocalSelectedRows([]);
            setSelectAll(false);
        }
    }, [termSheet]);

    useEffect(() => {
        // Update selectAll state based on selected rows
        if (localSelectedRows.length === 0) {
            setSelectAll(false);
        } else if (localSelectedRows.length === termSheet.length && termSheet.length > 0) {
            setSelectAll(true);
        } else {
            setSelectAll(false);
        }
    }, [localSelectedRows, termSheet.length]);

    // Sinkronkan worksheet_projects setiap kali localSelectedRows berubah
    useEffect(() => {
        if (typeof setData === 'function') {
            const selectedData = termSheet.filter((row) => localSelectedRows.includes(row.id));

            const sortedSelectedData = [...selectedData].sort((a, b) => {
                if (a.id !== b.id) {
                    return a.id - b.id;
                }
                return (a.Group || '').localeCompare(b.Group || '');
            });

            const updatedRows = sortedSelectedData.map((row) => ({
                ...row,
                PONum: row.PONum && convertedDataPONum.some((item) => String(item.value) === String(row.PONum))
                    ? String(row.PONum)
                    : (convertedDataPONum?.[0]?.value ? String(convertedDataPONum[0].value) : null),
            }));

            // Only update if there is a change to prevent unnecessary re-renders
            setData((prev) => {
                const currentWorksheet = prev.worksheet_projects || [];
                if (JSON.stringify(currentWorksheet) === JSON.stringify(updatedRows)) {
                    return prev;
                }
                return {
                    ...prev,
                    worksheet_projects: updatedRows
                };
            });
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [localSelectedRows]);

    const handleCheckboxChange = (rowId) => {
        setLocalSelectedRows((prev) => {
            if (prev.includes(rowId)) {
                return prev.filter((id) => id !== rowId);
            } else {
                return [...prev, rowId];
            }
        });
    };

    const handleSelectAll = () => {
        if (selectAll) {
            setLocalSelectedRows([]);
        } else {
            const allIds = termSheet.map((row) => row.id);
            setLocalSelectedRows(allIds);
        }
    };

    const isRowSelected = (rowId) => localSelectedRows.includes(rowId);

    const transferSelectedRows = () => {
        if (localSelectedRows.length === 0) {
            console.warn('No rows selected');
            return;
        }

        const selectedData = localSelectedRows.map((index) => termSheet[index]);

        const sortedSelectedData = [...selectedData].sort((a, b) => {
            if (a.id !== b.id) {
                return a.id - b.id;
            }
            return (a.Group || '').localeCompare(b.Group || '');
        });

        // Call the parent function to update selected rows state
        if (typeof setSelectedRows === 'function') {
            setSelectedRows(sortedSelectedData);
        }

        // Close the modal (worksheet_projects already synced via useEffect)
        if (typeof closeModal === 'function') {
            closeModal();
        }
    };

    const getLabels = (rows) => {
        let alphabetIndex = 0;
        let numberIndex = 1;
        let currentSectionLabel = '';

        return rows.map((row) => {
            const target = parseFloat(row.Target) || 0;
            const unitPrice = parseFloat(row.UnitPriceRP) || 0;

            if (row.Group && target === 0 && !row.Unit && unitPrice === 0) {
                // Section header
                const alphabetLabel = String.fromCharCode(65 + alphabetIndex);
                alphabetIndex++;
                currentSectionLabel = alphabetLabel;
                numberIndex = 1;
                return alphabetLabel;
            } else if (currentSectionLabel && target !== 0 && row.Unit && unitPrice !== 0) {
                // Item within section
                const numericLabel = `${currentSectionLabel}.${numberIndex}`;
                numberIndex++;
                return numericLabel;
            } else {
                return '';
            }
        });
    };

    // Generate labels for all rows
    const labels = getLabels(termSheet);

    // Sort termSheet by ID
    const sortedTermSheet = [...termSheet].sort((a, b) => {
        return (a.id || 0) - (b.id || 0);
    });

    const isSectionHeader = (row) => {
        const target = parseFloat(row.Target) || 0;
        const unitPrice = parseFloat(row.UnitPriceRP) || 0;
        return row.Group && !row.CostComponent && target === 0 && !row.Unit && unitPrice === 0;
    };

    return (
        <Modal
            isOpen={isModalOpen}
            onOpenChange={closeModal}
            size="5xl"
            scrollBehavior="inside"
            aria-label="BOQ Table"
            backdrop="blur"
            // classNames={{
            //     base: "max-w-6xl",
            //     backdrop: "bg-black/50",
            //     closeButton: "hover:bg-gray-100 active:bg-gray-200",
            // }}
        >
            <ModalContent>
                {(onClose) => (
                    <>
                        <ModalHeader className="flex flex-col gap-1">List BoQ</ModalHeader>
                        <ModalBody className="px-0">
                            <div className=" px-6">
                                <Table
                                    removeWrapper
                                    isStriped
                                    isCompact
                                    aria-label="BoQ Table"
                                    classNames={{
                                        // wrapper: "min-w-[800px]",
                                        th: 'bg-[#043952] text-white text-left text-sm font-semibold',
                                        td: 'text-md border-b border-divider',
                                    }}
                                >
                                    <TableHeader>
                                        <TableColumn className="w-12">
                                            <Checkbox
                                                isSelected={selectAll}
                                                isIndeterminate={
                                                    localSelectedRows.length > 0 &&
                                                    localSelectedRows.length < termSheet.length
                                                }
                                                onValueChange={handleSelectAll}
                                                color="primary"
                                            />
                                        </TableColumn>
                                        {columns.map((column, index) => (
                                            <TableColumn key={index}>{column}</TableColumn>
                                        ))}
                                    </TableHeader>
                                    <TableBody>
                                        {sortedTermSheet.map((row, index) => {
                                             const isSelected = isRowSelected(row.id);
                                             const isSectionRow = isSectionHeader(row);

                                             return (
                                                 <TableRow
                                                     key={row.id || index}
                                                     className={`cursor-pointer hover:bg-gray-100 ${
                                                         isSelected ? 'bg-[#DFF4FF]' : ''
                                                     }`}
                                                     onClick={() => handleCheckboxChange(row.id)}
                                                 >
                                                     <TableCell>
                                                         <Checkbox
                                                             isSelected={isSelected}
                                                             onValueChange={() => handleCheckboxChange(row.id)}
                                                             color="primary"
                                                         />
                                                     </TableCell>
                                                     <TableCell className={isSectionRow ? 'font-bold' : ''}>
                                                         {labels[index]}
                                                     </TableCell>
                                                     <TableCell className={isSectionRow ? 'font-bold' : ''}>
                                                         {isSectionRow ? row.Group : row.CostComponent || ''}
                                                     </TableCell>
                                                     <TableCell className={isSectionRow ? 'font-bold' : ''}>
                                                         {isSectionRow ? '' : row.Unit || ''}
                                                     </TableCell>
                                                     <TableCell className={isSectionRow ? 'font-bold' : ''}>
                                                         {isSectionRow ? '' : formatCurrency(row.UnitPriceRP, currency)}
                                                     </TableCell>
                                                 </TableRow>
                                             );
                                         })}
                                    </TableBody>
                                </Table>
                            </div>
                        </ModalBody>
                        <ModalFooter>
                            <Button aria-label="Close" color="default" variant="light" onPress={onClose}>
                                Close
                            </Button>
                            <Button
                                aria-label="Add BoQ"
                                color="primary"
                                onPress={transferSelectedRows}
                                isDisabled={localSelectedRows.length === 0}
                            >
                                Add BoQ ({localSelectedRows.length})
                            </Button>
                        </ModalFooter>
                    </>
                )}
            </ModalContent>
        </Modal>
    );
}

export default TermSheetModal;
